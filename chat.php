<?php
/**
 * DUO PLAY - Private Two-Player Chat
 * Mature Luxury Emerald & Obsidian Theme
 */
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();
$currentUserId = Auth::getCurrentUserId();
$partnerIsP1 = ($partner['id'] === 1);

$pageTitle = 'Private Chat';
include __DIR__ . '/includes/header.php';
?>

<main class="max-w-md mx-auto px-4 py-3 flex-1 flex flex-col w-full h-[calc(100vh-140px)]">

    <!-- Chat Header with Partner Status -->
    <div class="glass-card px-4 py-3 rounded-2xl border border-emerald-500/20 flex items-center justify-between mb-3 shadow-md">
        <div class="flex items-center gap-3">
            <div class="relative">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-black text-white shadow-md <?= $partnerIsP1 ? 'bg-gradient-to-br from-emerald-600 to-emerald-800' : 'bg-gradient-to-br from-amber-600 to-amber-800' ?>">
                    <?= $partnerIsP1 ? 'O' : 'A' ?>
                </div>
                <span class="absolute -bottom-1 -right-1 w-3 h-3 rounded-full border-2 border-[#070A08] <?= $partner['is_online'] ? 'bg-emerald-400' : 'bg-slate-600' ?>"></span>
            </div>
            <div>
                <h2 class="font-extrabold text-sm text-white"><?= htmlspecialchars($partner['display_name']) ?></h2>
                <span class="text-[10px] text-emerald-400 font-medium">Private 2-Player Thread 🔒</span>
            </div>
        </div>

        <!-- Quick actions: Voice call and Love reaction -->
        <div class="flex items-center gap-2">
            <button onclick="window.duoVoice.startCall()" class="px-3 py-1.5 rounded-xl bg-[#141E18] hover:bg-emerald-600/30 border border-emerald-500/30 text-emerald-300 text-xs font-bold transition-all active:scale-95 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                <span>Call</span>
            </button>
            <button onclick="window.duoReactions.send('❤️')" class="w-8 h-8 rounded-xl bg-[#141E18] hover:bg-emerald-600/30 border border-emerald-500/30 text-xs flex items-center justify-center active:scale-90" title="Send Reaction">
                ❤️
            </button>
        </div>
    </div>

    <!-- Messages Container -->
    <div id="chat-messages-container" class="flex-1 overflow-y-auto space-y-3 p-3.5 glass-panel rounded-3xl border border-emerald-500/15 mb-3 text-xs flex flex-col">
        <div class="text-center py-4 text-slate-500 text-[11px]">
            <span>End-to-end private conversation between Olamilekan & Adunni</span>
        </div>
        <!-- Loaded dynamically -->
    </div>

    <!-- Quick Phrase Strip -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-2 no-scrollbar text-[11px] px-1">
        <button type="button" onclick="insertQuickPhrase('Your turn! 🎯')" class="px-2.5 py-1 rounded-xl bg-[#0E1410] border border-emerald-500/20 text-emerald-300 whitespace-nowrap active:scale-95">Your turn! 🎯</button>
        <button type="button" onclick="insertQuickPhrase('Good game! 🔥')" class="px-2.5 py-1 rounded-xl bg-[#0E1410] border border-emerald-500/20 text-emerald-300 whitespace-nowrap active:scale-95">Good game! 🔥</button>
        <button type="button" onclick="insertQuickPhrase('Rematch? 😏')" class="px-2.5 py-1 rounded-xl bg-[#0E1410] border border-emerald-500/20 text-slate-300 whitespace-nowrap active:scale-95">Rematch? 😏</button>
        <button type="button" onclick="insertQuickPhrase('Love you! 💕')" class="px-2.5 py-1 rounded-xl bg-[#0E1410] border border-emerald-500/20 text-amber-300 whitespace-nowrap active:scale-95">Love you! 💕</button>
    </div>

    <!-- Chat Input Form -->
    <form id="chat-form" class="flex items-center gap-2">
        <input type="text" id="chat-message-input" placeholder="Type a message to your partner..." autocomplete="off" class="flex-1 bg-[#0E1410] border border-emerald-500/30 focus:border-emerald-400 rounded-2xl px-4 py-3 text-xs text-white placeholder-slate-500 focus:outline-none transition-all shadow-inner">
        
        <button type="submit" id="chat-submit-btn" class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-950/50 active:scale-95 transition-all">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
        </button>
    </form>

</main>

<script>
const container = document.getElementById('chat-messages-container');
const form = document.getElementById('chat-form');
const input = document.getElementById('chat-message-input');
const submitBtn = document.getElementById('chat-submit-btn');
let isSubmitting = false;

function insertQuickPhrase(phrase) {
    input.value = phrase;
    input.focus();
}

function appendMessage(msg) {
    if (!msg || !msg.message) return;

    // Strict deduplication check: if message with this ID is already in DOM, skip!
    if (msg.id && document.getElementById('msg-' + msg.id)) {
        return;
    }

    const isMe = (msg.sender_id === window.DUO_CURRENT_USER_ID);
    const div = document.createElement('div');
    if (msg.id) div.id = 'msg-' + msg.id;
    div.className = `flex flex-col ${isMe ? 'items-end' : 'items-start'} max-w-[85%] ${isMe ? 'self-end' : 'self-start'}`;
    
    div.innerHTML = `
        <div class="rounded-2xl px-4 py-2.5 ${isMe ? 'bg-gradient-to-r from-emerald-600 to-teal-700 text-white rounded-br-none' : 'bg-[#0E1410] border border-emerald-500/20 text-slate-100 rounded-bl-none'} shadow-md">
            <p class="break-words leading-relaxed text-xs">${escapeHtml(msg.message)}</p>
        </div>
        <span class="text-[9px] text-slate-500 mt-1 px-1">${msg.time || 'now'}</span>
    `;
    
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

function escapeHtml(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.replace(/[&<>"']/g, m => map[m]);
}

async function loadMessages() {
    try {
        const res = await fetch('/api/chat/messages.php');
        const data = await res.json();
        if (data.success && data.data && data.data.messages) {
            container.innerHTML = '';
            data.data.messages.forEach(m => appendMessage(m));
        }
    } catch (e) {}
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text || isSubmitting) return;

    isSubmitting = true;
    if (window.duoCommon) window.duoCommon.setButtonLoading(submitBtn, true, '');
    else submitBtn.disabled = true;
    input.value = '';

    if (window.duoAudio) window.duoAudio.playMessage();

    try {
        const res = await fetch('/api/chat/messages.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text })
        });
        const data = await res.json();
        if (data.success && data.data) {
            appendMessage(data.data);
        }
    } catch (err) {} finally {
        isSubmitting = false;
        if (window.duoCommon) window.duoCommon.setButtonLoading(submitBtn, false);
        else submitBtn.disabled = false;
    }
});

// Realtime incoming message listener (only handles messages from partner)
if (window.duoRealtime) {
    window.duoRealtime.on('chat.message', (msg) => {
        if (msg.sender_id !== window.DUO_CURRENT_USER_ID) {
            appendMessage(msg);
            if (window.duoAudio) window.duoAudio.playMessage();
        }
    });
}

loadMessages();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
