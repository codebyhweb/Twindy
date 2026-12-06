<?php
/**
 * DUO PLAY - Dashboard State API
 * PRD Section 10: GET /api/dashboard
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/game-engine.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
if (!$userId) {
    jsonError('Not logged in', 401);
}

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();
$activeSession = GameEngine::getActiveOrWaitingSession();
$games = Database::fetchAll("SELECT * FROM game_types WHERE is_active = 1 ORDER BY id ASC");
$recentMatches = Database::fetchAll("
    SELECT m.*, 
           u1.display_name as p1_name, u1.avatar as p1_avatar,
           u2.display_name as p2_name, u2.avatar as p2_avatar
    FROM match_history m
    JOIN users u1 ON m.player1_id = u1.id
    JOIN users u2 ON m.player2_id = u2.id
    ORDER BY m.id DESC LIMIT 5
");

jsonSuccess([
    'current_user' => $currentUser,
    'partner' => $partner,
    'active_session' => $activeSession,
    'games' => $games,
    'recent_matches' => $recentMatches
]);

