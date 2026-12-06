<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$uuid = sanitizeText($input['uuid'] ?? '');
if (empty($uuid)) {
    $active = GameEngine::getActiveOrWaitingSession();
    if ($active) {
        $uuid = $active['uuid'];
    } else {
        jsonError('No active game session found');
    }
}

try {
    $success = GameEngine::cancelSession($uuid, $userId);
    jsonSuccess(['cancelled' => $success], 'Game cancelled');
} catch (Exception $e) {
    jsonError($e->getMessage());
}

