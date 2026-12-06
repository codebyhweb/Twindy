<?php
/**
 * DUO PLAY - Common Header Template
 * Mature Luxury Emerald & Obsidian Theme
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Redirect to login/profile selector if device has not chosen a player yet
if (!Auth::isLoggedIn()) {
    header('Location: /login.php');
    exit;
}

$currentUser = Auth::getCurrentUser();
$partner = Auth::getPartner();
$currentUserId = Auth::getCurrentUserId() ?? 1;
$partnerId = ($currentUserId === 1) ? 2 : 1;

// Active page name
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$isP1 = ($currentUserId === 1);

// Latest event ID to prevent replaying past historical events
$latestEvent = Database::fetch("SELECT MAX(id) as max_id FROM events_queue");
$initialEventId = (int)($latestEvent['max_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#070A08">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' · DUO PLAY' : 'DUO PLAY · Two Players. One World.' ?></title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/svg+xml" href="/assets/icons/icon-192.svg">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.svg">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        obsidian: '#070A08',
                        surface: '#0E1410',
                        emerald: {
                            400: '#34D399',
                            500: '#10B981',
                            600: '#059669',
                            700: '#047857'
                        },
                        amber: {
                            400: '#FBBF24',
                            500: '#F59E0B',
                            600: '#D97706'
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="/assets/css/custom.css">

    <!-- Global Config for JS -->
    <script>
        window.DUO_CURRENT_USER_ID = <?= $currentUserId ?>;
        window.DUO_PARTNER_ID = <?= $partnerId ?>;
        window.DUO_INITIAL_EVENT_ID = <?= $initialEventId ?>;
    </script>

    <!-- Core Audio, Realtime, Reactions, Voice & Common Scripts -->
    <script src="/assets/js/duo-audio.js"></script>
    <script src="/assets/js/duo-realtime.js"></script>
    <script src="/assets/js/duo-reactions.js"></script>
    <script src="/assets/js/duo-voice.js"></script>
    <script src="/assets/js/duo-common.js"></script>
</head>
<body class="bg-[#070A08] text-slate-100 min-h-screen flex flex-col antialiased selection:bg-emerald-500 selection:text-white pb-24">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-30 bg-[#070A08]/90 backdrop-blur-xl border-b border-emerald-500/10 px-4 py-3">
        <div class="max-w-md mx-auto flex items-center justify-between">
            
            <!-- Brand / Logo -->
            <a href="/" class="flex items-center gap-2.5 group">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white shadow-md shadow-emerald-950/40 group-hover:scale-105 transition-transform">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                        <line x1="6" y1="12" x2="10" y2="12"></line>
                        <line x1="8" y1="10" x2="8" y2="14"></line>
                        <line x1="15" y1="13" x2="15.01" y2="13"></line>
                        <line x1="18" y1="11" x2="18.01" y2="11"></line>
                    </svg>
                </div>
                <div>
                    <span class="font-extrabold text-sm tracking-wider text-white">DUO PLAY</span>
                    <span class="hidden sm:inline-block text-[10px] text-emerald-400 font-semibold ml-1.5 px-2 py-0.2 rounded-full bg-emerald-500/10 border border-emerald-500/20">PRIVATE</span>
                </div>
            </a>

            <!-- Right Controls: Profile switcher pill & Sound -->
            <div class="flex items-center gap-2">
                <!-- Sound Toggle -->
                <button onclick="toggleSoundHeader(this)" id="header-sound-btn" class="w-8 h-8 rounded-full bg-[#0E1410] border border-emerald-500/20 hover:border-emerald-500/40 text-emerald-400 flex items-center justify-center transition-colors" title="Toggle Sound">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>
                </button>

                <!-- Quick Player Identity Switcher Pill -->
                <div class="relative">
                    <button onclick="document.getElementById('player-switch-dropdown').classList.toggle('hidden')" class="flex items-center gap-2 px-3 py-1 rounded-full bg-[#0E1410] border <?= $isP1 ? 'border-emerald-500/30' : 'border-amber-500/30' ?> text-xs hover:border-emerald-400 transition-all">
                        <span class="w-5 h-5 rounded-full <?= $isP1 ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' ?> text-[10px] font-black flex items-center justify-center">
                            <?= $isP1 ? 'O' : 'A' ?>
                        </span>
                        <span class="font-bold text-white max-w-[90px] truncate"><?= htmlspecialchars($currentUser['display_name']) ?></span>
                        <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>

                    <!-- Dropdown -->
                    <div id="player-switch-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-[#0E1410]/95 backdrop-blur-xl border border-emerald-500/20 rounded-2xl shadow-2xl p-2 z-50 space-y-1">
                        <div class="px-3 py-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Device Profile:</div>
                        
                        <button onclick="window.duoCommon.switchPlayer(1)" class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-left text-xs <?= $currentUserId === 1 ? 'bg-emerald-600/20 text-white font-bold border border-emerald-500/30' : 'text-slate-300 hover:bg-slate-800' ?>">
                            <div class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-[10px] font-black flex items-center justify-center">O</span>
                                <span>Olamilekan</span>
                            </div>
                            <?php if ($currentUserId === 1): ?>
                                <svg class="w-4 h-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <?php endif; ?>
                        </button>

                        <button onclick="window.duoCommon.switchPlayer(2)" class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-left text-xs <?= $currentUserId === 2 ? 'bg-amber-600/20 text-white font-bold border border-amber-500/30' : 'text-slate-300 hover:bg-slate-800' ?>">
                            <div class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-amber-600 text-white text-[10px] font-black flex items-center justify-center">A</span>
                                <span>Adunni</span>
                            </div>
                            <?php if ($currentUserId === 2): ?>
                                <svg class="w-4 h-4 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <?php endif; ?>
                        </button>

                        <div class="pt-1 border-t border-emerald-500/10">
                            <a href="/login.php?switch=1" class="w-full flex items-center gap-2 px-3 py-1.5 rounded-xl text-left text-xs text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                                <span>Switch Device User</span>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </header>

    <script>
    function toggleSoundHeader(btn) {
        if (window.duoAudio) {
            const en = window.duoAudio.toggle();
            btn.innerHTML = en ? 
                '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>' : 
                '<svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><line x1="23" y1="9" x2="17" y2="15"></line><line x1="17" y1="9" x2="23" y2="15"></line></svg>';
        }
    }
    </script>
