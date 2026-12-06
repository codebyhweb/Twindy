<?php
/**
 * DUO PLAY - Game 7: Couple Quiz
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
    if ($active && $active['game_slug'] === 'couple-quiz') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('couple-quiz', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/couple-quiz.php?session=' . $uuid);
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

$pageTitle = 'Couple Quiz';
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
                    <span class="text-emerald-400"><?= getGameSvg('couple-quiz', 'w-4 h-4') ?></span>
                    Couple Quiz
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">DUO PLAY Signature Game</span>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <button onclick="openCustomQuestionModal()" class="px-2.5 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-200 text-xs font-bold transition-all active:scale-95 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Add Question</span>
            </button>
            <button onclick="requestRematch()" class="px-2.5 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-bold transition-all active:scale-95 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                <span>New Quiz</span>
            </button>
        </div>
    </div>

    <!-- Match Heart Score Indicator -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 flex items-center justify-around text-center bg-[#0d1410]/90 shadow-xl">
        <div>
            <div class="flex items-center justify-center gap-1 mb-0.5">
                <div class="w-4 h-4 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-[8px]">O</div>
                <div class="text-[10px] text-emerald-400 font-bold truncate max-w-[90px]"><?= htmlspecialchars($session['player1_name']) ?></div>
            </div>
            <div id="score-p1" class="text-xl font-black text-white">0 pts</div>
        </div>

        <div class="flex flex-col items-center">
            <svg class="w-6 h-6 text-emerald-400 animate-pulse" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
            </svg>
            <span id="matches-count" class="text-xs font-black text-emerald-300">0 Matches</span>
            <span id="question-progress" class="text-[10px] text-slate-400 mt-0.5">Question 1 / 5</span>
        </div>

        <div>
            <div class="flex items-center justify-center gap-1 mb-0.5">
                <div class="text-[10px] text-amber-400 font-bold truncate max-w-[90px]"><?= htmlspecialchars($session['player2_name']) ?></div>
                <div class="w-4 h-4 rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-[8px]">A</div>
            </div>
            <div id="score-p2" class="text-xl font-black text-white">0 pts</div>
        </div>
    </div>

    <!-- Active Question Card -->
    <div id="question-card" class="glass-card p-6 rounded-3xl border border-emerald-500/20 space-y-5 flex-1 flex flex-col justify-center shadow-xl bg-[#0d1410]/90">
        
        <div class="text-center space-y-2">
            <span id="category-badge" class="text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full bg-emerald-950/60 text-emerald-300 border border-emerald-500/30">
                Romantic
            </span>
            <h2 id="question-text" class="text-base font-extrabold text-white leading-relaxed pt-2">
                Loading couple question...
            </h2>
        </div>

        <!-- Multiple Choice Options -->
        <div id="options-container" class="space-y-2.5 max-w-xs mx-auto w-full">
            <!-- Rendered dynamically -->
        </div>

        <!-- Secret Submission Status -->
        <div id="submission-status" class="text-center text-xs font-semibold text-slate-400 min-h-[20px]">
            Submit secretly. Answers reveal once both respond!
        </div>

        <!-- Revealed Answers Comparison (Hidden until both submit) -->
        <div id="revealed-comparison" class="hidden space-y-3 bg-[#070A08] p-4 rounded-2xl border border-emerald-500/30 text-xs shadow-inner animate-fade-in">
            <div class="text-center font-black uppercase text-[11px] tracking-wider text-emerald-400">
                Answers Revealed
            </div>
            
            <div class="grid grid-cols-2 gap-2 text-center">
                <div class="bg-slate-900 border border-emerald-500/20 p-2.5 rounded-xl">
                    <span class="text-[10px] text-emerald-400 font-bold">Your Answer:</span>
                    <div id="my-answer-text" class="font-extrabold text-white mt-1 text-xs"></div>
                </div>
                <div class="bg-slate-900 border border-amber-500/20 p-2.5 rounded-xl">
                    <span class="text-[10px] text-amber-400 font-bold">Partner's Answer:</span>
                    <div id="partner-answer-text" class="font-extrabold text-white mt-1 text-xs"></div>
                </div>
            </div>

            <div id="match-verdict" class="text-center font-extrabold text-sm text-emerald-300 pt-1"></div>

            <button onclick="nextQuestion()" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg active:scale-95 transition-all">
                Next Question
            </button>
        </div>

    </div>

    <!-- Match Result Banner (Soulmate Compatibility Meter) -->
    <div id="game-result-banner" class="hidden glass-card p-6 rounded-3xl border border-emerald-500/40 text-center space-y-4 bg-[#0d1410]">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-950/60 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
            </svg>
        </div>
        <div id="compatibility-percent" class="text-3xl font-black text-white">
            100% Match
        </div>
        <div id="result-message" class="text-xs text-slate-300 max-w-xs mx-auto leading-relaxed">
            Your hearts and minds are deeply in sync!
        </div>
        <div class="flex items-center justify-center gap-2 pt-2">
            <button onclick="requestRematch()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg active:scale-95 transition-all">
                Play New Quiz
            </button>
            <a href="/" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-semibold">
                Back to Lobby
            </a>
        </div>
    </div>

</main>

<!-- Modal: Add Custom Couple Question -->
<div id="custom-question-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="glass-card max-w-sm w-full p-5 rounded-3xl border border-emerald-500/40 space-y-4 shadow-2xl bg-[#0d1410]">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-1.5">
                <span class="text-emerald-400"><?= getGameSvg('couple-quiz', 'w-4 h-4') ?></span>
                Add Couple Question
            </h3>
            <button onclick="closeCustomQuestionModal()" class="text-slate-400 hover:text-white text-sm">✕</button>
        </div>

        <form id="custom-question-form" onsubmit="submitCustomQuestion(event)" class="space-y-3 text-xs">
            <div>
                <label class="block text-slate-400 mb-1 font-medium">Question</label>
                <input type="text" id="cq-text" required placeholder="e.g. What is my favorite comfort food?" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Category</label>
                <select id="cq-category" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-emerald-500">
                    <option value="Romantic">Romantic</option>
                    <option value="Playful">Playful</option>
                    <option value="Deep">Deep & Meaningful</option>
                    <option value="Funny">Funny & Crazy</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label class="block text-slate-400 font-medium">4 Options</label>
                <input type="text" id="cq-opt-0" required placeholder="Option A" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 text-white">
                <input type="text" id="cq-opt-1" required placeholder="Option B" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 text-white">
                <input type="text" id="cq-opt-2" required placeholder="Option C" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 text-white">
                <input type="text" id="cq-opt-3" required placeholder="Option D" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 text-white">
            </div>

            <div class="pt-2 flex gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold shadow-md active:scale-95 transition-all">
                    Save to Deck
                </button>
                <button type="button" onclick="closeCustomQuestionModal()" class="px-3 py-2.5 bg-slate-900 border border-slate-800 text-slate-300 rounded-xl">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const sessionUuid = "<?= $session['uuid'] ?>";
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;
let questionsData = [];
let currentIdx = 0;
let myAnswerSubmitted = false;

function openCustomQuestionModal() {
    document.getElementById('custom-question-modal').classList.remove('hidden');
}

function closeCustomQuestionModal() {
    document.getElementById('custom-question-modal').classList.add('hidden');
}

async function submitCustomQuestion(e) {
    e.preventDefault();
    const q = document.getElementById('cq-text').value.trim();
    const cat = document.getElementById('cq-category').value;
    const opts = [
        document.getElementById('cq-opt-0').value.trim(),
        document.getElementById('cq-opt-1').value.trim(),
        document.getElementById('cq-opt-2').value.trim(),
        document.getElementById('cq-opt-3').value.trim()
    ];

    if (!q || opts.some(o => !o)) return;

    try {
        const res = await fetch('/api/couple/create-question.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question: q, category: cat, options: opts })
        });
        const data = await res.json();
        if (data.success) {
            closeCustomQuestionModal();
            window.duoCommon.showToast('Question added to couple deck!');
        } else {
            alert(data.error || 'Failed to save question');
        }
    } catch (err) {}
}

async function selectOption(answer) {
    if (myAnswerSubmitted || isCompleted) return;
    myAnswerSubmitted = true;

    if (window.duoAudio) window.duoAudio.playHeart();

    document.querySelectorAll('.quiz-opt-btn').forEach(b => {
        b.classList.add('opacity-40', 'pointer-events-none');
        if (b.innerText.trim() === answer) {
            b.classList.remove('opacity-40');
            b.classList.add('ring-2', 'ring-emerald-500', 'bg-emerald-950/60');
        }
    });

    document.getElementById('submission-status').innerText = "Answer locked in! Waiting for partner to submit...";

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'answer',
                move_data: { answer: answer }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

async function nextQuestion() {
    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'next_question',
                move_data: {}
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            myAnswerSubmitted = false;
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

function handleMoveResult(data) {
    const state = data.state;
    questionsData = state.questions || [];
    currentIdx = state.current_idx || 0;

    document.getElementById('score-p1').innerText = `${state.score_p1 || 0} pts`;
    document.getElementById('score-p2').innerText = `${state.score_p2 || 0} pts`;
    document.getElementById('matches-count').innerText = `${state.matches || 0} Matches`;
    document.getElementById('question-progress').innerText = `Question ${currentIdx + 1} / ${questionsData.length || 5}`;

    // Render current question
    if (questionsData[currentIdx]) {
        const q = questionsData[currentIdx];
        document.getElementById('category-badge').innerText = q.category || 'Romantic';
        document.getElementById('question-text').innerText = q.question;

        const optionsContainer = document.getElementById('options-container');
        optionsContainer.innerHTML = '';
        const opts = q.options || [];

        opts.forEach(opt => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'quiz-opt-btn w-full p-3.5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-emerald-500/60 hover:bg-slate-850 text-left text-xs font-bold text-white transition-all active:scale-98 shadow-md';
            btn.innerText = opt;
            btn.onclick = () => selectOption(opt);
            optionsContainer.appendChild(btn);
        });
    }

    // Check if partner submitted
    const partnerId = (window.DUO_CURRENT_USER_ID === 1) ? 2 : 1;
    const partnerSubmitted = state.answers_submitted ? state.answers_submitted[partnerId] : false;

    if (!myAnswerSubmitted) {
        if (partnerSubmitted) {
            document.getElementById('submission-status').innerText = "Partner submitted their answer! Your turn to pick!";
        } else {
            document.getElementById('submission-status').innerText = "Submit secretly. Answers reveal once both respond!";
        }
    }

    // Check if answers are revealed
    if (state.revealed) {
        document.getElementById('revealed-comparison').classList.remove('hidden');
        document.getElementById('options-container').classList.add('hidden');
        document.getElementById('submission-status').classList.add('hidden');

        const myAns = state.answers[window.DUO_CURRENT_USER_ID] ? state.answers[window.DUO_CURRENT_USER_ID][currentIdx] : '';
        const partnerAns = state.answers[partnerId] ? state.answers[partnerId][currentIdx] : '';

        document.getElementById('my-answer-text').innerText = myAns;
        document.getElementById('partner-answer-text').innerText = partnerAns;

        const isMatch = (myAns && partnerAns && myAns.toLowerCase() === partnerAns.toLowerCase());
        const verdict = document.getElementById('match-verdict');
        if (isMatch) {
            verdict.innerText = "Match! You both picked the exact same thing (+2 pts each)";
            verdict.className = "text-center font-extrabold text-sm text-emerald-400 pt-1";
            if (window.duoAudio) window.duoAudio.playScore();
            window.duoReactions.spawnParticles('❤️', 12);
        } else {
            verdict.innerText = "Different perspectives! Discuss and laugh about it!";
            verdict.className = "text-center font-extrabold text-sm text-amber-300 pt-1";
        }
    } else {
        document.getElementById('revealed-comparison').classList.add('hidden');
        document.getElementById('options-container').classList.remove('hidden');
        document.getElementById('submission-status').classList.remove('hidden');
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const compEl = document.getElementById('compatibility-percent');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');
        document.getElementById('question-card').classList.add('hidden');

        const pct = data.result.compatibility || 0;
        compEl.innerText = `${pct}% Compatibility!`;
        msg.innerText = data.result.summary || "You two know each other deeply!";

        if (window.duoAudio) window.duoAudio.playWin();
        window.duoReactions.spawnParticles('💖', 20);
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
                myAnswerSubmitted = false;
                document.getElementById('game-result-banner').classList.add('hidden');
                document.getElementById('question-card').classList.remove('hidden');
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
            if (s.state) {
                const myAns = s.state.answers && s.state.answers[window.DUO_CURRENT_USER_ID] ? s.state.answers[window.DUO_CURRENT_USER_ID][s.state.current_idx || 0] : null;
                if (myAns) myAnswerSubmitted = true;

                handleMoveResult({
                    state: s.state,
                    result: { is_completed: s.status === 'completed', compatibility: s.state.compatibility, summary: s.state.summary }
                });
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
