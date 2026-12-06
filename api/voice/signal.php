<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/realtime.php';

$userId = Auth::getCurrentUserId() ?? 1;
$partnerId = ($userId === 1) ? 2 : 1;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $signals = Database::fetchAll("
        SELECT * FROM voice_signals 
        WHERE to_user_id = ? AND is_consumed = 0 
        ORDER BY id ASC
    ", [$userId]);
    
    // Mark as consumed
    if (!empty($signals)) {
        Database::query("UPDATE voice_signals SET is_consumed = 1 WHERE to_user_id = ?", [$userId]);
    }
    
    jsonSuccess(['signals' => $signals]);
    exit;
}

$input = getJsonInput();

$signalType = sanitizeText($input['type'] ?? '');
$signalData = $input['data'] ?? [];

if (empty($signalType)) {
    jsonError('Signal type required');
}

Database::query("
    INSERT INTO voice_signals (from_user_id, to_user_id, signal_type, signal_data, is_consumed, created_at)
    VALUES (?, ?, ?, ?, 0, datetime('now'))
", [$userId, $partnerId, $signalType, json_encode($signalData)]);

$payload = [
    'from_user_id' => $userId,
    'to_user_id' => $partnerId,
    'type' => $signalType,
    'data' => $signalData,
    'timestamp' => time()
];

Realtime::broadcast('voice', 'voice.signal', $payload);

jsonSuccess($payload, 'Signal routed');

