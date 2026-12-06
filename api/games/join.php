<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$uuid = sanitizeText($input['uuid'] ?? '');
if (empty($uuid)) {
    // If no uuid provided, find current waiting session
    $active = GameEngine::getActiveOrWaitingSession();
    if ($active) {
        $uuid = $active['uuid'];
    } else {
        jsonError('No active game session to join');
    }
}

try {
    $session = GameEngine::joinSession($uuid, $userId);
    if (!$session) {
        jsonError('Game session not found');
    }

    jsonSuccess([
        'session' => $session,
        'redirect' => '/games/' . $session['game_slug'] . '.php?session=' . $session['uuid']
    ], 'Joined game session successfully');
} catch (Exception $e) {
    jsonError($e->getMessage());
}

