# DUO PLAY 🎮❤️
> **Two Players. One World. Endless Fun.**  
> A private, mobile-first multiplayer gaming platform engineered exclusively for two people.

---

## 🌟 Product Highlights

- **Zero Authentication Barriers:** No passwords, no login credentials, no email confirmations. Just open private access for the two registered partners.
- **No Room Codes or Invitation Links:** The platform already knows the two people who are allowed to use it.
- **Direct Joining from Dashboard:** When Player A starts any game, a pulsating glowing banner pops up on Player B's dashboard with a single **JOIN NOW** button.
- **Asynchronous & Realtime Support:** If your partner is offline when you start a game, the session remains waiting. When they open the app later, it's waiting right on their home screen.
- **Persistent Head-to-Head Records:** Competitive wins, losses, draws, scores, and match histories are permanently stored.
- **Live Communication Suite:**
  - **Live WebRTC Voice Chat:** Floating persistent voice dock with speaking level indicator, mute/unmute, and STUN/TURN support.
  - **Private Text Chat:** Full messaging thread with timestamps and unread counters, accessible on dashboard and slide-over in-game.
  - **Live Floating Reactions:** Tap emojis (`❤️ 😂 😍 😭 🔥 👏 😘 😡 🥰 👀`) to shower animated reactions across both screens in real time.
  - **Couple Space:** Custom Couple Quiz question creator and spicy/funny Truth or Dare challenge editor.
- **Mobile-First PWA:** Full Progressive Web App with `manifest.json`, Service Worker caching (`sw.js`), offline fallback (`offline.php`), and app icons.

---

## 🕹️ The 10 Official Mini-Games

| # | Game | Category | Description | Points |
|---|------|----------|-------------|--------|
| 1 | **Tic-Tac-Toe** | Strategy | Classic 3x3 turn-based board with win lines and rematch | Win: +3 pts, Draw: +1 pt |
| 2 | **Connect Four** | Strategy | 7x6 gravity-powered disc drop with 4-in-a-row detection | Win: +3 pts, Draw: +1 pt |
| 3 | **Rock, Paper, Scissors** | Quick Competition | Secret simultaneous weapon picks with dramatic reveal | Win: +3 pts |
| 4 | **Battleship** | Strategy | 10x10 secret radar warfare with 5 warships | Win: +5 pts |
| 5 | **Dots & Boxes** | Strategy | Connect dots to close 3x3 boxes. Extra turn on box claim | Win: +3 bonus + boxes |
| 6 | **Word Scramble** | Brain Game | Unscramble romance/fun words against the clock with hints | Win: +2 pts + 1 speed bonus |
| 7 | **Couple Quiz** | Romantic | Signature game! 50+ built-in questions + custom couple questions | +2 pts per matching answer |
| 8 | **Memory Match** | Memory | 4x4 card board with 8 cute couple icon pairs | Win: +3 bonus + pairs |
| 9 | **Draw & Guess** | Creative | Live canvas streaming! One draws secret prompt, one guesses | Guess: +3 pts, Draw: +2 pts |
| 10 | **Truth or Dare** | Romantic & Playful | Spicy & sweet challenges with playful skip penalties | +2 pts per completed dare |

---

## 🏗️ Architecture & Technology Stack

- **Frontend:** Mobile-first responsive HTML5, Tailwind CSS, Vanilla JavaScript, Web Audio API procedural sound engine.
- **Backend:** PHP 8+ (Zero external framework dependencies, clean modular structure).
- **Database:** SQLite (default zero-config out of the box in `database/duoplay.sqlite`) or MySQL (switchable in `includes/config.php`).
- **Realtime Engine:** High-frequency Server-Sent Events (SSE) stream via `api/realtime/stream.php` with automatic polling fallback. Also supports Pusher/Ably optionally.
- **Audio & Voice:** WebRTC peer-to-peer audio with Google STUN servers and audio analyser level indicator.
- **PWA:** Service worker (`sw.js`), `manifest.json`, high-DPI vector icons, and offline fallback mode.

---

## 🚀 Getting Started

### 1. Launch with Built-in PHP Server (Zero dependencies):
```bash
php -S 0.0.0.0:8000 router.php
```
Open your browser to:
```
http://localhost:8000
```

### 2. Testing Both Players on One Computer:
- Open `http://localhost:8000` in **Window 1** (Player 1 - Alex 👑).
- Open `http://localhost:8000` in **Window 2 (Incognito / Second Browser)** and click **Player 2 (Sam 💖)** from the 1-tap onboarding prompt or top-bar switcher.
- Start any game in Window 1 — watch Window 2 immediately receive the realtime join invitation!

### 3. Playing Between Two Phones:
- Expose port 8000 to the web using Cloudflare Tunnel, ngrok, or deploy to any PHP web host:
```bash
ngrok http 8000
```
- Open the URL on Phone 1 and tap **Player 1**.
- Open the URL on Phone 2 and tap **Player 2**.
- Add to Home Screen as a standalone PWA!

