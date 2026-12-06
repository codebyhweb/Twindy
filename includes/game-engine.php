<?php
/**
 * DUO PLAY - Central Multiplayer Game Engine
 * Unifies session lifecycle, validation, state management, and scoring for all 10 games.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/realtime.php';
require_once __DIR__ . '/functions.php';

class GameEngine {

    /**
     * Get the single active or waiting game session
     */
    public static function getActiveOrWaitingSession(): ?array {
        $sql = "
            SELECT s.*, g.name as game_name, g.category as game_category, g.icon as game_icon,
                   u1.display_name as player1_name, u1.avatar as player1_avatar,
                   u2.display_name as player2_name, u2.avatar as player2_avatar
            FROM game_sessions s
            JOIN game_types g ON s.game_slug = g.slug
            JOIN users u1 ON s.player1_id = u1.id
            JOIN users u2 ON s.player2_id = u2.id
            WHERE s.status IN ('waiting', 'active')
            ORDER BY s.id DESC LIMIT 1
        ";
        return Database::fetch($sql);
    }

    /**
     * Get session by UUID
     */
    public static function getSessionByUuid(string $uuid): ?array {
        $sql = "
            SELECT s.*, g.name as game_name, g.category as game_category, g.icon as game_icon, g.rules as game_rules,
                   u1.display_name as player1_name, u1.avatar as player1_avatar, u1.avatar_bg as player1_bg,
                   u2.display_name as player2_name, u2.avatar as player2_avatar, u2.avatar_bg as player2_bg,
                   gs.state_json, gs.move_count
            FROM game_sessions s
            JOIN game_types g ON s.game_slug = g.slug
            JOIN users u1 ON s.player1_id = u1.id
            JOIN users u2 ON s.player2_id = u2.id
            LEFT JOIN game_states gs ON s.id = gs.session_id
            WHERE s.uuid = ?
        ";
        $session = Database::fetch($sql, [$uuid]);
        if ($session) {
            $session['state'] = !empty($session['state_json']) ? json_decode($session['state_json'], true) : [];
        }
        return $session;
    }

    /**
     * Start a new game session with atomic race-condition protection
     */
    public static function createSession(string $gameSlug, int $initiatorId): array {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            // Check if an active/waiting session already exists
            $existing = self::getActiveOrWaitingSession();
            if ($existing) {
                // If it's active, return existing (match in progress)
                if ($existing['status'] === 'active') {
                    $pdo->commit();
                    return $existing;
                }

                // If it is waiting:
                if ($existing['status'] === 'waiting') {
                    // Case A: Waiting for this exact game
                    if ($existing['game_slug'] === $gameSlug) {
                        // If current user is NOT initiator, auto-join now!
                        if ((int)$existing['initiator_id'] !== $initiatorId) {
                            $pdo->commit();
                            return self::joinSession($existing['uuid'], $initiatorId) ?? $existing;
                        }
                        // If current user is initiator, return the waiting session
                        $pdo->commit();
                        return $existing;
                    }

                    // Case B: Waiting for a different game - cancel stale waiting session
                    self::cancelSession($existing['uuid'], $initiatorId);
                }
            }

            $uuid = generateUuid();
            $player1Id = 1;
            $player2Id = 2;
            $partnerId = ($initiatorId === 1) ? 2 : 1;

            Database::query("
                INSERT INTO game_sessions (uuid, game_slug, player1_id, player2_id, initiator_id, current_turn_id, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'waiting', datetime('now'), datetime('now'))
            ", [$uuid, $gameSlug, $player1Id, $player2Id, $initiatorId, $initiatorId]);

            $sessionId = (int)Database::lastInsertId();

            // Record player participant rows in game_players table
            Database::query("INSERT INTO game_players (session_id, user_id, role) VALUES (?, ?, 'initiator')", [$sessionId, $initiatorId]);
            Database::query("INSERT INTO game_players (session_id, user_id, role) VALUES (?, ?, 'partner')", [$sessionId, $partnerId]);

            // Generate initial state for the specific game
            $initialState = self::generateInitialState($gameSlug, $initiatorId);
            Database::query("
                INSERT INTO game_states (session_id, state_json, move_count, updated_at)
                VALUES (?, ?, 0, datetime('now'))
            ", [$sessionId, json_encode($initialState, JSON_UNESCAPED_UNICODE)]);

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $session = self::getSessionByUuid($uuid);

        // Broadcast realtime notification to partner & lobby
        Realtime::broadcast('global', 'game.started', [
            'uuid' => $uuid,
            'game_slug' => $gameSlug,
            'game_name' => $session['game_name'],
            'game_icon' => $session['game_icon'],
            'initiator_id' => $initiatorId,
            'initiator_name' => ($initiatorId === 1) ? $session['player1_name'] : $session['player2_name'],
            'partner_id' => $partnerId,
            'status' => 'waiting'
        ]);

        Realtime::broadcast("user-{$partnerId}", 'game.waiting', [
            'uuid' => $uuid,
            'game_slug' => $gameSlug,
            'game_name' => $session['game_name'],
            'game_icon' => $session['game_icon'],
            'initiator_name' => ($initiatorId === 1) ? $session['player1_name'] : $session['player2_name']
        ]);

        return $session;
    }

    /**
     * Join an existing waiting session
     */
    public static function joinSession(string $uuid, int $playerId): ?array {
        $session = self::getSessionByUuid($uuid);
        if (!$session) return null;

        if ($session['status'] === 'waiting') {
            Database::query("
                UPDATE game_sessions 
                SET status = 'active', updated_at = datetime('now') 
                WHERE uuid = ?
            ", [$uuid]);
            $session['status'] = 'active';

            // Broadcast join event
            Realtime::broadcast('global', 'game.joined', [
                'uuid' => $uuid,
                'game_slug' => $session['game_slug'],
                'joined_player_id' => $playerId,
                'status' => 'active'
            ]);
            Realtime::broadcast('game-' . $uuid, 'game.joined', [
                'uuid' => $uuid,
                'game_slug' => $session['game_slug'],
                'joined_player_id' => $playerId,
                'status' => 'active'
            ]);
            Realtime::broadcast('user-1', 'game.joined', [
                'uuid' => $uuid,
                'game_slug' => $session['game_slug'],
                'joined_player_id' => $playerId,
                'status' => 'active'
            ]);
            Realtime::broadcast('user-2', 'game.joined', [
                'uuid' => $uuid,
                'game_slug' => $session['game_slug'],
                'joined_player_id' => $playerId,
                'status' => 'active'
            ]);
        }

        return $session;
    }

    /**
     * Cancel a waiting game session
     */
    public static function cancelSession(string $uuid, int $playerId): bool {
        $session = self::getSessionByUuid($uuid);
        if (!$session) return false;

        Database::query("
            UPDATE game_sessions 
            SET status = 'cancelled', updated_at = datetime('now') 
            WHERE uuid = ?
        ", [$uuid]);

        Realtime::broadcast('global', 'game.cancelled', [
            'uuid' => $uuid,
            'game_slug' => $session['game_slug'],
            'cancelled_by' => $playerId
        ]);

        return true;
    }

    /**
     * Submit a move in the game
     */
    public static function submitMove(string $uuid, int $playerId, string $moveType, array $moveData): array {
        $session = self::getSessionByUuid($uuid);
        if (!$session) {
            throw new Exception("Game session not found");
        }

        if ($session['status'] !== 'active' && $session['status'] !== 'waiting') {
            if ($session['status'] === 'completed' && $moveType === 'rematch') {
                Database::query("UPDATE game_sessions SET status = 'active', winner_id = NULL, is_draw = 0, updated_at = datetime('now') WHERE id = ?", [$session['id']]);
                $session['status'] = 'active';
            } else {
                throw new Exception("Game is not active");
            }
        }

        $slug = $session['game_slug'];
        $state = $session['state'];

        // Enforce turn verification for turn-based games
        $turnBasedGames = ['tic-tac-toe', 'connect-four', 'dots-and-boxes', 'memory-match'];
        $exemptMoves = ['rematch', 'reset_flipped', 'next_round', 'set_mode'];
        if (in_array($slug, $turnBasedGames) && !in_array($moveType, $exemptMoves)) {
            if ((int)$session['current_turn_id'] !== $playerId) {
                throw new Exception("It is not your turn to move");
            }
        }

        // Delegate to game-specific logic
        $result = self::processGameMove($slug, $session, $state, $playerId, $moveType, $moveData);

        // Update state in database
        $newStateJson = json_encode($result['state'], JSON_UNESCAPED_UNICODE);
        Database::query("
            UPDATE game_states 
            SET state_json = ?, move_count = move_count + 1, updated_at = datetime('now') 
            WHERE session_id = ?
        ", [$newStateJson, $session['id']]);

        // Record individual move
        Database::query("
            INSERT INTO game_moves (session_id, player_id, move_type, move_data_json, created_at)
            VALUES (?, ?, ?, ?, datetime('now'))
        ", [$session['id'], $playerId, $moveType, json_encode($moveData)]);

        // Check if game is completed
        if (!empty($result['is_completed'])) {
            $winnerId = $result['winner_id'] ?? null;
            $isDraw = !empty($result['is_draw']) ? 1 : 0;
            $p1Score = $result['p1_score'] ?? 0;
            $p2Score = $result['p2_score'] ?? 0;
            $summary = $result['summary'] ?? 'Match finished';

            self::finishGame($session, $winnerId, $isDraw, $p1Score, $p2Score, $summary);
            $session['status'] = 'completed';
            $session['winner_id'] = $winnerId;
            $session['is_draw'] = $isDraw;
        } else {
            // Update current turn if changed
            if (isset($result['next_turn_id'])) {
                Database::query("
                    UPDATE game_sessions 
                    SET current_turn_id = ?, updated_at = datetime('now') 
                    WHERE id = ?
                ", [$result['next_turn_id'], $session['id']]);
                $session['current_turn_id'] = $result['next_turn_id'];
            }
        }

        // Broadcast game update with state sanitized for the public channel
        $sanitizedBroadcastState = self::sanitizeState($slug, $result['state'], null, !empty($result['is_completed']));
        $broadcastPayload = [
            'uuid' => $uuid,
            'move_type' => $moveType,
            'player_id' => $playerId,
            'state' => $sanitizedBroadcastState,
            'is_completed' => !empty($result['is_completed']),
            'winner_id' => $result['winner_id'] ?? null,
            'is_draw' => !empty($result['is_draw']),
            'current_turn_id' => $session['current_turn_id'],
            'next_turn_id' => $session['current_turn_id']
        ];

        Realtime::broadcast('game-' . $uuid, 'game.move', $broadcastPayload);
        Realtime::broadcast('global', 'game.updated', [
            'uuid' => $uuid,
            'status' => $session['status'],
            'winner_id' => $result['winner_id'] ?? null
        ]);

        $sanitizedPlayerState = self::sanitizeState($slug, $result['state'], $playerId, !empty($result['is_completed']));

        return [
            'session' => $session,
            'state' => $sanitizedPlayerState,
            'result' => $result
        ];
    }

    /**
     * Finish game and record points and match history
     */
    public static function finishGame(array $session, ?int $winnerId, int $isDraw, int $p1Score, int $p2Score, string $summary): void {
        Database::query("
            UPDATE game_sessions 
            SET status = 'completed', winner_id = ?, is_draw = ?, updated_at = datetime('now') 
            WHERE id = ?
        ", [$winnerId, $isDraw, $session['id']]);

        // Record match history
        Database::query("
            INSERT INTO match_history (session_uuid, game_slug, game_name, player1_id, player2_id, winner_id, is_draw, player1_score, player2_score, summary, played_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'))
        ", [
            $session['uuid'],
            $session['game_slug'],
            $session['game_name'],
            $session['player1_id'],
            $session['player2_id'],
            $winnerId,
            $isDraw,
            $p1Score,
            $p2Score,
            $summary
        ]);

        // Update player score statistics
        if ($isDraw) {
            Database::query("UPDATE users SET total_draws = total_draws + 1, total_points = total_points + 1 WHERE id IN (1, 2)");
        } elseif ($winnerId) {
            $loserId = ($winnerId === 1) ? 2 : 1;
            $winPoints = ($winnerId === 1) ? $p1Score : $p2Score;
            if ($winPoints <= 0) $winPoints = 3;
            Database::query("UPDATE users SET total_wins = total_wins + 1, total_points = total_points + ? WHERE id = ?", [$winPoints, $winnerId]);
            Database::query("UPDATE users SET total_losses = total_losses + 1 WHERE id = ?", [$loserId]);
        }
    }

    /**
     * Sanitize state payload to hide secret fog-of-war data
     */
    public static function sanitizeState(string $slug, array $state, ?int $forUserId = null, bool $isCompleted = false): array {
        if ($isCompleted) {
            return $state;
        }

        switch ($slug) {
            case 'battleship':
                if ($forUserId === 1) {
                    unset($state['p2_fleet']);
                } elseif ($forUserId === 2) {
                    unset($state['p1_fleet']);
                } else {
                    unset($state['p1_fleet'], $state['p2_fleet']);
                }
                break;

            case 'rock-paper-scissors':
                $hasP1 = !empty($state['choices'][1]);
                $hasP2 = !empty($state['choices'][2]);
                if (!$hasP1 || !$hasP2) {
                    $state['choices_submitted'] = [1 => $hasP1, 2 => $hasP2];
                    if ($forUserId === 1) {
                        $state['choices'][2] = null;
                    } elseif ($forUserId === 2) {
                        $state['choices'][1] = null;
                    } else {
                        $state['choices'] = [1 => null, 2 => null];
                    }
                }
                break;

            case 'draw-and-guess':
                if (empty($state['is_solved'])) {
                    if ($forUserId === ($state['guesser_id'] ?? null) || $forUserId === null) {
                        $state['secret_word'] = '??? (' . strlen($state['secret_word'] ?? '') . ' letters)';
                    }
                }
                break;

            case 'couple-quiz':
                $idx = $state['current_idx'] ?? 0;
                $p1Ans = isset($state['answers'][1][$idx]);
                $p2Ans = isset($state['answers'][2][$idx]);
                if (!$p1Ans || !$p2Ans) {
                    $state['answers_submitted'] = [1 => $p1Ans, 2 => $p2Ans];
                    if ($forUserId === 1) {
                        unset($state['answers'][2][$idx]);
                    } elseif ($forUserId === 2) {
                        unset($state['answers'][1][$idx]);
                    } else {
                        unset($state['answers'][1][$idx], $state['answers'][2][$idx]);
                    }
                }
                break;
        }

        return $state;
    }

    /**
     * Generate initial state for a given game
     */
    public static function generateInitialState(string $gameSlug, int $initiatorId): array {
        switch ($gameSlug) {
            case 'tic-tac-toe':
                return [
                    'board' => array_fill(0, 9, null),
                    'symbols' => [1 => 'X', 2 => 'O'],
                    'rounds_p1' => 0,
                    'rounds_p2' => 0,
                    'draws' => 0,
                    'current_round' => 1,
                    'mode' => 'best_of_3',
                    'winning_line' => null,
                    'round_history' => []
                ];

            case 'connect-four':
                return [
                    'board' => array_fill(0, 42, null), // 6 rows x 7 cols
                    'colors' => [1 => '#EC4899', 2 => '#8B5CF6'], // Pink vs Violet
                    'last_drop' => null,
                    'winning_slots' => null,
                    'move_history' => []
                ];

            case 'rock-paper-scissors':
                return [
                    'choices' => [1 => null, 2 => null],
                    'rounds' => [],
                    'score_p1' => 0,
                    'score_p2' => 0,
                    'current_round' => 1,
                    'max_rounds' => 3
                ];

            case 'battleship':
                return [
                    'phase' => 'placement', // 'placement' or 'battle'
                    'p1_ready' => false,
                    'p2_ready' => false,
                    'p1_fleet' => [], // Ships coordinates
                    'p2_fleet' => [],
                    'p1_shots' => [], // shots fired by P1 at P2: { index: 'hit'|'miss' }
                    'p2_shots' => [],
                    'p1_sunk' => [],
                    'p2_sunk' => [],
                    'last_sunk' => null,
                    'last_shot' => null
                ];

            case 'dots-and-boxes':
                return [
                    'grid_size' => 3, // 3x3 boxes = 4x4 dots
                    'h_lines' => array_fill(0, 12, null), // 4 rows of 3
                    'v_lines' => array_fill(0, 12, null), // 3 rows of 4
                    'boxes' => array_fill(0, 9, null), // claimed by 1 or 2
                    'score_p1' => 0,
                    'score_p2' => 0,
                    'move_history' => []
                ];

            case 'word-scramble':
                $words = self::getWordScrambleBank();
                $picked = $words[array_rand($words)];
                $shuffled = str_shuffle($picked['word']);
                while ($shuffled === $picked['word'] && strlen($picked['word']) > 1) {
                    $shuffled = str_shuffle($picked['word']);
                }
                return [
                    'word' => $picked['word'],
                    'scrambled' => $shuffled,
                    'hint' => $picked['hint'],
                    'revealed_hint' => false,
                    'round' => 1,
                    'max_rounds' => 3,
                    'score_p1' => 0,
                    'score_p2' => 0,
                    'solved_by' => null,
                    'round_winner' => null,
                    'round_history' => []
                ];

            case 'couple-quiz':
                // Fetch 5 random couple questions (supports both built-in and user-created custom questions)
                $questions = Database::fetchAll("SELECT * FROM couple_questions ORDER BY is_custom DESC, RANDOM() LIMIT 5");
                foreach ($questions as &$q) {
                    $q['options'] = !empty($q['options_json']) ? json_decode($q['options_json'], true) : [];
                }
                return [
                    'questions' => $questions,
                    'current_idx' => 0,
                    'answers' => [1 => [], 2 => []],
                    'revealed' => false,
                    'score_p1' => 0,
                    'score_p2' => 0,
                    'matches' => 0
                ];

            case 'memory-match':
                $icons = ['💍', '🌹', '🍕', '✈️', '🎮', '🐱', '💌', '🥂'];
                $deck = array_merge($icons, $icons);
                shuffle($deck);
                return [
                    'deck' => $deck,
                    'flipped_indices' => [],
                    'matched_pairs' => [],
                    'score_p1' => 0,
                    'score_p2' => 0,
                    'pairs_left' => 8
                ];

            case 'draw-and-guess':
                $words = ['Heart', 'Pizza', 'Airplane', 'Cat', 'Guitar', 'Bicycle', 'Crown', 'Diamond', 'Cupcake', 'Rainbow', 'Coffee', 'Castle', 'Rose', 'Sunset', 'Butterfly', 'Ring'];
                $word = $words[array_rand($words)];
                return [
                    'artist_id' => $initiatorId,
                    'guesser_id' => ($initiatorId === 1) ? 2 : 1,
                    'secret_word' => $word,
                    'strokes' => [],
                    'guesses' => [],
                    'round' => 1,
                    'max_rounds' => 2,
                    'is_solved' => false,
                    'time_remaining' => 60
                ];

            case 'truth-or-dare':
                return [
                    'current_challenge' => null,
                    'type' => null,
                    'category' => null,
                    'target_player_id' => ($initiatorId === 1) ? 2 : 1,
                    'status' => 'choosing', // choosing, pending, completed, skipped
                    'history' => [],
                    'completed_count' => 0
                ];

            default:
                return [];
        }
    }

    /**
     * Process game moves based on game rules
     */
    private static function processGameMove(string $slug, array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        switch ($slug) {
            case 'tic-tac-toe':
                return self::moveTicTacToe($session, $state, $playerId, $moveType, $moveData);

            case 'connect-four':
                return self::moveConnectFour($session, $state, $playerId, $moveType, $moveData);

            case 'rock-paper-scissors':
                return self::moveRockPaperScissors($session, $state, $playerId, $moveType, $moveData);

            case 'battleship':
                return self::moveBattleship($session, $state, $playerId, $moveType, $moveData);

            case 'dots-and-boxes':
                return self::moveDotsAndBoxes($session, $state, $playerId, $moveType, $moveData);

            case 'word-scramble':
                return self::moveWordScramble($session, $state, $playerId, $moveType, $moveData);

            case 'couple-quiz':
                return self::moveCoupleQuiz($session, $state, $playerId, $moveType, $moveData);

            case 'memory-match':
                return self::moveMemoryMatch($session, $state, $playerId, $moveType, $moveData);

            case 'draw-and-guess':
                return self::moveDrawAndGuess($session, $state, $playerId, $moveType, $moveData);

            case 'truth-or-dare':
                return self::moveTruthOrDare($session, $state, $playerId, $moveType, $moveData);

            default:
                throw new Exception("Unknown game: $slug");
        }
    }

    // 1. TIC-TAC-TOE
    private static function moveTicTacToe(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'set_mode') {
            $mode = ($moveData['mode'] ?? 'best_of_3') === 'single' ? 'single' : 'best_of_3';
            $state['mode'] = $mode;
            return [
                'state' => $state,
                'next_turn_id' => $session['current_turn_id'],
                'is_completed' => false
            ];
        }

        if ($moveType === 'rematch') {
            $state['board'] = array_fill(0, 9, null);
            $state['winning_line'] = null;
            $state['rounds_p1'] = 0;
            $state['rounds_p2'] = 0;
            $state['draws'] = 0;
            $state['current_round'] = 1;
            $state['round_history'] = [];
            return [
                'state' => $state,
                'next_turn_id' => $playerId,
                'is_completed' => false
            ];
        }

        if ($moveType === 'next_round') {
            $state['board'] = array_fill(0, 9, null);
            $state['winning_line'] = null;
            $state['current_round'] = ($state['current_round'] ?? 1) + 1;
            $nextTurn = ($playerId === 1) ? 2 : 1;
            return [
                'state' => $state,
                'next_turn_id' => $nextTurn,
                'is_completed' => false
            ];
        }

        $index = (int)($moveData['index'] ?? -1);
        if ($index < 0 || $index > 8 || $state['board'][$index] !== null) {
            throw new Exception("Invalid move");
        }

        $symbol = ($playerId === 1) ? 'X' : 'O';
        $state['board'][$index] = $symbol;

        // Check for win lines
        $lines = [
            [0,1,2], [3,4,5], [6,7,8], // Rows
            [0,3,6], [1,4,7], [2,5,8], // Cols
            [0,4,8], [2,4,6]           // Diagonals
        ];

        $hasWon = false;
        foreach ($lines as $line) {
            if ($state['board'][$line[0]] && 
                $state['board'][$line[0]] === $state['board'][$line[1]] && 
                $state['board'][$line[1]] === $state['board'][$line[2]]) {
                $hasWon = true;
                $state['winning_line'] = $line;
                break;
            }
        }

        $isFull = !in_array(null, $state['board'], true);
        $mode = $state['mode'] ?? 'best_of_3';

        if ($hasWon) {
            if ($playerId === 1) $state['rounds_p1']++; else $state['rounds_p2']++;
            if (!isset($state['round_history'])) $state['round_history'] = [];
            $state['round_history'][] = [
                'round' => $state['current_round'] ?? 1,
                'winner' => $playerId,
                'line' => $state['winning_line']
            ];

            // If best_of_3 mode
            if ($mode === 'best_of_3') {
                $p1 = $state['rounds_p1'];
                $p2 = $state['rounds_p2'];
                $curRound = $state['current_round'] ?? 1;

                if ($p1 >= 2 || $p2 >= 2 || $curRound >= 3) {
                    $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : null);
                    return [
                        'state' => $state,
                        'is_completed' => true,
                        'winner_id' => $winnerId,
                        'is_draw' => ($winnerId === null),
                        'p1_score' => ($winnerId === 1) ? 3 : (($winnerId === null) ? 1 : 0),
                        'p2_score' => ($winnerId === 2) ? 3 : (($winnerId === null) ? 1 : 0),
                        'summary' => "Player " . ($winnerId ?: 'Both') . " won Tic-Tac-Toe series! ($p1 - $p2)"
                    ];
                }

                $state['round_winner'] = $playerId;
                return [
                    'state' => $state,
                    'is_round_over' => true,
                    'next_turn_id' => ($playerId === 1) ? 2 : 1,
                    'is_completed' => false
                ];
            }

            // Single round mode
            return [
                'state' => $state,
                'is_completed' => true,
                'winner_id' => $playerId,
                'p1_score' => ($playerId === 1) ? 3 : 0,
                'p2_score' => ($playerId === 2) ? 3 : 0,
                'summary' => "Player $playerId won Tic-Tac-Toe!"
            ];
        }

        if ($isFull) {
            $state['draws']++;
            if (!isset($state['round_history'])) $state['round_history'] = [];
            $state['round_history'][] = [
                'round' => $state['current_round'] ?? 1,
                'winner' => 0,
                'line' => null
            ];

            if ($mode === 'best_of_3') {
                $curRound = $state['current_round'] ?? 1;
                $p1 = $state['rounds_p1'];
                $p2 = $state['rounds_p2'];

                if ($curRound >= 3) {
                    $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : null);
                    return [
                        'state' => $state,
                        'is_completed' => true,
                        'winner_id' => $winnerId,
                        'is_draw' => ($winnerId === null),
                        'p1_score' => ($winnerId === 1) ? 3 : 1,
                        'p2_score' => ($winnerId === 2) ? 3 : 1,
                        'summary' => "Tic-Tac-Toe series ended in draw! ($p1 - $p2)"
                    ];
                }

                $state['round_winner'] = 0;
                return [
                    'state' => $state,
                    'is_round_over' => true,
                    'next_turn_id' => ($playerId === 1) ? 2 : 1,
                    'is_completed' => false
                ];
            }

            return [
                'state' => $state,
                'is_completed' => true,
                'is_draw' => true,
                'p1_score' => 1,
                'p2_score' => 1,
                'summary' => "Tic-Tac-Toe match drawn!"
            ];
        }

        $nextTurn = ($playerId === 1) ? 2 : 1;
        return [
            'state' => $state,
            'next_turn_id' => $nextTurn,
            'is_completed' => false
        ];
    }

    // 2. CONNECT FOUR
    private static function moveConnectFour(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state['board'] = array_fill(0, 42, null);
            $state['last_drop'] = null;
            $state['winning_slots'] = null;
            $state['move_history'] = [];
            return [
                'state' => $state,
                'next_turn_id' => $playerId,
                'is_completed' => false
            ];
        }

        $col = (int)($moveData['column'] ?? -1);
        if ($col < 0 || $col > 6) throw new Exception("Invalid column");

        // Find lowest available row in column
        $targetSlot = null;
        for ($row = 5; $row >= 0; $row--) {
            $slot = $row * 7 + $col;
            if ($state['board'][$slot] === null) {
                $targetSlot = $slot;
                break;
            }
        }

        if ($targetSlot === null) throw new Exception("Column is full");

        $state['board'][$targetSlot] = $playerId;
        $state['last_drop'] = $targetSlot;

        if (!isset($state['move_history'])) $state['move_history'] = [];
        $state['move_history'][] = [
            'player_id' => $playerId,
            'column' => $col,
            'slot' => $targetSlot,
            'move_num' => count($state['move_history']) + 1
        ];

        // Check for 4 in a row
        $winSlots = self::checkConnectFourWin($state['board'], $targetSlot, $playerId);
        if ($winSlots) {
            $state['winning_slots'] = $winSlots;
            return [
                'state' => $state,
                'is_completed' => true,
                'winner_id' => $playerId,
                'p1_score' => ($playerId === 1) ? 3 : 0,
                'p2_score' => ($playerId === 2) ? 3 : 0,
                'summary' => "Player $playerId connected 4!"
            ];
        }

        if (!in_array(null, $state['board'], true)) {
            return [
                'state' => $state,
                'is_completed' => true,
                'is_draw' => true,
                'p1_score' => 1,
                'p2_score' => 1,
                'summary' => "Connect Four board full - Draw!"
            ];
        }

        $nextTurn = ($playerId === 1) ? 2 : 1;
        return [
            'state' => $state,
            'next_turn_id' => $nextTurn,
            'is_completed' => false
        ];
    }

    private static function checkConnectFourWin(array $board, int $slot, int $player): ?array {
        $row = intdiv($slot, 7);
        $col = $slot % 7;

        $directions = [
            [0, 1],  // Horizontal
            [1, 0],  // Vertical
            [1, 1],  // Diagonal down-right
            [1, -1]  // Diagonal down-left
        ];

        foreach ($directions as [$dr, $dc]) {
            $line = [$slot];

            // Forward
            for ($step = 1; $step < 4; $step++) {
                $r = $row + ($dr * $step);
                $c = $col + ($dc * $step);
                if ($r < 0 || $r >= 6 || $c < 0 || $c >= 7) break;
                $idx = $r * 7 + $c;
                if ($board[$idx] === $player) $line[] = $idx; else break;
            }

            // Backward
            for ($step = 1; $step < 4; $step++) {
                $r = $row - ($dr * $step);
                $c = $col - ($dc * $step);
                if ($r < 0 || $r >= 6 || $c < 0 || $c >= 7) break;
                $idx = $r * 7 + $c;
                if ($board[$idx] === $player) $line[] = $idx; else break;
            }

            if (count($line) >= 4) {
                return array_slice($line, 0, 4);
            }
        }

        return null;
    }

    // 3. ROCK, PAPER, SCISSORS
    private static function moveRockPaperScissors(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'set_rounds') {
            $maxRounds = in_array((int)($moveData['max_rounds'] ?? 3), [3, 5]) ? (int)$moveData['max_rounds'] : 3;
            $state['max_rounds'] = $maxRounds;
            return [
                'state' => $state,
                'is_completed' => false
            ];
        }

        if ($moveType === 'rematch') {
            $maxRounds = $state['max_rounds'] ?? 3;
            $state['choices'] = [1 => null, 2 => null];
            $state['rounds'] = [];
            $state['score_p1'] = 0;
            $state['score_p2'] = 0;
            $state['current_round'] = 1;
            $state['max_rounds'] = $maxRounds;
            return [
                'state' => $state,
                'is_completed' => false
            ];
        }

        $choice = strtolower($moveData['choice'] ?? '');
        if (!in_array($choice, ['rock', 'paper', 'scissors'])) {
            throw new Exception("Invalid choice");
        }

        $state['choices'][$playerId] = $choice;

        // Both players submitted?
        if (!empty($state['choices'][1]) && !empty($state['choices'][2])) {
            $c1 = $state['choices'][1];
            $c2 = $state['choices'][2];

            $roundWinner = 0;
            if ($c1 !== $c2) {
                if (($c1 === 'rock' && $c2 === 'scissors') ||
                    ($c1 === 'paper' && $c2 === 'rock') ||
                    ($c1 === 'scissors' && $c2 === 'paper')) {
                    $roundWinner = 1;
                    $state['score_p1']++;
                } else {
                    $roundWinner = 2;
                    $state['score_p2']++;
                }
            }

            if (!isset($state['rounds'])) $state['rounds'] = [];
            $state['rounds'][] = [
                'round' => $state['current_round'],
                'p1' => $c1,
                'p2' => $c2,
                'winner' => $roundWinner
            ];

            // Reset choices for next round
            $state['choices'] = [1 => null, 2 => null];
            $state['current_round']++;

            $maxRounds = $state['max_rounds'] ?? 3;
            $winTarget = ($maxRounds === 5) ? 3 : 2;

            $p1 = $state['score_p1'];
            $p2 = $state['score_p2'];
            if ($p1 >= $winTarget || $p2 >= $winTarget || $state['current_round'] > $maxRounds) {
                $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : null);
                return [
                    'state' => $state,
                    'is_completed' => true,
                    'winner_id' => $winnerId,
                    'is_draw' => ($winnerId === null),
                    'p1_score' => ($winnerId === 1) ? 3 : (($winnerId === null) ? 1 : 0),
                    'p2_score' => ($winnerId === 2) ? 3 : (($winnerId === null) ? 1 : 0),
                    'summary' => "Rock Paper Scissors match finished! ($p1 - $p2)"
                ];
            }
        }

        return [
            'state' => $state,
            'is_completed' => false
        ];
    }

    // 4. BATTLESHIP
    private static function moveBattleship(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state = self::generateInitialState('battleship', $playerId);
            return [
                'state' => $state,
                'next_turn_id' => $playerId,
                'is_completed' => false
            ];
        }

        if ($moveType === 'ready_fleet') {
            $fleet = $moveData['fleet'] ?? []; // Array of ships with coordinate lists
            if (empty($fleet)) {
                throw new Exception("Fleet cannot be empty");
            }

            if ($playerId === 1) {
                $state['p1_fleet'] = $fleet;
                $state['p1_ready'] = true;
            } else {
                $state['p2_fleet'] = $fleet;
                $state['p2_ready'] = true;
            }

            if (!empty($state['p1_ready']) && !empty($state['p2_ready'])) {
                $state['phase'] = 'battle';
            }

            return [
                'state' => $state,
                'is_completed' => false
            ];
        }

        if ($moveType === 'fire') {
            if (($state['phase'] ?? '') !== 'battle') {
                throw new Exception("Battle phase has not started yet");
            }

            $targetSlot = (int)($moveData['slot'] ?? -1); // 0-99
            if ($targetSlot < 0 || $targetSlot > 99) {
                throw new Exception("Invalid coordinate");
            }

            $targetPlayerId = ($playerId === 1) ? 2 : 1;
            $targetFleet = ($targetPlayerId === 1) ? $state['p1_fleet'] : $state['p2_fleet'];
            $shotsKey = ($playerId === 1) ? 'p1_shots' : 'p2_shots';

            if (!isset($state[$shotsKey])) $state[$shotsKey] = [];

            // Check if already fired
            if (isset($state[$shotsKey][$targetSlot])) {
                throw new Exception("Coordinate already targeted");
            }

            // Check if hit any ship
            $isHit = false;
            $hitShipIndex = null;
            foreach ($targetFleet as $idx => $ship) {
                if (in_array($targetSlot, $ship['coordinates'])) {
                    $isHit = true;
                    $hitShipIndex = $idx;
                    break;
                }
            }

            $state[$shotsKey][$targetSlot] = $isHit ? 'hit' : 'miss';
            $state['last_shot'] = [
                'player_id' => $playerId,
                'slot' => $targetSlot,
                'result' => $isHit ? 'hit' : 'miss'
            ];

            // Check if ship is sunk
            $sunkKey = ($playerId === 1) ? 'p2_sunk' : 'p1_sunk';
            if (!isset($state[$sunkKey])) $state[$sunkKey] = [];
            $newlySunk = null;

            if ($isHit && $hitShipIndex !== null) {
                $ship = $targetFleet[$hitShipIndex];
                $allSunk = true;
                foreach ($ship['coordinates'] as $c) {
                    if (empty($state[$shotsKey][$c]) || $state[$shotsKey][$c] !== 'hit') {
                        $allSunk = false;
                        break;
                    }
                }
                if ($allSunk && !in_array($ship['name'], $state[$sunkKey])) {
                    $state[$sunkKey][] = $ship['name'];
                    $newlySunk = $ship['name'];
                    $state['last_sunk'] = $newlySunk;
                }
            }

            // Check if all 5 ships sunk
            if (count($state[$sunkKey]) >= 5) {
                return [
                    'state' => $state,
                    'is_completed' => true,
                    'winner_id' => $playerId,
                    'p1_score' => ($playerId === 1) ? 5 : 0,
                    'p2_score' => ($playerId === 2) ? 5 : 0,
                    'summary' => "Player $playerId destroyed partner's fleet!"
                ];
            }

            // Switch turn if miss, keep turn on hit!
            $nextTurn = $isHit ? $playerId : $targetPlayerId;

            return [
                'state' => $state,
                'next_turn_id' => $nextTurn,
                'is_hit' => $isHit,
                'newly_sunk' => $newlySunk,
                'is_completed' => false
            ];
        }

        return ['state' => $state, 'is_completed' => false];
    }

    // 5. DOTS AND BOXES
    private static function moveDotsAndBoxes(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state = self::generateInitialState('dots-and-boxes', $playerId);
            return [
                'state' => $state,
                'next_turn_id' => $playerId,
                'is_completed' => false
            ];
        }

        $lineType = $moveData['line_type'] ?? ''; // 'h' or 'v'
        $index = (int)($moveData['index'] ?? -1);

        if (!in_array($lineType, ['h', 'v']) || $index < 0 || $index > 11) {
            throw new Exception("Invalid line selection");
        }

        if ($lineType === 'h') {
            if ($state['h_lines'][$index] !== null) throw new Exception("Line already taken");
            $state['h_lines'][$index] = $playerId;
        } else {
            if ($state['v_lines'][$index] !== null) throw new Exception("Line already taken");
            $state['v_lines'][$index] = $playerId;
        }

        if (!isset($state['move_history'])) $state['move_history'] = [];
        $state['move_history'][] = [
            'player_id' => $playerId,
            'line_type' => $lineType,
            'index' => $index
        ];

        // Check if any box was completed by this move
        // 3x3 grid has 9 boxes:
        // Box row r (0..2), col c (0..2), index = r * 3 + c
        // Top edge: h_lines[r * 3 + c]
        // Bottom edge: h_lines[(r + 1) * 3 + c]
        // Left edge: v_lines[r * 4 + c]
        // Right edge: v_lines[r * 4 + c + 1]
        $completedBoxes = 0;
        for ($r = 0; $r < 3; $r++) {
            for ($c = 0; $c < 3; $c++) {
                $bIdx = $r * 3 + $c;
                if ($state['boxes'][$bIdx] === null) {
                    $top = $state['h_lines'][$r * 3 + $c];
                    $bottom = $state['h_lines'][($r + 1) * 3 + $c];
                    $left = $state['v_lines'][$r * 4 + $c];
                    $right = $state['v_lines'][$r * 4 + $c + 1];

                    if ($top !== null && $bottom !== null && $left !== null && $right !== null) {
                        $state['boxes'][$bIdx] = $playerId;
                        $completedBoxes++;
                        if ($playerId === 1) $state['score_p1']++; else $state['score_p2']++;
                    }
                }
            }
        }

        // Check if all 9 boxes filled
        if (!in_array(null, $state['boxes'], true)) {
            $p1 = $state['score_p1'];
            $p2 = $state['score_p2'];
            $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : null);
            return [
                'state' => $state,
                'is_completed' => true,
                'winner_id' => $winnerId,
                'is_draw' => ($winnerId === null),
                'p1_score' => $p1 + (($winnerId === 1) ? 3 : 0),
                'p2_score' => $p2 + (($winnerId === 2) ? 3 : 0),
                'summary' => "Dots & Boxes completed ($p1 - $p2)"
            ];
        }

        // Extra turn if claimed a box!
        $nextTurn = ($completedBoxes > 0) ? $playerId : (($playerId === 1) ? 2 : 1);

        return [
            'state' => $state,
            'next_turn_id' => $nextTurn,
            'completed_boxes' => $completedBoxes,
            'is_completed' => false
        ];
    }

    /**
     * Curated Word Bank for Word Scramble
     */
    public static function getWordScrambleBank(): array {
        return [
            ['word' => 'ROMANCE', 'hint' => 'A sweet loving connection'],
            ['word' => 'SUNSET', 'hint' => 'Golden hour evening beauty'],
            ['word' => 'FOREVER', 'hint' => 'No end in time'],
            ['word' => 'SWEETHEART', 'hint' => 'An affectionate pet name'],
            ['word' => 'PASSION', 'hint' => 'Intense love and enthusiasm'],
            ['word' => 'JOURNEY', 'hint' => 'An adventure together'],
            ['word' => 'STARLIGHT', 'hint' => 'Shining in the night sky'],
            ['word' => 'CANDLELIGHT', 'hint' => 'Atmosphere for a cozy dinner'],
            ['word' => 'LAUGHTER', 'hint' => 'The best medicine when smiling'],
            ['word' => 'BUTTERFLIES', 'hint' => 'Flutters in your stomach'],
            ['word' => 'KISSES', 'hint' => 'Soft affectionate lip touches'],
            ['word' => 'HUGS', 'hint' => 'Warm tight embraces'],
            ['word' => 'DEVOTION', 'hint' => 'Deep loyalty and care'],
            ['word' => 'TREASURE', 'hint' => 'Precious beyond compare'],
            ['word' => 'MEMORIES', 'hint' => 'Moments kept in the heart'],
            ['word' => 'SERENADE', 'hint' => 'Singing a sweet love song'],
            ['word' => 'ADVENTURE', 'hint' => 'Exploring the world hand in hand'],
            ['word' => 'BLOSSOM', 'hint' => 'Flowers blooming in spring'],
            ['word' => 'SOULMATE', 'hint' => 'Two hearts destined for each other'],
            ['word' => 'SUNSHINE', 'hint' => 'Warmth that brightens your day'],
            ['word' => 'WHISPER', 'hint' => 'Speaking softly in your ear'],
            ['word' => 'DARLING', 'hint' => 'Beloved and dearest'],
            ['word' => 'PARADISE', 'hint' => 'Heaven on earth with you'],
            ['word' => 'FIREWORKS', 'hint' => 'Sparks lighting up the sky'],
            ['word' => 'CUPCAKE', 'hint' => 'A sweet little baked treat'],
            ['word' => 'MOONLIGHT', 'hint' => 'Romantic glow of the night'],
            ['word' => 'CHERISH', 'hint' => 'Protecting with love and tender care'],
            ['word' => 'PROMISE', 'hint' => 'A word kept forever'],
            ['word' => 'ATTRACTION', 'hint' => 'Irresistible magnetic pull'],
            ['word' => 'HEARTBEAT', 'hint' => 'Rhythm inside your chest']
        ];
    }

    // 6. WORD SCRAMBLE
    private static function moveWordScramble(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state = self::generateInitialState('word-scramble', $playerId);
            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'hint') {
            $state['revealed_hint'] = true;
            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'next_round') {
            $words = self::getWordScrambleBank();
            $picked = $words[array_rand($words)];
            $shuffled = str_shuffle($picked['word']);
            while ($shuffled === $picked['word'] && strlen($picked['word']) > 1) {
                $shuffled = str_shuffle($picked['word']);
            }
            $state['word'] = $picked['word'];
            $state['scrambled'] = $shuffled;
            $state['hint'] = $picked['hint'];
            $state['revealed_hint'] = false;
            $state['solved_by'] = null;
            $state['round_winner'] = null;
            $state['round'] = ($state['round'] ?? 1) + 1;
            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'guess') {
            $guess = strtoupper(trim($moveData['guess'] ?? ''));
            $correct = strtoupper($state['word'] ?? '');

            if ($guess === $correct && !empty($correct)) {
                $points = 2;
                if (empty($state['revealed_hint'])) $points += 1; // Speed bonus
                if ($playerId === 1) $state['score_p1'] += $points; else $state['score_p2'] += $points;

                $state['solved_by'] = $playerId;
                $state['round_winner'] = $playerId;

                if (!isset($state['round_history'])) $state['round_history'] = [];
                $state['round_history'][] = [
                    'round' => $state['round'] ?? 1,
                    'word' => $state['word'],
                    'winner' => $playerId,
                    'points' => $points
                ];

                // Check if final round
                if ($state['round'] >= ($state['max_rounds'] ?? 3)) {
                    $p1 = $state['score_p1'];
                    $p2 = $state['score_p2'];
                    $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : null);
                    return [
                        'state' => $state,
                        'is_completed' => true,
                        'is_correct' => true,
                        'winner_id' => $winnerId,
                        'is_draw' => ($winnerId === null),
                        'p1_score' => $p1,
                        'p2_score' => $p2,
                        'summary' => "Word Scramble ended! ($p1 - $p2 pts)"
                    ];
                }

                return [
                    'state' => $state,
                    'is_correct' => true,
                    'is_round_solved' => true,
                    'solved_by' => $playerId,
                    'is_completed' => false
                ];
            } else {
                return [
                    'state' => $state,
                    'is_correct' => false,
                    'message' => 'Not quite! Try again!',
                    'is_completed' => false
                ];
            }
        }

        return ['state' => $state, 'is_completed' => false];
    }

    // 7. COUPLE QUIZ
    private static function moveCoupleQuiz(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state = self::generateInitialState('couple-quiz', $playerId);
            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'answer') {
            $ans = trim($moveData['answer'] ?? '');
            $currIdx = (int)($state['current_idx'] ?? 0);
            $state['answers'][$playerId][$currIdx] = $ans;

            // Check if both answered this question
            $ansP1 = $state['answers'][1][$currIdx] ?? null;
            $ansP2 = $state['answers'][2][$currIdx] ?? null;
            $isMatch = false;

            if ($ansP1 !== null && $ansP2 !== null) {
                $state['revealed'] = true;
                $isMatch = (strtolower(trim($ansP1)) === strtolower(trim($ansP2)));
                if ($isMatch) {
                    $state['matches']++;
                    $state['score_p1'] += 2;
                    $state['score_p2'] += 2;
                }
            }

            return [
                'state' => $state,
                'is_revealed' => !empty($state['revealed']),
                'is_match' => $isMatch,
                'is_completed' => false
            ];
        }

        if ($moveType === 'next_question') {
            $state['current_idx']++;
            $state['revealed'] = false;

            $totalQuestions = count($state['questions']);
            if ($state['current_idx'] >= $totalQuestions) {
                $matches = $state['matches'] ?? 0;
                $compatPercent = ($totalQuestions > 0) ? (int)round(($matches / $totalQuestions) * 100) : 100;
                $p1 = $state['score_p1'] ?? ($matches * 2);
                $p2 = $state['score_p2'] ?? ($matches * 2);
                $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : 1);

                return [
                    'state' => $state,
                    'is_completed' => true,
                    'winner_id' => $winnerId,
                    'is_draw' => true,
                    'compatibility' => $compatPercent,
                    'p1_score' => $p1 + 3,
                    'p2_score' => $p2 + 3,
                    'summary' => "Couple Quiz completed! $compatPercent% Soulmate compatibility ($matches/$totalQuestions matched)"
                ];
            }

            return ['state' => $state, 'is_completed' => false];
        }

        return ['state' => $state, 'is_completed' => false];
    }

    // 8. MEMORY MATCH
    private static function moveMemoryMatch(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state = self::generateInitialState('memory-match', $playerId);
            return [
                'state' => $state,
                'next_turn_id' => $playerId,
                'is_completed' => false
            ];
        }

        if ($moveType === 'reset_flipped') {
            $state['flipped_indices'] = [];
            return [
                'state' => $state,
                'next_turn_id' => $session['current_turn_id'],
                'is_completed' => false
            ];
        }

        if ($moveType === 'flip') {
            $slot = (int)($moveData['slot'] ?? -1);
            if ($slot < 0 || $slot > 15) throw new Exception("Invalid card index");

            if (in_array($slot, $state['matched_pairs'] ?? []) || in_array($slot, $state['flipped_indices'] ?? [])) {
                throw new Exception("Card already face up");
            }

            if (!isset($state['flipped_indices'])) $state['flipped_indices'] = [];
            $state['flipped_indices'][] = $slot;

            if (count($state['flipped_indices']) === 2) {
                $idx1 = $state['flipped_indices'][0];
                $idx2 = $state['flipped_indices'][1];

                if ($state['deck'][$idx1] === $state['deck'][$idx2]) {
                    // Match!
                    $state['matched_pairs'][] = $idx1;
                    $state['matched_pairs'][] = $idx2;
                    $state['pairs_left']--;
                    if ($playerId === 1) $state['score_p1']++; else $state['score_p2']++;
                    $state['flipped_indices'] = [];

                    // Check if all 8 pairs matched
                    if ($state['pairs_left'] <= 0) {
                        $p1 = $state['score_p1'];
                        $p2 = $state['score_p2'];
                        $winnerId = ($p1 > $p2) ? 1 : (($p2 > $p1) ? 2 : null);
                        return [
                            'state' => $state,
                            'is_completed' => true,
                            'is_match' => true,
                            'winner_id' => $winnerId,
                            'is_draw' => ($winnerId === null),
                            'p1_score' => $p1 + (($winnerId === 1) ? 3 : 0),
                            'p2_score' => $p2 + (($winnerId === 2) ? 3 : 0),
                            'summary' => "Memory Match completed ($p1 - $p2 pairs)"
                        ];
                    }

                    // Keep turn on match!
                    return [
                        'state' => $state,
                        'is_match' => true,
                        'next_turn_id' => $playerId,
                        'is_completed' => false
                    ];
                } else {
                    // Not a match - switch turn after cards shown
                    $nextTurn = ($playerId === 1) ? 2 : 1;
                    return [
                        'state' => $state,
                        'is_match' => false,
                        'next_turn_id' => $nextTurn,
                        'is_completed' => false
                    ];
                }
            }

            return [
                'state' => $state,
                'is_completed' => false
            ];
        }

        return ['state' => $state, 'is_completed' => false];
    }

    // 9. DRAW AND GUESS
    private static function moveDrawAndGuess(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $words = ['Heart', 'Pizza', 'Airplane', 'Cat', 'Guitar', 'Bicycle', 'Crown', 'Diamond', 'Cupcake', 'Rainbow', 'Coffee', 'Castle', 'Rose', 'Sunset', 'Butterfly', 'Ring'];
            $word = $words[array_rand($words)];
            $newArtist = ($state['artist_id'] === 1) ? 2 : 1;
            $newGuesser = ($newArtist === 1) ? 2 : 1;
            $state['artist_id'] = $newArtist;
            $state['guesser_id'] = $newGuesser;
            $state['secret_word'] = $word;
            $state['strokes'] = [];
            $state['guesses'] = [];
            $state['is_solved'] = false;
            $state['round'] = ($state['round'] ?? 1) + 1;
            return [
                'state' => $state,
                'next_turn_id' => $newArtist,
                'is_completed' => false
            ];
        }

        if ($moveType === 'stroke') {
            $stroke = $moveData['stroke'] ?? null;
            if ($stroke) {
                if (!isset($state['strokes'])) $state['strokes'] = [];
                $state['strokes'][] = $stroke;
            }
            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'clear') {
            $state['strokes'] = [];
            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'guess') {
            $guessText = trim($moveData['guess'] ?? '');
            $secret = trim($state['secret_word'] ?? '');
            $isCorrect = (strtolower($guessText) === strtolower($secret));

            if (!isset($state['guesses'])) $state['guesses'] = [];
            $state['guesses'][] = [
                'player_id' => $playerId,
                'guess' => $guessText,
                'is_correct' => $isCorrect,
                'time' => date('H:i:s')
            ];

            if ($isCorrect) {
                $state['is_solved'] = true;
                $guesserId = $state['guesser_id'] ?? $playerId;

                return [
                    'state' => $state,
                    'is_completed' => true,
                    'is_correct' => true,
                    'winner_id' => $guesserId,
                    'p1_score' => 3,
                    'p2_score' => 3,
                    'summary' => "Secret word '$secret' correctly guessed by Player $guesserId!"
                ];
            }

            return [
                'state' => $state,
                'is_correct' => false,
                'is_completed' => false
            ];
        }

        return ['state' => $state, 'is_completed' => false];
    }

    // 10. TRUTH OR DARE
    private static function moveTruthOrDare(array $session, array $state, int $playerId, string $moveType, array $moveData): array {
        if ($moveType === 'rematch') {
            $state['current_challenge'] = null;
            $state['type'] = null;
            $state['category'] = null;
            $state['status'] = 'choosing';
            $state['history'] = [];
            $state['completed_count'] = 0;
            return [
                'state' => $state,
                'next_turn_id' => $playerId,
                'is_completed' => false
            ];
        }

        if ($moveType === 'pick') {
            $type = strtolower($moveData['type'] ?? 'truth');
            $category = strtolower($moveData['category'] ?? 'romantic');

            $challenge = Database::fetch("
                SELECT * FROM game_challenges 
                WHERE type = ? AND category = ? 
                ORDER BY is_custom DESC, RANDOM() LIMIT 1
            ", [$type, $category]);

            if (!$challenge) {
                $challenge = Database::fetch("
                    SELECT * FROM game_challenges 
                    WHERE type = ? 
                    ORDER BY is_custom DESC, RANDOM() LIMIT 1
                ", [$type]);
            }

            $state['type'] = $type;
            $state['category'] = $category;
            $state['current_challenge'] = $challenge;
            $state['status'] = 'pending';
            $state['target_player_id'] = $playerId;

            return ['state' => $state, 'is_completed' => false];
        }

        if ($moveType === 'complete') {
            if (!isset($state['history'])) $state['history'] = [];
            $state['history'][] = [
                'challenge' => $state['current_challenge'],
                'player_id' => $playerId,
                'status' => 'completed'
            ];
            $state['completed_count'] = ($state['completed_count'] ?? 0) + 1;
            $state['status'] = 'choosing';
            $state['current_challenge'] = null;

            $nextPlayer = ($playerId === 1) ? 2 : 1;

            if ($state['completed_count'] >= 5) {
                return [
                    'state' => $state,
                    'is_completed' => true,
                    'is_draw' => true,
                    'p1_score' => 3,
                    'p2_score' => 3,
                    'summary' => "5 spicy, hilarious & loving challenges completed together! 🔥"
                ];
            }

            return [
                'state' => $state,
                'next_turn_id' => $nextPlayer,
                'is_completed' => false
            ];
        }

        if ($moveType === 'skip') {
            if (!isset($state['history'])) $state['history'] = [];
            $state['history'][] = [
                'challenge' => $state['current_challenge'],
                'player_id' => $playerId,
                'status' => 'skipped'
            ];
            $state['completed_count'] = ($state['completed_count'] ?? 0) + 1;
            $state['status'] = 'choosing';
            $state['current_challenge'] = null;

            $nextPlayer = ($playerId === 1) ? 2 : 1;

            if ($state['completed_count'] >= 5) {
                return [
                    'state' => $state,
                    'is_completed' => true,
                    'is_draw' => true,
                    'p1_score' => 2,
                    'p2_score' => 2,
                    'summary' => "5 challenges played with playful forfeits! 🙈"
                ];
            }

            return [
                'state' => $state,
                'next_turn_id' => $nextPlayer,
                'is_completed' => false
            ];
        }

        return ['state' => $state, 'is_completed' => false];
    }
}

