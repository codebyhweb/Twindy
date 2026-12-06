<?php
/**
 * DUO PLAY - Game 1: Tic-Tac-Toe
 * Redesigned with mature Emerald & Amber styling and clean vector SVG icons.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/game-engine.php';

$currentUserId = Auth::getCurrentUserId();
$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();

$uuid = sanitizeText($_GET['session'] ?? '');
if (empty($uuid)) {
    // Create or find active
    $active = GameEngine::getActiveOrWaitingSession();
    if ($active && $active['game_slug'] === 'tic-tac-toe') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('tic-tac-toe', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/tic-tac-toe.php?session=' . $uuid);
    exit;
}

$session = GameEngine::getSessionByUuid($uuid);
if (!$session) {
    header('Location: /');
    exit;
}

// Auto-join if waiting and current user is not initiator
if ($session['status'] === 'waiting' && $session['initiator_id'] !== $currentUserId) {
    $session = GameEngine::joinSession($uuid, $currentUserId);
}

$pageTitle = 'Tic-Tac-Toe';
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
                    <span class="text-emerald-400"><?= getGameSvg('tic-tac-toe', 'w-4 h-4') ?></span>
                    Tic-Tac-Toe
                </h1>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span id="mode-badge" onclick="toggleMode()" class="cursor-pointer text-[10px] px-2 py-0.5 rounded-full bg-emerald-950/60 text-emerald-300 font-bold border border-emerald-500/30 hover:bg-emerald-900/40 transition-all">
                        Best of 3
                    </span>
                    <span class="text-[10px] text-slate-400">Win: +3 pts</span>
                </div>
            </div>
        </div>

        <!-- Rematch / Reset -->
        <button onclick="requestRematch()" class="px-3 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-200 text-xs font-bold transition-all active:scale-95 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                <path d="M21 3v5h-5"/>
            </svg>
            <span>Reset</span>
        </button>
    </div>

    <!-- Series Score & Round Status Bar -->
    <div class="glass-card p-2.5 rounded-2xl border border-emerald-500/20 flex items-center justify-between text-xs font-bold bg-[#0d1410]/80">
        <div class="flex items-center gap-2">
            <span class="text-emerald-400"><?= htmlspecialchars($session['player1_name']) ?></span>
            <span id="rounds-p1" class="px-2 py-0.5 rounded-lg bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 font-black text-sm">0</span>
        </div>

        <div id="round-indicator" class="text-[11px] text-slate-300 bg-slate-900/90 px-3 py-1 rounded-xl border border-slate-800 font-extrabold">
            Round 1 of 3
        </div>

        <div class="flex items-center gap-2">
            <span id="rounds-p2" class="px-2 py-0.5 rounded-lg bg-amber-500/20 border border-amber-500/40 text-amber-300 font-black text-sm">0</span>
            <span class="text-amber-400"><?= htmlspecialchars($session['player2_name']) ?></span>
        </div>
    </div>

    <!-- Players & Turn Indicator -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Player 1 (Olamilekan) -->
        <div id="player-card-1" class="glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 <?= $session['current_turn_id'] === 1 ? 'border-emerald-500/80 shadow-lg shadow-emerald-950/60 active-turn-ring' : 'border-slate-800 opacity-70' ?>">
            <div class="flex items-center justify-center gap-2">
                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[10px]">O</div>
                <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($session['player1_name']) ?></span>
            </div>
            <div class="mt-1 flex items-center justify-center gap-1">
                <span class="text-base font-black text-emerald-400">X</span>
                <span class="text-[10px] text-slate-400 font-semibold">(P1)</span>
            </div>
            <div id="turn-badge-1" class="text-[10px] font-bold mt-1 <?= $session['current_turn_id'] === 1 ? 'text-emerald-400' : 'text-slate-500' ?>">
                <?= $session['current_turn_id'] === 1 ? 'Current Turn' : 'Waiting...' ?>
            </div>
        </div>

        <!-- Player 2 (Adunni) -->
        <div id="player-card-2" class="glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 <?= $session['current_turn_id'] === 2 ? 'border-amber-500/80 shadow-lg shadow-amber-950/60 active-turn-ring' : 'border-slate-800 opacity-70' ?>">
            <div class="flex items-center justify-center gap-2">
                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-[10px]">A</div>
                <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($session['player2_name']) ?></span>
            </div>
            <div class="mt-1 flex items-center justify-center gap-1">
                <span class="text-base font-black text-amber-400">O</span>
                <span class="text-[10px] text-slate-400 font-semibold">(P2)</span>
            </div>
            <div id="turn-badge-2" class="text-[10px] font-bold mt-1 <?= $session['current_turn_id'] === 2 ? 'text-amber-400' : 'text-slate-500' ?>">
                <?= $session['current_turn_id'] === 2 ? 'Current Turn' : 'Waiting...' ?>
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
            <p class="text-xs text-slate-400">As soon as your partner opens the game, it starts immediately.</p>
        </div>
        <div class="w-7 h-7 mx-auto border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <!-- Round Interstitial Notice -->
    <div id="round-notice" class="hidden glass-card p-3 rounded-2xl border border-emerald-500/40 text-center animate-fade-in bg-emerald-950/40">
        <div id="round-notice-text" class="text-xs font-extrabold text-emerald-300">
            Round completed! Starting next round...
        </div>
    </div>

    <!-- 3x3 Tic-Tac-Toe Board -->
    <div id="game-board-container" class="<?= $session['status'] === 'waiting' ? 'opacity-40 pointer-events-none' : '' ?> glass-card p-4 rounded-3xl border border-emerald-500/20 flex-1 flex flex-col items-center justify-center shadow-2xl bg-[#0d1410]/90">
        <div class="grid grid-cols-3 gap-3 w-full max-w-[320px] aspect-square">
            <?php for ($i = 0; $i < 9; $i++): ?>
                <button type="button" onclick="makeMove(<?= $i ?>)" id="cell-<?= $i ?>" class="ttt-cell rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/50 flex items-center justify-center text-4xl font-black shadow-inner transition-all active:scale-90">
                    <!-- Value filled dynamically -->
                </button>
            <?php endfor; ?>
        </div>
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
let currentGameMode = "best_of_3";

function renderBoard(board, winningLine) {
    for (let i = 0; i < 9; i++) {
        const cell = document.getElementById(`cell-${i}`);
        const val = board ? board[i] : null;
        cell.innerText = val || '';
        
        if (val === 'X') {
            cell.className = 'ttt-cell rounded-2xl bg-slate-900 border border-emerald-500/50 text-emerald-400 flex items-center justify-center text-4xl font-black shadow-inner transition-all';
        } else if (val === 'O') {
            cell.className = 'ttt-cell rounded-2xl bg-slate-900 border border-amber-500/50 text-amber-400 flex items-center justify-center text-4xl font-black shadow-inner transition-all';
        } else {
            cell.className = 'ttt-cell rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/50 flex items-center justify-center text-4xl font-black shadow-inner transition-all active:scale-90';
        }

        if (winningLine && winningLine.includes(i)) {
            cell.classList.add('bg-emerald-500/20', 'border-emerald-400', 'animate-pulse');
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
        badge2.innerText = (window.DUO_CURRENT_USER_ID === 2) ? "Waiting for move" : "Adunni";
        badge2.className = 'text-[10px] font-bold mt-1 text-slate-500';
    } else {
        card2.className = 'glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 border-amber-500/80 shadow-lg shadow-amber-950/60 active-turn-ring';
        card1.className = 'glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 border-slate-800 opacity-70';
        badge2.innerText = (window.DUO_CURRENT_USER_ID === 2) ? 'Your Turn' : "Adunni's Turn";
        badge2.className = 'text-[10px] font-bold mt-1 text-amber-400';
        badge1.innerText = (window.DUO_CURRENT_USER_ID === 1) ? "Waiting for move" : "Olamilekan";
        badge1.className = 'text-[10px] font-bold mt-1 text-slate-500';
    }
}

async function toggleMode() {
    const nextMode = currentGameMode === 'best_of_3' ? 'single' : 'best_of_3';
    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'set_mode',
                move_data: { mode: nextMode }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

async function makeMove(cellIndex) {
    if (isCompleted) return;
    if (currentTurn !== window.DUO_CURRENT_USER_ID) {
        window.duoCommon.showToast("It's your partner's turn!");
        return;
    }

    if (window.duoAudio) window.duoAudio.playTap();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'place_symbol',
                move_data: { index: cellIndex }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        } else {
            if (data.error) window.duoCommon.showToast(data.error);
        }
    } catch (e) {
        console.error(e);
    }
}

function handleMoveResult(data) {
    if (!data.state) return;
    const st = data.state;

    currentGameMode = st.mode || 'best_of_3';
    document.getElementById('mode-badge').innerText = (currentGameMode === 'best_of_3') ? 'Best of 3' : 'Single Round';

    document.getElementById('rounds-p1').innerText = (st.rounds_p1 !== undefined ? st.rounds_p1 : (st.rounds_won_p1 || 0));
    document.getElementById('rounds-p2').innerText = (st.rounds_p2 !== undefined ? st.rounds_p2 : (st.rounds_won_p2 || 0));
    document.getElementById('round-indicator').innerText = `Round ${st.current_round || 1} of ${currentGameMode === 'best_of_3' ? 3 : 1}`;

    renderBoard(st.board, data.result ? data.result.winning_line : null);

    if (data.result && data.result.round_winner_id) {
        if (window.duoAudio) window.duoAudio.playScore();
        const notice = document.getElementById('round-notice');
        const noticeText = document.getElementById('round-notice-text');
        noticeText.innerText = (data.result.round_winner_id === 1 ? '<?= htmlspecialchars($session['player1_name']) ?>' : '<?= htmlspecialchars($session['player2_name']) ?>') + ' won this round!';
        notice.classList.remove('hidden');

        setTimeout(async () => {
            notice.classList.add('hidden');
            if (!data.result.is_completed && window.DUO_CURRENT_USER_ID === 1) {
                try {
                    const res = await fetch('/api/games/move.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            uuid: sessionUuid,
                            move_type: 'next_round',
                            move_data: {}
                        })
                    });
                    const d = await res.json();
                    if (d.success && d.data) handleMoveResult(d.data);
                } catch (e) {}
            }
        }, 2200);
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.is_draw) {
            msg.innerText = "Match Drawn! Both players get +1 point.";
            if (window.duoAudio) window.duoAudio.playJoin();
        } else if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "You Won the Match! (+3 points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else {
            msg.innerText = "Partner won this match! Rematch?";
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
                document.getElementById('round-notice').classList.add('hidden');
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

// Initial state load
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

// Realtime listeners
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
