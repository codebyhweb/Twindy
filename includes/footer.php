<?php
/**
 * DUO PLAY - Common Footer Template
 */
?>
    <?php include __DIR__ . '/nav.php'; ?>

    <!-- Initialize Realtime & PWA (Core scripts loaded in header) -->
    <script>
        // Initialize Realtime engine on load
        document.addEventListener('DOMContentLoaded', () => {
            if (window.duoRealtime) {
                window.duoRealtime.init(['global', 'chat', 'voice']);
            }
        });

        // Register PWA Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(err => {
                    console.log('SW registration skipped or failed', err);
                });
            });
        }
    </script>
</body>
</html>

