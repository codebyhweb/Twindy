<?php
/**
 * DUO PLAY - Device Profile Selection
 * Mature Emerald & Obsidian Aesthetic
 */
require_once __DIR__ . '/includes/auth.php';

// If already chosen profile and not explicitly switching, go to dashboard
if (Auth::isLoggedIn() && empty($_GET['switch'])) {
    header('Location: /dashboard.php');
    exit;
}

$p1 = Database::fetch("SELECT * FROM users WHERE id = 1");
$p2 = Database::fetch("SELECT * FROM users WHERE id = 2");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#070A08">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Select Profile · DUO PLAY</title>
    
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/svg+xml" href="/assets/icons/icon-192.svg">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.svg">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        obsidian: '#070A08',
                        surface: '#0E1410',
                        emerald: {
                            500: '#10B981',
                            600: '#059669',
                            700: '#047857'
                        },
                        amber: {
                            500: '#F59E0B',
                            600: '#D97706'
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="/assets/css/custom.css">
</head>
<body class="bg-[#070A08] text-slate-100 min-h-screen flex flex-col justify-center items-center p-4 selection:bg-emerald-500 selection:text-white">

    <div class="max-w-md w-full space-y-7">

        <!-- App Branding -->
        <div class="text-center space-y-2.5">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center shadow-xl shadow-emerald-900/30">
                <svg class="w-7 h-7 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                    <line x1="6" y1="12" x2="10" y2="12"></line>
                    <line x1="8" y1="10" x2="8" y2="14"></line>
                    <line x1="15" y1="13" x2="15.01" y2="13"></line>
                    <line x1="18" y1="11" x2="18.01" y2="11"></line>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-black tracking-wider text-white">
                    DUO PLAY
                </h1>
                <p class="text-xs text-emerald-400 font-medium">Private Two-Player Gaming Suite</p>
            </div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#0E1410] border border-emerald-500/20 text-[10px] text-emerald-300 font-bold uppercase tracking-wider">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                <span>Exclusive Private Access</span>
            </div>
        </div>

        <!-- Account Selection Cards -->
        <div class="space-y-4">
            <div class="text-center text-xs text-slate-400 font-medium">
                Who is playing on this device?
            </div>

            <!-- Player 1 Card: Olamilekan -->
            <div class="glass-card p-5 rounded-3xl border border-emerald-500/30 hover:border-emerald-400 transition-all shadow-xl group">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-13 h-13 w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-600 to-emerald-800 border border-emerald-400/40 flex items-center justify-center text-lg font-black text-white shadow-lg shadow-emerald-950/50">
                            O
                        </div>
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-400">Player 1</span>
                            <h2 class="text-base font-extrabold text-white tracking-wide"><?= htmlspecialchars($p1['display_name']) ?></h2>
                            <p class="text-[11px] text-slate-400 line-clamp-1"><?= htmlspecialchars($p1['bio'] ?: 'Ready for our next game date!') ?></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-400 py-2.5 border-t border-emerald-500/15 mb-3">
                    <span>Wins: <strong class="text-emerald-400"><?= $p1['total_wins'] ?></strong></span>
                    <span>Points: <strong class="text-white"><?= $p1['total_points'] ?></strong></span>
                    <span class="text-emerald-400 font-semibold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Ready
                    </span>
                </div>

                <button onclick="loginPlayer(1, this)" class="w-full py-3 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2">
                    <span>Play as <?= htmlspecialchars($p1['display_name']) ?></span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
            </div>

            <!-- Player 2 Card: Adunni -->
            <div class="glass-card p-5 rounded-3xl border border-amber-500/30 hover:border-amber-400 transition-all shadow-xl group">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-600 to-amber-800 border border-amber-400/40 flex items-center justify-center text-lg font-black text-white shadow-lg shadow-amber-950/50">
                            A
                        </div>
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Player 2</span>
                            <h2 class="text-base font-extrabold text-white tracking-wide"><?= htmlspecialchars($p2['display_name']) ?></h2>
                            <p class="text-[11px] text-slate-400 line-clamp-1"><?= htmlspecialchars($p2['bio'] ?: 'Ready to outsmart you every round!') ?></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-400 py-2.5 border-t border-amber-500/15 mb-3">
                    <span>Wins: <strong class="text-amber-400"><?= $p2['total_wins'] ?></strong></span>
                    <span>Points: <strong class="text-white"><?= $p2['total_points'] ?></strong></span>
                    <span class="text-amber-400 font-semibold flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Ready
                    </span>
                </div>

                <button onclick="loginPlayer(2, this)" class="w-full py-3 rounded-2xl bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white font-extrabold text-xs shadow-lg shadow-amber-950/50 active:scale-95 transition-all flex items-center justify-center gap-2">
                    <span>Play as <?= htmlspecialchars($p2['display_name']) ?></span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
            </div>
        </div>

        <div class="text-center space-y-1 text-slate-500 text-[11px] pt-1">
            <p>Your choice is saved on this device. You will not have to select again.</p>
        </div>

    </div>

    <script>
    async function loginPlayer(userId, btn = null) {
        if (!btn && window.event && window.event.currentTarget) {
            btn = window.event.currentTarget;
        }
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
            btn.innerHTML = `
                <span class="inline-flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 animate-spin text-white shrink-0" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span>Logging in...</span>
                </span>
            `;
        }
        try {
            const res = await fetch('/api/auth/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            });
            const data = await res.json();
            if (data.success) {
                window.location.href = '/dashboard.php';
            } else {
                alert(data.error || 'Login failed');
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                    btn.innerHTML = `<span>Play as ${userId === 1 ? '<?= htmlspecialchars($p1['display_name']) ?>' : '<?= htmlspecialchars($p2['display_name']) ?>'}</span>`;
                }
            }
        } catch (e) {
            window.location.href = '/dashboard.php';
        }
    }
    </script>
</body>
</html>
