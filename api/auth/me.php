<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();

if (!$userId) {
    jsonError('Not authenticated', 401);
}

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();

jsonSuccess([
    'user' => $currentUser,
    'partner' => $partner
]);

