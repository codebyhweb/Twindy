/**
 * DUO PLAY - WebRTC Real-Time Voice Communication (Phase 5)
 * P2P audio call between the two exclusive players with mic level visualizer,
 * incoming call modal with musical ringtone, and in-game floating dock.
 */

class DuoVoice {
    constructor() {
        this.pc = null;
        this.localStream = null;
        this.remoteAudio = null;
        this.isMuted = false;
        this.isInCall = false;
        this.isCalling = false;
        this.analyser = null;
        this.audioCtx = null;
        this.callStartTime = null;
        this.timerInterval = null;
        this.pendingOfferSignal = null;

        this.iceConfig = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' },
                { urls: 'stun:stun2.l.google.com:19302' }
            ]
        };
    }

    init() {
        this.remoteAudio = document.createElement('audio');
        this.remoteAudio.autoplay = true;
        document.body.appendChild(this.remoteAudio);

        if (window.duoRealtime) {
            window.duoRealtime.subscribe('voice');
            window.duoRealtime.on('voice.signal', (signal) => this.handleSignal(signal));
        }

        this.renderVoiceBar();
        this.createIncomingModal();
    }

    renderVoiceBar() {
        let bar = document.getElementById('duo-voice-dock');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'duo-voice-dock';
            bar.className = 'fixed top-3.5 right-3.5 z-40 flex items-center gap-2';
            document.body.appendChild(bar);
        }
        this.updateDockUI();
    }

    updateDockUI() {
        const bar = document.getElementById('duo-voice-dock');
        if (!bar) return;

        if (!this.isInCall && !this.isCalling) {
            bar.innerHTML = `
                <button onclick="window.duoVoice.startCall()" class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-900/90 backdrop-blur border border-emerald-500/30 text-emerald-300 hover:text-white hover:border-emerald-400 text-xs font-semibold shadow-lg transition-all active:scale-95">
                    <svg class="w-3.5 h-3.5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                        <line x1="12" y1="19" x2="12" y2="22"></line>
                    </svg>
                    <span class="hidden sm:inline">Voice Call</span>
                </button>
            `;
        } else if (this.isCalling && !this.isInCall) {
            bar.innerHTML = `
                <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-950/90 backdrop-blur border border-emerald-500/60 text-emerald-200 text-xs font-medium shadow-xl animate-pulse">
                    <svg class="w-3.5 h-3.5 text-emerald-400 animate-bounce" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                    <span>Calling partner...</span>
                    <button onclick="window.duoVoice.endCall()" class="ml-1 text-rose-400 hover:text-rose-300 font-extrabold px-1">✕</button>
                </div>
            `;
        } else {
            bar.innerHTML = `
                <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-950/90 backdrop-blur border border-emerald-500/60 text-emerald-200 text-xs font-medium shadow-xl">
                    <span id="voice-pulse-dot" class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span id="call-timer" class="font-bold text-[11px] text-emerald-300">00:00</span>
                    <button onclick="window.duoVoice.toggleMute()" class="px-2 py-0.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-semibold">
                        ${this.isMuted ? 'Unmute' : 'Mute'}
                    </button>
                    <button onclick="window.duoVoice.endCall()" class="px-2.5 py-0.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-bold text-[11px] shadow">
                        End
                    </button>
                </div>
            `;
        }
    }

    createIncomingModal() {
        let modal = document.getElementById('incoming-call-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'incoming-call-modal';
            modal.className = 'hidden fixed inset-0 z-50 bg-black/85 backdrop-blur-md flex items-center justify-center p-4 animate-fade-in';
            modal.innerHTML = `
                <div class="glass-card max-w-xs w-full p-6 rounded-3xl border border-emerald-500/40 text-center space-y-5 shadow-2xl bg-[#0d1410]">
                    <div class="relative w-16 h-16 mx-auto flex items-center justify-center">
                        <span class="absolute inset-0 rounded-full bg-emerald-500/20 animate-ping"></span>
                        <span class="absolute -inset-2 rounded-full border border-emerald-500/40 animate-pulse"></span>
                        <div id="caller-avatar" class="relative w-12 h-12 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center text-lg shadow-md">
                            D
                        </div>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-emerald-400">DUO PLAY Voice Call</span>
                        <h3 id="caller-name" class="text-base font-extrabold text-white mt-1">Incoming Call</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Live private audio call</p>
                    </div>
                    <div class="flex items-center justify-center gap-3 pt-2">
                        <button onclick="window.duoVoice.acceptCall()" class="flex-1 py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-1.5">
                            Answer
                        </button>
                        <button onclick="window.duoVoice.declineCall()" class="py-3 px-4 rounded-2xl bg-slate-900 border border-rose-500/40 text-rose-300 hover:text-white font-bold text-xs active:scale-95 transition-all">
                            Decline
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
    }

    async startCall() {
        try {
            this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
            this.createPeerConnection();
            this.localStream.getTracks().forEach(track => this.pc.addTrack(track, this.localStream));

            const offer = await this.pc.createOffer();
            await this.pc.setLocalDescription(offer);

            this.isCalling = true;
            this.updateDockUI();

            this.sendSignal('offer', offer);
        } catch (err) {
            alert('Could not access microphone: ' + err.message);
        }
    }

    createPeerConnection() {
        this.pc = new RTCPeerConnection(this.iceConfig);

        this.pc.onicecandidate = (event) => {
            if (event.candidate) {
                this.sendSignal('candidate', event.candidate);
            }
        };

        this.pc.ontrack = (event) => {
            if (this.remoteAudio) {
                this.remoteAudio.srcObject = event.streams[0];
            }
        };

        this.pc.onconnectionstatechange = () => {
            if (this.pc.connectionState === 'connected') {
                this.isInCall = true;
                this.isCalling = false;
                this.startTimer();
                this.updateDockUI();
                this.setupAudioVisualizer();
            } else if (['disconnected', 'failed', 'closed'].includes(this.pc.connectionState)) {
                this.cleanup();
            }
        };
    }

    async handleSignal(signal) {
        if (!signal || !signal.type) return;

        // Ignore own signals
        if (signal.from_user_id === window.DUO_CURRENT_USER_ID) return;

        if (signal.type === 'offer') {
            this.pendingOfferSignal = signal;
            const modal = document.getElementById('incoming-call-modal');
            const callerName = document.getElementById('caller-name');
            const callerAvatar = document.getElementById('caller-avatar');

            if (callerName) callerName.innerText = (signal.from_user_id === 1 ? 'Alex 👑' : 'Sam 💖') + ' is Calling!';
            if (callerAvatar) callerAvatar.innerText = signal.from_user_id === 1 ? '👑' : '💖';
            if (modal) modal.classList.remove('hidden');

            if (window.duoAudio) window.duoAudio.playRingtone();
        } else if (signal.type === 'answer') {
            if (this.pc && this.pc.signalingState !== 'stable') {
                await this.pc.setRemoteDescription(new RTCSessionDescription(signal.data));
                this.isInCall = true;
                this.isCalling = false;
                this.startTimer();
                this.updateDockUI();
            }
        } else if (signal.type === 'candidate') {
            if (this.pc && signal.data) {
                try {
                    await this.pc.addIceCandidate(new RTCIceCandidate(signal.data));
                } catch (e) {}
            }
        } else if (signal.type === 'hangup') {
            this.cleanup();
        }
    }

    async acceptCall() {
        const modal = document.getElementById('incoming-call-modal');
        if (modal) modal.classList.add('hidden');
        if (window.duoAudio) window.duoAudio.stopRingtone();

        if (!this.pendingOfferSignal) return;

        try {
            this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
            this.createPeerConnection();
            this.localStream.getTracks().forEach(track => this.pc.addTrack(track, this.localStream));

            await this.pc.setRemoteDescription(new RTCSessionDescription(this.pendingOfferSignal.data));
            const answer = await this.pc.createAnswer();
            await this.pc.setLocalDescription(answer);

            this.sendSignal('answer', answer);
            this.isInCall = true;
            this.startTimer();
            this.updateDockUI();
        } catch (err) {
            alert('Microphone error: ' + err.message);
        }
    }

    declineCall() {
        const modal = document.getElementById('incoming-call-modal');
        if (modal) modal.classList.add('hidden');
        if (window.duoAudio) window.duoAudio.stopRingtone();

        this.sendSignal('hangup', {});
        this.pendingOfferSignal = null;
    }

    async sendSignal(type, data) {
        try {
            await fetch('/api/voice/signal.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type, data })
            });
        } catch (e) {}
    }

    startTimer() {
        this.callStartTime = Date.now();
        if (this.timerInterval) clearInterval(this.timerInterval);
        this.timerInterval = setInterval(() => {
            const el = document.getElementById('call-timer');
            if (el && this.callStartTime) {
                const diff = Math.floor((Date.now() - this.callStartTime) / 1000);
                const m = String(Math.floor(diff / 60)).padStart(2, '0');
                const s = String(diff % 60).padStart(2, '0');
                el.innerText = `${m}:${s}`;
            }
        }, 1000);
    }

    toggleMute() {
        if (!this.localStream) return;
        this.isMuted = !this.isMuted;
        this.localStream.getAudioTracks().forEach(track => {
            track.enabled = !this.isMuted;
        });
        this.updateDockUI();
    }

    endCall() {
        this.sendSignal('hangup', {});
        this.cleanup();
    }

    cleanup() {
        const modal = document.getElementById('incoming-call-modal');
        if (modal) modal.classList.add('hidden');
        if (window.duoAudio) window.duoAudio.stopRingtone();

        if (this.timerInterval) {
            clearInterval(this.timerInterval);
            this.timerInterval = null;
        }
        if (this.localStream) {
            this.localStream.getTracks().forEach(track => track.stop());
            this.localStream = null;
        }
        if (this.pc) {
            this.pc.close();
            this.pc = null;
        }
        if (this.remoteAudio) {
            this.remoteAudio.srcObject = null;
        }
        this.isInCall = false;
        this.isCalling = false;
        this.isMuted = false;
        this.pendingOfferSignal = null;
        this.updateDockUI();
    }

    setupAudioVisualizer() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            this.audioCtx = new AudioCtx();
            const source = this.audioCtx.createMediaStreamSource(this.localStream);
            this.analyser = this.audioCtx.createAnalyser();
            this.analyser.fftSize = 64;
            source.connect(this.analyser);

            const dataArray = new Uint8Array(this.analyser.frequencyBinCount);
            const dot = document.getElementById('voice-pulse-dot');

            const checkVolume = () => {
                if (!this.isInCall) return;
                this.analyser.getByteFrequencyData(dataArray);
                let sum = 0;
                for (let i = 0; i < dataArray.length; i++) sum += dataArray[i];
                const avg = sum / dataArray.length;

                if (dot) {
                    if (avg > 25) {
                        dot.style.transform = `scale(${1 + avg / 35})`;
                        dot.style.backgroundColor = '#10B981';
                        dot.style.boxShadow = '0 0 10px #10B981';
                    } else {
                        dot.style.transform = 'scale(1)';
                        dot.style.boxShadow = 'none';
                    }
                }
                requestAnimationFrame(checkVolume);
            };
            checkVolume();
        } catch (e) {}
    }
}

window.duoVoice = new DuoVoice();
document.addEventListener('DOMContentLoaded', () => window.duoVoice.init());
