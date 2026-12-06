<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$uuid = sanitizeText($_GET['uuid'] ?? '');

if (empty($uuid)) {
    jsonError('Session UUID is required');
}

$session = GameEngine::getSessionByUuid($uuid);
if (!$session) {
    jsonError('Session not found', 404);
}

// Auto-join partner if session is waiting and partner is querying state
if ($session['status'] === 'waiting' && $userId && (int)$session['initiator_id'] !== (int)$userId) {
    $session = GameEngine::joinSession($uuid, $userId);
}

if (!empty($session['state'])) {
    $isCompleted = ($session['status'] === 'completed');
    $session['state'] = GameEngine::sanitizeState($session['game_slug'], $session['state'], $userId, $isCompleted);
}

jsonSuccess([
    'session' => $session,
    'current_user_id' => $userId
]);

