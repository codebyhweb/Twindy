<?php
/**
 * DUO PLAY - Couple Forfeits & Playful Punishments API
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/realtime.php';

$userId = Auth::getCurrentUserId() ?? 1;
$partnerId = ($userId === 1) ? 2 : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    $action = sanitizeText($input['action'] ?? 'create');

    if ($action === 'fulfill') {
        $uuid = sanitizeText($input['uuid'] ?? '');
        if (empty($uuid)) jsonError('Forfeit UUID required');

        Database::query("
            UPDATE couple_forfeits 
            SET status = 'fulfilled', fulfilled_at = datetime('now')
            WHERE uuid = ?
        ", [$uuid]);

        $forfeit = Database::fetch("SELECT * FROM couple_forfeits WHERE uuid = ?", [$uuid]);
        Realtime::broadcast('global', 'couple.forfeit_fulfilled', $forfeit);

        jsonSuccess($forfeit, 'Forfeit marked fulfilled! 🎉');
    } else {
        // Create forfeit
        $title = trim($input['title'] ?? '');
        $description = trim($input['description'] ?? '');
        $assignedTo = (int)($input['assigned_to'] ?? $partnerId);
        if (!in_array($assignedTo, [1, 2])) $assignedTo = $partnerId;

        if (empty($title)) {
            jsonError('Forfeit title cannot be empty');
        }

        $uuid = 'cf-' . bin2hex(random_bytes(6));

        Database::query("
            INSERT INTO couple_forfeits (uuid, title, description, assigned_to, assigned_by, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'pending', datetime('now'))
        ", [$uuid, $title, $description, $assignedTo, $userId]);

        $forfeit = Database::fetch("
            SELECT f.*, 
                   u1.display_name as assigned_to_name, u1.avatar as assigned_to_avatar,
                   u2.display_name as assigned_by_name, u2.avatar as assigned_by_avatar
            FROM couple_forfeits f
            JOIN users u1 ON f.assigned_to = u1.id
            JOIN users u2 ON f.assigned_by = u2.id
            WHERE f.uuid = ?
        ", [$uuid]);

        Realtime::broadcast('global', 'couple.forfeit', $forfeit);

        jsonSuccess($forfeit, 'Playful forfeit assigned! 😈');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE' || isset($_GET['delete'])) {
    $uuid = sanitizeText($_GET['delete'] ?? '');
    Database::query("DELETE FROM couple_forfeits WHERE uuid = ?", [$uuid]);
    Realtime::broadcast('global', 'couple.forfeit_deleted', ['uuid' => $uuid]);
    jsonSuccess(['uuid' => $uuid], 'Forfeit removed');
} else {
    // GET all forfeits
    $forfeits = Database::fetchAll("
        SELECT f.*, 
               u1.display_name as assigned_to_name, u1.avatar as assigned_to_avatar,
               u2.display_name as assigned_by_name, u2.avatar as assigned_by_avatar
        FROM couple_forfeits f
        JOIN users u1 ON f.assigned_to = u1.id
        JOIN users u2 ON f.assigned_by = u2.id
        ORDER BY CASE WHEN f.status = 'pending' THEN 0 ELSE 1 END, f.id DESC
    ");

    jsonSuccess(['forfeits' => $forfeits]);
}

