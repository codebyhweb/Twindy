<?php
/**
 * DUO PLAY - Game 9: Memory Match
 * Redesigned with mature Emerald & Amber styling and clean vector SVG icons.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/game-engine.php';

$currentUserId = Auth::getCurrentUserId();
$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();

$uuid = sanitizeText($_GET['session'] ?? '');
if (empty($uuid)) {
    $active = GameEngine::getActiveOrWaitingSession();
    if ($active && $active['game_slug'] === 'memory-match') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('memory-match', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/memory-match.php?session=' . $uuid);
    exit;
}

$session = GameEngine::getSessionByUuid($uuid);
if (!$session) {
    header('Location: /');
    exit;
}

if ($session['status'] === 'waiting' && $session['initiator_id'] !== $currentUserId) {
    $session = GameEngine::joinSession($uuid, $currentUserId);
}

$pageTitle = 'Memory Match';
include dirname(__DIR__) . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-4 flex-1 flex flex-col w-full space-y-4">

    <!-- Game Header Card -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between bg-[#0d1410]/90">
        <div class="flex items-center gap-2.5">
            <a href="/" class="w-8 h-8 rounded-xl bg-slate-900 border border-emerald-500/30 flex items-center justify-center text-xs text-slate-300 hover:text-white transition-colors" title="Back to Dashboard">
                <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
            </a>
            <div>
                <h1 class="font-extrabold text-sm text-white flex items-center gap-1.5">
                    <span class="text-emerald-400"><?= getGameSvg('memory-match', 'w-4 h-4') ?></span>
                    Memory Match
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">16 Cards · 8 Couple Pairs · Win: +3 pts</span>
            </div>
        </div>

        <button onclick="requestRematch()" class="px-3 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-200 text-xs font-bold transition-all active:scale-95 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                <path d="M21 3v5h-5"/>
            </svg>
            <span>Rematch</span>
        </button>
    </div>

    <!-- Players & Scores -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Player 1 (Olamilekan) -->
        <div id="player-card-1" class="glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 <?= $session['current_turn_id'] === 1 ? 'border-emerald-500/80 shadow-lg shadow-emerald-950/60 active-turn-ring' : 'border-slate-800 opacity-70' ?>">
            <div class="flex items-center justify-center gap-2">
                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[10px]">O</div>
                <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($session['player1_name']) ?></span>
            </div>
            <div class="text-xl font-black text-emerald-400 mt-1">
                <span id="score-p1">0</span> <span class="text-[10px] text-slate-400 font-medium">Pairs</span>
            </div>
            <div id="turn-badge-1" class="text-[10px] font-bold mt-1 <?= $session['current_turn_id'] === 1 ? 'text-emerald-400' : 'text-slate-500' ?>">
                <?= $session['current_turn_id'] === 1 ? 'Your Turn' : 'Waiting...' ?>
            </div>
        </div>

        <!-- Player 2 (Adunni) -->
        <div id="player-card-2" class="glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 <?= $session['current_turn_id'] === 2 ? 'border-amber-500/80 shadow-lg shadow-amber-950/60 active-turn-ring' : 'border-slate-800 opacity-70' ?>">
            <div class="flex items-center justify-center gap-2">
                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-[10px]">A</div>
                <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($session['player2_name']) ?></span>
            </div>
            <div class="text-xl font-black text-amber-400 mt-1">
                <span id="score-p2">0</span> <span class="text-[10px] text-slate-400 font-medium">Pairs</span>
            </div>
            <div id="turn-badge-2" class="text-[10px] font-bold mt-1 <?= $session['current_turn_id'] === 2 ? 'text-amber-400' : 'text-slate-500' ?>">
                <?= $session['current_turn_id'] === 2 ? 'Your Turn' : 'Waiting...' ?>
            </div>
        </div>
    </div>

    <!-- Bonus Turn Banner Toast -->
    <div id="match-toast" class="hidden glass-card p-2 rounded-2xl border border-emerald-500/50 bg-emerald-950/40 text-center animate-pulse">
        <span class="text-xs font-black text-emerald-300">
            Match Found! Bonus Turn Granted!
        </span>
    </div>

    <!-- 4x4 Cards Board -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 flex-1 flex flex-col items-center justify-center shadow-2xl bg-[#0d1410]/90">
        <div class="grid grid-cols-4 gap-2.5 w-full max-w-[320px] aspect-square">
            <?php for ($i = 0; $i < 16; $i++): ?>
                <button type="button" onclick="flipCard(<?= $i ?>)" id="card-<?= $i ?>" class="memory-card rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-3xl font-black transition-all active:scale-90 shadow-md">
                    <span class="card-back text-emerald-500/40 text-base">✦</span>
                </button>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Match Result Banner -->
    <div id="game-result-banner" class="hidden glass-card p-4 rounded-2xl border border-emerald-500/40 text-center space-y-3 bg-[#0d1410]">
        <div id="result-message" class="text-base font-black text-white">
            Winner Message
        </div>
        <div class="flex items-center justify-center gap-2">
            <button onclick="requestRematch()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg active:scale-95 transition-all">
                Play Rematch
            </button>
            <a href="/" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-semibold">
                Back to Lobby
            </a>
        </div>
    </div>

</main>

<script>
const sessionUuid = "<?= $session['uuid'] ?>";
let currentTurn = <?= (int)$session['current_turn_id'] ?>;
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;
let isBusy = false;
let deckData = [];

function renderCards(deck, matched, flipped) {
    deckData = deck || [];
    for (let i = 0; i < 16; i++) {
        const btn = document.getElementById(`card-${i}`);
        if (!btn) continue;
        const isMatched = matched && matched.includes(i);
        const isFlipped = flipped && flipped.includes(i);

        if (isMatched) {
            btn.className = 'memory-card rounded-2xl bg-emerald-950/60 border border-emerald-500/50 flex items-center justify-center text-3xl font-black shadow-inner pointer-events-none text-emerald-300';
            btn.innerHTML = `<span class="animate-bounce">${deck[i]}</span>`;
        } else if (isFlipped) {
            btn.className = 'memory-card rounded-2xl bg-slate-850 border border-emerald-400 flex items-center justify-center text-3xl font-black shadow-lg scale-105 transition-transform text-white';
            btn.innerHTML = `<span>${deck[i]}</span>`;
        } else {
            btn.className = 'memory-card rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-base text-emerald-500/40 font-black hover:border-emerald-500/60 transition-all active:scale-90 shadow-md';
            btn.innerHTML = `<span class="card-back text-emerald-500/40 text-base">✦</span>`;
        }
    }
}

function updateTurnUI(turn) {
    currentTurn = turn;
    const card1 = document.getElementById('player-card-1');
    const card2 = document.getElementById('player-card-2');
    const badge1 = document.getElementById('turn-badge-1');
    const badge2 = document.getElementById('turn-badge-2');

    if (turn === 1) {
        card1.className = 'glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 border-emerald-500/80 shadow-lg shadow-emerald-950/60 active-turn-ring';
        card2.className = 'glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 border-slate-800 opacity-70';
        badge1.innerText = (window.DUO_CURRENT_USER_ID === 1) ? 'Your Turn' : "Olamilekan's Turn";
        badge1.className = 'text-[10px] font-bold mt-1 text-emerald-400';
        badge2.innerText = (window.DUO_CURRENT_USER_ID === 2) ? 'Waiting for move' : 'Adunni';
        badge2.className = 'text-[10px] font-bold mt-1 text-slate-500';
    } else {
        card2.className = 'glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 border-amber-500/80 shadow-lg shadow-amber-950/60 active-turn-ring';
        card1.className = 'glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 border-slate-800 opacity-70';
        badge2.innerText = (window.DUO_CURRENT_USER_ID === 2) ? 'Your Turn' : "Adunni's Turn";
        badge2.className = 'text-[10px] font-bold mt-1 text-amber-400';
        badge1.innerText = (window.DUO_CURRENT_USER_ID === 1) ? 'Waiting for move' : 'Olamilekan';
        badge1.className = 'text-[10px] font-bold mt-1 text-slate-500';
    }
}

async function flipCard(slot) {
    if (isCompleted || isBusy) return;
    if (currentTurn !== window.DUO_CURRENT_USER_ID) {
        window.duoCommon.showToast("It's your partner's turn to flip a card!");
        return;
    }

    if (window.duoAudio) window.duoAudio.playPop();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'flip',
                move_data: { slot: slot }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        } else {
            window.duoCommon.showToast(data.error || 'Cannot flip this card');
        }
    } catch (e) {}
}

function handleMoveResult(data) {
    const state = data.state;
    renderCards(state.deck, state.matched_pairs, state.flipped_indices);

    document.getElementById('score-p1').innerText = state.score_p1 || 0;
    document.getElementById('score-p2').innerText = state.score_p2 || 0;

    if (data.result && data.result.is_match) {
        const toast = document.getElementById('match-toast');
        toast.classList.remove('hidden');
        if (window.duoAudio) window.duoAudio.playWin();
        if (window.duoReactions) window.duoReactions.spawnParticles('✨', 12);
        setTimeout(() => toast.classList.add('hidden'), 2000);
    } else if (data.result && data.result.is_match === false) {
        isBusy = true;
        setTimeout(async () => {
            isBusy = false;
            try {
                const res = await fetch('/api/games/move.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        uuid: sessionUuid,
                        move_type: 'reset_flipped',
                        move_data: {}
                    })
                });
                const d = await res.json();
                if (d.success && d.data) handleMoveResult(d.data);
            } catch (e) {}
        }, 1400);
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "Master of Memory! You Won the Match! (+3 bonus points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else if (data.result.is_draw) {
            msg.innerText = "Equal Pairs Found! Match Drawn! (+1 point each)";
            if (window.duoAudio) window.duoAudio.playJoin();
        } else {
            msg.innerText = "Partner found more pairs! Rematch?";
            if (window.duoAudio) window.duoAudio.playPop();
        }
    } else if (data.result && (data.result.next_turn_id !== undefined || data.result.current_turn_id !== undefined)) {
        updateTurnUI(data.result.next_turn_id || data.result.current_turn_id);
    }
}

async function requestRematch(btn = null) {
    if (!btn && window.event && window.event.currentTarget) {
        btn = window.event.currentTarget;
    }
    if (btn && window.duoCommon) {
        window.duoCommon.setButtonLoading(btn, true, 'Preparing...');
    }
    try {
        const res = await fetch('/api/games/rematch.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ uuid: sessionUuid })
        });
        const data = await res.json();
        if (data.success) {
            if (data.data.redirect) {
                window.location.href = data.data.redirect;
            } else {
                isCompleted = false;
                document.getElementById('game-result-banner').classList.add('hidden');
                document.getElementById('match-toast').classList.add('hidden');
                if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
                handleMoveResult(data.data);
            }
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        }
    } catch (e) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
    }
}

async function loadState() {
    try {
        const res = await fetch(`/api/games/state.php?uuid=${sessionUuid}`);
        const data = await res.json();
        if (data.success && data.data.session && data.data.session.state) {
            const s = data.data.session;
            handleMoveResult({
                state: s.state,
                result: {
                    is_completed: s.status === 'completed',
                    winner_id: s.winner_id,
                    is_draw: s.is_draw,
                    next_turn_id: s.current_turn_id
                }
            });
            updateTurnUI(s.current_turn_id);
        }
    } catch (e) {}
}

if (window.duoRealtime) {
    window.duoRealtime.subscribe(`game-${sessionUuid}`);

    window.duoRealtime.on('game.joined', (data) => {
        if (!data || !data.uuid || data.uuid === sessionUuid) {
            const overlay = document.getElementById('waiting-overlay');
            if (overlay) overlay.classList.add('hidden');
            const board = document.getElementById('game-board-container');
            if (board) board.classList.remove('opacity-40', 'pointer-events-none');
            if (window.duoAudio) window.duoAudio.playJoin();
            if (window.duoCommon) window.duoCommon.showToast('Partner joined! Match started!', 'success');
            loadState();
        }
    });

    window.duoRealtime.on('game.move', (payload) => {
        if (payload.uuid === sessionUuid) {
            handleMoveResult({ state: payload.state, result: payload });
        }
    });
}

loadState();

// Synchronize state every 1.5 seconds as a foolproof fallback
const gameSyncInterval = setInterval(() => {
    if (!isCompleted) {
        loadState();
    } else {
        clearInterval(gameSyncInterval);
    }
}, 1500);
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
