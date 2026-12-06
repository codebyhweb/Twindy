<?php
/**
 * DUO PLAY - Realtime Server-Sent Events (SSE) Stream
 * High-frequency, low-latency streaming with private channel authorization.
 */

// Allow execution for streaming
set_time_limit(60);
ini_set('max_execution_time', '60');

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/realtime.php';

$userId = Auth::getCurrentUserId() ?? 1;

// Channels requested by client
$requestedChannels = !empty($_GET['channels']) ? explode(',', $_GET['channels']) : ['global', 'chat', 'voice', "user-{$userId}"];
$authorizedChannels = Realtime::filterAuthorizedChannels($userId, $requestedChannels);

// Polling fallback mode
if (isset($_GET['poll']) && $_GET['poll'] == '1') {
    $lastId = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;
    
    // Fresh connection: do not replay ancient historical events from past matches!
    if ($lastId <= 0) {
        $latest = Database::fetch("SELECT MAX(id) as max_id FROM events_queue");
        $maxId = (int)($latest['max_id'] ?? 0);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'events' => [],
            'last_id' => $maxId
        ]);
        exit;
    }

    $events = Realtime::getEventsSince($lastId, $authorizedChannels);
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'events' => $events,
        'last_id' => !empty($events) ? end($events)['id'] : $lastId
    ]);
    exit;
}

// SSE Mode
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache, no-transform');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

// Clear buffers
while (ob_get_level() > 0) {
    ob_end_flush();
}
flush();

// Tell EventSource to reconnect swiftly (600ms)
echo "retry: 600\n\n";
flush();

// Last Event ID from header or query
$lastId = 0;
if (isset($_SERVER['HTTP_LAST_EVENT_ID'])) {
    $lastId = (int)$_SERVER['HTTP_LAST_EVENT_ID'];
} elseif (isset($_GET['last_id'])) {
    $lastId = (int)$_GET['last_id'];
}

$startTime = time();
$lastPing = time();
$isCliServer = (php_sapi_name() === 'cli-server');
$maxDuration = $isCliServer ? 1 : 12;

while (time() - $startTime < $maxDuration) {
    if (connection_aborted()) {
        break;
    }

    $events = Realtime::getEventsSince($lastId, $authorizedChannels);

    if (!empty($events)) {
        foreach ($events as $ev) {
            $lastId = (int)$ev['id'];
            echo "id: {$lastId}\n";
            echo "event: {$ev['event_name']}\n";
            echo "data: " . json_encode($ev, JSON_UNESCAPED_UNICODE) . "\n\n";
        }
        flush();
        // Under single-threaded cli-server, immediately release the thread once events are delivered
        if ($isCliServer) {
            break;
        }
    }

    // Ping every 10s to keep connection alive
    if (time() - $lastPing >= 10) {
        echo ": ping\n\n";
        flush();
        $lastPing = time();
    }

    usleep($isCliServer ? 150000 : 250000);
}
