<?php
/**
 * DUO PLAY - Game 10: Truth or Dare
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
    if ($active && $active['game_slug'] === 'truth-or-dare') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('truth-or-dare', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/truth-or-dare.php?session=' . $uuid);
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

$pageTitle = 'Truth or Dare';
include dirname(__DIR__) . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-4 flex-1 flex flex-col w-full space-y-4">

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
                    <span class="text-emerald-400"><?= getGameSvg('truth-or-dare', 'w-4 h-4') ?></span>
                    Truth or Dare
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">Romantic, Funny & Spicy Challenges</span>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <button onclick="openCustomChallengeModal()" class="px-2.5 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-200 text-xs font-bold transition-all active:scale-95 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Add Challenge</span>
            </button>
            <button onclick="requestRematch()" class="px-2.5 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-bold transition-all active:scale-95 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                <span>Reset</span>
            </button>
        </div>
    </div>

    <!-- Target Player Indicator -->
    <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between shadow-lg bg-[#0d1410]/90">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-xs">
                ✦
            </div>
            <div>
                <span class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider">Current Target</span>
                <div id="target-player-name" class="text-xs font-black text-white">
                    <?= htmlspecialchars($session['player1_name']) ?>'s Turn to Choose!
                </div>
            </div>
        </div>

        <div id="challenges-done-badge" class="px-3 py-1 rounded-full bg-slate-900 border border-slate-800 text-xs font-bold text-slate-300">
            0 / 5 Done
        </div>
    </div>

    <!-- Choice Picker (Truth vs Dare) -->
    <div id="choice-picker" class="glass-card p-6 rounded-3xl border border-emerald-500/20 text-center space-y-5 flex-1 flex flex-col justify-center shadow-xl bg-[#0d1410]/90">
        
        <div>
            <h2 class="text-base font-extrabold text-white">Choose Your Challenge</h2>
            <p class="text-xs text-slate-400 mt-1">Pick Truth to reveal a thought, or Dare for a playful adventure!</p>
        </div>

        <div class="grid grid-cols-2 gap-4 max-w-xs mx-auto w-full">
            <button onclick="pickChallenge('truth')" class="p-5 rounded-2xl bg-emerald-950/40 border border-emerald-500/40 hover:border-emerald-400 hover:scale-105 active:scale-95 transition-all text-center space-y-2 shadow-xl group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-emerald-900/40 flex items-center justify-center text-emerald-400 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <div class="font-black text-sm text-white">TRUTH</div>
                <div class="text-[10px] text-emerald-300">Heartfelt & Deep</div>
            </button>

            <button onclick="pickChallenge('dare')" class="p-5 rounded-2xl bg-amber-950/30 border border-amber-500/40 hover:border-amber-400 hover:scale-105 active:scale-95 transition-all text-center space-y-2 shadow-xl group">
                <div class="w-10 h-10 mx-auto rounded-xl bg-amber-900/40 flex items-center justify-center text-amber-400 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
                </div>
                <div class="font-black text-sm text-white">DARE</div>
                <div class="text-[10px] text-amber-300">Playful & Spicy</div>
            </button>
        </div>

        <!-- Category Picker Filter -->
        <div class="pt-2">
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider mb-2">Category Flavor</span>
            <div class="flex flex-wrap items-center justify-center gap-1.5">
                <button type="button" onclick="setCategory('romantic')" id="cat-btn-romantic" class="px-2.5 py-1 rounded-xl bg-emerald-600 text-white font-bold text-[11px] shadow">Romantic</button>
                <button type="button" onclick="setCategory('funny')" id="cat-btn-funny" class="px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-[11px]">Funny</button>
                <button type="button" onclick="setCategory('personal')" id="cat-btn-personal" class="px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-[11px]">Personal</button>
                <button type="button" onclick="setCategory('spicy')" id="cat-btn-spicy" class="px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-[11px]">Spicy</button>
            </div>
        </div>

    </div>

    <!-- Active Challenge Display Card (Hidden until picked) -->
    <div id="active-challenge-card" class="hidden glass-card p-6 rounded-3xl border border-emerald-500/40 space-y-5 text-center flex-1 flex flex-col justify-center shadow-2xl bg-[#0d1410]/95">
        
        <div>
            <span id="challenge-type-pill" class="text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-emerald-950/60 text-emerald-300 border border-emerald-500/30">
                TRUTH (ROMANTIC)
            </span>
            <h2 id="challenge-prompt-text" class="text-base font-extrabold text-white leading-relaxed mt-4 px-2">
                Challenge prompt goes here...
            </h2>
        </div>

        <!-- Playful Punishment Box (If player considers skipping) -->
        <div id="punishment-box" class="bg-[#070A08] p-3.5 rounded-2xl border border-slate-800 text-xs space-y-1">
            <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider">Optional Skip Penalty:</span>
            <p id="punishment-text" class="text-slate-300">Send a 20-second cute voice note saying 3 sweet things!</p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center justify-center gap-3 pt-2">
            <button onclick="completeChallenge()" class="flex-1 py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-1.5">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Done! (+2 pts)
            </button>
            
            <button onclick="skipChallenge()" class="py-3 px-4 rounded-2xl bg-slate-900 border border-slate-800 hover:border-amber-500/50 text-slate-300 hover:text-amber-300 font-bold text-xs active:scale-95 transition-all">
                Skip (Take Penalty)
            </button>
        </div>

    </div>

    <!-- Match Result Banner -->
    <div id="game-result-banner" class="hidden glass-card p-6 rounded-3xl border border-emerald-500/40 text-center space-y-4 bg-[#0d1410]">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-950/60 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
        </div>
        <div class="text-2xl font-black text-white">
            Match Completed!
        </div>
        <div id="result-summary" class="text-xs text-slate-300 max-w-xs mx-auto leading-relaxed">
            5 loving & playful challenges completed together!
        </div>
        <div class="flex items-center justify-center gap-2 pt-2">
            <button onclick="requestRematch()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg active:scale-95 transition-all">
                Play Another Round
            </button>
            <a href="/" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-semibold">
                Back to Lobby
            </a>
        </div>
    </div>

</main>

<!-- Modal: Add Custom Challenge -->
<div id="custom-challenge-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="glass-card max-w-sm w-full p-5 rounded-3xl border border-emerald-500/40 space-y-4 shadow-2xl bg-[#0d1410]">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-1.5">
                <span class="text-emerald-400"><?= getGameSvg('truth-or-dare', 'w-4 h-4') ?></span>
                Add Couple Challenge
            </h3>
            <button onclick="closeCustomChallengeModal()" class="text-slate-400 hover:text-white text-sm">✕</button>
        </div>

        <form id="custom-challenge-form" onsubmit="submitCustomChallenge(event)" class="space-y-3 text-xs">
            <div>
                <label class="block text-slate-400 mb-1 font-medium">Type</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="new-type-truth" onclick="setNewChallengeType('truth')" class="py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs">Truth</button>
                    <button type="button" id="new-type-dare" onclick="setNewChallengeType('dare')" class="py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 font-bold text-xs">Dare</button>
                </div>
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Category</label>
                <select id="new-challenge-cat" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-emerald-500">
                    <option value="romantic">Romantic</option>
                    <option value="funny">Funny</option>
                    <option value="personal">Personal</option>
                    <option value="spicy">Spicy</option>
                </select>
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Challenge / Question</label>
                <textarea id="new-challenge-text" rows="2" required placeholder="e.g. Describe our best memory together in detail..." class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-emerald-500"></textarea>
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Playful Penalty (if skipped)</label>
                <input type="text" id="new-challenge-punishment" placeholder="e.g. Give a 5-minute shoulder rub" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div class="pt-2 flex gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold shadow-md active:scale-95 transition-all">
                    Save to Deck
                </button>
                <button type="button" onclick="closeCustomChallengeModal()" class="px-3 py-2.5 bg-slate-900 border border-slate-800 text-slate-300 rounded-xl">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const sessionUuid = "<?= $session['uuid'] ?>";
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;
let activeCategory = 'romantic';
let newChallengeType = 'truth';

function setCategory(cat) {
    activeCategory = cat;
    ['romantic', 'funny', 'personal', 'spicy'].forEach(c => {
        const btn = document.getElementById(`cat-btn-${c}`);
        if (!btn) return;
        if (c === cat) {
            btn.className = 'px-2.5 py-1 rounded-xl bg-emerald-600 text-white font-bold text-[11px] shadow';
        } else {
            btn.className = 'px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 text-[11px]';
        }
    });
}

function openCustomChallengeModal() {
    document.getElementById('custom-challenge-modal').classList.remove('hidden');
}

function closeCustomChallengeModal() {
    document.getElementById('custom-challenge-modal').classList.add('hidden');
}

function setNewChallengeType(type) {
    newChallengeType = type;
    const btnTruth = document.getElementById('new-type-truth');
    const btnDare = document.getElementById('new-type-dare');
    if (type === 'truth') {
        btnTruth.className = 'py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs';
        btnDare.className = 'py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 font-bold text-xs';
    } else {
        btnTruth.className = 'py-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 font-bold text-xs';
        btnDare.className = 'py-2 rounded-xl bg-amber-600 text-white font-bold text-xs';
    }
}

async function submitCustomChallenge(e) {
    e.preventDefault();
    const challengeText = document.getElementById('new-challenge-text').value.trim();
    const penaltyText = document.getElementById('new-challenge-punishment').value.trim();
    const category = document.getElementById('new-challenge-cat').value;

    if (!challengeText) return;

    try {
        const res = await fetch('/api/couple/create-challenge.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                type: newChallengeType,
                category: category,
                challenge: challengeText,
                punishment: penaltyText
            })
        });
        const data = await res.json();
        if (data.success) {
            closeCustomChallengeModal();
            document.getElementById('custom-challenge-form').reset();
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoCommon.showToast("Custom challenge added to the couple deck!");
        } else {
            alert(data.message || 'Could not save challenge');
        }
    } catch (err) {
        alert('Failed to connect to server');
    }
}

async function pickChallenge(type) {
    if (isCompleted) return;
    if (window.duoAudio) window.duoAudio.playHeart();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'pick',
                move_data: { type: type, category: activeCategory }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

async function completeChallenge() {
    if (window.duoAudio) window.duoAudio.playWin();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'complete',
                move_data: {}
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

async function skipChallenge() {
    if (window.duoAudio) window.duoAudio.playPop();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'skip',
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
    const targetPlayerName = (state.target_player_id === 1) ? "<?= addslashes($session['player1_name']) ?>" : "<?= addslashes($session['player2_name']) ?>";
    document.getElementById('target-player-name').innerText = `${targetPlayerName}'s Turn to Choose!`;
    document.getElementById('challenges-done-badge').innerText = `${state.completed_count || 0} / ${state.max_challenges || 5} Done`;

    if (state.current_challenge) {
        document.getElementById('choice-picker').classList.add('hidden');
        document.getElementById('active-challenge-card').classList.remove('hidden');

        const ch = state.current_challenge;
        document.getElementById('challenge-type-pill').innerText = `${(ch.type || 'Truth').toUpperCase()} (${(ch.category || 'Romantic').toUpperCase()})`;
        document.getElementById('challenge-prompt-text').innerText = ch.challenge;
        document.getElementById('punishment-text').innerText = ch.punishment || 'Give your partner a sweet forehead kiss!';
    } else {
        document.getElementById('choice-picker').classList.remove('hidden');
        document.getElementById('active-challenge-card').classList.add('hidden');
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        document.getElementById('choice-picker').classList.add('hidden');
        document.getElementById('active-challenge-card').classList.add('hidden');
        const banner = document.getElementById('game-result-banner');
        const summary = document.getElementById('result-summary');
        banner.classList.remove('hidden');

        summary.innerText = data.result.summary || "5 fun & romantic challenges completed together!";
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
        if (data.success && data.data.session && data.data.session.state) {
            const s = data.data.session;
            handleMoveResult({
                state: s.state,
                result: { is_completed: s.status === 'completed', summary: s.state.summary }
            });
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
