<?php
/**
 * DUO PLAY - Profile & Couple Space
 * Exclusive relationship hub for Olamilekan & Adunni with Emerald & Warm Gold palette.
 */
require_once __DIR__ . '/includes/auth.php';

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();
$currentUserId = Auth::getCurrentUserId() ?? 1;

$customQuestions = Database::fetchAll("SELECT * FROM couple_questions WHERE is_custom = 1 ORDER BY id DESC");
$customChallenges = Database::fetchAll("SELECT * FROM game_challenges WHERE is_custom = 1 ORDER BY id DESC");

$notes = Database::fetchAll("
    SELECT n.*, u.display_name as author_name, u.avatar as author_avatar
    FROM couple_notes n
    JOIN users u ON n.author_id = u.id
    ORDER BY n.pinned DESC, n.id DESC
");

$forfeits = Database::fetchAll("
    SELECT f.*, 
           u1.display_name as assigned_to_name, u1.avatar as assigned_to_avatar,
           u2.display_name as assigned_by_name, u2.avatar as assigned_by_avatar
    FROM couple_forfeits f
    JOIN users u1 ON f.assigned_to = u1.id
    JOIN users u2 ON f.assigned_by = u2.id
    ORDER BY CASE WHEN f.status = 'pending' THEN 0 ELSE 1 END, f.id DESC
");

$pageTitle = 'Couple Space & Profile';
include __DIR__ . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-4 space-y-6 flex-1 w-full pb-12">

    <div class="space-y-1">
        <h1 class="text-xl font-extrabold text-white tracking-tight flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
            </svg>
            Couple Space & Profile
        </h1>
        <p class="text-xs text-slate-400">Sweet love notes, playful forfeits, and profile settings for Olamilekan & Adunni.</p>
    </div>

    <!-- Active Device Identity Card -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-3 shadow-lg bg-[#0d1410]/90">
        <div class="flex items-center justify-between text-[11px] font-bold text-slate-400 uppercase tracking-wider">
            <span>Device Profile Selector</span>
            <span class="text-emerald-400 text-[10px]">Active: <?= htmlspecialchars($currentUser['display_name']) ?></span>
        </div>
        
        <div class="grid grid-cols-2 gap-3">
            <button onclick="window.duoCommon.switchPlayer(1)" class="p-3.5 rounded-2xl flex items-center gap-3 border <?= $currentUserId === 1 ? 'bg-emerald-950/60 border-emerald-500 text-white font-bold shadow-lg shadow-emerald-950/50 ring-1 ring-emerald-500/50' : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-700' ?> transition-all active:scale-95 text-left">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-sm shadow-md ring-2 ring-emerald-500/30">
                    O
                </div>
                <div>
                    <div class="text-xs font-bold text-white">Olamilekan</div>
                    <div class="text-[10px] text-emerald-400/80 font-medium">Player 1</div>
                </div>
            </button>

            <button onclick="window.duoCommon.switchPlayer(2)" class="p-3.5 rounded-2xl flex items-center gap-3 border <?= $currentUserId === 2 ? 'bg-amber-950/50 border-amber-500 text-white font-bold shadow-lg shadow-amber-950/50 ring-1 ring-amber-500/50' : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-700' ?> transition-all active:scale-95 text-left">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center text-sm shadow-md ring-2 ring-amber-500/30">
                    A
                </div>
                <div>
                    <div class="text-xs font-bold text-white">Adunni</div>
                    <div class="text-[10px] text-amber-400/80 font-medium">Player 2</div>
                </div>
            </button>
        </div>
    </div>

    <!-- SECTION 1: Couple Love Notes Board -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-4 shadow-xl bg-[#0d1410]/90">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>
                <div>
                    <h2 class="text-xs font-bold text-white uppercase tracking-wider">Couple Love Notes</h2>
                    <p class="text-[10px] text-slate-400">Sticky notes, date ideas & messages for each other</p>
                </div>
            </div>
            <button onclick="document.getElementById('add-note-modal').classList.remove('hidden')" class="px-3 py-1.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600 border border-emerald-500/40 text-emerald-200 hover:text-white text-xs font-bold transition-all active:scale-95 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                New Note
            </button>
        </div>

        <!-- Sticky Notes Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="notes-grid">
            <?php if (empty($notes)): ?>
                <div class="sm:col-span-2 p-6 rounded-2xl bg-slate-950/60 border border-slate-800 text-center text-xs text-slate-400">
                    No love notes yet. Leave a sweet note or date idea for your partner!
                </div>
            <?php else: ?>
                <?php foreach ($notes as $note): ?>
                    <div class="p-3.5 rounded-2xl border relative flex flex-col justify-between space-y-2.5 shadow-md bg-slate-950/80 border-emerald-500/20">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <?= getPlayerBadgeHtml($note['author_id'], 'sm') ?>
                                <span class="text-[11px] font-bold text-white"><?= htmlspecialchars($note['author_name']) ?></span>
                                <?php if ($note['pinned']): ?>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded-md bg-amber-500/20 text-amber-300 border border-amber-500/30 flex items-center gap-0.5 font-bold">
                                        <svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle></svg>
                                        Pinned
                                    </span>
                                <?php endif; ?>
                            </div>
                            <button onclick="deleteNote('<?= $note['uuid'] ?>')" class="text-slate-500 hover:text-rose-400 text-xs px-1" title="Remove note">✕</button>
                        </div>

                        <p class="text-xs text-slate-200 leading-relaxed font-medium">
                            <?= htmlspecialchars($note['note_text']) ?>
                        </p>

                        <span class="text-[9px] text-slate-500 self-end">
                            <?= timeAgo($note['created_at']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- SECTION 2: Playful Forfeits & Punishments -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-4 shadow-xl bg-[#0d1410]/90">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-amber-400">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                </div>
                <div>
                    <h2 class="text-xs font-bold text-white uppercase tracking-wider">Playful Forfeits</h2>
                    <p class="text-[10px] text-slate-400">Lighthearted consequences for game losers</p>
                </div>
            </div>
            <button onclick="document.getElementById('add-forfeit-modal').classList.remove('hidden')" class="px-3 py-1.5 rounded-xl bg-amber-600/30 hover:bg-amber-600 border border-amber-500/40 text-amber-200 hover:text-white text-xs font-bold transition-all active:scale-95 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Assign
            </button>
        </div>

        <div class="space-y-2.5" id="forfeits-list">
            <?php if (empty($forfeits)): ?>
                <div class="p-6 rounded-2xl bg-slate-950/60 border border-slate-800 text-center text-xs text-slate-400">
                    No active forfeits. Set a playful reward or dare for the next match!
                </div>
            <?php else: ?>
                <?php foreach ($forfeits as $f): ?>
                    <?php $isPending = ($f['status'] === 'pending'); ?>
                    <div class="p-3 rounded-2xl bg-slate-950/70 border <?= $isPending ? 'border-amber-500/40' : 'border-emerald-500/20 opacity-75' ?> flex items-center justify-between gap-3 text-xs">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-white text-xs"><?= htmlspecialchars($f['title']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $isPending ? 'bg-amber-500/20 text-amber-300 border-amber-500/30' : 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' ?>">
                                    <?= $isPending ? 'Pending' : 'Fulfilled' ?>
                                </span>
                            </div>
                            <p class="text-slate-300 text-[11px] leading-relaxed"><?= htmlspecialchars($f['description']) ?></p>
                            <div class="text-[10px] text-slate-400">
                                Assigned to: <strong class="text-amber-300"><?= htmlspecialchars($f['assigned_to_name']) ?></strong> by <?= htmlspecialchars($f['assigned_by_name']) ?>
                            </div>
                        </div>

                        <div class="shrink-0 flex flex-col items-end gap-1.5">
                            <?php if ($isPending): ?>
                                <button onclick="fulfillForfeit('<?= $f['uuid'] ?>')" class="px-2.5 py-1 rounded-xl bg-emerald-600/30 hover:bg-emerald-600 text-emerald-200 hover:text-white border border-emerald-500/40 text-[10px] font-bold transition-all active:scale-95 whitespace-nowrap">
                                    Mark Done
                                </button>
                            <?php endif; ?>
                            <button onclick="deleteForfeit('<?= $f['uuid'] ?>')" class="text-slate-500 hover:text-rose-400 text-xs px-1">✕</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- SECTION 3: Edit Your Profile -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-4 bg-[#0d1410]/90">
        <h2 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            Your Profile Information
        </h2>

        <form id="profile-form" class="space-y-3 text-xs">
            <div>
                <label class="block text-slate-400 mb-1 font-medium">Display Name</label>
                <input type="text" id="display-name" value="<?= htmlspecialchars($currentUser['display_name']) ?>" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Bio / Couple Note</label>
                <input type="text" id="bio" value="<?= htmlspecialchars($currentUser['bio']) ?>" placeholder="e.g. Always ready for our next match" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-emerald-500">
            </div>

            <input type="hidden" id="selected-avatar" value="<?= htmlspecialchars($currentUser['avatar']) ?>">

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                <span>Save Profile Changes</span>
            </button>
        </form>
    </div>

    <!-- SECTION 4: App Preferences -->
    <div class="glass-card p-4 rounded-3xl border border-emerald-500/20 space-y-3 bg-[#0d1410]/90">
        <h2 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                <path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path>
            </svg>
            Audio & Preferences
        </h2>
        
        <div class="space-y-2 text-xs">
            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/60 border border-slate-800">
                <div>
                    <div class="font-bold text-white">Procedural Sound Effects</div>
                    <div class="text-[10px] text-slate-400">Tactile moves, wins, and chimes</div>
                </div>
                <button type="button" onclick="toggleSoundPreference()" id="sound-pref-btn" class="px-3 py-1 rounded-xl bg-emerald-600 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                    </svg>
                    <span>ON</span>
                </button>
            </div>

            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/60 border border-slate-800">
                <div>
                    <div class="font-bold text-white">Live Floating Reactions</div>
                    <div class="text-[10px] text-slate-400">Real-time reaction particle bursts</div>
                </div>
                <span class="px-3 py-1 rounded-xl bg-emerald-600/20 text-emerald-300 font-bold text-xs border border-emerald-500/30">Active</span>
            </div>
        </div>
    </div>

</main>

<!-- Modal: Add Sweet Note -->
<div id="add-note-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="glass-card max-w-sm w-full p-5 rounded-3xl border border-emerald-500/40 space-y-4 shadow-2xl bg-[#0d1410]">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path></svg>
                Add Couple Note
            </h3>
            <button onclick="document.getElementById('add-note-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-sm">✕</button>
        </div>

        <form id="add-note-form" onsubmit="submitNote(event)" class="space-y-3 text-xs">
            <div>
                <label class="block text-slate-400 mb-1 font-medium">Your Note / Date Idea</label>
                <textarea id="note-text" rows="3" required placeholder="e.g. Dinner reservation next Friday at 7pm!" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-emerald-500"></textarea>
            </div>

            <input type="hidden" id="note-color" value="#059669">

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="note-pinned" class="rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-0">
                <label for="note-pinned" class="text-slate-300">Pin to top of couple board</label>
            </div>

            <div class="pt-2 flex gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold shadow-md active:scale-95 transition-all">
                    Post Note
                </button>
                <button type="button" onclick="document.getElementById('add-note-modal').classList.add('hidden')" class="px-3 py-2.5 bg-slate-900 text-slate-300 rounded-xl border border-slate-800">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Assign Playful Forfeit -->
<div id="add-forfeit-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="glass-card max-w-sm w-full p-5 rounded-3xl border border-amber-500/40 space-y-4 shadow-2xl bg-[#0d1410]">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                Assign Playful Forfeit
            </h3>
            <button onclick="document.getElementById('add-forfeit-modal').classList.add('hidden')" class="text-slate-400 hover:text-white text-sm">✕</button>
        </div>

        <form id="add-forfeit-form" onsubmit="submitForfeit(event)" class="space-y-3 text-xs">
            <div>
                <label class="block text-slate-400 mb-1 font-medium">Forfeit Title</label>
                <input type="text" id="forfeit-title" required placeholder="e.g. Cook breakfast this weekend" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Details & Conditions</label>
                <textarea id="forfeit-desc" rows="2" placeholder="e.g. Includes fresh coffee and pancakes!" class="w-full bg-slate-900 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-amber-500"></textarea>
            </div>

            <div>
                <label class="block text-slate-400 mb-1 font-medium">Assign To</label>
                <select id="forfeit-assigned-to" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-white">
                    <option value="<?= ($currentUserId === 1) ? 2 : 1 ?>">Partner (<?= htmlspecialchars($partner['display_name']) ?>)</option>
                    <option value="<?= $currentUserId ?>">Myself</option>
                </select>
            </div>

            <div class="pt-2 flex gap-2">
                <button type="submit" class="flex-1 py-2.5 bg-amber-600 hover:bg-amber-500 text-white rounded-xl font-bold shadow-md active:scale-95 transition-all">
                    Assign Forfeit
                </button>
                <button type="button" onclick="document.getElementById('add-forfeit-modal').classList.add('hidden')" class="px-3 py-2.5 bg-slate-900 text-slate-300 rounded-xl border border-slate-800">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
async function submitNote(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const text = document.getElementById('note-text').value.trim();
    const color = document.getElementById('note-color').value;
    const pinned = document.getElementById('note-pinned').checked ? 1 : 0;

    if (!text) return;
    if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, true, 'Posting Note...');

    try {
        const res = await fetch('/api/couple/notes.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ note_text: text, color, pinned })
        });
        const data = await res.json();
        if (data.success) {
            if (window.duoAudio) window.duoAudio.playHeart();
            window.location.reload();
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        }
    } catch (err) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
    }
}

async function deleteNote(uuid) {
    if (!confirm('Remove this note?')) return;
    try {
        await fetch(`/api/couple/notes.php?delete=${uuid}`);
        window.location.reload();
    } catch (e) {}
}

async function submitForfeit(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const title = document.getElementById('forfeit-title').value.trim();
    const desc = document.getElementById('forfeit-desc').value.trim();
    const assignedTo = document.getElementById('forfeit-assigned-to').value;

    if (!title) return;
    if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, true, 'Assigning...');

    try {
        const res = await fetch('/api/couple/punishments.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, description: desc, assigned_to: assignedTo })
        });
        const data = await res.json();
        if (data.success) {
            if (window.duoAudio) window.duoAudio.playPop();
            window.location.reload();
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        }
    } catch (err) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
    }
}

async function fulfillForfeit(uuid, btn = null) {
    if (!btn && window.event && window.event.currentTarget) {
        btn = window.event.currentTarget;
    }
    if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, true, 'Completing...');
    try {
        const res = await fetch('/api/couple/punishments.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'fulfill', uuid })
        });
        const data = await res.json();
        if (data.success) {
            if (window.duoAudio) window.duoAudio.playWin();
            window.location.reload();
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        }
    } catch (err) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
    }
}

