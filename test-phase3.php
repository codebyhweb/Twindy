<?php
/**
 * DUO PLAY - Phase 3 Automated Test Suite
 * Tests all 5 games: Tic-Tac-Toe, Connect Four, Rock Paper Scissors, Battleship, Dots & Boxes.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/game-engine.php';

function testHeader(string $title) {
    echo "\n=== [TEST] $title ===\n";
}

function assertTest(bool $condition, string $message) {
    if (!$condition) {
        throw new AssertionError("FAIL: $message");
    }
    echo "  [PASS] $message\n";
}

// Reset clean database state for Phase 3 testing
Database::query("DELETE FROM game_moves");
Database::query("DELETE FROM game_states");
Database::query("DELETE FROM game_players");
Database::query("DELETE FROM match_history");
Database::query("DELETE FROM game_sessions");
Database::query("UPDATE users SET total_wins = 0, total_losses = 0, total_draws = 0, total_points = 0");

echo "Database cleaned and stats reset to 0.\n";

// ==========================================
// TEST 1: Tic-Tac-Toe Gameplay & Scoring
// ==========================================
testHeader("1. Tic-Tac-Toe Gameplay & Single/Best-of-3 Mechanics");

$s1 = GameEngine::createSession('tic-tac-toe', 1);
assertTest($s1['status'] === 'waiting', "Session created as waiting");
$s1 = GameEngine::joinSession($s1['uuid'], 2);
assertTest($s1['status'] === 'active', "Session joined and active");

// Play in single mode
GameEngine::submitMove($s1['uuid'], 1, 'set_mode', ['mode' => 'single']);

// P1 marks 0, P2 marks 3, P1 marks 1, P2 marks 4, P1 marks 2 (Row 0 win)
GameEngine::submitMove($s1['uuid'], 1, 'mark', ['index' => 0]);
GameEngine::submitMove($s1['uuid'], 2, 'mark', ['index' => 3]);
GameEngine::submitMove($s1['uuid'], 1, 'mark', ['index' => 1]);
GameEngine::submitMove($s1['uuid'], 2, 'mark', ['index' => 4]);
$res1 = GameEngine::submitMove($s1['uuid'], 1, 'mark', ['index' => 2]);

assertTest(!empty($res1['result']['is_completed']), "Tic-Tac-Toe match marked completed");
assertTest($res1['result']['winner_id'] === 1, "Player 1 is the winner");
assertTest($res1['result']['p1_score'] === 3, "Player 1 scored 3 points");

// Check user points
$u1 = Database::fetch("SELECT * FROM users WHERE id = 1");
assertTest((int)$u1['total_wins'] === 1, "Player 1 total_wins incremented to 1");
assertTest((int)$u1['total_points'] === 3, "Player 1 total_points incremented to 3");

$match = Database::fetch("SELECT * FROM match_history WHERE session_uuid = ?", [$s1['uuid']]);
assertTest($match !== null && (int)$match['winner_id'] === 1, "Match history recorded correctly");


// ==========================================
// TEST 2: Connect Four Gravity & Win Check
// ==========================================
testHeader("2. Connect Four Gravity, Move History & Win Check");

$s2 = GameEngine::createSession('connect-four', 2);
$s2 = GameEngine::joinSession($s2['uuid'], 1);

// P2 drops Col 0 (slot 35)
// P1 drops Col 1 (slot 36)
// P2 drops Col 0 (slot 28)
// P1 drops Col 1 (slot 29)
// P2 drops Col 0 (slot 21)
// P1 drops Col 1 (slot 22)
// P2 drops Col 0 (slot 14) -> 4 in a column!
GameEngine::submitMove($s2['uuid'], 2, 'drop', ['column' => 0]);
GameEngine::submitMove($s2['uuid'], 1, 'drop', ['column' => 1]);
GameEngine::submitMove($s2['uuid'], 2, 'drop', ['column' => 0]);
GameEngine::submitMove($s2['uuid'], 1, 'drop', ['column' => 1]);
GameEngine::submitMove($s2['uuid'], 2, 'drop', ['column' => 0]);
GameEngine::submitMove($s2['uuid'], 1, 'drop', ['column' => 1]);
$res2 = GameEngine::submitMove($s2['uuid'], 2, 'drop', ['column' => 0]);

assertTest(!empty($res2['result']['is_completed']), "Connect Four completed on 4 in a row");
assertTest($res2['result']['winner_id'] === 2, "Player 2 is the winner");
assertTest(count($res2['state']['move_history']) === 7, "Move history tracked 7 drops");

$u2 = Database::fetch("SELECT * FROM users WHERE id = 2");
assertTest((int)$u2['total_wins'] === 1, "Player 2 total_wins is 1");
assertTest((int)$u2['total_points'] === 3, "Player 2 total_points is 3");


// ==========================================
// TEST 3: Rock Paper Scissors & Fog of War
// ==========================================
testHeader("3. Rock Paper Scissors Simultaneous Reveal & State Masking");

$s3 = GameEngine::createSession('rock-paper-scissors', 1);
$s3 = GameEngine::joinSession($s3['uuid'], 2);

// Round 1: P1 submits 'rock'
$res3_1 = GameEngine::submitMove($s3['uuid'], 1, 'choose', ['choice' => 'rock']);
assertTest(empty($res3_1['result']['is_completed']), "Game not completed after 1 player picks");

// Verify fog of war: sanitize for P2 must hide P1's choice!
$sanitizedForP2 = GameEngine::sanitizeState('rock-paper-scissors', $res3_1['state'], 2);
assertTest($sanitizedForP2['choices'][1] === null, "Player 2 cannot see Player 1's secret weapon choice");
assertTest(!empty($sanitizedForP2['choices_submitted'][1]), "Player 2 sees that Player 1 submitted");

// Public broadcast state must also hide choices
$sanitizedForPublic = GameEngine::sanitizeState('rock-paper-scissors', $res3_1['state'], null);
assertTest($sanitizedForPublic['choices'][1] === null, "Public channel hides Player 1's choice");

// P2 submits 'scissors' -> P1 wins round 1!
$res3_2 = GameEngine::submitMove($s3['uuid'], 2, 'choose', ['choice' => 'scissors']);
assertTest(count($res3_2['state']['rounds']) === 1, "Round 1 resolved");
assertTest($res3_2['state']['rounds'][0]['winner'] === 1, "Player 1 won Round 1 (Rock beats Scissors)");
assertTest($res3_2['state']['score_p1'] === 1, "Player 1 has 1 round point");

// Round 2: P1 submits 'paper', P2 submits 'rock' -> P1 wins round 2!
GameEngine::submitMove($s3['uuid'], 1, 'choose', ['choice' => 'paper']);
$res3_final = GameEngine::submitMove($s3['uuid'], 2, 'choose', ['choice' => 'rock']);

assertTest(!empty($res3_final['result']['is_completed']), "RPS match finished after P1 reaches 2 wins");
assertTest($res3_final['result']['winner_id'] === 1, "Player 1 is match winner");
assertTest($res3_final['result']['p1_score'] === 3, "Winner receives 3 points");


// ==========================================
// TEST 4: Battleship Fleet Fog-of-War & Sunk
// ==========================================
testHeader("4. Battleship Fleet Placement, Radar Strikes, Turn Bonus & Win");

$s4 = GameEngine::createSession('battleship', 1);
$s4 = GameEngine::joinSession($s4['uuid'], 2);

// Player 1 fleet (5 ships)
$fleetP1 = [
    ['name' => 'Carrier', 'coordinates' => [0, 1, 2, 3, 4]],
    ['name' => 'Battleship', 'coordinates' => [10, 11, 12, 13]],
    ['name' => 'Cruiser', 'coordinates' => [20, 21, 22]],
    ['name' => 'Submarine', 'coordinates' => [30, 31, 32]],
    ['name' => 'Destroyer', 'coordinates' => [40, 41]]
];

// Player 2 fleet (5 ships)
$fleetP2 = [
    ['name' => 'Carrier', 'coordinates' => [50, 51, 52, 53, 54]],
    ['name' => 'Battleship', 'coordinates' => [60, 61, 62, 63]],
    ['name' => 'Cruiser', 'coordinates' => [70, 71, 72]],
    ['name' => 'Submarine', 'coordinates' => [80, 81, 82]],
    ['name' => 'Destroyer', 'coordinates' => [90, 91]]
];

GameEngine::submitMove($s4['uuid'], 1, 'ready_fleet', ['fleet' => $fleetP1]);
$res4_ready = GameEngine::submitMove($s4['uuid'], 2, 'ready_fleet', ['fleet' => $fleetP2]);

assertTest($res4_ready['state']['phase'] === 'battle', "Phase transitioned to 'battle' after both ready");

// Fog of war check: P1 must NOT see P2's fleet, P2 must NOT see P1's fleet
$p1View = GameEngine::sanitizeState('battleship', $res4_ready['state'], 1);
$p2View = GameEngine::sanitizeState('battleship', $res4_ready['state'], 2);
assertTest(!isset($p1View['p2_fleet']), "Player 1 cannot see Player 2 fleet in sanitized state");
assertTest(!isset($p2View['p1_fleet']), "Player 2 cannot see Player 1 fleet in sanitized state");

// P1 fires at 99 (Miss) -> turn switches to P2
$res4_miss = GameEngine::submitMove($s4['uuid'], 1, 'fire', ['slot' => 99]);
assertTest($res4_miss['state']['p1_shots'][99] === 'miss', "Shot registered as miss");
assertTest($res4_miss['result']['next_turn_id'] === 2, "Turn switches to Player 2 on miss");

// P2 fires at 99 (Miss) -> turn switches to P1
GameEngine::submitMove($s4['uuid'], 2, 'fire', ['slot' => 99]);

// P1 fires at 90 (Hit on Destroyer!) -> verify keep turn on hit!
$res4_hit = GameEngine::submitMove($s4['uuid'], 1, 'fire', ['slot' => 90]);
assertTest($res4_hit['state']['p1_shots'][90] === 'hit', "Shot registered as hit");
assertTest($res4_hit['result']['next_turn_id'] === 1, "Player 1 retains turn on hit (Bonus turn rule)");

// P1 sinks all 5 of P2's ships
$allP2Coords = [
    50, 51, 52, 53, 54, // Carrier
    60, 61, 62, 63,     // Battleship
    70, 71, 72,         // Cruiser
    80, 81, 82,         // Submarine
    91                  // Finish Destroyer (90 was hit above)
];

$res4_final = null;
foreach ($allP2Coords as $coord) {
    $res4_final = GameEngine::submitMove($s4['uuid'], 1, 'fire', ['slot' => $coord]);
}

assertTest(!empty($res4_final['result']['is_completed']), "Battleship completed after all 5 ships sunk");
assertTest($res4_final['result']['winner_id'] === 1, "Player 1 won Battleship");
assertTest($res4_final['result']['p1_score'] === 5, "Battleship winner awarded 5 points");


// ==========================================
// TEST 5: Dots and Boxes Bonus Turn & Scoring
// ==========================================
testHeader("5. Dots and Boxes Lines, Box Claiming, Bonus Turns & Final Scoring");

$s5 = GameEngine::createSession('dots-and-boxes', 1);
$s5 = GameEngine::joinSession($s5['uuid'], 2);

// Form Box 0:
// Top: h_lines[0]
// Bottom: h_lines[3]
// Left: v_lines[0]
// Right: v_lines[1]

// P1 draws h[0]
GameEngine::submitMove($s5['uuid'], 1, 'line', ['line_type' => 'h', 'index' => 0]);
// P2 draws v[0]
GameEngine::submitMove($s5['uuid'], 2, 'line', ['line_type' => 'v', 'index' => 0]);
// P1 draws v[1]
GameEngine::submitMove($s5['uuid'], 1, 'line', ['line_type' => 'v', 'index' => 1]);

// P2 draws h[3] -> COMPLETES BOX 0!
$res5_box = GameEngine::submitMove($s5['uuid'], 2, 'line', ['line_type' => 'h', 'index' => 3]);
assertTest($res5_box['state']['boxes'][0] === 2, "Box 0 claimed by Player 2");
assertTest($res5_box['result']['completed_boxes'] === 1, "1 completed box detected");
assertTest($res5_box['result']['next_turn_id'] === 2, "Player 2 gets another turn for completing a box!");

// Fill the rest of the 8 boxes to finish game
// Complete remaining lines:
// All h_lines: 1, 2, 4, 5, 6, 7, 8, 9, 10, 11
// All v_lines: 2, 3, 4, 5, 6, 7, 8, 9, 10, 11
$remainingH = [1, 2, 4, 5, 6, 7, 8, 9, 10, 11];
$remainingV = [2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

$turn = $res5_box['result']['next_turn_id'];
$res5_final = null;

while (!empty($remainingH) || !empty($remainingV)) {
    if (!empty($remainingH)) {
        $idx = array_shift($remainingH);
        $res5_final = GameEngine::submitMove($s5['uuid'], $turn, 'line', ['line_type' => 'h', 'index' => $idx]);
        $turn = $res5_final['result']['next_turn_id'] ?? (($turn === 1) ? 2 : 1);
    } elseif (!empty($remainingV)) {
        $idx = array_shift($remainingV);
        $res5_final = GameEngine::submitMove($s5['uuid'], $turn, 'line', ['line_type' => 'v', 'index' => $idx]);
        $turn = $res5_final['result']['next_turn_id'] ?? (($turn === 1) ? 2 : 1);
    }
}

assertTest(!empty($res5_final['result']['is_completed']), "Dots & Boxes completed once all 9 boxes claimed");
assertTest(isset($res5_final['result']['winner_id']), "Winner determined for Dots & Boxes");

echo "\n============================================\n";
echo "🎉 ALL PHASE 3 TESTS PASSED PERFECTLY!\n";
echo "============================================\n";

