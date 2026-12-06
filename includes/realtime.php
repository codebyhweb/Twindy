<?php
/**
 * DUO PLAY - Realtime Event Service
 * Phase 2: Multiplayer Engine & Private Channel Authorization
 * 
 * Blazing-fast event dispatching via SQLite/MySQL SSE event stream
 * with strict channel access control and optional Pusher/Ably broadcasting support.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

class Realtime {

    /**
     * Broadcast an event to a channel
     */
    public static function broadcast(string $channel, string $eventName, array $payload = []): int {
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Store in database event queue
        Database::query("
            INSERT INTO events_queue (channel, event_name, payload_json, created_at)
            VALUES (?, ?, ?, datetime('now'))
        ", [$channel, $eventName, $payloadJson]);

        $eventId = (int)Database::lastInsertId();

        // Optional Pusher trigger if configured
        if (defined('PUSHER_KEY') && !empty(PUSHER_KEY) && !empty(PUSHER_APP_ID) && !empty(PUSHER_SECRET)) {
            self::triggerPusher($channel, $eventName, $payload);
        }

        // Random cleanup 1 in 20 requests
        if (mt_rand(1, 20) === 1) {
            self::pruneStaleEvents();
        }

        return $eventId;
    }

    /**
     * Check if a player is authorized to subscribe to a private channel
     * PRD Section 11: Channel access must be checked before subscription
     */
    public static function canSubscribe(int $userId, string $channel): bool {
        // Universal private channels open only to the 2 registered accounts
        if (in_array($channel, ['global', 'chat', 'voice'])) {
            return in_array($userId, [1, 2]);
        }

        // Dedicated user channel
        if ($channel === "user-{$userId}") {
            return true;
        }

        // Game session channel (private-duoplay-match-{uuid} or game-{uuid})
        if (preg_match('/^(?:game-|private-duoplay-match-)([a-f0-9\-]+)$/i', $channel, $matches)) {
            $uuid = $matches[1];
            $session = Database::fetch("SELECT player1_id, player2_id FROM game_sessions WHERE uuid = ?", [$uuid]);
            if ($session) {
                return ($userId === (int)$session['player1_id'] || $userId === (int)$session['player2_id']);
            }
        }

        return false;
    }

    /**
     * Filter requested channels down to only authorized ones
     */
    public static function filterAuthorizedChannels(int $userId, array $channels): array {
        $authorized = [];
        foreach ($channels as $ch) {
            $ch = trim($ch);
            if (!empty($ch) && self::canSubscribe($userId, $ch)) {
                $authorized[] = $ch;
            }
        }
        return $authorized;
    }

    /**
     * Fetch events newer than a given event ID for authorized channels
     */
    public static function getEventsSince(int $lastId, array $channels = []): array {
        if (empty($channels)) {
            $sql = "SELECT id, channel, event_name, payload_json, created_at FROM events_queue WHERE id > ? ORDER BY id ASC LIMIT 50";
            $events = Database::fetchAll($sql, [$lastId]);
        } else {
            $placeholders = implode(',', array_fill(0, count($channels), '?'));
            $params = array_merge([$lastId], $channels);
            $sql = "SELECT id, channel, event_name, payload_json, created_at FROM events_queue WHERE id > ? AND (channel IN ($placeholders) OR channel = 'global') ORDER BY id ASC LIMIT 50";
            $events = Database::fetchAll($sql, $params);
        }

        foreach ($events as &$ev) {
            $ev['payload'] = json_decode($ev['payload_json'], true);
            unset($ev['payload_json']);
        }
        return $events;
    }

    /**
     * Clean up events older than 3 minutes
     */
    public static function pruneStaleEvents(): void {
        try {
            Database::query("DELETE FROM events_queue WHERE created_at < datetime('now', '-3 minutes')");
        } catch (Exception $e) {
            // Ignore
        }
    }

    /**
     * Optional Pusher HTTP trigger
     */
    private static function triggerPusher(string $channel, string $event, array $data): void {
        $auth_key = PUSHER_KEY;
        $auth_secret = PUSHER_SECRET;
        $app_id = PUSHER_APP_ID;
        $cluster = PUSHER_CLUSTER;

        $body = json_encode([
            'name' => $event,
            'channel' => $channel,
            'data' => json_encode($data)
        ]);

        $auth_timestamp = time();
        $auth_version = '1.0';
        $body_md5 = md5($body);

        $string_to_sign = "POST\n/apps/$app_id/events\nauth_key=$auth_key&auth_timestamp=$auth_timestamp&auth_version=$auth_version&body_md5=$body_md5";
        $auth_signature = hash_hmac('sha256', $string_to_sign, $auth_secret);

        $url = "https://api-$cluster.pusher.com/apps/$app_id/events?auth_key=$auth_key&auth_timestamp=$auth_timestamp&auth_version=$auth_version&body_md5=$body_md5&auth_signature=$auth_signature";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        curl_exec($ch);
        curl_close($ch);
    }
}
