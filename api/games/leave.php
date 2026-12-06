<?php
/**
 * DUO PLAY - Leave Game Session
 * PRD Section 10: POST /api/games/leave
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();
$uuid = sanitizeText($input['uuid'] ?? '');

if (empty($uuid)) {
    $active = GameEngine::getActiveOrWaitingSession();
    if ($active) $uuid = $active['uuid'];
}

// Update presence
Auth::updatePresence($userId, 'dashboard', 0, null);

if (!empty($uuid)) {
    Realtime::broadcast("game-{$uuid}", 'player.left', [
        'uuid' => $uuid,
        'user_id' => $userId
    ]);
}

jsonSuccess(['redirect' => '/dashboard.php'], 'Left game session');

