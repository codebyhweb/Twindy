<?php
/**
 * DUO PLAY - Finish / Forfeit Game Session
 * PRD Section 10: POST /api/games/{uuid}/finish
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$uuid = sanitizeText($input['uuid'] ?? '');
$isForfeit = !empty($input['forfeit']);

if (empty($uuid)) {
    jsonError('Session UUID is required');
}

$session = GameEngine::getSessionByUuid($uuid);
if (!$session) {
    jsonError('Session not found', 404);
}

if ($isForfeit) {
    $winnerId = ($userId === 1) ? 2 : 1;
    GameEngine::finishGame($session, $winnerId, 0, ($winnerId === 1 ? 3 : 0), ($winnerId === 2 ? 3 : 0), "Player {$userId} conceded the match.");
    
    Realtime::broadcast("game-{$uuid}", 'game.completed', [
        'uuid' => $uuid,
        'winner_id' => $winnerId,
        'summary' => "Player {$userId} conceded the match."
    ]);
    Realtime::broadcast('global', 'game.updated', [
        'uuid' => $uuid,
        'status' => 'completed',
        'winner_id' => $winnerId
    ]);

    jsonSuccess(['winner_id' => $winnerId], 'Game finished by forfeit');
} else {
    jsonSuccess(['session' => $session]);
}

