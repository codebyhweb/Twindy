<?php
/**
 * DUO PLAY - Game 4: Battleship Warfare
 * Redesigned with mature Emerald & Obsidian styling and clean vector SVG icons.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/game-engine.php';

$currentUserId = Auth::getCurrentUserId();
$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();

$uuid = sanitizeText($_GET['session'] ?? '');
if (empty($uuid)) {
    $active = GameEngine::getActiveOrWaitingSession();
    if ($active && $active['game_slug'] === 'battleship') {
        $uuid = $active['uuid'];
    } else {
        $session = GameEngine::createSession('battleship', $currentUserId);
        $uuid = $session['uuid'];
    }
    header('Location: /games/battleship.php?session=' . $uuid);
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

$pageTitle = 'Battleship Warfare';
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
                    <span class="text-emerald-400"><?= getGameSvg('battleship', 'w-4 h-4') ?></span>
                    Battleship Warfare
                </h1>
                <span class="text-[10px] text-emerald-400 font-semibold">10×10 Radar · Keep Turn on Hit · Win: +5 pts</span>
            </div>
        </div>

        <button onclick="requestRematch()" class="px-3 py-1.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/40 border border-emerald-500/30 text-emerald-200 text-xs font-bold transition-all active:scale-95 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                <path d="M21 3v5h-5"/>
            </svg>
            <span>New Battle</span>
        </button>
    </div>

    <!-- Phase 1: Placement Screen -->
    <div id="placement-section" class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-4 bg-[#0d1410]/90">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xs font-bold text-white uppercase tracking-wider">Deploy Your 5 Ships</h2>
                <p class="text-[10px] text-slate-400">Carrier(5), Battleship(4), Cruiser(3), Sub(3), Destroyer(2)</p>
            </div>
            <button onclick="randomizeFleet()" class="px-2.5 py-1 rounded-xl bg-slate-900 border border-slate-800 text-emerald-300 text-xs font-semibold hover:border-emerald-500 active:scale-95 transition-all flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                Randomize
            </button>
        </div>

        <!-- 10x10 Placement Grid Preview -->
        <div class="grid grid-cols-10 gap-0.5 p-2 bg-[#070A08] rounded-2xl border border-slate-800 max-w-[280px] mx-auto aspect-square shadow-inner">
            <?php for ($i = 0; $i < 100; $i++): ?>
                <div id="place-cell-<?= $i ?>" class="rounded-sm bg-slate-900/80 border border-slate-800/80 text-[8px] flex items-center justify-center"></div>
            <?php endfor; ?>
        </div>

        <!-- Ship List Preview -->
        <div class="grid grid-cols-5 gap-1.5 text-center text-[10px]">
            <div class="p-1 rounded-lg bg-slate-900/60 border border-slate-800 text-slate-300">
                <div class="font-bold text-white">Carrier</div>
                <div class="text-[8px] text-emerald-400">5 cells</div>
            </div>
            <div class="p-1 rounded-lg bg-slate-900/60 border border-slate-800 text-slate-300">
                <div class="font-bold text-white">Battle</div>
                <div class="text-[8px] text-emerald-400">4 cells</div>
            </div>
            <div class="p-1 rounded-lg bg-slate-900/60 border border-slate-800 text-slate-300">
                <div class="font-bold text-white">Cruiser</div>
                <div class="text-[8px] text-emerald-400">3 cells</div>
            </div>
            <div class="p-1 rounded-lg bg-slate-900/60 border border-slate-800 text-slate-300">
                <div class="font-bold text-white">Sub</div>
                <div class="text-[8px] text-emerald-400">3 cells</div>
            </div>
            <div class="p-1 rounded-lg bg-slate-900/60 border border-slate-800 text-slate-300">
                <div class="font-bold text-white">Destroy</div>
                <div class="text-[8px] text-emerald-400">2 cells</div>
            </div>
        </div>

        <button id="ready-fleet-btn" onclick="submitReadyFleet()" class="w-full py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-1.5">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            Lock Fleet & Ready For Battle
        </button>
    </div>

    <!-- Phase 2: Battle Arena (Radar Target Grid) -->
    <div id="battle-section" class="hidden space-y-4">
        
        <!-- Turn & Radar Header -->
        <div class="glass-card p-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between bg-[#0d1410]/90">
            <div id="battle-turn-indicator" class="text-xs font-bold text-emerald-400">
                Your Turn to Fire Radar Strike
            </div>
            <div id="sunk-count" class="text-[11px] text-slate-300 font-bold px-2 py-0.5 rounded-lg bg-slate-900 border border-slate-800">
                Enemy Sunk: 0 / 5
            </div>
        </div>

        <!-- Sunk Notification Banner (Toast) -->
        <div id="sunk-toast" class="hidden glass-card p-2.5 rounded-2xl border border-amber-500/50 bg-amber-950/40 text-center animate-bounce">
            <span id="sunk-toast-text" class="text-xs font-extrabold text-amber-300">
                Enemy Ship Sunk!
            </span>
        </div>

        <!-- 10x10 Radar Target Grid -->
        <div class="glass-card p-3 rounded-3xl border border-emerald-500/20 shadow-2xl bg-[#0d1410]/90">
            <div class="flex items-center justify-between mb-2 px-1">
                <span class="text-[10px] font-bold text-slate-300 uppercase tracking-wider">Enemy Waters (Tap cell to fire)</span>
                <span class="text-[10px] text-amber-400 font-semibold">Hit = Bonus Turn</span>
            </div>
            <div class="grid grid-cols-10 gap-1 p-2 bg-[#070A08] rounded-2xl border border-slate-800 max-w-[320px] mx-auto aspect-square shadow-inner">
                <?php for ($i = 0; $i < 100; $i++): ?>
                    <button type="button" onclick="fireRadar(<?= $i ?>)" id="radar-cell-<?= $i ?>" class="rounded-md bg-slate-900 border border-slate-800 hover:border-emerald-500/60 text-xs flex items-center justify-center active:scale-90 transition-all">
                        <!-- Hit or Miss icon -->
                    </button>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Fleet Destruction Tracker & Friendly Waters View -->
        <div class="grid grid-cols-2 gap-3">
            <!-- Enemy Fleet Status -->
            <div class="glass-card p-2.5 rounded-2xl border border-emerald-500/15 text-[10px] space-y-1 bg-[#0d1410]/70">
                <div class="font-bold text-slate-400 uppercase tracking-wider mb-1">Target Armada</div>
                <div id="enemy-ship-carrier" class="flex items-center justify-between">
                    <span>Carrier (5)</span>
                    <span class="text-emerald-400 font-bold">ALIVE</span>
                </div>
                <div id="enemy-ship-battleship" class="flex items-center justify-between">
                    <span>Battle (4)</span>
                    <span class="text-emerald-400 font-bold">ALIVE</span>
                </div>
                <div id="enemy-ship-cruiser" class="flex items-center justify-between">
                    <span>Cruiser (3)</span>
                    <span class="text-emerald-400 font-bold">ALIVE</span>
                </div>
                <div id="enemy-ship-submarine" class="flex items-center justify-between">
                    <span>Sub (3)</span>
                    <span class="text-emerald-400 font-bold">ALIVE</span>
                </div>
                <div id="enemy-ship-destroyer" class="flex items-center justify-between">
                    <span>Destroy (2)</span>
                    <span class="text-emerald-400 font-bold">ALIVE</span>
                </div>
            </div>

            <!-- Friendly Mini Waters -->
            <div class="glass-card p-2.5 rounded-2xl border border-emerald-500/15 flex flex-col justify-between bg-[#0d1410]/70">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex items-center justify-between mb-1">
                    <span>Your Waters</span>
                    <span id="incoming-shots-stat" class="text-emerald-400 font-semibold">Defending</span>
                </div>
                <div class="grid grid-cols-10 gap-0.5 p-1 bg-[#070A08] rounded-xl aspect-square shadow-inner">
                    <?php for ($i = 0; $i < 100; $i++): ?>
                        <div id="my-water-<?= $i ?>" class="rounded-sm bg-slate-900 border border-slate-800 text-[6px]"></div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- Match Result Banner -->
    <div id="game-result-banner" class="hidden glass-card p-4 rounded-2xl border border-emerald-500/40 text-center space-y-3 bg-[#0d1410]">
        <div id="result-message" class="text-base font-black text-white">
            Armada Sunk!
        </div>
        <div class="flex items-center justify-center gap-2">
            <button onclick="requestRematch()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg active:scale-95 transition-all">
                New Battle
            </button>
            <a href="/" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white text-xs font-semibold">
                Back to Lobby
            </a>
        </div>
    </div>

</main>

<script>
const sessionUuid = "<?= $session['uuid'] ?>";
let myFleet = [];
let isFleetReady = false;
let currentTurn = <?= (int)$session['current_turn_id'] ?>;
let isCompleted = <?= $session['status'] === 'completed' ? 'true' : 'false' ?>;

const shipSizes = [
    { name: 'Carrier', size: 5 },
    { name: 'Battleship', size: 4 },
    { name: 'Cruiser', size: 3 },
    { name: 'Submarine', size: 3 },
    { name: 'Destroyer', size: 2 }
];

function generateRandomFleet() {
    const fleet = [];
    const occupied = new Set();

    shipSizes.forEach(ship => {
        let placed = false;
        let attempts = 0;

        while (!placed && attempts < 100) {
            attempts++;
            const isHoriz = Math.random() > 0.5;
            const r = Math.floor(Math.random() * (isHoriz ? 10 : (10 - ship.size + 1)));
            const c = Math.floor(Math.random() * (isHoriz ? (10 - ship.size + 1) : 10));

            const coords = [];
            let clash = false;

            for (let step = 0; step < ship.size; step++) {
                const idx = isHoriz ? (r * 10 + c + step) : ((r + step) * 10 + c);
                if (occupied.has(idx)) {
                    clash = true;
                    break;
                }
                coords.push(idx);
            }

            if (!clash) {
                coords.forEach(idx => occupied.add(idx));
                fleet.push({ name: ship.name, coordinates: coords });
                placed = true;
            }
        }
    });

    return fleet;
}

function randomizeFleet() {
    myFleet = generateRandomFleet();
    for (let i = 0; i < 100; i++) {
        const cell = document.getElementById(`place-cell-${i}`);
        if (cell) cell.className = 'rounded-sm bg-slate-900 border border-slate-800 text-[8px] flex items-center justify-center';
    }

    myFleet.forEach(ship => {
        ship.coordinates.forEach(idx => {
            const cell = document.getElementById(`place-cell-${idx}`);
            if (cell) cell.className = 'rounded-sm bg-emerald-600 border border-emerald-400 text-[8px] flex items-center justify-center';
        });
    });
}

async function submitReadyFleet() {
    if (isFleetReady) return;
    if (myFleet.length === 0) randomizeFleet();

    isFleetReady = true;
    document.getElementById('ready-fleet-btn').innerText = "Fleet Deployed! Waiting for partner...";
    document.getElementById('ready-fleet-btn').classList.add('opacity-50', 'pointer-events-none');

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'ready_fleet',
                move_data: { fleet: myFleet }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        }
    } catch (e) {}
}

async function fireRadar(slot) {
    if (isCompleted) return;
    if (currentTurn !== window.DUO_CURRENT_USER_ID) {
        window.duoCommon.showToast("It's your partner's turn to fire!");
        return;
    }

    try {
        const res = await fetch('/api/games/move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                uuid: sessionUuid,
                move_type: 'fire',
                move_data: { slot: slot }
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            handleMoveResult(data.data);
        } else {
            window.duoCommon.showToast(data.error || 'Already targeted');
        }
    } catch (e) {}
}

function handleMoveResult(data) {
    const state = data.state;

    // Check phase
    if (state.phase === 'battle') {
        document.getElementById('placement-section').classList.add('hidden');
        document.getElementById('battle-section').classList.remove('hidden');

        // Render friendly fleet on mini water
        if (myFleet && myFleet.length > 0) {
            myFleet.forEach(ship => {
                ship.coordinates.forEach(idx => {
                    const el = document.getElementById(`my-water-${idx}`);
                    if (el) el.className = 'rounded-sm bg-emerald-600 border border-emerald-400';
                });
            });
        }

        // Render shots fired at partner
        const isP1 = (window.DUO_CURRENT_USER_ID === 1);
        const myShots = isP1 ? (state.p1_shots || {}) : (state.p2_shots || {});
        const enemySunk = isP1 ? (state.p2_sunk || []) : (state.p1_sunk || []);

        for (let i = 0; i < 100; i++) {
            const cell = document.getElementById(`radar-cell-${i}`);
            if (cell) {
                if (myShots[i] === 'hit') {
                    cell.className = 'rounded-md bg-amber-600 border border-amber-400 text-xs flex items-center justify-center font-bold text-white shadow-lg';
                    cell.innerHTML = '<span class="w-2.5 h-2.5 rounded-full bg-white animate-ping"></span>';
                } else if (myShots[i] === 'miss') {
                    cell.className = 'rounded-md bg-slate-900 border border-slate-700 text-xs flex items-center justify-center text-slate-500';
                    cell.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-600"></span>';
                }
            }
        }

        document.getElementById('sunk-count').innerText = `Enemy Sunk: ${enemySunk.length} / 5`;

        // Update enemy ship tracking list
        ['Carrier', 'Battleship', 'Cruiser', 'Submarine', 'Destroyer'].forEach(name => {
            const row = document.getElementById(`enemy-ship-${name.toLowerCase()}`);
            if (row) {
                const isSunk = enemySunk.includes(name);
                const statusSpan = row.querySelector('span:last-child');
                if (statusSpan) {
                    if (isSunk) {
                        statusSpan.className = 'text-amber-400 font-black';
                        statusSpan.innerText = 'SUNK';
                    } else {
                        statusSpan.className = 'text-emerald-400 font-bold';
                        statusSpan.innerText = 'ALIVE';
                    }
                }
            }
        });

        // Sunk toast notification
        if (data.result && data.result.newly_sunk) {
            const toast = document.getElementById('sunk-toast');
            const toastText = document.getElementById('sunk-toast-text');
            toastText.innerText = `You destroyed the enemy ${data.result.newly_sunk}! Keep firing!`;
            toast.classList.remove('hidden');
            if (window.duoAudio) window.duoAudio.playWin();
            setTimeout(() => toast.classList.add('hidden'), 3000);
        }

        // Render partner shots at my water
        const enemyShots = isP1 ? (state.p2_shots || {}) : (state.p1_shots || {});
        for (let i = 0; i < 100; i++) {
            const el = document.getElementById(`my-water-${i}`);
            if (el) {
                if (enemyShots[i] === 'hit') {
                    el.className = 'rounded-sm bg-amber-600 border border-amber-400';
                } else if (enemyShots[i] === 'miss') {
                    el.className = 'rounded-sm bg-slate-700';
                }
            }
        }

        // Sound effect on radar hit or miss
        if (data.result && data.result.is_hit !== undefined) {
            if (data.result.is_hit) {
                if (window.duoAudio) window.duoAudio.playWin();
            } else {
                if (window.duoAudio) window.duoAudio.playPop();
            }
        }

        // Turn indicator
        if (data.result && data.result.next_turn_id !== undefined) {
            currentTurn = data.result.next_turn_id;
        } else if (data.result && data.result.current_turn_id !== undefined) {
            currentTurn = data.result.current_turn_id;
        }

        const turnEl = document.getElementById('battle-turn-indicator');
        if (currentTurn === window.DUO_CURRENT_USER_ID) {
            turnEl.innerText = "Your Turn to Fire Radar Strike!";
            turnEl.className = "text-xs font-bold text-emerald-400";
        } else {
            turnEl.innerText = "Partner is targeting coordinates...";
            turnEl.className = "text-xs font-bold text-slate-400";
        }
    }

    if (data.result && data.result.is_completed) {
        isCompleted = true;
        const banner = document.getElementById('game-result-banner');
        const msg = document.getElementById('result-message');
        banner.classList.remove('hidden');

        if (data.result.winner_id === window.DUO_CURRENT_USER_ID) {
            msg.innerText = "Naval Supremacy! You Annihilated Their Fleet! (+5 points)";
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoReactions.spawnParticles('🎉', 16);
        } else {
            msg.innerText = "Your armada was sunk! Rematch?";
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
                // Recover myFleet from state if already placed on server
                const isP1 = (window.DUO_CURRENT_USER_ID === 1);
                if (isP1 && s.state.p1_fleet && s.state.p1_fleet.length > 0) {
                    myFleet = s.state.p1_fleet;
                    isFleetReady = true;
                } else if (!isP1 && s.state.p2_fleet && s.state.p2_fleet.length > 0) {
                    myFleet = s.state.p2_fleet;
                    isFleetReady = true;
                }

                handleMoveResult({
                    state: s.state,
                    result: {
                        is_completed: s.status === 'completed',
                        winner_id: s.winner_id,
                        current_turn_id: s.current_turn_id
                    }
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

randomizeFleet();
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
