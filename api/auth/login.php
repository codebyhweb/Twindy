<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$input = getJsonInput();
$userId = isset($input['user_id']) ? (int)$input['user_id'] : 0;

if (!in_array($userId, [1, 2])) {
    jsonError('Invalid player account. Access is restricted to User 1 and User 2.', 403);
}

if (Auth::login($userId)) {
    $user = Auth::getCurrentUser();
    jsonSuccess([
        'user' => $user,
        'redirect' => '/dashboard.php'
    ], "Logged in as {$user['display_name']}");
} else {
    jsonError('Could not create session');
}

