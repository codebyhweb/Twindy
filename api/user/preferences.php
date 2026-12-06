<?php
/**
 * DUO PLAY - User Preferences API
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId() ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    
    $sound = isset($input['sound_enabled']) ? ((int)$input['sound_enabled'] ? 1 : 0) : 1;
    $vibration = isset($input['vibration_enabled']) ? ((int)$input['vibration_enabled'] ? 1 : 0) : 1;
    $notifs = isset($input['notifications_enabled']) ? ((int)$input['notifications_enabled'] ? 1 : 0) : 1;
    $theme = sanitizeText($input['theme_color'] ?? '#EC4899');

    Database::query("
        INSERT INTO user_preferences (user_id, sound_enabled, vibration_enabled, notifications_enabled, theme_color, updated_at)
        VALUES (?, ?, ?, ?, ?, datetime('now'))
        ON CONFLICT(user_id) DO UPDATE SET
            sound_enabled = excluded.sound_enabled,
            vibration_enabled = excluded.vibration_enabled,
            notifications_enabled = excluded.notifications_enabled,
            theme_color = excluded.theme_color,
            updated_at = excluded.updated_at
    ", [$userId, $sound, $vibration, $notifs, $theme]);

    jsonSuccess([
        'user_id' => $userId,
        'sound_enabled' => $sound,
        'vibration_enabled' => $vibration,
        'notifications_enabled' => $notifs,
        'theme_color' => $theme
    ], 'Preferences saved');
} else {
    $prefs = Database::fetch("SELECT * FROM user_preferences WHERE user_id = ?", [$userId]);
    if (!$prefs) {
        $prefs = [
            'user_id' => $userId,
            'sound_enabled' => 1,
            'vibration_enabled' => 1,
            'notifications_enabled' => 1,
            'theme_color' => '#EC4899'
        ];
    }
    jsonSuccess(['preferences' => $prefs]);
}

