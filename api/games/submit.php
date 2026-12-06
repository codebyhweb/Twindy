<?php
/**
 * DUO PLAY - Submit Simultaneous Action
 * PRD Section 10: POST /api/games/{uuid}/submit
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$uuid = sanitizeText($input['uuid'] ?? '');
$actionType = sanitizeText($input['action_type'] ?? 'submit');
$data = $input['data'] ?? [];

if (empty($uuid)) {
    jsonError('Session UUID is required');
}

try {
    $result = GameEngine::submitMove($uuid, $userId, $actionType, $data);
    jsonSuccess($result, 'Action submitted successfully');
} catch (Exception $e) {
    jsonError($e->getMessage());
}

