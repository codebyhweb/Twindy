<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$uuid = sanitizeText($input['uuid'] ?? '');
$moveType = sanitizeText($input['move_type'] ?? 'mark');
$moveData = $input['move_data'] ?? [];

if (empty($uuid)) {
    jsonError('Session UUID is required');
}

try {
    $result = GameEngine::submitMove($uuid, $userId, $moveType, $moveData);
    jsonSuccess($result, 'Move processed successfully');
} catch (Exception $e) {
    jsonError($e->getMessage());
}

