<?php
/**
 * DUO PLAY - Main Dashboard & Real-Time Match Hub
 * Mature Luxury Emerald & Obsidian Aesthetic
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/game-engine.php';

// Ensure user is authenticated (redirects to login.php if not chosen yet)
Auth::requireLogin();

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();
$currentUserId = Auth::getCurrentUserId() ?? 1;

$activeSession = GameEngine::getActiveOrWaitingSession();
$games = Database::fetchAll("SELECT * FROM game_types WHERE is_active = 1 ORDER BY id ASC");
$recentMatches = Database::fetchAll("
    SELECT m.*, 
           u1.display_name as p1_name, u1.avatar as p1_avatar,
           u2.display_name as p2_name, u2.avatar as p2_avatar
    FROM match_history m
    JOIN users u1 ON m.player1_id = u1.id
    JOIN users u2 ON m.player2_id = u2.id
    ORDER BY m.id DESC LIMIT 4
");

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';

$isP1 = ($currentUserId === 1);
$partnerIsP1 = ($partner['id'] === 1);
?>

<main class="max-w-md mx-auto px-4 py-4 space-y-5 flex-1 w-full">

    <!-- Partner Presence Card -->
    <div id="partner-dashboard-card" class="glass-card p-4 rounded-3xl flex items-center justify-between border border-emerald-500/20 shadow-lg">
        <div class="flex items-center gap-3.5">
            <div class="relative">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-lg font-black text-white shadow-md <?= $partnerIsP1 ? 'bg-gradient-to-br from-emerald-600 to-emerald-800 border border-emerald-400/40' : 'bg-gradient-to-br from-amber-600 to-amber-800 border border-amber-400/40' ?>">
                    <?= $partnerIsP1 ? 'O' : 'A' ?>
                </div>
                <span id="partner-status-dot" class="absolute -bottom-1 -right-1 w-3.5 h-3.5 rounded-full border-2 border-[#070A08] <?= $partner['is_online'] ? 'bg-emerald-400 animate-pulse' : 'bg-slate-600' ?>"></span>
            </div>
            <div>
                <div class="text-[10px] text-emerald-400 font-bold uppercase tracking-widest">Partner</div>
                <div class="text-sm font-extrabold text-white tracking-wide"><?= htmlspecialchars($partner['display_name']) ?></div>
                <div id="partner-status-text" class="text-xs <?= $partner['is_online'] ? 'text-emerald-400 font-medium' : 'text-slate-400' ?>">
                    <?= $partner['is_online'] ? ($partner['is_in_game'] ? 'In Game' : 'Online & ready') : 'Offline' ?>
                </div>
            </div>
        </div>

        <!-- Quick Interaction Buttons -->
        <div class="flex items-center gap-2">
            <button onclick="window.duoVoice.startCall()" class="w-9 h-9 rounded-xl bg-[#141E18] hover:bg-emerald-600/30 border border-emerald-500/30 text-emerald-300 flex items-center justify-center transition-all active:scale-90" title="Voice Call">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
            </button>
            <a href="/chat.php" class="w-9 h-9 rounded-xl bg-[#141E18] hover:bg-emerald-600/30 border border-emerald-500/30 text-emerald-300 flex items-center justify-center transition-all active:scale-90" title="Chat">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                </svg>
            </a>
        </div>
    </div>

    <!-- Active Game / Match Center Banner -->
    <?php 
        $hasActive = !empty($activeSession);
        $isWaiting = $hasActive && ($activeSession['status'] === 'waiting');
        $isInitiator = $hasActive && ($activeSession['initiator_id'] === $currentUserId);
        $partnerName = $hasActive ? (($currentUserId === 1) ? $activeSession['player2_name'] : $activeSession['player1_name']) : $partner['display_name'];
    ?>
    <div id="hero-game-status" class="p-0.5 rounded-3xl bg-gradient-to-r from-emerald-500 to-teal-600 shadow-xl shadow-emerald-950/40" style="<?= $hasActive ? 'display: block;' : 'display: none;' ?>">
        <?php if ($hasActive): ?>
            <div class="bg-[#0E1410] backdrop-blur-xl p-5 rounded-3xl space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#141E18] border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                <line x1="6" y1="12" x2="10" y2="12"></line>
                                <line x1="8" y1="10" x2="8" y2="14"></line>
                                <line x1="15" y1="13" x2="15.01" y2="13"></line>
                                <line x1="18" y1="11" x2="18.01" y2="11"></line>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-emerald-400">
                                <?= $isWaiting ? ($isInitiator ? 'Game Started · Waiting for Partner' : 'Invitation · Join Now') : 'Match In Progress' ?>
                            </span>
                            <h3 class="text-base font-extrabold text-white"><?= htmlspecialchars($activeSession['game_name']) ?></h3>
                        </div>
                    </div>
                </div>

                <p class="text-xs text-slate-300 leading-relaxed">
                    <?php if ($isWaiting): ?>
                        <?php if ($isInitiator): ?>
                            You started this game! When <?= htmlspecialchars($partnerName) ?> opens the app, they can join directly.
                        <?php else: ?>
                            <?= htmlspecialchars($partnerName) ?> started a game! Tap Join below to start playing together.
                        <?php endif; ?>
                    <?php else: ?>
                        Match is currently active between both of you.
                    <?php endif; ?>
                </p>

                <div class="flex items-center gap-2 pt-1">
                    <?php if ($isWaiting && !$isInitiator): ?>
                        <button onclick="window.duoCommon.joinGame('<?= $activeSession['uuid'] ?>', '<?= $activeSession['game_slug'] ?>', this)" class="flex-1 py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all text-center flex items-center justify-center gap-2 ring-2 ring-emerald-500/50 animate-pulse">
                            <span>JOIN MATCH NOW</span>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                    <?php else: ?>
                        <a href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" onclick="window.duoCommon.setButtonLoading(this, true, 'Opening...')" class="flex-1 py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all text-center">
                            <?= $isWaiting ? 'VIEW GAME BOARD' : 'RESUME GAME' ?>
                        </a>
                    <?php endif; ?>

                    <button onclick="cancelActiveGame('<?= $activeSession['uuid'] ?>', this)" class="py-3 px-3.5 rounded-2xl bg-[#141E18] border border-slate-700 hover:border-rose-500/50 text-slate-400 hover:text-rose-400 text-xs font-semibold active:scale-95 transition-all" title="Cancel Game">
                        ✕ Cancel
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Head-to-Head Mini Scoreboard -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Head-to-Head Record</span>
            <a href="/scores.php" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold flex items-center gap-1">
                <span>View Records</span>
                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </a>
        </div>

        <div class="flex items-center justify-between gap-3 bg-[#070A08] p-3 rounded-2xl border border-emerald-500/10">
            <!-- Player 1: Olamilekan -->
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-[11px] font-black flex items-center justify-center">O</span>
                <div>
                    <div class="text-xs font-bold text-white"><?= $currentUserId === 1 ? 'You (Olamilekan)' : 'Olamilekan' ?></div>
                    <div class="text-xs font-extrabold text-emerald-400"><?= $currentUser['id'] === 1 ? $currentUser['total_wins'] : $partner['total_wins'] ?> Wins</div>
                </div>
            </div>

            <!-- VS Badge -->
            <div class="flex flex-col items-center">
                <span class="text-xs font-black text-slate-500">VS</span>
                <span class="text-[10px] text-emerald-400 font-medium"><?= $currentUser['total_draws'] + $partner['total_draws'] ?> Draws</span>
            </div>

            <!-- Player 2: Adunni -->
            <div class="flex items-center gap-2.5 text-right">
                <div>
                    <div class="text-xs font-bold text-white"><?= $currentUserId === 2 ? 'You (Adunni)' : 'Adunni' ?></div>
                    <div class="text-xs font-extrabold text-amber-400"><?= $currentUser['id'] === 2 ? $currentUser['total_wins'] : $partner['total_wins'] ?> Wins</div>
                </div>
                <span class="w-7 h-7 rounded-full bg-amber-600 text-white text-[11px] font-black flex items-center justify-center">A</span>
            </div>
        </div>
    </div>

    <!-- Category Filter Tabs -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-white">Select a Game</h2>
                <p class="text-[11px] text-slate-400">Either player starts, partner joins directly</p>
            </div>
            <a href="/games.php" class="text-xs text-emerald-400 font-semibold">All 10 Games →</a>
        </div>

        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar text-xs">
            <button onclick="filterDashboardCat('all')" class="dash-cat-btn px-3 py-1.5 rounded-full bg-emerald-600 text-white font-bold whitespace-nowrap active:scale-95 shadow">All</button>
            <button onclick="filterDashboardCat('Strategy')" class="dash-cat-btn px-3 py-1.5 rounded-full bg-[#0E1410] border border-emerald-500/20 text-slate-300 whitespace-nowrap active:scale-95">Strategy</button>
            <button onclick="filterDashboardCat('Romantic')" class="dash-cat-btn px-3 py-1.5 rounded-full bg-[#0E1410] border border-emerald-500/20 text-slate-300 whitespace-nowrap active:scale-95">Couples</button>
            <button onclick="filterDashboardCat('Brain Game')" class="dash-cat-btn px-3 py-1.5 rounded-full bg-[#0E1410] border border-emerald-500/20 text-slate-300 whitespace-nowrap active:scale-95">Brain</button>
            <button onclick="filterDashboardCat('Creative')" class="dash-cat-btn px-3 py-1.5 rounded-full bg-[#0E1410] border border-emerald-500/20 text-slate-300 whitespace-nowrap active:scale-95">Creative</button>
        </div>

        <!-- All 10 Game Cards Grid -->
        <div class="grid grid-cols-2 gap-3" id="dash-games-grid">
            <?php foreach ($games as $game): ?>
                <?php 
                    $isGameActive = ($hasActive && $activeSession['game_slug'] === $game['slug']);
                ?>
                <div class="dash-game-card glass-card p-3.5 rounded-2xl border border-emerald-500/15 hover:border-emerald-500/40 flex flex-col justify-between space-y-3 group transition-all" data-category="<?= htmlspecialchars($game['category']) ?>">
                    <div>
                        <div class="flex items-start justify-between">
                            <span class="w-10 h-10 rounded-xl bg-[#070A08] border border-emerald-500/20 flex items-center justify-center text-emerald-400 group-hover:scale-105 transition-transform"><?= getGameSvg($game['slug'], 'w-5 h-5') ?></span>
                            <button type="button" onclick="openGameModal(<?= htmlspecialchars(json_encode($game)) ?>)" class="text-slate-400 hover:text-emerald-400 p-1 text-xs" title="View Rules">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                            </button>
                        </div>
                        <h3 class="font-bold text-white text-xs mt-2.5"><?= htmlspecialchars($game['name']) ?></h3>
                        <p class="text-[10px] text-slate-400 line-clamp-2 mt-0.5"><?= htmlspecialchars($game['description']) ?></p>
                    </div>

                    <?php if ($isGameActive && $isWaiting && !$isInitiator): ?>
                        <button id="btn-play-<?= $game['slug'] ?>" onclick="window.duoCommon.joinGame('<?= $activeSession['uuid'] ?>', '<?= $activeSession['game_slug'] ?>', this)" class="w-full py-2 px-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 border border-emerald-400 text-white text-xs font-black shadow-lg shadow-emerald-950/60 active:scale-95 transition-all flex items-center justify-center gap-1.5 ring-2 ring-emerald-500/40 animate-pulse">
                            <span>JOIN <?= strtoupper(htmlspecialchars($partner['display_name'])) ?></span>
                            <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                    <?php elseif ($isGameActive && $isWaiting && $isInitiator): ?>
                        <a id="btn-play-<?= $game['slug'] ?>" href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" class="w-full py-2 px-3 rounded-xl bg-emerald-950/60 hover:bg-emerald-900/60 border border-emerald-500/50 text-emerald-300 text-xs font-bold active:scale-95 flex items-center justify-center gap-1.5">
                            <span>Waiting for <?= htmlspecialchars($partner['display_name']) ?>...</span>
                        </a>
                    <?php elseif ($isGameActive && !$isWaiting): ?>
                        <a id="btn-play-<?= $game['slug'] ?>" href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" class="w-full py-2 px-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 text-white text-xs font-extrabold shadow-md active:scale-95 transition-all flex items-center justify-center gap-1.5">
                            <span>RESUME MATCH</span>
                            <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </a>
                    <?php else: ?>
                        <button id="btn-play-<?= $game['slug'] ?>" onclick="startGame('<?= $game['slug'] ?>', this)" class="w-full py-2 px-3 rounded-xl bg-[#070A08] hover:bg-emerald-600 border border-emerald-500/30 text-white text-xs font-bold transition-all active:scale-95 shadow-sm flex items-center justify-center gap-1.5">
                            <span>Start Game</span>
                            <svg class="w-3.5 h-3.5 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent Match Activity Feed -->
    <?php if (!empty($recentMatches)): ?>
        <div class="space-y-2.5 pt-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Recent Activity</span>
                <a href="/scores.php" class="text-xs text-emerald-400 font-semibold">History →</a>
            </div>

            <div class="space-y-2">
                <?php foreach ($recentMatches as $m): ?>
                    <div class="glass-card p-3 rounded-2xl border border-emerald-500/15 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full <?= $m['winner_id'] === 1 ? 'bg-emerald-600' : ($m['winner_id'] === 2 ? 'bg-amber-600' : 'bg-slate-700') ?> text-white text-[9px] font-black flex items-center justify-center">
                                <?= $m['winner_id'] === 1 ? 'O' : ($m['winner_id'] === 2 ? 'A' : '=') ?>
                            </span>
                            <div>
                                <div class="font-bold text-white"><?= htmlspecialchars($m['game_name']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= htmlspecialchars($m['summary']) ?></div>
                            </div>
                        </div>
                        <span class="text-[10px] text-slate-500"><?= timeAgo($m['played_at']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</main>

<!-- Game Details Modal -->
<div id="game-details-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm">
    <div class="glass-panel p-6 rounded-3xl border border-emerald-500/30 max-w-sm w-full space-y-4 shadow-2xl relative animate-fade-in">
        <button onclick="closeGameModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white text-lg">✕</button>

        <div class="flex items-center gap-3">
            <span id="modal-icon" class="text-3xl p-2 rounded-2xl bg-[#070A08] border border-emerald-500/30">🎮</span>
            <div>
                <span id="modal-category" class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Category</span>
                <h3 id="modal-title" class="text-base font-extrabold text-white">Game Title</h3>
            </div>
        </div>

        <p id="modal-desc" class="text-xs text-slate-300 leading-relaxed"></p>

        <div class="bg-[#070A08] p-3 rounded-2xl border border-emerald-500/20 text-xs space-y-1">
            <div class="font-bold text-emerald-300 text-[11px] uppercase">Rules & Objective:</div>
            <p id="modal-rules" class="text-slate-300 text-[11px] leading-relaxed"></p>
        </div>

        <div class="flex items-center justify-between text-xs py-1 text-slate-400">
            <span>Points for Win: <strong id="modal-points" class="text-emerald-400">+3 pts</strong></span>
            <span>Players: <strong>2 Players Only</strong></span>
        </div>

        <button id="modal-start-btn" class="w-full py-3 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all">
            Launch Game Together ➔
        </button>
    </div>
</div>

<script>
// Category filter
function filterDashboardCat(cat) {
    document.querySelectorAll('.dash-cat-btn').forEach(btn => {
        if (btn.innerText.toLowerCase().includes(cat.toLowerCase()) || (cat === 'all' && btn.innerText.includes('All'))) {
            btn.className = 'dash-cat-btn px-3 py-1.5 rounded-full bg-emerald-600 text-white font-bold whitespace-nowrap active:scale-95 shadow';
        } else {
            btn.className = 'dash-cat-btn px-3 py-1.5 rounded-full bg-[#0E1410] border border-emerald-500/20 text-slate-300 whitespace-nowrap active:scale-95';
        }
    });

    document.querySelectorAll('.dash-game-card').forEach(card => {
        const itemCat = card.getAttribute('data-category');
        if (cat === 'all' || itemCat.toLowerCase().includes(cat.toLowerCase()) || (cat === 'Romantic' && itemCat.includes('Romantic'))) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function openGameModal(game) {
    document.getElementById('modal-icon').innerText = game.icon;
    document.getElementById('modal-category').innerText = game.category;
    document.getElementById('modal-title').innerText = game.name;
    document.getElementById('modal-desc').innerText = game.description;
    document.getElementById('modal-rules').innerText = game.rules;
    document.getElementById('modal-points').innerText = `+${game.points_win} pts`;
    document.getElementById('modal-start-btn').onclick = (e) => startGame(game.slug, e.currentTarget);

    document.getElementById('game-details-modal').classList.remove('hidden');
}

function closeGameModal() {
    document.getElementById('game-details-modal').classList.add('hidden');
}

async function startGame(slug, btn = null) {
    if (!btn && window.event && window.event.currentTarget) {
        btn = window.event.currentTarget;
    }
    if (btn && window.duoCommon) {
        window.duoCommon.setButtonLoading(btn, true, 'Launching Game...');
    }
    if (window.duoAudio) window.duoAudio.playJoin();
    try {
        const res = await fetch('/api/games/start.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ game_slug: slug })
        });
        const data = await res.json();
        if (data.success && data.data && data.data.redirect) {
            window.location.href = data.data.redirect;
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
            alert(data.error || 'Could not start game');
        }
    } catch (e) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        alert('Connection error');
    }
}

async function cancelActiveGame(uuid, btn = null) {
    if (!confirm('Are you sure you want to cancel this game?')) return;
    if (!btn && window.event && window.event.currentTarget) {
        btn = window.event.currentTarget;
    }
    if (btn && window.duoCommon) {
        window.duoCommon.setButtonLoading(btn, true, 'Cancelling...');
    }
    try {
        const res = await fetch('/api/games/cancel.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ uuid })
        });
        const data = await res.json();
        if (data.success) {
            if (window.duoCommon) {
                window.duoCommon.resetGameCards();
                window.duoCommon.showToast('Game was cancelled', 'info');
            }
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        }
    } catch (e) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
