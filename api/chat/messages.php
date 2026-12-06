<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/realtime.php';

$userId = Auth::getCurrentUserId();
$partnerId = ($userId === 1) ? 2 : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    $text = trim($input['message'] ?? '');

    if (empty($text)) {
        jsonError('Message cannot be empty');
    }

    Database::query("
        INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at)
        VALUES (?, ?, ?, 0, datetime('now'))
    ", [$userId, $partnerId, $text]);

    $messageId = (int)Database::lastInsertId();
    $sender = Auth::getCurrentUser();

    $payload = [
        'id' => $messageId,
        'sender_id' => $userId,
        'receiver_id' => $partnerId,
        'sender_name' => $sender['display_name'],
        'sender_avatar' => $sender['avatar'],
        'message' => $text,
        'created_at' => date('Y-m-d H:i:s'),
        'time' => date('h:i A')
    ];

    // Broadcast exclusively to the 'chat' channel
    Realtime::broadcast('chat', 'chat.message', $payload);

    jsonSuccess($payload, 'Message sent');
} else {
    // Check if only unread count requested
    if (isset($_GET['unread_count'])) {
        $count = (int)Database::fetch("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0", [$userId])['count'];
        jsonSuccess(['unread_count' => $count]);
    }

    // GET messages
    $messages = Database::fetchAll("
        SELECT m.*, u.display_name as sender_name, u.avatar as sender_avatar, u.avatar_bg as sender_bg
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        ORDER BY m.id DESC LIMIT 100
    ");

    $messages = array_reverse($messages);

    // Mark partner's messages as read
    Database::query("UPDATE messages SET is_read = 1 WHERE receiver_id = ?", [$userId]);

    jsonSuccess([
        'messages' => $messages,
        'current_user_id' => $userId
    ]);
}

