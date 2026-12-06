<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$p1 = Database::fetch("SELECT * FROM users WHERE id = 1");
$p2 = Database::fetch("SELECT * FROM users WHERE id = 2");

$totalMatches = (int)Database::fetch("SELECT COUNT(*) as count FROM match_history")['count'];

// Match history
$history = Database::fetchAll("
    SELECT m.*, 
           u1.display_name as p1_name, u1.avatar as p1_avatar,
           u2.display_name as p2_name, u2.avatar as p2_avatar
    FROM match_history m
    JOIN users u1 ON m.player1_id = u1.id
    JOIN users u2 ON m.player2_id = u2.id
    ORDER BY m.id DESC LIMIT 30
");

// Breakdown by game
$byGame = Database::fetchAll("
    SELECT game_slug, game_name,
           COUNT(*) as total_played,
           SUM(CASE WHEN winner_id = 1 THEN 1 ELSE 0 END) as p1_wins,
           SUM(CASE WHEN winner_id = 2 THEN 1 ELSE 0 END) as p2_wins,
           SUM(CASE WHEN is_draw = 1 THEN 1 ELSE 0 END) as draws
    FROM match_history
    GROUP BY game_slug, game_name
    ORDER BY total_played DESC
");

jsonSuccess([
    'player1' => $p1,
    'player2' => $p2,
    'total_matches' => $totalMatches,
    'by_game' => $byGame,
    'history' => $history
]);

