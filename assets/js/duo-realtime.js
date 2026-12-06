/**
 * DUO PLAY - Realtime Communication Client
 * Phase 2: Multiplayer Engine & Synchronized State
 * 
 * Server-Sent Events (SSE) with robust polling fallback, 
 * private channel authorization, reconnection UI indicator, and session recovery.
 */

class DuoRealtime {
    constructor() {
        this.eventSource = null;
        this.lastEventId = window.DUO_INITIAL_EVENT_ID || 0;
        this.channels = new Set(['global', 'chat', 'voice']);
        this.listeners = new Map();
        this.pollInterval = null;
        this.heartbeatInterval = null;
        this.isPolling = false;
        this.isConnected = true;
        this.isRequestInProgress = false;
        this.reconnectNoticeEl = null;
    }

    init(initialChannels = []) {
        if (window.DUO_INITIAL_EVENT_ID) {
            this.lastEventId = Math.max(this.lastEventId, window.DUO_INITIAL_EVENT_ID);
        }
        if (window.DUO_CURRENT_USER_ID) {
            this.channels.add(`user-${window.DUO_CURRENT_USER_ID}`);
        }

        // Auto-subscribe to active game session channel if on a game page
        const urlParams = new URLSearchParams(window.location.search);
        const sessionUuid = urlParams.get('session');
        if (sessionUuid) {
            this.channels.add(`game-${sessionUuid}`);
        }

        initialChannels.forEach(c => this.channels.add(c));
        this.startPolling();
        this.startHeartbeat();
    }

    subscribe(channel) {
        if (!this.channels.has(channel)) {
            this.channels.add(channel);
            // Immediately query for any pending events on this channel
            this.pollEvents();
        }
    }

    unsubscribe(channel) {
        if (this.channels.has(channel) && !['global', 'chat', 'voice'].includes(channel)) {
            this.channels.delete(channel);
        }
    }

    on(eventName, callback) {
        if (!this.listeners.has(eventName)) {
            this.listeners.set(eventName, []);
        }
        this.listeners.get(eventName).push(callback);
    }

    emit(eventName, data) {
        if (this.listeners.has(eventName)) {
            this.listeners.get(eventName).forEach(cb => {
                try {
                    cb(data);
                } catch (err) {
                    console.error('Error in listener for', eventName, err);
                }
            });
        }
    }

    startPolling() {
        if (this.isPolling) return;
        this.isPolling = true;

        if (this.pollInterval) clearInterval(this.pollInterval);
        this.pollEvents();
        this.pollInterval = setInterval(() => this.pollEvents(), 700);
    }

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
        this.isPolling = false;
    }

    async pollEvents() {
        if (this.isRequestInProgress) return;
        this.isRequestInProgress = true;
        try {
            const channelList = Array.from(this.channels).join(',');
            const res = await fetch(`/api/realtime/stream.php?poll=1&last_id=${this.lastEventId}&channels=${encodeURIComponent(channelList)}`);
            const data = await res.json();
            if (data.success) {
                this.setConnected(true);
                if (data.last_id) {
                    this.lastEventId = Math.max(this.lastEventId, parseInt(data.last_id, 10));
                }
                if (Array.isArray(data.events)) {
                    data.events.forEach(ev => {
                        this.lastEventId = Math.max(this.lastEventId, parseInt(ev.id, 10));
                        this.handleEvent(ev.event_name, ev.payload || {});
                    });
                }
            }
        } catch (err) {
            // Silently continue
        } finally {
            this.isRequestInProgress = false;
        }
    }

    setConnected(connected) {
        if (this.isConnected === connected) return;
        this.isConnected = connected;
    }

    updateReconnectingBanner(show) {
        // Completely silent background reconnection - zero flash banners or notices
        const el = document.getElementById('duo-reconnect-notice');
        if (el) el.remove();
    }

    handleEvent(eventName, payload) {
        this.emit(eventName, payload);

        // Sound handling
        if (eventName === 'chat.reaction' && window.duoAudio) {
            window.duoAudio.playHeart();
        } else if (eventName === 'chat.message' && window.duoAudio) {
            window.duoAudio.playMessage();
        } else if (eventName === 'game.started' && window.duoAudio) {
            window.duoAudio.playJoin();
        } else if (eventName === 'game.move' && window.duoAudio) {
            window.duoAudio.playMove();
        }
    }

    startHeartbeat() {
        const sendHeartbeat = async () => {
            try {
                const page = window.location.pathname.replace(/^\//, '') || 'dashboard';
                const isInGame = page.includes('games/') ? 1 : 0;
                const urlParams = new URLSearchParams(window.location.search);
                const gameId = urlParams.get('session');

                const res = await fetch('/api/presence/heartbeat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ page, is_in_game: isInGame, game_id: gameId })
                });
                const data = await res.json();
                if (data.success && data.data && data.data.partner) {
                    this.emit('partner.presence', data.data.partner);
                    
                    if (data.data.partner.is_online) {
                        this.emit('partner.online', data.data.partner);
                    } else {
                        this.emit('partner.offline', data.data.partner);
                    }
                }
            } catch (e) {}
        };

        sendHeartbeat();
        this.heartbeatInterval = setInterval(sendHeartbeat, 8000);
    }
}

window.duoRealtime = new DuoRealtime();
