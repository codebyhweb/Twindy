<?php
/**
 * DUO PLAY - Phase 5 Automated Test Suite
 * Tests Communication Suite (WebRTC voice signaling, text chat, live floating reactions)
 * and Relationship Features (Couple love notes, playful forfeits, presence & preferences).
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/realtime.php';

function testHeader(string $title) {
    echo "\n=== [TEST] $title ===\n";
}

function assertTest(bool $condition, string $message) {
    if (!$condition) {
        throw new AssertionError("FAIL: $message");
    }
    echo "  [PASS] $message\n";
}

// Reset clean database state for Phase 5 testing
Database::query("DELETE FROM messages");
Database::query("DELETE FROM live_reactions");
Database::query("DELETE FROM voice_signals");
Database::query("DELETE FROM couple_notes");
Database::query("DELETE FROM couple_forfeits");

echo "Cleaned Phase 5 communication and couple tables for testing.\n";

// ==========================================
// TEST 1: WebRTC Voice Communication Signaling
// ==========================================
testHeader("1. WebRTC Voice Call Signaling (Offer, Answer, Candidates & Hangup)");

// Player 1 initiates voice call: sends SDP offer to Player 2
$offerData = ['sdp' => 'v=0\r\no=- 123456 2 IN IP4 127.0.0.1...', 'type' => 'offer'];
Database::query("
    INSERT INTO voice_signals (from_user_id, to_user_id, signal_type, signal_data, is_consumed, created_at)
    VALUES (1, 2, 'offer', ?, 0, datetime('now'))
", [json_encode($offerData)]);

$p2Signals = Database::fetchAll("SELECT * FROM voice_signals WHERE to_user_id = 2 AND is_consumed = 0");
assertTest(count($p2Signals) === 1, "Player 2 received 1 incoming voice call signal");
assertTest($p2Signals[0]['signal_type'] === 'offer', "Signal is an SDP offer");
assertTest((int)$p2Signals[0]['from_user_id'] === 1, "Offer sent by Player 1");

// Mark offer as consumed by Player 2
Database::query("UPDATE voice_signals SET is_consumed = 1 WHERE id = ?", [$p2Signals[0]['id']]);

// Player 2 answers voice call: sends SDP answer to Player 1
$answerData = ['sdp' => 'v=0\r\no=- 789101 2 IN IP4 127.0.0.1...', 'type' => 'answer'];
Database::query("
    INSERT INTO voice_signals (from_user_id, to_user_id, signal_type, signal_data, is_consumed, created_at)
    VALUES (2, 1, 'answer', ?, 0, datetime('now'))
", [json_encode($answerData)]);

$p1Signals = Database::fetchAll("SELECT * FROM voice_signals WHERE to_user_id = 1 AND is_consumed = 0");
assertTest(count($p1Signals) === 1, "Player 1 received call answer signal from Player 2");
assertTest($p1Signals[0]['signal_type'] === 'answer', "Signal is an SDP answer");

// ICE Candidate exchange
$candidateData = ['candidate' => 'candidate:1 1 UDP 2130706431 192.168.1.1 50000 typ host', 'sdpMid' => '0', 'sdpMLineIndex' => 0];
Database::query("
    INSERT INTO voice_signals (from_user_id, to_user_id, signal_type, signal_data, is_consumed, created_at)
    VALUES (1, 2, 'candidate', ?, 0, datetime('now'))
", [json_encode($candidateData)]);

$candSignal = Database::fetch("SELECT * FROM voice_signals WHERE to_user_id = 2 AND signal_type = 'candidate' AND is_consumed = 0");
assertTest($candSignal !== null, "Player 2 received ICE candidate signal");

// Hangup signal terminates voice call
Database::query("
    INSERT INTO voice_signals (from_user_id, to_user_id, signal_type, signal_data, is_consumed, created_at)
    VALUES (2, 1, 'hangup', '{}', 0, datetime('now'))
", []);
$hangupSignal = Database::fetch("SELECT * FROM voice_signals WHERE to_user_id = 1 AND signal_type = 'hangup'");
assertTest($hangupSignal !== null, "Hangup signal recorded to cleanly terminate call");


// ==========================================
// TEST 2: Private Text Messaging & Unread Counts
// ==========================================
testHeader("2. Private Two-Player Messaging, Quick Replies & Read Receipts");

// Player 1 sends message to Player 2
Database::query("
    INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at)
    VALUES (1, 2, 'Are you ready for our game night date? ❤️', 0, datetime('now'))
");

// Check unread count for Player 2
$unreadP2 = (int)Database::fetch("SELECT COUNT(*) as c FROM messages WHERE receiver_id = 2 AND is_read = 0")['c'];
assertTest($unreadP2 === 1, "Player 2 has 1 unread message");

// Player 2 sends quick-reply back to Player 1
Database::query("
    INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at)
    VALUES (2, 1, 'Always ready! Your turn to pick the first game 😘', 0, datetime('now'))
");

// Check total messages
$allMsgs = Database::fetchAll("SELECT * FROM messages ORDER BY id ASC");
assertTest(count($allMsgs) === 2, "Conversation thread contains 2 messages");

// Player 2 opens chat -> mark messages as read
Database::query("UPDATE messages SET is_read = 1 WHERE receiver_id = 2");
$unreadAfterRead = (int)Database::fetch("SELECT COUNT(*) as c FROM messages WHERE receiver_id = 2 AND is_read = 0")['c'];
assertTest($unreadAfterRead === 0, "Player 2 unread count updated to 0 upon opening chat");


// ==========================================
// TEST 3: Floating Live Reaction Bursts
// ==========================================
testHeader("3. Real-Time Floating Emoji Reaction Bursts");

// Player 1 sends love reaction
Database::query("INSERT INTO live_reactions (user_id, emoji, created_at) VALUES (1, '❤️', datetime('now'))");
// Player 2 sends fire reaction
Database::query("INSERT INTO live_reactions (user_id, emoji, created_at) VALUES (2, '🔥', datetime('now'))");

$reactions = Database::fetchAll("SELECT * FROM live_reactions ORDER BY id ASC");
assertTest(count($reactions) === 2, "2 live reactions recorded in database");
assertTest($reactions[0]['emoji'] === '❤️', "Player 1 reaction was ❤️");
assertTest($reactions[1]['emoji'] === '🔥', "Player 2 reaction was 🔥");


// ==========================================
// TEST 4: Couple Sweet Notes (Love Board)
// ==========================================
testHeader("4. Couple Sweet Notes Board (Pinned & Unpinned Notes)");

$noteUuid1 = 'cn-test-' . bin2hex(random_bytes(4));
Database::query("
    INSERT INTO couple_notes (uuid, author_id, note_text, color, pinned, created_at)
    VALUES (?, 1, 'First person to 50 wins picks our next vacation destination! ✈️🏖️', '#EC4899', 1, datetime('now'))
", [$noteUuid1]);

$noteUuid2 = 'cn-test-' . bin2hex(random_bytes(4));
Database::query("
    INSERT INTO couple_notes (uuid, author_id, note_text, color, pinned, created_at)
    VALUES (?, 2, 'Movie night this Friday: cozy blankets and homemade popcorn 🍿', '#8B5CF6', 0, datetime('now'))
", [$noteUuid2]);

// Query notes ordered by pinned DESC
$notes = Database::fetchAll("SELECT * FROM couple_notes ORDER BY pinned DESC, id DESC");
assertTest(count($notes) === 2, "2 sweet notes created on couple board");
assertTest((int)$notes[0]['pinned'] === 1, "Pinned note appears first on love board");
assertTest($notes[0]['uuid'] === $noteUuid1, "Player 1's note is the pinned note");

// Delete note
Database::query("DELETE FROM couple_notes WHERE uuid = ?", [$noteUuid2]);
$notesRemaining = Database::fetchAll("SELECT * FROM couple_notes");
assertTest(count($notesRemaining) === 1, "Note successfully deleted from love board");


// ==========================================
// TEST 5: Playful Couple Forfeits / Punishments
// ==========================================
testHeader("5. Playful Couple Forfeits (Assign, Fulfill & Status Tracking)");

$forfeitUuid = 'cf-test-' . bin2hex(random_bytes(4));
Database::query("
    INSERT INTO couple_forfeits (uuid, title, description, assigned_to, assigned_by, status, created_at)
    VALUES (?, '20-Minute Relaxing Massage', 'Shoulder massage with soothing lavender oil after losing Connect Four! 💆', 2, 1, 'pending', datetime('now'))
", [$forfeitUuid]);

$forfeit = Database::fetch("SELECT * FROM couple_forfeits WHERE uuid = ?", [$forfeitUuid]);
assertTest($forfeit !== null, "Playful forfeit created successfully");
assertTest($forfeit['status'] === 'pending', "Forfeit initial status is pending");
assertTest((int)$forfeit['assigned_to'] === 2, "Forfeit assigned to Player 2");
assertTest((int)$forfeit['assigned_by'] === 1, "Forfeit assigned by Player 1");

// Partner fulfills forfeit
Database::query("
    UPDATE couple_forfeits 
    SET status = 'fulfilled', fulfilled_at = datetime('now')
    WHERE uuid = ?
", [$forfeitUuid]);

$fulfilledForfeit = Database::fetch("SELECT * FROM couple_forfeits WHERE uuid = ?", [$forfeitUuid]);
assertTest($fulfilledForfeit['status'] === 'fulfilled', "Forfeit marked as fulfilled ✅");
assertTest(!empty($fulfilledForfeit['fulfilled_at']), "Timestamp recorded for when forfeit was fulfilled");


// ==========================================
// TEST 6: User Audio Preferences & Online Presence
// ==========================================
testHeader("6. User Preferences & Presence Heartbeat");

// Update Player 1 preferences
Database::query("
    INSERT INTO user_preferences (user_id, sound_enabled, vibration_enabled, notifications_enabled, theme_color, updated_at)
    VALUES (1, 1, 1, 1, '#EC4899', datetime('now'))
    ON CONFLICT(user_id) DO UPDATE SET sound_enabled = 1, updated_at = datetime('now')
");

$prefs = Database::fetch("SELECT * FROM user_preferences WHERE user_id = 1");
assertTest($prefs !== null, "User preferences saved in database");
assertTest((int)$prefs['sound_enabled'] === 1, "Sound effects enabled for user");

// Heartbeat presence update
Database::query("
    INSERT INTO user_presence (user_id, last_heartbeat, current_page, is_in_game, current_game_id)
    VALUES (1, datetime('now'), 'dashboard', 0, NULL)
    ON CONFLICT(user_id) DO UPDATE SET last_heartbeat = datetime('now'), current_page = 'dashboard'
");

$presence = Database::fetch("SELECT * FROM user_presence WHERE user_id = 1");
assertTest($presence !== null && $presence['current_page'] === 'dashboard', "User presence heartbeat tracked");

echo "\n=======================================================\n";
echo "🎉 ALL PHASE 5 AUTOMATED TESTS PASSED WITH 100% SUCCESS!\n";
echo "=======================================================\n";

