<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    $type = sanitizeText($input['type'] ?? 'truth');
    $category = sanitizeText($input['category'] ?? 'romantic');
    $challenge = sanitizeText($input['challenge'] ?? '');
    $punishment = sanitizeText($input['punishment'] ?? 'Send a cute selfie or voice note! 🤳');

    if (empty($challenge)) {
        jsonError('Challenge text cannot be empty');
    }

    $uuid = generateUuid();
    Database::query("
        INSERT INTO game_challenges (uuid, type, category, challenge, punishment, created_by, is_custom, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, datetime('now'))
    ", [$uuid, $type, $category, $challenge, $punishment, $userId]);

    jsonSuccess(['uuid' => $uuid], 'Challenge created');
} else {
    $challenges = Database::fetchAll("SELECT * FROM game_challenges ORDER BY is_custom DESC, id DESC");
    jsonSuccess(['challenges' => $challenges]);
}

