<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$input = getJsonInput();
$userId = isset($input['user_id']) ? (int)$input['user_id'] : 1;

if (!in_array($userId, [1, 2])) {
    jsonError('Invalid player ID', 400);
}

Auth::setCurrentUser($userId);
$user = Auth::getCurrentUser();

jsonSuccess(['user' => $user], "Switched to {$user['display_name']}");

