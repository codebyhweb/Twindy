<?php
/**
 * DUO PLAY - Couple Sweet Notes & Love Board API
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/realtime.php';

$userId = Auth::getCurrentUserId() ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    $text = trim($input['note_text'] ?? '');
    $color = sanitizeText($input['color'] ?? '#EC4899');
    $pinned = !empty($input['pinned']) ? 1 : 0;

    if (empty($text)) {
        jsonError('Note text cannot be empty');
    }

    $uuid = 'note-' . bin2hex(random_bytes(6));

    Database::query("
        INSERT INTO couple_notes (uuid, author_id, note_text, color, pinned, created_at)
        VALUES (?, ?, ?, ?, ?, datetime('now'))
    ", [$uuid, $userId, $text, $color, $pinned]);

    $author = Auth::getCurrentUser();

    $payload = [
        'uuid' => $uuid,
        'author_id' => $userId,
        'author_name' => $author['display_name'],
        'author_avatar' => $author['avatar'],
        'note_text' => $text,
        'color' => $color,
        'pinned' => $pinned,
        'created_at' => date('Y-m-d H:i:s')
    ];

    Realtime::broadcast('global', 'couple.note', $payload);

    jsonSuccess($payload, 'Sweet note posted to Couple Board! 💕');
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE' || isset($_GET['delete'])) {
    $uuid = sanitizeText($_GET['delete'] ?? '');
    Database::query("DELETE FROM couple_notes WHERE uuid = ?", [$uuid]);
    Realtime::broadcast('global', 'couple.note_deleted', ['uuid' => $uuid]);
    jsonSuccess(['uuid' => $uuid], 'Note removed');
} else {
    // GET all notes
    $notes = Database::fetchAll("
        SELECT n.*, u.display_name as author_name, u.avatar as author_avatar
        FROM couple_notes n
        JOIN users u ON n.author_id = u.id
        ORDER BY n.pinned DESC, n.id DESC
    ");

    jsonSuccess(['notes' => $notes]);
}

