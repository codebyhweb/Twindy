<?php
/**
 * DUO PLAY - Game 3: Rock Paper Scissors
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
    if ($active && $active['game_slug'] === 'rock-paper-scissors') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('rock-paper-scissors', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/rock-paper-scissors.php?session=' . $uuid);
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

$pageTitle = 'Rock Paper Scissors';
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
                    <span class="text-emerald-400"><?= getGameSvg('rock-paper-scissors', 'w-4 h-4') ?></span>
                    Rock Paper Scissors
                </h1>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <button onclick="toggleRounds()" id="match-length-badge" class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-950/60 text-emerald-300 font-bold border border-emerald-500/30 hover:bg-emerald-900/40 transition-all">
                        Best of 3
                    </button>
                    <span class="text-[10px] text-slate-400">Secret Simultaneous Reveal</span>
                </div>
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

    <!-- Score Counter -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 flex items-center justify-around text-center bg-[#0d1410]/90">
        <div>
            <div class="flex items-center justify-center gap-1.5 mb-1">
                <div class="w-5 h-5 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[9px]">O</div>
                <div class="text-xs font-bold text-emerald-400 truncate max-w-[100px]"><?= htmlspecialchars($session['player1_name']) ?></div>
            </div>
            <div id="score-p1" class="text-3xl font-black text-white">0</div>
        </div>

        <div class="text-center">
            <div id="round-indicator" class="text-[11px] font-black uppercase tracking-wider text-emerald-300 px-3.5 py-1 rounded-full bg-slate-900 border border-slate-800 shadow-inner">
                Round 1
            </div>
            <div id="target-indicator" class="text-[10px] text-slate-500 mt-1 font-semibold">First to 2 wins</div>
        </div>

        <div>
            <div class="flex items-center justify-center gap-1.5 mb-1">
                <div class="w-5 h-5 rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-[9px]">A</div>
                <div class="text-xs font-bold text-amber-400 truncate max-w-[100px]"><?= htmlspecialchars($session['player2_name']) ?></div>
            </div>
            <div id="score-p2" class="text-3xl font-black text-white">0</div>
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
            <p class="text-xs text-slate-400">Both players pick secretly and reveal simultaneously!</p>
        </div>
        <div class="w-7 h-7 mx-auto border-2 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <!-- Battle Arena / Choices Reveal -->
    <div id="arena-card" class="glass-card p-6 rounded-3xl border border-emerald-500/20 flex-1 flex flex-col items-center justify-center space-y-6 bg-[#0d1410]/90">
        
        <div class="flex items-center justify-around w-full max-w-xs">
            <!-- Your Choice Preview -->
            <div class="text-center space-y-2">
                <span class="text-xs font-bold text-slate-400">You</span>
                <div id="my-pick-display" class="w-20 h-20 rounded-2xl bg-slate-900 border-2 border-emerald-500/40 flex items-center justify-center text-emerald-400 shadow-lg transition-transform">
                    <svg class="w-8 h-8 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
            </div>

            <!-- VS -->
            <div class="text-xs font-black uppercase tracking-widest text-emerald-400/80 px-2.5 py-1 rounded-lg bg-emerald-950/40 border border-emerald-500/20">VS</div>

            <!-- Partner Choice Preview -->
            <div class="text-center space-y-2">
                <span class="text-xs font-bold text-slate-400"><?= htmlspecialchars($partner['display_name']) ?></span>
                <div id="partner-pick-display" class="w-20 h-20 rounded-2xl bg-slate-900 border-2 border-amber-500/40 flex items-center justify-center text-amber-400 shadow-lg transition-transform">
                    <svg class="w-8 h-8 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
            </div>
        </div>

        <div id="pick-status-msg" class="text-xs font-semibold text-slate-300 text-center px-4 py-1.5 rounded-xl bg-slate-900/60 border border-slate-800">
            Pick your secret weapon below
        </div>

        <!-- Weapon Choice Buttons -->
        <div class="grid grid-cols-3 gap-3 w-full max-w-xs pt-1">
            <button onclick="submitChoice('rock')" id="btn-rock" class="weapon-btn p-3.5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/60 hover:scale-105 active:scale-95 transition-all flex flex-col items-center justify-center space-y-2 shadow-md">
                <svg class="w-8 h-8 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 11V6a2 2 0 0 0-4 0v5"/><path d="M14 11V4a2 2 0 0 0-4 0v7"/><path d="M10 11V6a2 2 0 0 0-4 0v5"/><path d="M18 12a6 6 0 0 1-12 0v-1a2 2 0 0 1 4 0v4a2 2 0 0 0 4 0v-4a2 2 0 0 1 4 0v1z"/>
                </svg>
                <div class="text-[11px] font-bold text-white">Rock</div>
            </button>

            <button onclick="submitChoice('paper')" id="btn-paper" class="weapon-btn p-3.5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/60 hover:scale-105 active:scale-95 transition-all flex flex-col items-center justify-center space-y-2 shadow-md">
                <svg class="w-8 h-8 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 11V6a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v0"/><path d="M14 10V4a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v2"/><path d="M10 10.5V6a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v8"/><path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/>
                </svg>
                <div class="text-[11px] font-bold text-white">Paper</div>
            </button>

            <button onclick="submitChoice('scissors')" id="btn-scissors" class="weapon-btn p-3.5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/60 hover:scale-105 active:scale-95 transition-all flex flex-col items-center justify-center space-y-2 shadow-md">
                <svg class="w-8 h-8 text-teal-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/>
                </svg>
                <div class="text-[11px] font-bold text-white">Scissors</div>
            </button>
        </div>

    </div>

    <!-- Round History Chips -->
    <div id="rounds-history-container" class="glass-card p-3 rounded-2xl border border-emerald-500/10 flex items-center gap-2 overflow-x-auto text-[11px] bg-[#0d1410]/70">
        <span class="text-slate-400 font-bold shrink-0">History:</span>
        <div id="rounds-chips-list" class="flex items-center gap-2">
            <span class="text-slate-500 italic">No rounds played yet</span>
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
let mySubmittedChoice = null;
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;
let maxRounds = 3;

function getWeaponSvg(choice) {
    if (choice === 'rock') {
        return `<svg class="w-8 h-8 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 11V6a2 2 0 0 0-4 0v5"/><path d="M14 11V4a2 2 0 0 0-4 0v7"/><path d="M10 11V6a2 2 0 0 0-4 0v5"/><path d="M18 12a6 6 0 0 1-12 0v-1a2 2 0 0 1 4 0v4a2 2 0 0 0 4 0v-4a2 2 0 0 1 4 0v1z"/></svg>`;
    } else if (choice === 'paper') {
        return `<svg class="w-8 h-8 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 11V6a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v0"/><path d="M14 10V4a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v2"/><path d="M10 10.5V6a2 2 0 0 0-2-2v0a2 2 0 0 0-2 2v8"/><path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/></svg>`;
    } else if (choice === 'scissors') {
        return `<svg class="w-8 h-8 text-teal-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>`;
    }
    return `<svg class="w-8 h-8 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
}

async function toggleRounds() {
    const nextMax = (maxRounds === 3) ? 5 : 3;
    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'set_rounds',
                move_data: { max_rounds: nextMax }
            })
        });
        const data = await res.json();
        if (data.success && data.data) handleMoveResult(data.data);
    } catch (e) {}
}

async function submitChoice(choice) {
    if (isCompleted) return;
    mySubmittedChoice = choice;

    document.querySelectorAll('.weapon-btn').forEach(btn => btn.classList.remove('ring-2', 'ring-emerald-400', 'bg-emerald-950/60'));
    const chosenBtn = document.getElementById(`btn-${choice}`);
    if (chosenBtn) chosenBtn.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-950/60');

    document.getElementById('my-pick-display').innerHTML = getWeaponSvg(choice);
    document.getElementById('pick-status-msg').innerText = "Choice submitted! Waiting for partner...";

    if (window.duoAudio) window.duoAudio.playTap();

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'choose_weapon',
                move_data: { choice }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

function handleMoveResult(data) {
    const st = data.state;
    if (!st) return;

    maxRounds = st.max_rounds || 3;
    const targetWins = Math.ceil(maxRounds / 2);
    document.getElementById('match-length-badge').innerText = `Best of ${maxRounds}`;
    document.getElementById('target-indicator').innerText = `First to ${targetWins} wins`;

    document.getElementById('score-p1').innerText = st.wins_p1 || 0;
    document.getElementById('score-p2').innerText = st.wins_p2 || 0;
    document.getElementById('round-indicator').innerText = `Round ${st.current_round || 1}`;

    const isP1 = (window.DUO_CURRENT_USER_ID === 1);
    const myPick = isP1 ? st.p1_choice : st.p2_choice;
    const partnerSubmitted = isP1 ? st.p2_submitted : st.p1_submitted;
    const partnerPick = isP1 ? st.p2_choice : st.p1_choice;

    if (myPick) {
        document.getElementById('my-pick-display').innerHTML = getWeaponSvg(myPick);
        const b = document.getElementById(`btn-${myPick}`);
        if (b) b.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-950/60');
    }

    if (partnerPick) {
        document.getElementById('partner-pick-display').innerHTML = getWeaponSvg(partnerPick);
    } else if (partnerSubmitted) {
        document.getElementById('partner-pick-display').innerHTML = `<svg class="w-8 h-8 text-amber-400 animate-pulse" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>`;
        if (!myPick) {
            document.getElementById('pick-status-msg').innerText = "Partner has chosen! Make your pick!";
        }
    } else {
        document.getElementById('partner-pick-display').innerHTML = `<svg class="w-8 h-8 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
    }

    if (st.history && st.history.length > 0) {
        const container = document.getElementById('rounds-chips-list');
        container.innerHTML = st.history.map((h, i) => {
            const winner = h.winner === 'draw' ? 'Draw' : (h.winner === 'p1' ? '<?= htmlspecialchars($session['player1_name']) ?>' : '<?= htmlspecialchars($session['player2_name']) ?>');
            return `<span class="px-2 py-0.5 rounded-md bg-slate-900 border border-slate-800 text-[10px] text-slate-300">R${i + 1}: ${h.p1} vs ${h.p2} (${winner})</span>`;
        }).join('');
    }

    if (data.result && data.result.round_winner) {
        if (data.result.round_winner === 'draw') {
            document.getElementById('pick-status-msg').innerText = "Round Drawn! Prepare for next round...";
        } else if ((data.result.round_winner === 'p1' && isP1) || (data.result.round_winner === 'p2' && !isP1)) {
            document.getElementById('pick-status-msg').innerText = "You won this round!";
            if (window.duoAudio) window.duoAudio.playScore();
        } else {
            document.getElementById('pick-status-msg').innerText = "Partner won this round!";
            if (window.duoAudio) window.duoAudio.playPop();
        }

        setTimeout(() => {
            if (!isCompleted) {
                document.getElementById('my-pick-display').innerHTML = `<svg class="w-8 h-8 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
                document.getElementById('partner-pick-display').innerHTML = `<svg class="w-8 h-8 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
                document.querySelectorAll('.weapon-btn').forEach(btn => btn.classList.remove('ring-2', 'ring-emerald-400', 'bg-emerald-950/60'));
                document.getElementById('pick-status-msg').innerText = "New Round! Pick your weapon!";
            }
        }, 2200);
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.is_draw) {
            msg.innerText = "Match Drawn!";
        } else if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "You Won the Match! (+3 points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else {
            msg.innerText = "Partner won the match! Rematch?";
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
            }
            if (s.state) {
                handleMoveResult({ state: s.state, result: { is_completed: s.status === 'completed', winner_id: s.winner_id, is_draw: s.is_draw } });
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
