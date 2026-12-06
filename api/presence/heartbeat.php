<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$page = sanitizeText($input['page'] ?? 'dashboard');
$isInGame = !empty($input['is_in_game']) ? 1 : 0;
$gameId = !empty($input['game_id']) ? sanitizeText($input['game_id']) : null;

Auth::updatePresence($userId, $page, $isInGame, $gameId);

// Get partner presence
$partner = Auth::getPartner();

jsonSuccess([
    'partner' => $partner,
    'current_user_id' => $userId
]);

