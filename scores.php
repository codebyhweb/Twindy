<?php
/**
 * DUO PLAY - Scores, Leaderboard & Match History
 * Designed with mature Emerald & Amber palette and vector SVG icons.
 */
require_once __DIR__ . '/includes/auth.php';

$p1 = Database::fetch("SELECT * FROM users WHERE id = 1");
$p2 = Database::fetch("SELECT * FROM users WHERE id = 2");

$history = Database::fetchAll("
    SELECT m.*, 
           u1.display_name as p1_name,
           u2.display_name as p2_name
    FROM match_history m
    JOIN users u1 ON m.player1_id = u1.id
    JOIN users u2 ON m.player2_id = u2.id
    ORDER BY m.id DESC LIMIT 30
");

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

$totalP1Games = $p1['total_wins'] + $p1['total_losses'] + $p1['total_draws'];
$p1WinRate = $totalP1Games > 0 ? round(($p1['total_wins'] / $totalP1Games) * 100) : 0;

$totalP2Games = $p2['total_wins'] + $p2['total_losses'] + $p2['total_draws'];
$p2WinRate = $totalP2Games > 0 ? round(($p2['total_wins'] / $totalP2Games) * 100) : 0;

$pageTitle = 'Scores & Leaderboard';
include __DIR__ . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-4 space-y-5 flex-1 w-full pb-10">

    <div class="space-y-1">
        <h1 class="text-xl font-extrabold text-white tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                <path d="M4 22h16"></path>
                <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
            </svg>
            Leaderboard & Records
        </h1>
        <p class="text-xs text-slate-400">Head-to-head competitive and romantic statistics.</p>
    </div>

    <!-- Overall Head-to-Head Banner -->
    <div class="glass-card p-5 rounded-3xl border border-emerald-500/20 shadow-xl space-y-4 bg-[#0d1410]/90">
        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-widest text-slate-400 border-b border-emerald-500/10 pb-2">
            <span>Overall Standings</span>
            <span class="text-emerald-400"><?= ($p1['total_wins'] + $p2['total_wins'] + $p1['total_draws']) ?> Total Matches</span>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <!-- Player 1 Card (Olamilekan) -->
            <div class="p-4 rounded-2xl bg-emerald-950/30 border <?= $p1['total_points'] >= $p2['total_points'] ? 'border-emerald-500/50 shadow-lg shadow-emerald-950/40' : 'border-emerald-500/20' ?> text-center space-y-2">
                <div class="w-12 h-12 mx-auto rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-lg ring-2 ring-emerald-500/40 shadow-md">
                    O
                </div>
                <div class="font-extrabold text-xs text-white truncate"><?= htmlspecialchars($p1['display_name']) ?></div>
                <div class="text-2xl font-black text-emerald-400"><?= $p1['total_points'] ?> <span class="text-xs font-semibold text-slate-400">pts</span></div>
                
                <div class="text-[11px] text-slate-300 pt-2 space-y-1 border-t border-emerald-500/20">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Wins</span>
                        <strong class="text-emerald-400"><?= $p1['total_wins'] ?></strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Losses</span>
                        <span class="text-slate-300"><?= $p1['total_losses'] ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Draws</span>
                        <span class="text-slate-300"><?= $p1['total_draws'] ?></span>
                    </div>
                    <div class="text-[10px] text-emerald-300 font-bold pt-1 border-t border-emerald-500/10"><?= $p1WinRate ?>% Win Rate</div>
                </div>
            </div>

            <!-- Player 2 Card (Adunni) -->
            <div class="p-4 rounded-2xl bg-amber-950/20 border <?= $p2['total_points'] >= $p1['total_points'] ? 'border-amber-500/50 shadow-lg shadow-amber-950/40' : 'border-amber-500/20' ?> text-center space-y-2">
                <div class="w-12 h-12 mx-auto rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-lg ring-2 ring-amber-500/40 shadow-md">
                    A
                </div>
                <div class="font-extrabold text-xs text-white truncate"><?= htmlspecialchars($p2['display_name']) ?></div>
                <div class="text-2xl font-black text-amber-400"><?= $p2['total_points'] ?> <span class="text-xs font-semibold text-slate-400">pts</span></div>

                <div class="text-[11px] text-slate-300 pt-2 space-y-1 border-t border-amber-500/20">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Wins</span>
                        <strong class="text-amber-400"><?= $p2['total_wins'] ?></strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Losses</span>
                        <span class="text-slate-300"><?= $p2['total_losses'] ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Draws</span>
                        <span class="text-slate-300"><?= $p2['total_draws'] ?></span>
                    </div>
                    <div class="text-[10px] text-amber-300 font-bold pt-1 border-t border-amber-500/10"><?= $p2WinRate ?>% Win Rate</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Breakdown by Game -->
    <div class="space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 20v-6M6 20V10M18 20V4"></path>
            </svg>
            Performance by Game
        </h2>

        <?php if (empty($byGame)): ?>
            <div class="glass-card p-6 rounded-2xl text-center text-xs text-slate-400 border border-slate-800">
                No matches played yet! Start any game to see breakdown records.
            </div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($byGame as $bg): ?>
                    <div class="glass-card p-3 rounded-2xl border border-emerald-500/15 flex items-center justify-between bg-[#0d1410]/70">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-slate-900 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                                <?= getGameSvg($bg['game_slug'], 'w-4 h-4') ?>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white"><?= htmlspecialchars($bg['game_name']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= $bg['total_played'] ?> matches played</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 text-xs">
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-950/60 border border-emerald-500/30 text-emerald-400 font-bold">O: <?= $bg['p1_wins'] ?></span>
                            <span class="text-slate-600 font-bold">-</span>
                            <span class="px-2 py-0.5 rounded-lg bg-amber-950/60 border border-amber-500/30 text-amber-400 font-bold">A: <?= $bg['p2_wins'] ?></span>
                            <?php if ($bg['draws'] > 0): ?>
                                <span class="text-[10px] text-slate-400 font-medium">(<?= $bg['draws'] ?> draw)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Match History -->
    <div class="space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            Recent Matches
        </h2>

        <?php if (empty($history)): ?>
            <div class="glass-card p-6 rounded-2xl text-center text-xs text-slate-400 border border-slate-800">
                No match history recorded yet.
            </div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($history as $h): ?>
                    <div class="glass-card p-3 rounded-2xl border border-emerald-500/15 space-y-1.5 bg-[#0d1410]/70">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full <?= $h['is_draw'] ? 'bg-slate-400' : ($h['winner_id'] === 1 ? 'bg-emerald-400' : 'bg-amber-400') ?>"></span>
                                <span class="font-bold text-white"><?= htmlspecialchars($h['game_name']) ?></span>
                            </div>
                            <span class="text-[10px] text-slate-400"><?= timeAgo($h['played_at']) ?></span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <div class="text-slate-300">
                                <?php if ($h['is_draw']): ?>
                                    <span class="text-slate-300 font-semibold">Drawn Match</span>
                                <?php elseif ($h['winner_id'] === 1): ?>
                                    <span class="text-emerald-400 font-semibold"><?= htmlspecialchars($h['p1_name']) ?> Won</span>
                                <?php else: ?>
                                    <span class="text-amber-400 font-semibold"><?= htmlspecialchars($h['p2_name']) ?> Won</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-[11px] text-slate-400 truncate max-w-[200px]"><?= htmlspecialchars($h['summary']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
