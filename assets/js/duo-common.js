/**
 * DUO PLAY - Core Shared UI & Presence Controller
 * Mature Emerald & Obsidian styling with SVG icons and strict message deduplication.
 */

class DuoCommon {
    constructor() {
        this.activeGameBanner = null;
        this.chatDrawer = null;
    }

    init() {
        this.setupActiveGameWatcher();
        this.setupQuickReactionsBar();
        this.setupInGameChatDrawer();
        this.setupPwaInstall();

        // Automatic loading state on any element with data-action-loading or .btn-action-loading
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('button[data-action-loading], a[data-action-loading], .btn-action-loading');
            if (btn && !btn.disabled && btn.dataset.isLoading !== 'true') {
                const text = btn.getAttribute('data-action-loading') || '';
                this.setButtonLoading(btn, true, text);
            }
        });
    }

    setupActiveGameWatcher() {
        if (!window.duoRealtime) return;

        window.duoRealtime.on('game.started', async (data) => {
            if (data.initiator_id !== window.DUO_CURRENT_USER_ID) {
                // Verify that this session is actually currently waiting
                if (data.uuid) {
                    try {
                        const res = await fetch(`/api/games/state.php?uuid=${data.uuid}`);
                        const stateData = await res.json();
                        if (!stateData.success || !stateData.data.session || stateData.data.session.status !== 'waiting') {
                            return; // Not currently waiting, skip stale notification!
                        }
                    } catch (e) {}
                }
                this.showJoinBanner(data);
                this.updateGameCardsForJoin(data);
                this.showToast(`${data.initiator_name || 'Partner'} started ${data.game_name}!`, 'info');
            }
        });

        window.duoRealtime.on('game.joined', (data) => {
            this.hideJoinBanner();
            this.updateGameCardsForActive(data);
        });

        window.duoRealtime.on('game.cancelled', (data) => {
            this.hideJoinBanner();
            this.resetGameCards();
            this.showToast(`Game was cancelled`, 'info');
        });

        window.duoRealtime.on('game.completed', (data) => {
            this.hideJoinBanner();
            this.resetGameCards();
        });

        window.duoRealtime.on('partner.presence', (partner) => {
            this.updatePartnerUI(partner);
        });
    }

    updateGameCardsForJoin(game) {
        // 1. Update Hero Match banner if on dashboard
        const hero = document.getElementById('hero-game-status');
        if (hero) {
            hero.style.display = 'block';
            hero.innerHTML = `
                <div class="bg-[#0E1410] backdrop-blur-xl p-5 rounded-3xl space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-[#141E18] border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                    <line x1="6" y1="12" x2="10" y2="12"></line>
                                    <line x1="8" y1="10" x2="8" y2="14"></line>
                                    <line x1="15" y1="13" x2="15.01" y2="13"></line>
                                    <line x1="18" y1="11" x2="18.01" y2="11"></line>
                                </svg>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-emerald-400">
                                    Invitation · Join Now
                                </span>
                                <h3 class="text-base font-extrabold text-white">${game.game_name}</h3>
                            </div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-300 leading-relaxed">
                        ${game.initiator_name || 'Partner'} started a game! Tap Join below to start playing together.
                    </p>
                    <div class="flex items-center gap-2 pt-1">
                        <button onclick="window.duoCommon.joinGame('${game.uuid}', '${game.game_slug}', this)" class="flex-1 py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all text-center flex items-center justify-center gap-2 ring-2 ring-emerald-500/50 animate-pulse">
                            <span>JOIN MATCH NOW</span>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                        <button onclick="cancelActiveGame('${game.uuid}', this)" class="py-3 px-3.5 rounded-2xl bg-[#141E18] border border-slate-700 hover:border-rose-500/50 text-slate-400 hover:text-rose-400 text-xs font-semibold active:scale-95 transition-all" title="Cancel Game">
                            ✕ Cancel
                        </button>
                    </div>
                </div>
            `;
        }

        // 2. Update the specific game card on dashboard
        const dashBtn = document.getElementById('btn-play-' + game.game_slug);
        if (dashBtn) {
            dashBtn.className = 'w-full py-2 px-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 border border-emerald-400 text-white text-xs font-black shadow-lg shadow-emerald-950/60 active:scale-95 transition-all flex items-center justify-center gap-1.5 ring-2 ring-emerald-500/40 animate-pulse';
            dashBtn.onclick = (e) => this.joinGame(game.uuid, game.game_slug, e.currentTarget);
            dashBtn.innerHTML = `
                <span>JOIN ${(game.initiator_name || 'PARTNER').toUpperCase()}</span>
                <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            `;
        }

        // 3. Update the specific game card in games.php catalog
        const catBtn = document.getElementById('catalog-btn-' + game.game_slug);
        if (catBtn) {
            catBtn.className = 'w-full py-2.5 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2 ring-2 ring-emerald-500/40 animate-pulse';
            catBtn.onclick = (e) => this.joinGame(game.uuid, game.game_slug, e.currentTarget);
            catBtn.innerHTML = `
                <span>JOIN ${(game.initiator_name || 'PARTNER').toUpperCase()} NOW</span>
                <svg class="w-4 h-4 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            `;
        }
    }

    resetGameCards() {
        const hero = document.getElementById('hero-game-status');
        if (hero) hero.style.display = 'none';

        // Reset all dashboard buttons
        document.querySelectorAll('[id^="btn-play-"]').forEach(btn => {
            const slug = btn.id.replace('btn-play-', '');
            btn.className = 'w-full py-2 px-3 rounded-xl bg-[#070A08] hover:bg-emerald-600 border border-emerald-500/30 text-white text-xs font-bold transition-all active:scale-95 shadow-sm flex items-center justify-center gap-1.5';
            btn.onclick = (e) => startGame(slug, e.currentTarget);
            btn.innerHTML = `
                <span>Start Game</span>
                <svg class="w-3.5 h-3.5 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            `;
        });

        // Reset all catalog buttons
        document.querySelectorAll('[id^="catalog-btn-"]').forEach(btn => {
            const slug = btn.id.replace('catalog-btn-', '');
            btn.className = 'w-full py-2.5 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2';
            btn.onclick = (e) => startGame(slug, e.currentTarget);
            btn.innerHTML = `
                <span>Launch & Play Together</span>
                <svg class="w-4 h-4 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            `;
        });
    }

    updateGameCardsForActive(game) {
        const dashBtn = document.getElementById('btn-play-' + game.game_slug);
        if (dashBtn) {
            dashBtn.className = 'w-full py-2 px-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 text-white text-xs font-extrabold shadow-md active:scale-95 transition-all flex items-center justify-center gap-1.5';
            dashBtn.onclick = () => window.location.href = `/games/${game.game_slug}.php?session=${game.uuid}`;
            dashBtn.innerHTML = `<span>RESUME MATCH</span><svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>`;
        }
    }

    updatePartnerUI(partner) {
        const dot = document.getElementById('partner-status-dot');
        const text = document.getElementById('partner-status-text');
        const card = document.getElementById('partner-dashboard-card');

        if (dot && text) {
            if (partner.is_online) {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse';
                if (partner.is_in_game) {
                    text.innerText = 'In a game';
                    text.className = 'text-xs text-amber-300 font-medium';
                } else {
                    text.innerText = 'Online & ready';
                    text.className = 'text-xs text-emerald-400 font-medium';
                }
            } else {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-slate-600';
                text.innerText = 'Offline';
                text.className = 'text-xs text-slate-400 font-medium';
            }
        }
    }

    showJoinBanner(game) {
        let banner = document.getElementById('duo-active-game-banner');
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'duo-active-game-banner';
            banner.className = 'fixed bottom-20 left-4 right-4 max-w-md mx-auto z-40 bg-gradient-to-r from-emerald-600 to-teal-700 p-0.5 rounded-2xl shadow-2xl animate-bounce';
            document.body.appendChild(banner);
        }

        banner.innerHTML = `
            <div class="bg-[#0d1410] rounded-2xl p-4 flex items-center justify-between gap-3 border border-emerald-500/40">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-950/60 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="12" x="2" y="6" rx="3"></rect>
                            <path d="M6 12h4m-2-2v4"></path>
                            <circle cx="16" cy="10" r="1" fill="currentColor"></circle>
                            <circle cx="18" cy="14" r="1" fill="currentColor"></circle>
                        </svg>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Match Invitation
                        </div>
                        <div class="text-xs font-bold text-white">${game.game_name || 'Game'} waiting!</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="window.duoCommon.joinGame('${game.uuid}', '${game.game_slug}', this)" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-lg active:scale-95 transition-all">
                        Join Now
                    </button>
                    <button onclick="window.duoCommon.hideJoinBanner()" class="text-slate-400 hover:text-white px-2 py-1 text-sm">✕</button>
                </div>
            </div>
        `;
        banner.style.display = 'block';
    }

    hideJoinBanner() {
        const banner = document.getElementById('duo-active-game-banner');
        if (banner) banner.style.display = 'none';
    }

    setButtonLoading(btn, isLoading, loadingText = '') {
        if (!btn) return;
        if (isLoading) {
            if (btn.dataset.isLoading === 'true') return;
            btn.dataset.isLoading = 'true';
            btn.dataset.originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('btn-loading', 'is-loading', 'opacity-75', 'cursor-not-allowed', 'pointer-events-none');
            
            const currentText = btn.innerText.trim();
            const text = loadingText || (currentText ? currentText + '...' : 'Please wait...');
            
            btn.innerHTML = `
                <span class="inline-flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 animate-spin text-current shrink-0" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span>${text}</span>
                </span>
            `;
        } else {
            btn.dataset.isLoading = 'false';
            btn.disabled = false;
            btn.classList.remove('btn-loading', 'is-loading', 'opacity-75', 'cursor-not-allowed', 'pointer-events-none');
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        }
    }

    async joinGame(uuid, slug, btn = null) {
        if (!btn && window.event && window.event.currentTarget) {
            btn = window.event.currentTarget;
        }
        if (btn) this.setButtonLoading(btn, true, 'Joining Match...');
        try {
            const res = await fetch('/api/games/join.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ uuid })
            });
            const data = await res.json();
            if (data.success && data.data && data.data.redirect) {
                window.location.href = data.data.redirect;
            } else {
                window.location.href = `/games/${slug}.php?session=${uuid}`;
            }
        } catch (e) {
            window.location.href = `/games/${slug}.php?session=${uuid}`;
        }
    }

    setupQuickReactionsBar() {
        // Exclude completely on private chat page so it never covers the message input or send button
        if (window.location.pathname.includes('chat.php')) {
            const bar = document.getElementById('duo-floating-reaction-btn');
            if (bar) bar.remove();
            return;
        }

        let bar = document.getElementById('duo-floating-reaction-btn');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'duo-floating-reaction-btn';
            bar.className = 'fixed bottom-20 right-4 z-30';
            bar.innerHTML = `
                <div class="relative group">
                    <button id="reaction-toggle-btn" class="w-11 h-11 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white flex items-center justify-center shadow-lg shadow-emerald-950/60 ring-2 ring-emerald-500/30 hover:scale-105 active:scale-95 transition-all" title="Send Live Reaction">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                        </svg>
                    </button>
                    <div id="reaction-popover" class="hidden absolute bottom-14 right-0 bg-[#0d1410] border border-emerald-500/30 p-2.5 rounded-2xl shadow-2xl flex flex-wrap gap-2 w-52 z-50">
                        ${['❤️', '😂', '😍', '😭', '🔥', '👏', '😘', '😡', '🥰', '👀'].map(e => `
                            <button onclick="window.duoReactions.send('${e}')" class="text-2xl hover:scale-125 transition-transform p-1">
                                ${e}
                            </button>
                        `).join('')}
                    </div>
                </div>
            `;
            document.body.appendChild(bar);

            const toggle = document.getElementById('reaction-toggle-btn');
            const pop = document.getElementById('reaction-popover');
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                pop.classList.toggle('hidden');
            });
            document.addEventListener('click', () => pop.classList.add('hidden'));
        }
    }

    setupInGameChatDrawer() {
        // Only on game screens
        if (!window.location.pathname.includes('games/')) return;

        let chatBtn = document.getElementById('in-game-chat-btn');
        if (!chatBtn) {
            chatBtn = document.createElement('button');
            chatBtn.id = 'in-game-chat-btn';
            chatBtn.className = 'fixed bottom-20 left-4 z-30 w-11 h-11 rounded-full bg-slate-900 border border-emerald-500/40 text-emerald-400 hover:text-white flex items-center justify-center shadow-lg hover:scale-105 active:scale-95 transition-all relative';
            chatBtn.innerHTML = `
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
                </svg>
                <span id="in-game-unread-dot" class="hidden absolute -top-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 text-white text-[9px] font-extrabold flex items-center justify-center animate-pulse">1</span>
            `;
            document.body.appendChild(chatBtn);
        }

        let drawer = document.getElementById('in-game-chat-drawer');
        if (!drawer) {
            drawer = document.createElement('div');
            drawer.id = 'in-game-chat-drawer';
            drawer.className = 'fixed inset-y-0 left-0 w-80 max-w-[85vw] bg-[#0d1410] border-r border-emerald-500/20 z-50 transform -translate-x-full transition-transform duration-300 flex flex-col shadow-2xl';
            drawer.innerHTML = `
                <div class="p-3.5 border-b border-emerald-500/20 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
                        </svg>
                        <div>
                            <h3 class="font-extrabold text-white text-xs">Private Chat</h3>
                            <span class="text-[9px] text-emerald-400">In-Game Direct Messenger</span>
                        </div>
                    </div>
                    <button onclick="document.getElementById('in-game-chat-drawer').classList.add('-translate-x-full'); const f = document.getElementById('duo-floating-reaction-btn'); if (f) f.style.display = 'block';" class="text-slate-400 hover:text-white text-sm px-2">✕</button>
                </div>

                <!-- Quick Phrases Strip -->
                <div class="px-2 py-2 border-b border-emerald-500/10 flex items-center gap-1.5 overflow-x-auto no-scrollbar text-[10px]">
                    <button type="button" onclick="window.duoCommon.sendQuickText('Your turn!')" class="px-2.5 py-1 rounded-lg bg-emerald-950/60 border border-emerald-500/30 text-emerald-300 whitespace-nowrap active:scale-95">Your turn!</button>
                    <button type="button" onclick="window.duoCommon.sendQuickText('Nice move!')" class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-300 whitespace-nowrap active:scale-95">Nice move!</button>
                    <button type="button" onclick="window.duoCommon.sendQuickText('Rematch after this?')" class="px-2.5 py-1 rounded-lg bg-amber-950/40 border border-amber-500/30 text-amber-300 whitespace-nowrap active:scale-95">Rematch?</button>
                    <button type="button" onclick="window.duoCommon.sendQuickText('Thinking...')" class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-300 whitespace-nowrap active:scale-95">Thinking...</button>
                </div>

                <div id="drawer-messages" class="flex-1 overflow-y-auto p-3 space-y-2.5 text-xs">
                    <!-- messages -->
                </div>

                <form id="drawer-chat-form" class="p-2.5 border-t border-emerald-500/20 flex gap-1.5">
                    <input type="text" id="drawer-chat-input" placeholder="Type a message..." autocomplete="off" class="flex-1 bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">
                    <button type="submit" class="px-3 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold active:scale-95 flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </form>
            `;
            document.body.appendChild(drawer);

            chatBtn.addEventListener('click', () => {
                const isClosed = drawer.classList.contains('-translate-x-full');
                const floatBtn = document.getElementById('duo-floating-reaction-btn');
                if (isClosed) {
                    drawer.classList.remove('-translate-x-full');
                    if (floatBtn) floatBtn.style.display = 'none';
                    const dot = document.getElementById('in-game-unread-dot');
                    if (dot) dot.classList.add('hidden');
                    this.loadDrawerMessages();
                } else {
                    drawer.classList.add('-translate-x-full');
                    if (floatBtn) floatBtn.style.display = 'block';
                }
            });

            const form = document.getElementById('drawer-chat-form');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const inp = document.getElementById('drawer-chat-input');
                const text = inp.value.trim();
                if (!text) return;
                inp.value = '';
                if (window.duoAudio) window.duoAudio.playMessage();
                try {
                    await fetch('/api/chat/messages.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: text })
                    });
                    this.loadDrawerMessages();
                } catch (err) {}
            });

            if (window.duoRealtime) {
                window.duoRealtime.on('chat.message', (msg) => {
                    this.appendDrawerMessage(msg);
                    if (msg.sender_id !== window.DUO_CURRENT_USER_ID) {
                        const dot = document.getElementById('in-game-unread-dot');
                        if (dot && drawer.classList.contains('-translate-x-full')) {
                            dot.classList.remove('hidden');
                        }
                        if (window.duoAudio) window.duoAudio.playMessage();
                    }
                });
            }
        }
    }

    async sendQuickText(text) {
        if (!text) return;
        if (window.duoAudio) window.duoAudio.playMessage();
        try {
            await fetch('/api/chat/messages.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text })
            });
            this.loadDrawerMessages();
        } catch (err) {}
    }

    async loadDrawerMessages() {
        const container = document.getElementById('drawer-messages');
        if (!container) return;
        try {
            const res = await fetch('/api/chat/messages.php');
            const data = await res.json();
            if (data.success && data.data && data.data.messages) {
                container.innerHTML = '';
                data.data.messages.forEach(m => this.appendDrawerMessage(m));
                container.scrollTop = container.scrollHeight;
            }
        } catch (e) {}
    }

    appendDrawerMessage(msg) {
        const container = document.getElementById('drawer-messages');
        if (!container) return;
        if (msg.id && document.getElementById('drawer-msg-' + msg.id)) {
            return; // Prevent duplicate message in DOM
        }
        const isMe = msg.sender_id === window.DUO_CURRENT_USER_ID;
        const div = document.createElement('div');
        if (msg.id) div.id = 'drawer-msg-' + msg.id;
        div.className = `flex flex-col ${isMe ? 'items-end' : 'items-start'}`;
        div.innerHTML = `
            <div class="max-w-[85%] rounded-2xl px-3 py-2 ${isMe ? 'bg-emerald-600 text-white' : 'bg-slate-900 border border-slate-800 text-slate-200'}">
                <p class="break-words">${msg.message}</p>
            </div>
            <span class="text-[10px] text-slate-500 mt-1">${msg.time || 'now'}</span>
        `;
        container.appendChild(div);
        container.scrollTop = container.scrollHeight;
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = 'fixed top-16 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded-2xl bg-slate-900 border border-emerald-500/40 text-white text-xs font-medium shadow-2xl flex items-center gap-2 animate-fade-in pointer-events-none';
        toast.innerHTML = `
            <svg class="w-3.5 h-3.5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            <span>${message}</span>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.5s ease';
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    setupPwaInstall() {
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            const btn = document.getElementById('pwa-install-banner');
            if (btn) btn.classList.remove('hidden');
        });
    }

    async switchPlayer(targetId, btn = null) {
        if (!btn && window.event && window.event.currentTarget) {
            btn = window.event.currentTarget;
        }
        if (btn) this.setButtonLoading(btn, true, 'Switching...');
        try {
            const res = await fetch('/api/auth/switch.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: targetId })
            });
            const data = await res.json();
            if (data.success) {
                window.location.reload();
            } else {
                if (btn) this.setButtonLoading(btn, false);
            }
        } catch (e) {
            window.location.reload();
        }
    }
}

window.duoCommon = new DuoCommon();
document.addEventListener('DOMContentLoaded', () => window.duoCommon.init());
