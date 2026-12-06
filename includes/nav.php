<?php
/**
 * DUO PLAY - Mature Luxury Bottom Navigation Bar
 * Real clean SVG icons and emerald active indicators
 */
$unreadCount = (int)Database::fetch("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0", [$currentUserId])['count'];
?>
    <!-- Bottom Mobile Navigation Bar -->
    <nav class="fixed bottom-0 left-0 right-0 z-30 bg-[#070A08]/95 backdrop-blur-xl border-t border-emerald-500/10 py-2 px-4">
        <div class="max-w-md mx-auto flex items-center justify-around">
            
            <!-- Home -->
            <a href="/" class="flex flex-col items-center gap-1 py-1 px-3 rounded-2xl transition-all <?= in_array($currentPage, ['index', 'dashboard']) ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span class="text-[10px] tracking-tight">Home</span>
            </a>

            <!-- Games -->
            <a href="/games.php" class="flex flex-col items-center gap-1 py-1 px-3 rounded-2xl transition-all <?= $currentPage === 'games' ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                    <line x1="6" y1="12" x2="10" y2="12"></line>
                    <line x1="8" y1="10" x2="8" y2="14"></line>
                    <line x1="15" y1="13" x2="15.01" y2="13"></line>
                    <line x1="18" y1="11" x2="18.01" y2="11"></line>
                </svg>
                <span class="text-[10px] tracking-tight">Games</span>
            </a>

            <!-- Chat -->
            <a href="/chat.php" class="relative flex flex-col items-center gap-1 py-1 px-3 rounded-2xl transition-all <?= $currentPage === 'chat' ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                </svg>
                <span class="text-[10px] tracking-tight">Chat</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="absolute top-0 right-2 w-4 h-4 rounded-full bg-emerald-500 text-obsidian text-[9px] font-black flex items-center justify-center animate-pulse">
                        <?= $unreadCount ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- Scores -->
            <a href="/scores.php" class="flex flex-col items-center gap-1 py-1 px-3 rounded-2xl transition-all <?= $currentPage === 'scores' ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                    <path d="M4 22h16"></path>
                    <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                    <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2z"></path>
                </svg>
                <span class="text-[10px] tracking-tight">Records</span>
            </a>

            <!-- Couple Space -->
            <a href="/profile.php" class="flex flex-col items-center gap-1 py-1 px-3 rounded-2xl transition-all <?= $currentPage === 'profile' ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' ?>">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                </svg>
                <span class="text-[10px] tracking-tight">Space</span>
            </a>

        </div>
    </nav>
