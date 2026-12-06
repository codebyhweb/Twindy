<?php
/**
 * DUO PLAY - Utility Functions & API Helpers
 */

require_once __DIR__ . '/config.php';

function jsonSuccess($data = [], $message = 'Success', $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError($message = 'An error occurred', $httpCode = 400, $errors = []) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error' => $message,
        'errors' => $errors,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getJsonInput() {
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? array_merge($_POST, $decoded) : $_POST;
}

function generateUuid() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function timeAgo($timestamp) {
    if (!$timestamp) return 'Never';
    $time = is_numeric($timestamp) ? $timestamp : strtotime($timestamp);
    $diff = time() - $time;
    if ($diff < 10) return 'Just now';
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}

function sanitizeText($text) {
    return htmlspecialchars(trim($text), ENT_QUOTES, 'UTF-8');
}

/**
 * Returns a clean, high-definition SVG icon for any game slug.
 */
function getGameSvg($slug, $class = 'w-6 h-6') {
    switch ($slug) {
        case 'tic-tac-toe':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="9" y1="3" x2="9" y2="21"></line>
                <line x1="15" y1="3" x2="15" y2="21"></line>
                <line x1="3" y1="9" x2="21" y2="9"></line>
                <line x1="3" y1="15" x2="21" y2="15"></line>
            </svg>';
        case 'connect-four':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="18" x="3" y="3" rx="3"></rect>
                <circle cx="7.5" cy="7.5" r="1.5" fill="currentColor"></circle>
                <circle cx="12" cy="7.5" r="1.5" fill="currentColor"></circle>
                <circle cx="16.5" cy="7.5" r="1.5" fill="currentColor"></circle>
                <circle cx="7.5" cy="12" r="1.5" fill="currentColor"></circle>
                <circle cx="12" cy="12" r="1.5" fill="currentColor"></circle>
                <circle cx="16.5" cy="12" r="1.5" fill="currentColor"></circle>
                <circle cx="7.5" cy="16.5" r="1.5" fill="currentColor"></circle>
                <circle cx="12" cy="16.5" r="1.5" fill="currentColor"></circle>
                <circle cx="16.5" cy="16.5" r="1.5" fill="currentColor"></circle>
            </svg>';
        case 'rock-paper-scissors':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.5 17.5L3 6V3h3l11.5 11.5"></path>
                <path d="M13 19l6-6"></path>
                <path d="M16 16l4 4"></path>
                <path d="M19 21l2-2"></path>
                <path d="M9.5 6.5L21 18v3h-3L6.5 9.5"></path>
            </svg>';
        case 'battleship':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"></circle>
                <circle cx="12" cy="12" r="5"></circle>
                <line x1="12" y1="3" x2="12" y2="21"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
            </svg>';
        case 'dots-and-boxes':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="6" cy="6" r="2" fill="currentColor"></circle>
                <circle cx="18" cy="6" r="2" fill="currentColor"></circle>
                <circle cx="6" cy="18" r="2" fill="currentColor"></circle>
                <circle cx="18" cy="18" r="2" fill="currentColor"></circle>
                <line x1="6" y1="6" x2="18" y2="6"></line>
                <line x1="6" y1="6" x2="6" y2="18"></line>
                <line x1="18" y1="6" x2="18" y2="18"></line>
                <line x1="6" y1="18" x2="18" y2="18"></line>
            </svg>';
        case 'word-scramble':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 16 4.5-9 4.5 9"></path>
                <path d="M4.5 13h6"></path>
                <path d="M18 10h4"></path>
                <path d="M18 14h3"></path>
                <path d="M18 18h4"></path>
            </svg>';
        case 'couple-quiz':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                <path d="M12 8v2"></path>
                <circle cx="12" cy="13" r="0.5" fill="currentColor"></circle>
            </svg>';
        case 'draw-and-guess':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle>
                <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle>
                <circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle>
                <circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle>
                <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path>
            </svg>';
        case 'memory-match':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="12" height="16" x="2" y="4" rx="2"></rect>
                <path d="M6 2h12a2 2 0 0 1 2 2v14"></path>
                <path d="m8 12 2-2 2 2"></path>
            </svg>';
        case 'truth-or-dare':
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path>
            </svg>';
        default:
            return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="12" x="2" y="6" rx="3"></rect>
                <path d="M6 12h4m-2-2v4"></path>
                <circle cx="16" cy="10" r="1" fill="currentColor"></circle>
                <circle cx="18" cy="14" r="1" fill="currentColor"></circle>
            </svg>';
    }
}

/**
 * Returns player monogram badge HTML (Olamilekan = Emerald, Adunni = Amber).
 */
function getPlayerBadgeHtml($userId, $size = 'md') {
    $dim = $size === 'sm' ? 'w-6 h-6 text-[10px]' : ($size === 'lg' ? 'w-14 h-14 text-xl' : 'w-9 h-9 text-xs');
    if ((int)$userId === 1) {
        return '<div class="' . $dim . ' rounded-full bg-gradient-to-br from-emerald-500 to-emerald-700 text-white font-extrabold flex items-center justify-center ring-2 ring-emerald-500/30 shadow-md">O</div>';
    } else {
        return '<div class="' . $dim . ' rounded-full bg-gradient-to-br from-amber-500 to-amber-700 text-white font-extrabold flex items-center justify-center ring-2 ring-amber-500/30 shadow-md">A</div>';
    }
}

