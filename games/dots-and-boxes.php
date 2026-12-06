<?php
/**
 * DUO PLAY - Game 5: Dots and Boxes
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
    if ($active && $active['game_slug'] === 'dots-and-boxes') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('dots-and-boxes', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/dots-and-boxes.php?session=' . $uuid);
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

$pageTitle = 'Dots & Boxes';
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
                    <span class="text-emerald-400"><?= getGameSvg('dots-and-boxes', 'w-4 h-4') ?></span>
                    Dots & Boxes
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">1 pt / Box · Winner +3 bonus pts</span>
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

    <!-- Players & Score Indicator -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Player 1 (Olamilekan) -->
        <div id="player-card-1" class="glass-card p-3 rounded-2xl border text-center transition-all bg-[#0d1410]/90 <?= $session['current_turn_id'] === 1 ? 'border-emerald-500/80 shadow-lg shadow-emerald-950/60 active-turn-ring' : 'border-slate-800 opacity-70' ?>">
            <div class="flex items-center justify-center gap-2">
                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[10px]">O</div>
                <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($session['player1_name']) ?></span>
            </div>
            <div class="text-2xl font-black text-emerald-400 mt-1">
                <span id="score-p1">0</span> <span class="text-[10px] text-slate-400 font-medium">Boxes</span>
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
            <div class="text-2xl font-black text-amber-400 mt-1">
                <span id="score-p2">0</span> <span class="text-[10px] text-slate-400 font-medium">Boxes</span>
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

    <!-- Bonus Turn Banner Toast -->
    <div id="bonus-turn-banner" class="hidden glass-card p-2 rounded-2xl border border-emerald-500/40 bg-emerald-950/40 text-center animate-pulse">
        <span class="text-xs font-black text-emerald-300">
            Box Claimed! Bonus Turn Granted!
        </span>
    </div>

    <!-- 3x3 Dots & Boxes Board (SVG + DOM interactive lines) -->
    <div id="game-board-container" class="<?= $session['status'] === 'waiting' ? 'opacity-40 pointer-events-none' : '' ?> glass-card p-4 rounded-3xl border border-emerald-500/20 shadow-2xl flex-1 flex flex-col items-center justify-center bg-[#0d1410]/90">
        
        <div class="relative w-72 h-72 bg-[#070A08] rounded-2xl p-4 border border-slate-800 shadow-inner">
            
            <!-- 9 Box Claim Overlays -->
            <?php for ($r = 0; $r < 3; $r++): ?>
                <?php for ($c = 0; $c < 3; $c++): ?>
                    <?php $bIdx = $r * 3 + $c; ?>
                    <div id="box-<?= $bIdx ?>" class="absolute flex flex-col items-center justify-center rounded-xl text-xl font-black transition-all"
                         style="top: <?= 18 + $r * 76 ?>px; left: <?= 18 + $c * 76 ?>px; width: 68px; height: 68px;">
                        <!-- Player monogram badge inside -->
                    </div>
                <?php endfor; ?>
            <?php endfor; ?>

            <!-- Horizontal Lines (4 rows of 3 = 12 lines) -->
            <?php for ($r = 0; $r < 4; $r++): ?>
                <?php for ($c = 0; $c < 3; $c++): ?>
                    <?php $hIdx = $r * 3 + $c; ?>
                    <button type="button" onclick="clickLine('h', <?= $hIdx ?>)" id="line-h-<?= $hIdx ?>" class="absolute bg-slate-800 hover:bg-emerald-500/60 rounded-full transition-all active:scale-95 cursor-pointer touch-manipulation"
                            style="top: <?= 12 + $r * 76 ?>px; left: <?= 20 + $c * 76 ?>px; width: 64px; height: 8px;">
                    </button>
                <?php endfor; ?>
            <?php endfor; ?>

            <!-- Vertical Lines (3 rows of 4 = 12 lines) -->
            <?php for ($r = 0; $r < 3; $r++): ?>
                <?php for ($c = 0; $c < 4; $c++): ?>
                    <?php $vIdx = $r * 4 + $c; ?>
                    <button type="button" onclick="clickLine('v', <?= $vIdx ?>)" id="line-v-<?= $vIdx ?>" class="absolute bg-slate-800 hover:bg-emerald-500/60 rounded-full transition-all active:scale-95 cursor-pointer touch-manipulation"
                            style="top: <?= 20 + $r * 76 ?>px; left: <?= 12 + $c * 76 ?>px; width: 8px; height: 64px;">
                    </button>
                <?php endfor; ?>
            <?php endfor; ?>

            <!-- 16 Dots (4 rows of 4) -->
            <?php for ($r = 0; $r < 4; $r++): ?>
                <?php for ($c = 0; $c < 4; $c++): ?>
                    <div class="absolute w-4 h-4 rounded-full bg-slate-400 border-2 border-emerald-500/60 shadow-md pointer-events-none z-10"
                         style="top: <?= 8 + $r * 76 ?>px; left: <?= 8 + $c * 76 ?>px;">
                    </div>
                <?php endfor; ?>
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

function renderBoard(state) {
    if (!state) return;

    // Horizontal lines
    if (state.h_lines) {
        state.h_lines.forEach((p, idx) => {
            const el = document.getElementById(`line-h-${idx}`);
            if (el) {
                if (p === 1) {
                    el.className = 'absolute bg-emerald-500 shadow-md shadow-emerald-500/50 rounded-full pointer-events-none';
                } else if (p === 2) {
                    el.className = 'absolute bg-amber-500 shadow-md shadow-amber-500/50 rounded-full pointer-events-none';
                } else {
                    el.className = 'absolute bg-slate-800 hover:bg-emerald-500/60 rounded-full transition-all active:scale-95 cursor-pointer touch-manipulation';
                }
            }
        });
    }

    // Vertical lines
    if (state.v_lines) {
        state.v_lines.forEach((p, idx) => {
            const el = document.getElementById(`line-v-${idx}`);
            if (el) {
                if (p === 1) {
                    el.className = 'absolute bg-emerald-500 shadow-md shadow-emerald-500/50 rounded-full pointer-events-none';
                } else if (p === 2) {
                    el.className = 'absolute bg-amber-500 shadow-md shadow-amber-500/50 rounded-full pointer-events-none';
                } else {
                    el.className = 'absolute bg-slate-800 hover:bg-emerald-500/60 rounded-full transition-all active:scale-95 cursor-pointer touch-manipulation';
                }
            }
        });
    }

    // Boxes
    if (state.boxes) {
        state.boxes.forEach((p, idx) => {
            const el = document.getElementById(`box-${idx}`);
            if (el) {
                if (p === 1) {
                    el.className = 'absolute flex flex-col items-center justify-center rounded-xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 font-black shadow-inner animate-fade-in';
                    el.innerHTML = '<span class="text-base font-extrabold text-emerald-400">O</span><span class="text-[8px] uppercase tracking-wider font-bold text-emerald-300"><?= htmlspecialchars($session['player1_name']) ?></span>';
                } else if (p === 2) {
                    el.className = 'absolute flex flex-col items-center justify-center rounded-xl bg-amber-500/20 border border-amber-500/40 text-amber-300 font-black shadow-inner animate-fade-in';
                    el.innerHTML = '<span class="text-base font-extrabold text-amber-400">A</span><span class="text-[8px] uppercase tracking-wider font-bold text-amber-300"><?= htmlspecialchars($session['player2_name']) ?></span>';
                } else {
                    el.className = 'absolute flex flex-col items-center justify-center rounded-xl';
                    el.innerHTML = '';
                }
            }
        });
    }

    document.getElementById('score-p1').innerText = state.score_p1 || 0;
    document.getElementById('score-p2').innerText = state.score_p2 || 0;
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

async function clickLine(type, index) {
    if (isCompleted) return;
    if (currentTurn !== window.DUO_CURRENT_USER_ID) {
        window.duoCommon.showToast("It's your partner's turn!");
        return;
    }

    if (window.duoAudio) window.duoAudio.playMove();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'line',
                move_data: { line_type: type, index: index }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        } else {
            window.duoCommon.showToast(data.error || 'Invalid line');
        }
    } catch (e) {}
}

function handleMoveResult(data) {
    const state = data.state;
    renderBoard(state);

    if (data.result && data.result.completed_boxes > 0) {
        const banner = document.getElementById('bonus-turn-banner');
        banner.classList.remove('hidden');
        if (window.duoAudio) window.duoAudio.playWin();
        setTimeout(() => banner.classList.add('hidden'), 2500);
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "You Claimed Most Boxes! (+3 bonus points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else if (data.result.is_draw) {
            msg.innerText = "Equal Boxes Claimed - Draw!";
            if (window.duoAudio) window.duoAudio.playJoin();
        } else {
            msg.innerText = "Partner claimed more boxes! Rematch?";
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
                document.getElementById('bonus-turn-banner').classList.add('hidden');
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
