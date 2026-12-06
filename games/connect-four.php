<?php
/**
 * DUO PLAY - Game 2: Connect Four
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
    if ($active && $active['game_slug'] === 'connect-four') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('connect-four', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/connect-four.php?session=' . $uuid);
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

$pageTitle = 'Connect Four';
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
                    <span class="text-emerald-400"><?= getGameSvg('connect-four', 'w-4 h-4') ?></span>
                    Connect Four
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">4 in a row · Win: +3 pts</span>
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

    <!-- Players & Turn Indicator -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Player 1 (Olamilekan) -->
        <div id="player-card-1" class="glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 <?= $session['current_turn_id'] === 1 ? 'border-emerald-500/80 shadow-lg shadow-emerald-950/60 active-turn-ring' : 'border-slate-800 opacity-70' ?>">
            <div class="flex items-center justify-center gap-2">
                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[10px]">O</div>
                <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($session['player1_name']) ?></span>
            </div>
            <div class="mt-1 flex items-center justify-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50 inline-block"></span>
                <span class="text-[10px] text-slate-400 font-semibold">Emerald Disc</span>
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
            <div class="mt-1 flex items-center justify-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50 inline-block"></span>
                <span class="text-[10px] text-slate-400 font-semibold">Amber Disc</span>
            </div>
            <div id="turn-badge-2" class="text-[10px] font-bold mt-1 <?= $session['current_turn_id'] === 2 ? 'text-amber-400' : 'text-slate-500' ?>">
                <?= $session['current_turn_id'] === 2 ? 'Your Turn' : 'Waiting...' ?>
            </div>
        </div>
    </div>

    <!-- Waiting For Partner Screen Overlay (if status = waiting) -->
    <div id="waiting-overlay" class="<?= $session['status'] === 'waiting' ? '' : 'hidden' ?> glass-panel p-6 rounded-3xl border border-emerald-500/30 text-center space-y-4 bg-[#0d1410]">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-950/60 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>
        <div class="space-y-1">
            <h3 class="text-base font-bold text-white">Waiting for <?= htmlspecialchars($session['initiator_id'] === $currentUserId ? $partner['display_name'] : 'you') ?> to join...</h3>
            <p class="text-xs text-slate-400">Your partner can join directly from their dashboard!</p>
        </div>
        <div class="w-7 h-7 mx-auto border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <!-- 7-Column Drop Indicators Bar -->
    <div id="drop-columns-bar" class="grid grid-cols-7 gap-1.5 px-2">
        <?php for ($col = 0; $col < 7; $col++): ?>
            <button type="button" onclick="dropDisc(<?= $col ?>)" class="py-2.5 rounded-xl bg-slate-900 border border-slate-800 hover:bg-emerald-950/60 hover:border-emerald-500/60 text-xs font-black text-slate-300 hover:text-emerald-400 transition-all active:scale-90 flex items-center justify-center shadow-md">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 5v14M19 12l-7 7-7-7"/>
                </svg>
            </button>
        <?php endfor; ?>
    </div>

    <!-- 7x6 Connect Four Board -->
    <div id="game-board-container" class="<?= $session['status'] === 'waiting' ? 'opacity-40 pointer-events-none' : '' ?> glass-card p-3 rounded-3xl border border-emerald-500/20 shadow-2xl bg-[#0d1410]/90 flex flex-col items-center">
        <div class="grid grid-cols-7 gap-1.5 w-full aspect-[7/6] p-2.5 bg-[#070A08] rounded-2xl border border-slate-800 shadow-inner">
            <?php for ($i = 0; $i < 42; $i++): ?>
                <div id="c4-slot-<?= $i ?>" class="c4-slot rounded-full aspect-square bg-[#0B100C] border border-slate-800/80 flex items-center justify-center transition-all shadow-inner">
                    <!-- Disc circle rendered dynamically -->
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Move History & Status -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/10 flex items-center justify-between text-xs text-slate-400 bg-[#0d1410]/70">
        <span id="move-history-text">No moves yet. Tap a column arrow to drop.</span>
        <span id="move-count-badge" class="px-2 py-0.5 rounded-full bg-slate-900 border border-slate-800 text-[10px] font-bold">0 moves</span>
    </div>

    <!-- Game Status / Result Bar -->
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

function renderBoard(board, winningSlots) {
    if (!board) return;
    for (let i = 0; i < 42; i++) {
        const slot = document.getElementById(`c4-slot-${i}`);
        const val = board[i];

        if (val === 1) {
            slot.className = 'c4-slot rounded-full aspect-square bg-emerald-500 border border-emerald-300 shadow-md shadow-emerald-500/50 flex items-center justify-center transition-all';
        } else if (val === 2) {
            slot.className = 'c4-slot rounded-full aspect-square bg-amber-500 border border-amber-300 shadow-md shadow-amber-500/50 flex items-center justify-center transition-all';
        } else {
            slot.className = 'c4-slot rounded-full aspect-square bg-[#0B100C] border border-slate-800/80 shadow-inner flex items-center justify-center';
        }

        if (winningSlots && winningSlots.includes(i)) {
            slot.classList.add('ring-4', 'ring-white', 'animate-pulse');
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

async function dropDisc(col) {
    if (isCompleted) return;
    if (currentTurn !== window.DUO_CURRENT_USER_ID) {
        window.duoCommon.showToast("It's your partner's turn!");
        return;
    }

    if (window.duoAudio) window.duoAudio.playPop();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'drop',
                move_data: { column: col }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        } else {
            window.duoCommon.showToast(data.error || 'Cannot drop disc in this column');
        }
    } catch (e) {
        console.error(e);
    }
}

function handleMoveResult(data) {
    const state = data.state;
    renderBoard(state.board, state.winning_slots);

    // Update move history
    if (state.move_history && state.move_history.length > 0) {
        const last = state.move_history[state.move_history.length - 1];
        const pName = (last.player_id === 1) ? "<?= addslashes($session['player1_name']) ?>" : "<?= addslashes($session['player2_name']) ?>";
        document.getElementById('move-history-text').innerText = `Last: ${pName} dropped into Column ${last.column + 1}`;
        document.getElementById('move-count-badge').innerText = `${state.move_history.length} moves`;
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.is_draw) {
            msg.innerText = "Connect Four Board Full - Match Drawn!";
            if (window.duoAudio) window.duoAudio.playJoin();
        } else if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "Connect Four! You Won! (+3 points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else {
            msg.innerText = "Partner connected four! Rematch?";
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
        if (data.success && data.data.session) {
            const s = data.data.session;
            if (s.status === 'active') {
                document.getElementById('waiting-overlay').classList.add('hidden');
                document.getElementById('game-board-container').classList.remove('opacity-40', 'pointer-events-none');
            }
            if (s.state) {
                handleMoveResult({ state: s.state, result: { is_completed: s.status === 'completed', winner_id: s.winner_id, is_draw: s.is_draw, next_turn_id: s.current_turn_id } });
            }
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