async function deleteForfeit(uuid) {
    if (!confirm('Remove this forfeit?')) return;
    try {
        await fetch(`/api/couple/punishments.php?delete=${uuid}`);
        window.location.reload();
    } catch (e) {}
}

function toggleSoundPreference() {
    if (window.duoAudio) {
        const enabled = window.duoAudio.toggle();
        const btn = document.getElementById('sound-pref-btn');
        if (btn) {
            btn.innerHTML = enabled ? `
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon></svg>
                <span>ON</span>
            ` : `
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="1" y1="1" x2="23" y2="23"></line><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon></svg>
                <span>OFF</span>
            `;
            btn.className = enabled ? 'px-3 py-1 rounded-xl bg-emerald-600 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm' : 'px-3 py-1 rounded-xl bg-slate-800 text-slate-400 font-bold text-xs flex items-center gap-1.5';
        }
        if (enabled) window.duoAudio.playPop();
    }
}

document.getElementById('profile-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const displayName = document.getElementById('display-name').value.trim();
    const avatar = document.getElementById('selected-avatar').value;
    const bio = document.getElementById('bio').value.trim();

    if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, true, 'Saving Profile...');

    try {
        const res = await fetch('/api/auth/profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ display_name: displayName, avatar, bio })
        });
        const data = await res.json();
        if (data.success) {
            if (window.duoAudio) window.duoAudio.playWin();
            window.duoCommon.showToast('Profile saved successfully');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
            alert(data.error || 'Could not save profile');
        }
    } catch (e) {
        if (btn && window.duoCommon) window.duoCommon.setButtonLoading(btn, false);
        alert('Could not save profile');
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
