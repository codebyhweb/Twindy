<?php
/**
 * DUO PLAY - Multiplayer Match Lobby
 * Redesigned with mature Emerald & Obsidian styling and clean vector SVG icons.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/game-engine.php';

Auth::requireLogin();

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();
$currentUserId = Auth::getCurrentUserId() ?? 1;

$activeSession = GameEngine::getActiveOrWaitingSession();
$games = Database::fetchAll("SELECT * FROM game_types WHERE is_active = 1 ORDER BY id ASC");

$pageTitle = 'Multiplayer Lobby';
include __DIR__ . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-4 space-y-5 flex-1 w-full pb-10">

    <div class="space-y-1">
        <h1 class="text-xl font-extrabold text-white tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="12" x="2" y="6" rx="3"></rect>
                <path d="M6 12h4m-2-2v4"></path>
                <circle cx="16" cy="10" r="1" fill="currentColor"></circle>
                <circle cx="18" cy="14" r="1" fill="currentColor"></circle>
            </svg>
            Multiplayer Match Lobby
        </h1>
        <p class="text-xs text-slate-400">Direct real-time matchmaking for Olamilekan & Adunni. No codes or links needed.</p>
    </div>

    <!-- Partner Presence Banner -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 flex items-center justify-between shadow-lg bg-[#0d1410]/90">
        <div class="flex items-center gap-3">
            <div class="relative">
                <?= getPlayerBadgeHtml($partner['id'], 'md') ?>
                <span id="partner-status-dot" class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-[#070A08] <?= $partner['is_online'] ? 'bg-emerald-400 animate-pulse' : 'bg-slate-600' ?>"></span>
            </div>
            <div>
                <div class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider">Partner</div>
                <div class="text-sm font-extrabold text-white"><?= htmlspecialchars($partner['display_name']) ?></div>
                <div id="partner-status-text" class="text-xs <?= $partner['is_online'] ? 'text-emerald-400 font-medium' : 'text-slate-400' ?>">
                    <?= $partner['is_online'] ? ($partner['is_in_game'] ? 'Currently in a match' : 'Online & ready in lobby') : 'Offline' ?>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="window.duoVoice.startCall()" class="px-3 py-1.5 rounded-xl bg-emerald-600/20 border border-emerald-500/30 text-emerald-300 text-xs font-bold hover:bg-emerald-600/40 active:scale-95 transition-all flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="22"/></svg>
                <span>Call</span>
            </button>
            <button onclick="window.duoReactions.send('❤️')" class="w-8 h-8 rounded-xl bg-emerald-950/60 border border-emerald-500/30 text-emerald-400 flex items-center justify-center active:scale-90">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </button>
        </div>
    </div>

    <!-- Active / Waiting Match Hero Card -->
    <div id="lobby-match-container">
        <?php if ($activeSession): ?>
            <?php 
                $isWaiting = ($activeSession['status'] === 'waiting');
                $isInitiator = ($activeSession['initiator_id'] === $currentUserId);
                $partnerName = ($currentUserId === 1) ? $activeSession['player2_name'] : $activeSession['player1_name'];
            ?>
            <div class="glass-card p-5 rounded-3xl border border-emerald-500/40 shadow-2xl bg-[#0d1410]/95 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-950/60 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                        <?= getGameSvg($activeSession['game_slug'], 'w-6 h-6') ?>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <?= $isWaiting ? ($isInitiator ? 'Match Session Pending' : 'Game Invitation Waiting!') : 'Active Match in Progress' ?>
                        </span>
                        <h3 class="text-base font-extrabold text-white"><?= htmlspecialchars($activeSession['game_name']) ?></h3>
                    </div>
                </div>

                <p class="text-xs text-slate-300 leading-relaxed">
                    <?php if ($isWaiting): ?>
                        <?php if ($isInitiator): ?>
                            You started this match! Waiting for <?= htmlspecialchars($partnerName) ?> to tap Join.
                        <?php else: ?>
                            <?= htmlspecialchars($partnerName) ?> started a game of <?= htmlspecialchars($activeSession['game_name']) ?>! Tap below to enter directly.
                        <?php endif; ?>
                    <?php else: ?>
                        Match is live and synchronized in real time between both devices!
                    <?php endif; ?>
                </p>

                <div class="flex items-center gap-2 pt-1">
                    <?php if ($isWaiting && !$isInitiator): ?>
                        <button onclick="window.duoCommon.joinGame('<?= $activeSession['uuid'] ?>', '<?= $activeSession['game_slug'] ?>', this)" class="flex-1 py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg active:scale-95 transition-all text-center">
                            Join Match Now
                        </button>
                    <?php else: ?>
                        <a href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" onclick="window.duoCommon.setButtonLoading(this, true, 'Opening...')" class="flex-1 py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg active:scale-95 transition-all text-center">
                            <?= $isWaiting ? 'View Game Board' : 'Resume Game' ?>
                        </a>
                    <?php endif; ?>

                    <button onclick="cancelMatch('<?= $activeSession['uuid'] ?>', this)" class="py-3 px-3 rounded-2xl bg-slate-900 border border-slate-800 hover:border-rose-500/50 text-slate-400 hover:text-rose-400 text-xs font-semibold active:scale-95 transition-all">
                        ✕ Cancel
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="glass-card p-6 rounded-3xl border border-dashed border-emerald-500/20 text-center space-y-3 bg-[#0d1410]/60">
                <div class="w-10 h-10 mx-auto rounded-2xl bg-emerald-950/40 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="12" x="2" y="6" rx="3"/><path d="M6 12h4m-2-2v4"/><circle cx="16" cy="10" r="1"/><circle cx="18" cy="14" r="1"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">No active match right now</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Select any game below to start a session. Your partner will be notified instantly!</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Game Launcher List -->
    <div class="space-y-3">
        <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider">
            Start a Private Match
        </h2>

        <div class="space-y-2.5">
            <?php foreach ($games as $game): ?>
                <div class="glass-card p-3 rounded-2xl border border-emerald-500/15 flex items-center justify-between hover:border-emerald-500/40 transition-all bg-[#0d1410]/80">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                            <?= getGameSvg($game['slug'], 'w-5 h-5') ?>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white"><?= htmlspecialchars($game['name']) ?></div>
                            <span class="text-[10px] text-slate-400 font-semibold"><?= htmlspecialchars($game['category']) ?> · +<?= $game['points_win'] ?> pts</span>
                        </div>
                    </div>

                    <button onclick="startLobbyGame('<?= $game['slug'] ?>', this)" class="px-3.5 py-1.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600 border border-emerald-500/30 text-emerald-200 hover:text-white text-xs font-bold transition-all active:scale-95 shadow-sm">
                        Start
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</main>

<script>
async function startLobbyGame(slug, btn = null) {
    if (!btn && window.event && window.event.currentTarget) {
        btn = window.event.currentTarget;
    }
    if (btn && window.duoCommon) {
        window.duoCommon.setButtonLoading(btn, true, 'Starting...');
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

async function cancelMatch(uuid, btn = null) {
    if (!confirm('Cancel this match?')) return;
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
            renderLobbyEmpty();
            if (window.duoCommon) window.duoCommon.showToast('Match cancelled', 'info');
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        }
    } catch (e) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
    }
}

// Dynamic lobby update without reloading
function renderLobbyWaiting(data) {
    const container = document.getElementById('lobby-match-container');
    if (!container) return;
    const isMe = (data.initiator_id === window.DUO_CURRENT_USER_ID);
    container.innerHTML = `
        <div class="glass-card p-5 rounded-3xl border border-emerald-500/40 shadow-2xl bg-[#0d1410]/95 space-y-4 animate-fade-in">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-950/60 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                        <line x1="6" y1="12" x2="10" y2="12"></line>
                        <line x1="8" y1="10" x2="8" y2="14"></line>
                    </svg>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        ${isMe ? 'Match Session Pending' : 'Game Invitation Waiting!'}
                    </span>
                    <h3 class="text-base font-extrabold text-white">${data.game_name}</h3>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                ${isMe ? 'You started this match! Waiting for your partner to join.' : `${data.initiator_name || 'Partner'} started a game of ${data.game_name}! Tap below to join.`}
            </p>

            <div class="flex items-center gap-2 pt-1">
                ${!isMe ? `
                    <button onclick="window.duoCommon.joinGame('${data.uuid}', '${data.game_slug}', this)" class="flex-1 py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 text-white font-extrabold text-xs shadow-lg active:scale-95 transition-all text-center ring-2 ring-emerald-500/40 animate-pulse">
                        Join Match Now
                    </button>
                ` : `
                    <a href="/games/${data.game_slug}.php?session=${data.uuid}" class="flex-1 py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg active:scale-95 transition-all text-center">
                        View Game Board
                    </a>
                `}
                <button onclick="cancelMatch('${data.uuid}', this)" class="py-3 px-3 rounded-2xl bg-slate-900 border border-slate-800 hover:border-rose-500/50 text-slate-400 hover:text-rose-400 text-xs font-semibold active:scale-95 transition-all">
                    ✕ Cancel
                </button>
            </div>
        </div>
    `;
}

function renderLobbyEmpty() {
    const container = document.getElementById('lobby-match-container');
    if (!container) return;
    container.innerHTML = `
        <div class="glass-card p-6 rounded-3xl border border-dashed border-emerald-500/20 text-center space-y-3 bg-[#0d1410]/60">
            <div class="w-10 h-10 mx-auto rounded-2xl bg-emerald-950/40 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="12" x="2" y="6" rx="3"/><path d="M6 12h4m-2-2v4"/><circle cx="16" cy="10" r="1"/><circle cx="18" cy="14" r="1"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-white">No active match right now</h3>
                <p class="text-xs text-slate-400 mt-0.5">Select any game below to start a session. Your partner will be notified instantly!</p>
            </div>
        </div>
    `;
}

// Realtime listeners in lobby - zero full page reloads
if (window.duoRealtime) {
    window.duoRealtime.on('game.started', async (data) => {
        if (data && data.uuid) {
            try {
                const res = await fetch(`/api/games/state.php?uuid=${data.uuid}`);
                const stateData = await res.json();
                if (!stateData.success || !stateData.data.session || stateData.data.session.status !== 'waiting') {
                    return; // Ignore stale event
                }
            } catch (e) {}
        }
        renderLobbyWaiting(data);
    });
    window.duoRealtime.on('game.cancelled', () => renderLobbyEmpty());
    window.duoRealtime.on('game.completed', () => renderLobbyEmpty());
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
