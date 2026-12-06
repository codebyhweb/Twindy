<?php
/**
 * DUO PLAY - Game Match History
 * PRD Section 10: GET /api/games/history
 */
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 50) : 20;

$history = Database::fetchAll("
    SELECT m.*, 
           u1.display_name as p1_name, u1.avatar as p1_avatar,
           u2.display_name as p2_name, u2.avatar as p2_avatar
    FROM match_history m
    JOIN users u1 ON m.player1_id = u1.id
    JOIN users u2 ON m.player2_id = u2.id
    ORDER BY m.id DESC LIMIT ?
", [$limit]);

jsonSuccess(['history' => $history]);

