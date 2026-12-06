<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$displayName = sanitizeText($input['display_name'] ?? '');
$avatar = sanitizeText($input['avatar'] ?? '👑');
$avatarBg = sanitizeText($input['avatar_bg'] ?? '#8B5CF6');
$bio = sanitizeText($input['bio'] ?? '');

if (empty($displayName)) {
    jsonError('Display name cannot be empty');
}

Auth::updateProfile($userId, $displayName, $avatar, $avatarBg, $bio);
$user = Auth::getCurrentUser();

jsonSuccess(['user' => $user], 'Profile updated successfully');

