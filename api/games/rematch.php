<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$uuid = sanitizeText($input['uuid'] ?? '');
if (empty($uuid)) {
    jsonError('Session UUID is required');
}

$session = GameEngine::getSessionByUuid($uuid);
if (!$session) {
    jsonError('Session not found');
}

try {
    // Submit rematch move
    $result = GameEngine::submitMove($uuid, $userId, 'rematch', []);
    jsonSuccess($result, 'Rematch initiated');
} catch (Exception $e) {
    // If completed, create fresh session
    $newSession = GameEngine::createSession($session['game_slug'], $userId);
    jsonSuccess(['session' => $newSession, 'redirect' => '/games/' . $session['game_slug'] . '.php?session=' . $newSession['uuid']]);
}

