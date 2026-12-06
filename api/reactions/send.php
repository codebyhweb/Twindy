<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/realtime.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$emoji = trim($input['emoji'] ?? '❤️');
$allowed = ['❤️', '😂', '😍', '😭', '🔥', '👏', '😘', '😡', '🥰', '👀', '💖', '🎉'];

if (!in_array($emoji, $allowed)) {
    $emoji = '❤️';
}

Database::query("
    INSERT INTO live_reactions (user_id, emoji, created_at)
    VALUES (?, ?, datetime('now'))
", [$userId, $emoji]);

$user = Auth::getCurrentUser();

$payload = [
    'user_id' => $userId,
    'user_name' => $user['display_name'],
    'emoji' => $emoji,
    'timestamp' => time()
];

Realtime::broadcast('global', 'chat.reaction', $payload);

jsonSuccess($payload, 'Reaction broadcasted');

