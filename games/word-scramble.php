<?php
/**
 * DUO PLAY - Game 6: Word Scramble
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
    if ($active && $active['game_slug'] === 'word-scramble') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('word-scramble', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/word-scramble.php?session=' . $uuid);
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

$pageTitle = 'Word Scramble';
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
                    <span class="text-emerald-400"><?= getGameSvg('word-scramble', 'w-4 h-4') ?></span>
                    Word Scramble
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">Speed Race · 3 Rounds</span>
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

    <!-- Scores & Timer Bar -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between text-center bg-[#0d1410]/90">
        <div class="text-left">
            <div class="flex items-center gap-1.5 mb-0.5">
                <div class="w-4 h-4 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[8px]">O</div>
                <span class="text-[10px] text-emerald-400 font-bold truncate max-w-[90px]"><?= htmlspecialchars($session['player1_name']) ?></span>
            </div>
            <div id="score-p1" class="text-xl font-black text-white">0 pts</div>
        </div>

        <div class="flex flex-col items-center">
            <div class="flex items-center gap-2">
                <span id="round-badge" class="px-2.5 py-0.5 rounded-full bg-slate-900 border border-slate-800 text-xs font-black text-white">Round 1 / 3</span>
                <span id="timer-badge" class="px-2 py-0.5 rounded-full bg-emerald-950/60 border border-emerald-500/40 text-[11px] font-black text-emerald-300 flex items-center gap-1">
                    <svg class="w-3 h-3 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>45s</span>
                </span>
            </div>
            <span class="text-[9px] text-slate-400 mt-0.5">First correct answer wins round</span>
        </div>

        <div class="text-right">
            <div class="flex items-center justify-end gap-1.5 mb-0.5">
                <span class="text-[10px] text-amber-400 font-bold truncate max-w-[90px]"><?= htmlspecialchars($session['player2_name']) ?></span>
                <div class="w-4 h-4 rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-[8px]">A</div>
            </div>
            <div id="score-p2" class="text-xl font-black text-white">0 pts</div>
        </div>
    </div>

    <!-- Scrambled Word Card -->
    <div id="scramble-card" class="glass-card p-6 rounded-3xl border border-emerald-500/20 space-y-5 text-center flex-1 flex flex-col justify-center shadow-xl bg-[#0d1410]/90">
        
        <div>
            <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-widest">Unscramble This Word</span>
            <div id="scrambled-letters-container" class="flex items-center justify-center gap-2 flex-wrap mt-3">
                <!-- Letter badges rendered dynamically -->
            </div>
        </div>

        <!-- Hint Box -->
        <div id="hint-box" class="hidden bg-[#070A08] p-3 rounded-2xl border border-emerald-500/30 text-xs text-emerald-300 animate-fade-in shadow-inner">
            <span class="font-bold text-emerald-400">Hint:</span> <span id="hint-text">Hint description</span>
        </div>

        <!-- Word Guess Input Form -->
        <form id="scramble-form" class="space-y-3 max-w-xs mx-auto w-full">
            <div class="flex gap-2">
                <input type="text" id="guess-input" placeholder="Type word..." autocomplete="off" autocapitalize="characters" class="flex-1 bg-slate-900 border border-slate-800 focus:border-emerald-500 rounded-2xl px-4 py-3 text-center text-sm font-black tracking-widest text-white uppercase focus:outline-none transition-all shadow-inner">
                <button type="submit" class="px-4 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs shadow-lg active:scale-95 transition-all">
                    Submit
                </button>
            </div>

            <div class="flex items-center justify-center gap-3">
                <button type="button" onclick="revealHint()" id="hint-btn" class="text-[11px] text-slate-400 hover:text-emerald-400 font-semibold transition-colors flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a6 6 0 0 0-6 6c0 2.2 1.2 4.1 3 5.1V16a1 1 0 0 0 1 1h4a1 1 0 0 0 1-1v-2.9c1.8-1 3-2.9 3-5.1a6 6 0 0 0-6-6Z"/><path d="M9 21h6"/></svg>
                    <span>Need a Hint? (-1 pt penalty)</span>
                </button>
            </div>
        </form>

        <div id="round-feedback" class="text-xs font-semibold text-slate-300 min-h-[20px] transition-all">
            First correct answer claims the round!
        </div>

    </div>

    <!-- Round Solved Interstitial Banner -->
    <div id="round-solved-banner" class="hidden glass-card p-4 rounded-2xl border border-emerald-500/40 bg-emerald-950/40 text-center space-y-1 animate-bounce">
        <div id="solved-announcement" class="text-xs font-black text-emerald-300">
            Solved by Player!
        </div>
        <div class="text-[10px] text-slate-300">Next round starting in 2 seconds...</div>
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
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;
let timerSeconds = 45;
let timerInterval = null;

function renderWord(scrambled) {
    const container = document.getElementById('scrambled-letters-container');
    container.innerHTML = '';
    if (!scrambled) return;
    scrambled.split('').forEach(char => {
        const span = document.createElement('span');
        span.className = 'w-10 h-10 rounded-xl bg-emerald-950/60 border border-emerald-500/40 flex items-center justify-center text-lg font-black text-emerald-200 shadow-lg';
        span.innerText = char;
        container.appendChild(span);
    });
}

function startTimer() {
    clearInterval(timerInterval);
    timerSeconds = 45;
    const badge = document.getElementById('timer-badge');
    badge.innerHTML = `<svg class="w-3 h-3 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>${timerSeconds}s</span>`;
    timerInterval = setInterval(() => {
        if (isCompleted) {
            clearInterval(timerInterval);
            return;
        }
        timerSeconds--;
        badge.innerHTML = `<svg class="w-3 h-3 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>${timerSeconds}s</span>`;
        if (timerSeconds <= 0) {
            clearInterval(timerInterval);
            badge.innerText = `Time up!`;
        }
    }, 1000);
}

document.getElementById('scramble-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (isCompleted) return;
    const inp = document.getElementById('guess-input');
    const guess = inp.value.trim().toUpperCase();
    if (!guess) return;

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
            if (data.data.result && data.data.result.is_correct === false) {
                const form = document.getElementById('scramble-form');
                form.classList.add('animate-shake');
                document.getElementById('round-feedback').innerText = "Incorrect, try again!";
                document.getElementById('round-feedback').className = "text-xs font-bold text-rose-400 min-h-[20px]";
                if (window.duoAudio) window.duoAudio.playPop();
                setTimeout(() => form.classList.remove('animate-shake'), 600);
            } else {
                inp.value = '';
                handleMoveResult(data.data);
            }
        }
    } catch (err) {}
});

async function revealHint() {
    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'hint',
                move_data: {}
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

function handleMoveResult(data) {
    const state = data.state;
    renderWord(state.scrambled);

    document.getElementById('score-p1').innerText = `${state.score_p1 || 0} pts`;
    document.getElementById('score-p2').innerText = `${state.score_p2 || 0} pts`;
    document.getElementById('round-badge').innerText = `Round ${state.round || 1} / ${state.max_rounds || 3}`;

    if (state.revealed_hint) {
        document.getElementById('hint-box').classList.remove('hidden');
        document.getElementById('hint-text').innerText = state.hint || 'No hint available';
        document.getElementById('hint-btn').classList.add('opacity-40', 'pointer-events-none');
    } else {
        document.getElementById('hint-box').classList.add('hidden');
        document.getElementById('hint-btn').classList.remove('opacity-40', 'pointer-events-none');
    }

    if (data.result && data.result.is_round_solved && !data.result.is_completed) {
        const banner = document.getElementById('round-solved-banner');
        const ann = document.getElementById('solved-announcement');
        const solverName = (data.result.solver_id === 1) ? "<?= addslashes($session['player1_name']) ?>" : "<?= addslashes($session['player2_name']) ?>";
        ann.innerText = `${solverName} solved the word: "${data.result.solved_word}"!`;
        banner.classList.remove('hidden');

        if (window.duoAudio) window.duoAudio.playWin();

        setTimeout(() => {
            banner.classList.add('hidden');
            document.getElementById('round-feedback').innerText = "First correct answer claims the round!";
            document.getElementById('round-feedback').className = "text-xs font-semibold text-slate-300 min-h-[20px]";
            startTimer();
        }, 2200);
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        clearInterval(timerInterval);
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "Word Scramble Champion! (+3 points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else if (data.result.is_draw) {
            msg.innerText = "Match Drawn!";
        } else {
            msg.innerText = "Partner scored more points! Rematch?";
            if (window.duoAudio) window.duoAudio.playPop();
        }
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
                document.getElementById('round-solved-banner').classList.add('hidden');
                if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
                handleMoveResult(data.data);
                startTimer();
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
            if (s.state) {
                handleMoveResult({
                    state: s.state,
                    result: { is_completed: s.status === 'completed', winner_id: s.winner_id, is_draw: s.is_draw }
                });
            }
            if (!isCompleted) startTimer();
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
