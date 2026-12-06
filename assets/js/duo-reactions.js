/**
 * DUO PLAY - Floating Live Reactions Manager
 * Broadcasts and renders floating animated emojis across players' screens in real time.
 */

class DuoReactions {
    constructor() {
        this.container = null;
        this.allowed = ['❤️', '😂', '😍', '😭', '🔥', '👏', '😘', '😡', '🥰', '👀'];
    }

    init() {
        this.createContainer();
        this.bindEvents();
    }

    createContainer() {
        let el = document.getElementById('duo-reactions-container');
        if (!el) {
            el = document.createElement('div');
            el.id = 'duo-reactions-container';
            el.className = 'fixed inset-0 pointer-events-none z-50 overflow-hidden';
            document.body.appendChild(el);
        }
        this.container = el;
    }

    bindEvents() {
        if (window.duoRealtime) {
            window.duoRealtime.on('chat.reaction', (data) => {
                this.spawnParticles(data.emoji || '❤️', 12);
            });
        }
    }

    async send(emoji) {
        this.spawnParticles(emoji, 10);
        if (window.duoAudio) window.duoAudio.playHeart();

        try {
            await fetch('/api/reactions/send.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ emoji })
            });
        } catch (e) {}
    }

    spawnParticles(emoji, count = 10) {
        if (!this.container) this.createContainer();

        for (let i = 0; i < count; i++) {
            const particle = document.createElement('div');
            particle.className = 'absolute text-3xl select-none transition-all duration-1000';
            particle.innerText = emoji;

            // Random horizontal start position
            const startX = Math.random() * (window.innerWidth - 60) + 30;
            const startY = window.innerHeight + 20;

            particle.style.left = `${startX}px`;
            particle.style.top = `${startY}px`;
            particle.style.opacity = '1';
            particle.style.transform = `scale(${0.6 + Math.random() * 0.8}) rotate(${Math.random() * 40 - 20}deg)`;

            this.container.appendChild(particle);

            // Animate floating up
            const driftX = (Math.random() - 0.5) * 120;
            const targetY = Math.random() * (window.innerHeight * 0.4);
            const duration = 1800 + Math.random() * 1200;

            const anim = particle.animate([
                { transform: particle.style.transform + ' translateY(0px)', opacity: 1 },
                { transform: `scale(1.2) translate(${driftX}px, -${window.innerHeight * 0.8}px) rotate(${Math.random() * 90 - 45}deg)`, opacity: 0 }
            ], {
                duration: duration,
                easing: 'cubic-bezier(0.1, 0.8, 0.3, 1)'
            });

            anim.onfinish = () => {
                if (particle.parentNode) particle.parentNode.removeChild(particle);
            };
        }
    }
}

window.duoReactions = new DuoReactions();
document.addEventListener('DOMContentLoaded', () => window.duoReactions.init());

