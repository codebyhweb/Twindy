<?php
/**
 * DUO PLAY - Game 8: Draw & Guess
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
    if ($active && $active['game_slug'] === 'draw-and-guess') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('draw-and-guess', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/draw-and-guess.php?session=' . $uuid);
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

$state = json_decode($session['game_state'] ?? '{}', true);
$isArtist = ($state['artist_id'] ?? 1) === $currentUserId;

$pageTitle = 'Draw & Guess';
include dirname(__DIR__) . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-3 flex-1 flex flex-col w-full space-y-3">

    <!-- Header -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between bg-[#0d1410]/90">
        <div class="flex items-center gap-2.5">
            <a href="/" class="w-8 h-8 rounded-xl bg-slate-900 border border-emerald-500/30 flex items-center justify-center text-xs text-slate-300 hover:text-white transition-colors" title="Back to Dashboard">
                <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
            </a>
            <div>
                <h1 class="font-extrabold text-sm text-white flex items-center gap-1.5">
                    <span class="text-emerald-400"><?= getGameSvg('draw-and-guess', 'w-4 h-4') ?></span>
                    Draw & Guess
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">Live Canvas Streaming</span>
            </div>
        </div>

        <button onclick="requestRematch()" class="px-3 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-200 text-xs font-bold transition-all active:scale-95 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                <path d="M21 3v5h-5"/>
            </svg>
            <span>Swap Roles</span>
        </button>
    </div>

    <!-- Role, Prompt & Timer Banner -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between bg-[#0d1410]/90">
        <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Your Role</span>
            <div id="role-title" class="text-xs font-extrabold text-white flex items-center gap-1.5 mt-0.5">
                <span id="role-text"><?= $isArtist ? 'Artist (Draw)' : 'Guesser (Solve)' ?></span>
            </div>
        </div>

        <div class="text-center">
            <span id="timer-badge" class="px-2.5 py-0.5 rounded-full bg-emerald-950/60 border border-emerald-500/40 text-xs font-black text-emerald-300 flex items-center gap-1">
                <svg class="w-3 h-3 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>60s</span>
            </span>
        </div>

        <div class="text-right">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Secret Word</span>
            <div id="secret-word-display" class="text-sm font-black text-emerald-400">
                <?= $isArtist ? htmlspecialchars($state['secret_word'] ?? 'Heart') : '??? (' . strlen($state['secret_word'] ?? 'Heart') . ' letters)' ?>
            </div>
        </div>
    </div>

    <!-- HTML5 Drawing Canvas Card -->
    <div class="glass-card p-2 rounded-3xl border border-emerald-500/20 shadow-2xl relative flex flex-col items-center bg-[#0d1410]/90">
        <canvas id="drawing-canvas" width="340" height="260" class="w-full bg-[#070A08] rounded-2xl cursor-crosshair touch-none shadow-inner border border-slate-800"></canvas>
    </div>

    <!-- Drawing Tools (Visible for Artist only) -->
    <div id="artist-toolbar" class="<?= $isArtist ? '' : 'hidden' ?> glass-card p-2.5 rounded-2xl border border-emerald-500/20 flex items-center justify-between gap-2 shadow-lg bg-[#0d1410]/90">
        <!-- Color Palette -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
            <?php foreach (['#FFFFFF', '#10B981', '#F59E0B', '#3B82F6', '#EF4444', '#8B5CF6', '#EC4899', '#070A08'] as $c): ?>
                <button type="button" onclick="setStrokeColor('<?= $c ?>')" class="w-6 h-6 rounded-full border-2 <?= $c === '#070A08' ? 'border-dashed border-rose-400' : 'border-white/40' ?> hover:scale-110 active:scale-95 transition-transform" style="background-color: <?= $c ?>;" title="<?= $c === '#070A08' ? 'Eraser' : 'Color' ?>"></button>
            <?php endforeach; ?>
        </div>

        <!-- Brush Sizes & Clear -->
        <div class="flex items-center gap-1.5">
            <button onclick="setBrushSize(3)" class="px-2 py-1 rounded-lg bg-slate-800 text-[10px] font-bold text-white hover:bg-slate-700">S</button>
            <button onclick="setBrushSize(6)" class="px-2 py-1 rounded-lg bg-slate-800 text-[10px] font-bold text-white hover:bg-slate-700">M</button>
            <button onclick="setBrushSize(14)" class="px-2 py-1 rounded-lg bg-slate-800 text-[10px] font-bold text-white hover:bg-slate-700">L</button>
            <button onclick="clearCanvas()" class="px-2.5 py-1 rounded-xl bg-rose-600/30 border border-rose-500/30 text-rose-300 text-xs font-bold active:scale-95 transition-all">Clear</button>
        </div>
    </div>

    <!-- Live Guess Chat & Submission (For Guesser or both) -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 space-y-2 flex-1 shadow-lg bg-[#0d1410]/90">
        <div class="flex items-center justify-between text-[10px] font-bold text-slate-400 uppercase">
            <span>Live Guesses Stream</span>
            <span class="text-emerald-400">Type what you see</span>
        </div>

        <div id="guess-stream" class="h-20 overflow-y-auto space-y-1.5 text-xs p-2 bg-[#070A08] rounded-xl border border-slate-800">
            <!-- Guesses appear dynamically -->
            <div class="text-[11px] text-slate-500 italic">No guesses submitted yet...</div>
        </div>

        <form id="guess-form" class="flex gap-2">
            <input type="text" id="guess-input" placeholder="Type your guess..." autocomplete="off" class="flex-1 bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500 shadow-inner">
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold active:scale-95 shadow-md">
                Guess
            </button>
        </form>
    </div>

    <!-- Match Result Banner -->
    <div id="game-result-banner" class="hidden glass-card p-4 rounded-2xl border border-emerald-500/40 text-center space-y-3 bg-[#0d1410]">
        <div id="result-message" class="text-base font-black text-white">
            Word Solved!
        </div>
        <div class="flex items-center justify-center gap-2">
            <button onclick="requestRematch()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg active:scale-95 transition-all">
                Next Drawing (Swap Roles)
            </button>
            <a href="/" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-semibold">
                Back to Lobby
            </a>
        </div>
    </div>

</main>

<script>
const sessionUuid = "<?= $session['uuid'] ?>";
const canvas = document.getElementById('drawing-canvas');
const ctx = canvas.getContext('2d');
let isDrawing = false;
let strokeColor = '#FFFFFF';
let strokeWidth = 5;
let lastX = 0;
let lastY = 0;
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;
let amIArtist = <?= $isArtist ? 'true' : 'false' ?>;
let strokeBatch = [];
let batchTimeout = null;
let timerSeconds = 60;
let timerInterval = null;

function setStrokeColor(c) { strokeColor = c; }
function setBrushSize(s) { strokeWidth = s; }

function getPos(e) {
    const rect = canvas.getBoundingClientRect();
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const clientY = e.touches ? e.touches[0].clientY : e.clientY;
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;
    return {
        x: (clientX - rect.left) * scaleX,
        y: (clientY - rect.top) * scaleY
    };
}

function startStroke(e) {
    if (!amIArtist || isCompleted) return;
    isDrawing = true;
    const pos = getPos(e);
    lastX = pos.x;
    lastY = pos.y;
}

function drawStroke(e) {
    if (!isDrawing || !amIArtist || isCompleted) return;
    const pos = getPos(e);

    ctx.beginPath();
    ctx.moveTo(lastX, lastY);
    ctx.lineTo(pos.x, pos.y);
    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = strokeWidth;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.stroke();

    const seg = {
        x1: Math.round(lastX),
        y1: Math.round(lastY),
        x2: Math.round(pos.x),
        y2: Math.round(pos.y),
        color: strokeColor,
        size: strokeWidth
    };

    strokeBatch.push(seg);
    lastX = pos.x;
    lastY = pos.y;

    if (!batchTimeout) {
        batchTimeout = setTimeout(flushStrokes, 150);
    }
}

function endStroke() {
    if (!isDrawing) return;
    isDrawing = false;
    flushStrokes();
}

async function flushStrokes() {
    clearTimeout(batchTimeout);
    batchTimeout = null;
    if (strokeBatch.length === 0) return;

    const payload = strokeBatch.slice();
    strokeBatch = [];

    try {
        await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'stroke',
                move_data: { stroke: payload }
            })
        });
    } catch (e) {}
}

async function clearCanvas() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    try {
        await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'clear',
                move_data: {}
            })
        });
    } catch (e) {}
}

function applyStrokes(strokes) {
    if (!strokes || !Array.isArray(strokes)) return;
    strokes.forEach(s => {
        ctx.beginPath();
        ctx.moveTo(s.x1, s.y1);
        ctx.lineTo(s.x2, s.y2);
        ctx.strokeStyle = s.color || '#FFFFFF';
        ctx.lineWidth = s.size || 5;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.stroke();
    });
}

canvas.addEventListener('mousedown', startStroke);
canvas.addEventListener('mousemove', drawStroke);
window.addEventListener('mouseup', endStroke);

canvas.addEventListener('touchstart', (e) => { e.preventDefault(); startStroke(e); }, { passive: false });
canvas.addEventListener('touchmove', (e) => { e.preventDefault(); drawStroke(e); }, { passive: false });
window.addEventListener('touchend', endStroke);

document.getElementById('guess-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (isCompleted) return;
    const inp = document.getElementById('guess-input');
    const guess = inp.value.trim();
    if (!guess) return;
    inp.value = '';

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'guess',
                move_data: { guess: guess }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (err) {}
});

function handleMoveResult(data) {
    const state = data.state;
    amIArtist = (state.artist_id === window.DUO_CURRENT_USER_ID);

    document.getElementById('role-text').innerText = amIArtist ? 'Artist (Draw)' : 'Guesser (Solve)';
    document.getElementById('artist-toolbar').className = amIArtist ? 'glass-card p-2.5 rounded-2xl border border-emerald-500/20 flex items-center justify-between gap-2 shadow-lg bg-[#0d1410]/90' : 'hidden';

    if (amIArtist) {
        document.getElementById('secret-word-display').innerText = state.secret_word || 'Heart';
    } else {
        document.getElementById('secret-word-display').innerText = `??? (${(state.secret_word || 'Heart').length} letters)`;
    }

    if (state.guesses && state.guesses.length > 0) {
        const stream = document.getElementById('guess-stream');
        stream.innerHTML = state.guesses.map(g => {
            const isMe = g.guesser_id === window.DUO_CURRENT_USER_ID;
            return `<div class="p-1 rounded-lg ${isMe ? 'bg-emerald-950/40 text-emerald-200' : 'bg-slate-900 text-slate-300'}"><span class="font-bold">${isMe ? 'You' : 'Partner'}:</span> ${g.guess}</div>`;
        }).join('');
        stream.scrollTop = stream.scrollHeight;
    }

    if (state.strokes) {
        applyStrokes(state.strokes);
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        clearInterval(timerInterval);
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        msg.innerText = `Correct! Word was "${data.result.secret_word || state.secret_word}"! Both get +3 points!`;
        if (window.duoAudio) window.duoAudio.playWin();
        window.duoReactions.spawnParticles('🎉', 16);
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
        if (data.success && data.data && data.data.redirect) {
            window.location.href = data.data.redirect;
        } else {
            isCompleted = false;
            document.getElementById('game-result-banner').classList.add('hidden');
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
            loadState();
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
            if (s.state) {
                handleMoveResult({ state: s.state, result: { is_completed: s.status === 'completed', secret_word: s.state.secret_word } });
            }
        }
    } catch (e) {}
}

if (window.duoRealtime) {
    window.duoRealtime.subscribe(`game-${sessionUuid}`);

    window.duoRealtime.on('game.joined', (data) => {
        if (!data || !data.uuid || data.uuid === sessionUuid) {
            const overlay = document.getElementById('waiting-overlay');
            if (overlay) overlay.classList.add('hidden');
            if (window.duoAudio) window.duoAudio.playJoin();
            if (window.duoCommon) window.duoCommon.showToast('Partner joined! Match started!', 'success');
            loadState();
        }
    });

    window.duoRealtime.on('game.move', (payload) => {
        if (payload.uuid === sessionUuid) {
            if (payload.stroke && !amIArtist) {
                applyStrokes(payload.stroke);
            } else if (payload.cleared) {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            } else {
                handleMoveResult({ state: payload.state, result: payload });
            }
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
