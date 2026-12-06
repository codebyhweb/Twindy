<?php
/**
 * DUO PLAY - Create Custom Truth or Dare Challenge
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId() ?? 1;
$input = getJsonInput();

$type = strtolower(sanitizeText($input['type'] ?? 'truth'));
if (!in_array($type, ['truth', 'dare'])) {
    $type = 'truth';
}

$category = strtolower(sanitizeText($input['category'] ?? 'romantic'));
$challenge = trim($input['challenge'] ?? '');
$punishment = trim($input['punishment'] ?? 'Give your partner a sweet 2-minute massage! 💆');

if (empty($challenge)) {
    jsonError('Challenge description cannot be empty');
}

$uuid = 'custom-tod-' . bin2hex(random_bytes(6));

try {
    Database::query("
        INSERT INTO game_challenges (uuid, type, category, challenge, punishment, created_by, is_custom, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, datetime('now'))
    ", [
        $uuid,
        $type,
        $category,
        $challenge,
        $punishment,
        $userId
    ]);

    jsonSuccess([
        'uuid' => $uuid,
        'type' => $type,
        'category' => $category,
        'challenge' => $challenge,
        'punishment' => $punishment,
        'created_by' => $userId
    ], 'Custom challenge added to the couple deck!');
} catch (Exception $e) {
    jsonError('Failed to create challenge: ' . $e->getMessage());
}

