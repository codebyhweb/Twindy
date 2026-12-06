<?php
/**
 * DUO PLAY - Phase 4 Automated Test Suite
 * Tests all 5 games: Word Scramble, Couple Quiz, Memory Match, Draw & Guess, Truth or Dare,
 * plus custom couple question and challenge creators.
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

// Reset clean database state for Phase 4 testing
Database::query("DELETE FROM game_moves");
Database::query("DELETE FROM game_states");
Database::query("DELETE FROM game_players");
Database::query("DELETE FROM match_history");
Database::query("DELETE FROM game_sessions");
Database::query("UPDATE users SET total_wins = 0, total_losses = 0, total_draws = 0, total_points = 0");

echo "Database cleaned and user stats reset to 0.\n";

// ==========================================
// TEST 0: Custom Question & Challenge Creation
// ==========================================
testHeader("0. Couple Custom Question & Challenge Deck Creators");

// Create custom couple question
$qUuid = 'cq-test-' . bin2hex(random_bytes(4));
Database::query("
    INSERT INTO couple_questions (uuid, category, question, options_json, created_by, is_custom, created_at)
    VALUES (?, ?, ?, ?, ?, 1, datetime('now'))
", [
    $qUuid,
    'Relationship Memories',
    'Where did we share our very first kiss?',
    json_encode(['Under the stars', 'By the beach', 'In the cozy cafe', 'In the rain']),
    1
]);

$customQ = Database::fetch("SELECT * FROM couple_questions WHERE uuid = ?", [$qUuid]);
assertTest($customQ !== null, "Custom couple question created successfully");
assertTest((int)$customQ['is_custom'] === 1, "Question marked as custom (is_custom = 1)");
assertTest((int)$customQ['created_by'] === 1, "Question author saved as Player 1");

// Create custom truth or dare challenge
$cUuid = 'tod-test-' . bin2hex(random_bytes(4));
Database::query("
    INSERT INTO game_challenges (uuid, type, category, challenge, punishment, created_by, is_custom, created_at)
    VALUES (?, ?, ?, ?, ?, ?, 1, datetime('now'))
", [
    $cUuid,
    'dare',
    'spicy',
    'Whisper your sweetest secret fantasy into my ear!',
    'Give a loving 5-minute shoulder massage',
    2
]);

$customC = Database::fetch("SELECT * FROM game_challenges WHERE uuid = ?", [$cUuid]);
assertTest($customC !== null, "Custom challenge created successfully");
assertTest($customC['type'] === 'dare' && $customC['category'] === 'spicy', "Challenge type and spicy category preserved");
assertTest((int)$customC['is_custom'] === 1, "Challenge marked as custom");


// ==========================================
// TEST 1: Word Scramble (Game 6)
// ==========================================
testHeader("1. Word Scramble Gameplay, Hint Penalty, Speed Bonus & Rounds");

$s1 = GameEngine::createSession('word-scramble', 1);
$s1 = GameEngine::joinSession($s1['uuid'], 2);
assertTest($s1['status'] === 'active', "Word Scramble session active");

// Get initial state
$state1 = $s1['state'];
assertTest(!empty($state1['word']), "Initial secret word generated: " . $state1['word']);
assertTest(!empty($state1['scrambled']), "Scrambled word generated: " . $state1['scrambled']);
assertTest($state1['round'] === 1, "Initial round is 1");

// Test wrong guess
$wrongRes = GameEngine::submitMove($s1['uuid'], 1, 'guess', ['guess' => 'WRONGGUESS']);
assertTest(empty($wrongRes['result']['is_correct']), "Wrong guess correctly rejected");

// Test hint penalty flag
$hintRes = GameEngine::submitMove($s1['uuid'], 2, 'hint', []);
assertTest(!empty($hintRes['state']['revealed_hint']), "Hint revealed for round 1");

// Player 1 solves Round 1
$word1 = $state1['word'];
$solve1 = GameEngine::submitMove($s1['uuid'], 1, 'guess', ['guess' => $word1]);
assertTest(!empty($solve1['result']['is_correct']), "Player 1 solved round 1 with correct word");
assertTest($solve1['state']['round_winner'] === 1, "Player 1 recorded as round 1 winner");
assertTest($solve1['state']['score_p1'] > 0, "Player 1 earned points for solving word");

// Advance to Round 2
$round2 = GameEngine::submitMove($s1['uuid'], 1, 'next_round', []);
assertTest($round2['state']['round'] === 2, "Game advanced to round 2");
$word2 = $round2['state']['word'];

// Player 2 solves Round 2 without hint (speed bonus)
$solve2 = GameEngine::submitMove($s1['uuid'], 2, 'guess', ['guess' => $word2]);
assertTest($solve2['state']['round_winner'] === 2, "Player 2 won round 2");
assertTest($solve2['state']['score_p2'] === 3, "Player 2 got 3 points (2 base + 1 speed bonus without hint)");

// Advance to Round 3 (Final Round)
$round3 = GameEngine::submitMove($s1['uuid'], 1, 'next_round', []);
assertTest($round3['state']['round'] === 3, "Game advanced to round 3");
$word3 = $round3['state']['word'];

// Player 1 solves Round 3 (Final) -> completes match!
$solve3 = GameEngine::submitMove($s1['uuid'], 1, 'guess', ['guess' => $word3]);
assertTest(!empty($solve3['result']['is_completed']), "Word Scramble match completed after round 3");
assertTest($solve3['result']['winner_id'] === 1, "Player 1 won the match");

$u1 = Database::fetch("SELECT * FROM users WHERE id = 1");
assertTest((int)$u1['total_wins'] === 1, "Player 1 recorded win in user stats");


// ==========================================
// TEST 2: Couple Quiz (Game 7)
// ==========================================
testHeader("2. Couple Quiz Fog-of-War, Answer Comparison & Soulmate Scoring");

$s2 = GameEngine::createSession('couple-quiz', 1);
$s2 = GameEngine::joinSession($s2['uuid'], 2);
assertTest($s2['status'] === 'active', "Couple Quiz session active");

$state2 = $s2['state'];
assertTest(count($state2['questions']) === 5, "Couple Quiz loaded 5 questions");

// Question 0: Player 1 submits secretly
$q0_opt = $state2['questions'][0]['options'][0] ?? 'Under the stars';
$ans1 = GameEngine::submitMove($s2['uuid'], 1, 'answer', ['answer' => $q0_opt]);
assertTest(empty($ans1['result']['is_revealed']), "Answers not revealed after only 1 response");

// Verify Fog of War: sanitize state for Player 2 must NOT expose Player 1's secret answer!
$sanitizedForP2 = GameEngine::sanitizeState('couple-quiz', $ans1['state'], 2);
assertTest(!isset($sanitizedForP2['answers'][1][0]), "Player 2 cannot peek at Player 1's submitted answer");
assertTest(!empty($sanitizedForP2['answers_submitted'][1]), "Player 2 can see that Player 1 has submitted");

// Player 2 submits matching answer!
$ans2 = GameEngine::submitMove($s2['uuid'], 2, 'answer', ['answer' => $q0_opt]);
assertTest(!empty($ans2['result']['is_revealed']), "Answers revealed now that both responded");
assertTest(!empty($ans2['result']['is_match']), "Matching answer detected (+2 pts each)");
assertTest($ans2['state']['matches'] === 1, "Matches count is 1");

// Progress through remaining 4 questions with matching answers
for ($i = 1; $i < 5; $i++) {
    // Next question
    GameEngine::submitMove($s2['uuid'], 1, 'next_question', []);
    
    // Both choose option 0
    $curQ = $ans2['state']['questions'][$i];
    $choice = $curQ['options'][0] ?? 'Choice A';
    
    GameEngine::submitMove($s2['uuid'], 1, 'answer', ['answer' => $choice]);
    $resQ = GameEngine::submitMove($s2['uuid'], 2, 'answer', ['answer' => $choice]);
    assertTest(!empty($resQ['result']['is_match']), "Question $i was a perfect match");
}

// Next question after Q4 triggers completion
$finalQuiz = GameEngine::submitMove($s2['uuid'], 1, 'next_question', []);
assertTest(!empty($finalQuiz['result']['is_completed']), "Couple Quiz completed after all 5 questions");
assertTest($finalQuiz['result']['compatibility'] === 100, "100% Soulmate compatibility calculated");
assertTest($finalQuiz['result']['p1_score'] >= 10, "Both players awarded cooperative soulmate points");


// ==========================================
// TEST 3: Memory Match (Game 8)
// ==========================================
testHeader("3. Memory Match Card Grid, Turn Transitions, Extra Turns & Finish");

$s3 = GameEngine::createSession('memory-match', 1);
$s3 = GameEngine::joinSession($s3['uuid'], 2);
assertTest($s3['status'] === 'active', "Memory Match session active");

$deck = $s3['state']['deck'];
assertTest(count($deck) === 16, "Deck contains 16 cards (8 pairs)");

// Find indices for two different icons (mismatch)
$iconA = $deck[0];
$idxA = 0;
$idxDiff = 1;
while ($deck[$idxDiff] === $iconA) {
    $idxDiff++;
}

// Player 1 flips card A
$f1 = GameEngine::submitMove($s3['uuid'], 1, 'flip', ['slot' => $idxA]);
assertTest(count($f1['state']['flipped_indices']) === 1, "First card flipped");

// Player 1 flips different card -> Mismatch! Turn passes to Player 2
$f2 = GameEngine::submitMove($s3['uuid'], 1, 'flip', ['slot' => $idxDiff]);
assertTest(empty($f2['result']['is_match']), "Mismatch correctly identified");
assertTest($f2['result']['next_turn_id'] === 2, "Turn passed to Player 2 after mismatch");

// Reset flipped cards
GameEngine::submitMove($s3['uuid'], 2, 'reset_flipped', []);

// Now let's test a Match: find two slots with identical icons
$pairs = [];
for ($i = 0; $i < 16; $i++) {
    for ($j = $i + 1; $j < 16; $j++) {
        if ($deck[$i] === $deck[$j] && !isset($pairs[$deck[$i]])) {
            $pairs[$deck[$i]] = [$i, $j];
        }
    }
}
assertTest(count($pairs) === 8, "All 8 unique pairs indexed");

// Player 2 matches pair 1 -> Extra turn awarded!
$firstPair = array_values($pairs)[0];
GameEngine::submitMove($s3['uuid'], 2, 'flip', ['slot' => $firstPair[0]]);
$mRes = GameEngine::submitMove($s3['uuid'], 2, 'flip', ['slot' => $firstPair[1]]);

assertTest(!empty($mRes['result']['is_match']), "Pair matched successfully");
assertTest($mRes['result']['next_turn_id'] === 2, "Player 2 keeps turn after successful match!");
assertTest($mRes['state']['score_p2'] === 1, "Player 2 score is 1 pair");

// Let Player 2 match remaining 7 pairs to finish the board
$pairList = array_values($pairs);
for ($p = 1; $p < 8; $p++) {
    $pr = $pairList[$p];
    GameEngine::submitMove($s3['uuid'], 2, 'flip', ['slot' => $pr[0]]);
    $mRes = GameEngine::submitMove($s3['uuid'], 2, 'flip', ['slot' => $pr[1]]);
}

assertTest(!empty($mRes['result']['is_completed']), "Memory Match finished after all 8 pairs matched");
assertTest($mRes['result']['winner_id'] === 2, "Player 2 won Memory Match");
assertTest($mRes['state']['pairs_left'] === 0, "0 pairs left on board");


// ==========================================
// TEST 4: Draw & Guess (Game 9)
// ==========================================
testHeader("4. Draw & Guess Secret Masking, Live Chat Guesses & Shared Victory");

$s4 = GameEngine::createSession('draw-and-guess', 1);
$s4 = GameEngine::joinSession($s4['uuid'], 2);
assertTest($s4['status'] === 'active', "Draw & Guess session active");

$state4 = $s4['state'];
assertTest($state4['artist_id'] === 1, "Player 1 is designated Artist");
assertTest($state4['guesser_id'] === 2, "Player 2 is designated Guesser");
$secretWord = $state4['secret_word'];
assertTest(!empty($secretWord), "Secret word generated: $secretWord");

// Verify Fog of War: Guesser must NOT see secret word!
$guesserView = GameEngine::sanitizeState('draw-and-guess', $state4, 2);
assertTest(strpos($guesserView['secret_word'], '???') !== false, "Guesser's view masks secret word with '???'");

// Artist submits a canvas stroke
$strokeRes = GameEngine::submitMove($s4['uuid'], 1, 'stroke', [
    'stroke' => ['x0' => 10, 'y0' => 10, 'x1' => 50, 'y1' => 50, 'color' => '#EC4899', 'size' => 4]
]);
assertTest(count($strokeRes['state']['strokes']) === 1, "Canvas stroke saved to state");

// Guesser submits an incorrect guess
$wrongGuessRes = GameEngine::submitMove($s4['uuid'], 2, 'guess', ['guess' => 'Banana']);
assertTest(empty($wrongGuessRes['result']['is_correct']), "Incorrect guess rejected");
assertTest(count($wrongGuessRes['state']['guesses']) === 1, "Guess recorded in chat history");

// Guesser submits the correct guess!
$correctGuessRes = GameEngine::submitMove($s4['uuid'], 2, 'guess', ['guess' => $secretWord]);
assertTest(!empty($correctGuessRes['result']['is_correct']), "Correct guess identified");
assertTest(!empty($correctGuessRes['result']['is_completed']), "Game marked completed on correct guess");
assertTest($correctGuessRes['result']['p1_score'] === 3 && $correctGuessRes['result']['p2_score'] === 3, "Both artist and guesser rewarded 3 cooperative points");

// Rematch swaps artist and guesser
$rematchRes = GameEngine::submitMove($s4['uuid'], 2, 'rematch', []);
assertTest($rematchRes['state']['artist_id'] === 2, "Rematch swapped Player 2 to Artist");
assertTest($rematchRes['state']['guesser_id'] === 1, "Rematch swapped Player 1 to Guesser");

// Guesser (Player 1) guesses the rematched secret word to complete the session
$solveRematch = GameEngine::submitMove($s4['uuid'], 1, 'guess', ['guess' => $rematchRes['state']['secret_word']]);
assertTest(!empty($solveRematch['result']['is_completed']), "Rematch round solved and session completed");


// ==========================================
// TEST 5: Truth or Dare (Game 10)
// ==========================================
testHeader("5. Truth or Dare Deck Picking, Category Flavors, Skip Penalties & Finish");

$s5 = GameEngine::createSession('truth-or-dare', 1);
$s5 = GameEngine::joinSession($s5['uuid'], 2);
assertTest($s5['status'] === 'active', "Truth or Dare session active");

// Player 1 picks Truth (Romantic)
$pick1 = GameEngine::submitMove($s5['uuid'], 1, 'pick', ['type' => 'truth', 'category' => 'romantic']);
assertTest(!empty($pick1['state']['current_challenge']), "Challenge selected from deck");
assertTest($pick1['state']['current_challenge']['type'] === 'truth', "Truth challenge delivered");
assertTest($pick1['state']['target_player_id'] === 1, "Target player set to Player 1");

// Player 1 completes challenge (+2 pts)
$comp1 = GameEngine::submitMove($s5['uuid'], 1, 'complete', []);
assertTest($comp1['state']['completed_count'] === 1, "Completed count is 1");
assertTest($comp1['state']['history'][0]['status'] === 'completed', "Challenge recorded as completed in history");
assertTest($comp1['result']['next_turn_id'] === 2, "Turn passed to Player 2");

// Player 2 picks Dare (Spicy) -> should pull our custom challenge!
$pick2 = GameEngine::submitMove($s5['uuid'], 2, 'pick', ['type' => 'dare', 'category' => 'spicy']);
assertTest(!empty($pick2['state']['current_challenge']), "Spicy Dare challenge selected");

// Player 2 skips challenge (takes penalty)
$skip2 = GameEngine::submitMove($s5['uuid'], 2, 'skip', []);
assertTest($skip2['state']['completed_count'] === 2, "Completed count is 2");
assertTest($skip2['state']['history'][1]['status'] === 'skipped', "Challenge recorded as skipped in history");

// Fast forward 3 more challenges to complete 5 total
for ($c = 3; $c <= 5; $c++) {
    $p = ($c % 2 === 1) ? 1 : 2;
    GameEngine::submitMove($s5['uuid'], $p, 'pick', ['type' => 'truth', 'category' => 'funny']);
    $finalTod = GameEngine::submitMove($s5['uuid'], $p, 'complete', []);
}

assertTest(!empty($finalTod['result']['is_completed']), "Truth or Dare completed after 5 challenges");
assertTest($finalTod['result']['is_draw'] === true, "Truth or Dare recorded as collaborative shared win");
assertTest(!empty($finalTod['result']['summary']), "Summary recorded: " . $finalTod['result']['summary']);

echo "\n=======================================================\n";
echo "🎉 ALL PHASE 4 AUTOMATED TESTS PASSED WITH 100% SUCCESS!\n";
echo "=======================================================\n";
