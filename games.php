<?php
/**
 * DUO PLAY - Games Catalog (All 10 Games)
 * Redesigned with mature Emerald & Obsidian styling and clean vector SVG icons.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/game-engine.php';

$games = Database::fetchAll("SELECT * FROM game_types WHERE is_active = 1 ORDER BY id ASC");
$activeSession = GameEngine::getActiveOrWaitingSession();

$pageTitle = 'All 10 Games';
include __DIR__ . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-4 space-y-5 flex-1 w-full pb-10">

    <div class="space-y-1">
        <h1 class="text-xl font-extrabold text-white tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="12" x="2" y="6" rx="3"></rect>
                <path d="M6 12h4m-2-2v4"></path>
                <circle cx="16" cy="10" r="1" fill="currentColor"></circle>
                <circle cx="18" cy="14" r="1" fill="currentColor"></circle>
            </svg>
            The 10 Mini-Games
        </h1>
        <p class="text-xs text-slate-400">Competitive, brain-teasing, and romantic games for Olamilekan & Adunni.</p>
    </div>

    <!-- Active session alert if one is waiting -->
    <?php 
        $currentUserId = Auth::getCurrentUserId() ?? 1;
        $partner = Auth::getPartner();
        $hasActive = !empty($activeSession);
        $isWaiting = $hasActive && ($activeSession['status'] === 'waiting');
        $isInitiator = $hasActive && ($activeSession['initiator_id'] === $currentUserId);
    ?>
    <div id="catalog-active-banner" style="<?= $hasActive ? 'display: block;' : 'display: none;' ?>">
        <?php if ($hasActive): ?>
            <div class="glass-card p-3.5 rounded-2xl border border-emerald-500/40 flex items-center justify-between gap-3 bg-emerald-950/20 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                        <?= getGameSvg($activeSession['game_slug'], 'w-5 h-5') ?>
                    </div>
                    <div>
                        <span class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <?= $isWaiting ? ($isInitiator ? 'Waiting for Partner' : 'Invitation Waiting') : 'Active Match' ?>
                        </span>
                        <div class="text-xs font-bold text-white"><?= htmlspecialchars($activeSession['game_name']) ?></div>
                    </div>
                </div>
                <?php if ($isWaiting && !$isInitiator): ?>
                    <button onclick="window.duoCommon.joinGame('<?= $activeSession['uuid'] ?>', '<?= $activeSession['game_slug'] ?>', this)" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-900/30 active:scale-95 transition-all ring-2 ring-emerald-400/40 animate-pulse">
                        Join Now
                    </button>
                <?php else: ?>
                    <a href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-900/30 active:scale-95 transition-all">
                        <?= $isWaiting ? 'View Board' : 'Resume' ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Category Filter Pills -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar text-xs">
        <button onclick="filterCategory('all')" class="cat-pill px-3 py-1.5 rounded-full bg-emerald-600 text-white font-bold whitespace-nowrap active:scale-95 transition-all shadow-sm">All Games</button>
        <button onclick="filterCategory('Strategy')" class="cat-pill px-3 py-1.5 rounded-full bg-slate-900/90 border border-emerald-500/20 text-slate-300 hover:text-white whitespace-nowrap active:scale-95 transition-all">Strategy</button>
        <button onclick="filterCategory('Romantic')" class="cat-pill px-3 py-1.5 rounded-full bg-slate-900/90 border border-emerald-500/20 text-slate-300 hover:text-white whitespace-nowrap active:scale-95 transition-all">Romantic</button>
        <button onclick="filterCategory('Brain Game')" class="cat-pill px-3 py-1.5 rounded-full bg-slate-900/90 border border-emerald-500/20 text-slate-300 hover:text-white whitespace-nowrap active:scale-95 transition-all">Brain</button>
        <button onclick="filterCategory('Creative')" class="cat-pill px-3 py-1.5 rounded-full bg-slate-900/90 border border-emerald-500/20 text-slate-300 hover:text-white whitespace-nowrap active:scale-95 transition-all">Creative</button>
    </div>

    <!-- Games List -->
    <div class="space-y-3.5" id="games-container">
        <?php foreach ($games as $idx => $game): ?>
            <div class="game-item glass-card p-4 rounded-3xl border border-emerald-500/15 space-y-3 hover:border-emerald-500/40 transition-all bg-[#0d1410]/80" data-category="<?= htmlspecialchars($game['category']) ?>">
                
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-950/40 border border-emerald-500/30 flex items-center justify-center text-emerald-400 shadow-inner">
                            <?= getGameSvg($game['slug'], 'w-6 h-6 text-emerald-400') ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-400">Game <?= $idx + 1 ?></span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-800/80 text-slate-300 border border-slate-700">
                                    <?= htmlspecialchars($game['category']) ?>
                                </span>
                            </div>
                            <h2 class="text-sm font-black text-white"><?= htmlspecialchars($game['name']) ?></h2>
                        </div>
                    </div>

                    <!-- Points pill -->
                    <span class="text-[10px] font-bold text-amber-300 bg-amber-950/40 border border-amber-500/30 px-2 py-1 rounded-full whitespace-nowrap flex items-center gap-1">
                        <svg class="w-3 h-3 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                        +<?= $game['points_win'] ?> pts
                    </span>
                </div>

                <p class="text-xs text-slate-300 leading-relaxed"><?= htmlspecialchars($game['description']) ?></p>

                <!-- Rules collapsible summary -->
                <div class="bg-slate-950/70 p-2.5 rounded-2xl border border-slate-800 text-[11px] text-slate-400">
                    <span class="font-bold text-emerald-300">Rules:</span> <?= htmlspecialchars($game['rules']) ?>
                </div>

                <div class="pt-1">
                    <?php 
                        $isThisGameActive = ($hasActive && $activeSession['game_slug'] === $game['slug']);
                    ?>
                    <?php if ($isThisGameActive && $isWaiting && !$isInitiator): ?>
                        <button id="catalog-btn-<?= $game['slug'] ?>" onclick="window.duoCommon.joinGame('<?= $activeSession['uuid'] ?>', '<?= $activeSession['game_slug'] ?>', this)" class="w-full py-2.5 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2 ring-2 ring-emerald-500/40 animate-pulse">
                            <span>JOIN <?= strtoupper(htmlspecialchars($partner['display_name'])) ?> NOW</span>
                            <svg class="w-4 h-4 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                    <?php elseif ($isThisGameActive && $isWaiting && $isInitiator): ?>
                        <a id="catalog-btn-<?= $game['slug'] ?>" href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" class="w-full py-2.5 px-4 rounded-2xl bg-emerald-950/60 hover:bg-emerald-900/60 border border-emerald-500/40 text-emerald-300 font-extrabold text-xs active:scale-95 transition-all flex items-center justify-center gap-2">
                            <span>Waiting for <?= htmlspecialchars($partner['display_name']) ?>...</span>
                        </a>
                    <?php elseif ($isThisGameActive && !$isWaiting): ?>
                        <a id="catalog-btn-<?= $game['slug'] ?>" href="/games/<?= $activeSession['game_slug'] ?>.php?session=<?= $activeSession['uuid'] ?>" class="w-full py-2.5 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 text-white font-extrabold text-xs shadow-lg active:scale-95 transition-all flex items-center justify-center gap-2">
                            <span>Resume Match</span>
                            <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </a>
                    <?php else: ?>
                        <button id="catalog-btn-<?= $game['slug'] ?>" onclick="startGame('<?= $game['slug'] ?>', this)" class="w-full py-2.5 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2">
                            <span>Launch & Play Together</span>
                            <svg class="w-4 h-4 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</main>

<script>
function filterCategory(cat) {
    document.querySelectorAll('.cat-pill').forEach(btn => {
        if (btn.innerText.toLowerCase().includes(cat.toLowerCase()) || (cat === 'all' && btn.innerText.includes('All'))) {
            btn.className = 'cat-pill px-3 py-1.5 rounded-full bg-emerald-600 text-white font-bold whitespace-nowrap active:scale-95 transition-all shadow-sm';
        } else {
            btn.className = 'cat-pill px-3 py-1.5 rounded-full bg-slate-900/90 border border-emerald-500/20 text-slate-300 hover:text-white whitespace-nowrap active:scale-95 transition-all';
        }
    });

    document.querySelectorAll('.game-item').forEach(card => {
        const itemCat = card.getAttribute('data-category');
        if (cat === 'all' || itemCat.toLowerCase().includes(cat.toLowerCase())) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

async function startGame(slug, btn = null) {
    if (!btn && window.event && window.event.currentTarget) {
        btn = window.event.currentTarget;
    }
    if (btn && window.duoCommon) {
        window.duoCommon.setButtonLoading(btn, true, 'Launching Game...');
    }
    if (window.duoAudio) window.duoAudio.playJoin();
    try {
        const res = await fetch('/api/games/start.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ game_slug: slug })
        });
        const data = await res.json();
        if (data.success && data.data && data.data.redirect) {
            window.location.href = data.data.redirect;
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
            alert(data.error || 'Could not start game');
        }
    } catch (e) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        alert('Connection error');
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
