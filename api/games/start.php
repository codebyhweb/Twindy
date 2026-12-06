<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/game-engine.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$userId = Auth::getCurrentUserId();
$input = getJsonInput();

$gameSlug = sanitizeText($input['game_slug'] ?? '');
if (empty($gameSlug)) {
    jsonError('Game slug is required');
}

// Validate game exists
$game = Database::fetch("SELECT * FROM game_types WHERE slug = ? AND is_active = 1", [$gameSlug]);
if (!$game) {
    jsonError('Invalid game selected');
}

try {
    $session = GameEngine::createSession($gameSlug, $userId);
    jsonSuccess([
        'session' => $session,
        'redirect' => '/games/' . $session['game_slug'] . '.php?session=' . $session['uuid']
    ], 'Game session ready');
} catch (Exception $e) {
    jsonError($e->getMessage());
}

