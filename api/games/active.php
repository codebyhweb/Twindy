<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$activeSession = GameEngine::getActiveOrWaitingSession();

jsonSuccess([
    'active_session' => $activeSession,
    'current_user_id' => $userId
]);

