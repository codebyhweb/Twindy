<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Offline · DUO PLAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/custom.css">
</head>
<body class="bg-[#070A08] text-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-sm w-full text-center space-y-6 glass-panel p-8 rounded-3xl border border-emerald-500/20 shadow-2xl bg-[#0d1410]">
        <div class="w-16 h-16 mx-auto rounded-3xl bg-emerald-950/40 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
            <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="1" y1="1" x2="23" y2="23"></line>
                <path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55"></path>
                <path d="M5 12.55a10.94 10.94 0 0 1 5.17-2.39"></path>
                <path d="M10.71 5.05A16 16 0 0 1 22.58 9"></path>
                <path d="M1.42 9a15.91 15.91 0 0 1 4.7-2.88"></path>
                <path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path>
                <line x1="12" y1="20" x2="12.01" y2="20"></line>
            </svg>
        </div>
        <div class="space-y-2">
            <h1 class="text-xl font-black text-white">Connection Paused</h1>
            <p class="text-xs text-slate-400 leading-relaxed">DUO PLAY needs an internet connection to sync your games, chat, and voice with your partner.</p>
        </div>
        <div class="pt-2">
            <button onclick="retryConnection(this)" class="w-full py-3 px-6 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-lg shadow-emerald-950/50 active:scale-95 transition-all flex items-center justify-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                <span>Retry Connection</span>
            </button>
        </div>
    </div>

    <script>
        function retryConnection(btn) {
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                btn.innerHTML = `
                    <span class="inline-flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 animate-spin text-white" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>Checking connection...</span>
                    </span>
                `;
            }
            setTimeout(() => window.location.reload(), 400);
        }

        window.addEventListener('online', () => {
            window.location.reload();
        });
        setInterval(() => {
            if (navigator.onLine) {
                fetch('/api/presence/heartbeat.php', { method: 'HEAD', cache: 'no-store' })
                    .then(res => { if (res.ok) window.location.reload(); })
                    .catch(() => {});
            }
        }, 4000);
    </script>
</body>
</html>

