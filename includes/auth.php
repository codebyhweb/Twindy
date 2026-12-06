<?php
/**
 * DUO PLAY - Private Two-Player Identity & Session Management
 * Phase 1: Foundation & Authentication
 * 
 * Strictly restricted to exactly two registered accounts (User 1 and User 2).
 * Fast, frictionless private login with secure persistent sessions.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

class Auth {
    const COOKIE_NAME = 'duoplay_session_token';
    const PLAYER_COOKIE = 'duoplay_player_id';

    /**
     * Check if a player is currently logged in on this device
     */
    public static function isLoggedIn(): bool {
        return self::getCurrentUserId() !== null;
    }

    /**
     * Get the currently authenticated player ID (1 or 2, or null if none)
     */
    public static function getCurrentUserId(): ?int {
        // 1. Session check
        if (!empty($_SESSION['duoplay_user_id']) && in_array((int)$_SESSION['duoplay_user_id'], [1, 2])) {
            return (int)$_SESSION['duoplay_user_id'];
        }

        // 2. Persistent session token in cookie
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            $token = $_COOKIE[self::COOKIE_NAME];
            $session = Database::fetch("
                SELECT user_id FROM user_sessions 
                WHERE session_token = ? 
                LIMIT 1
            ", [$token]);

            if ($session && in_array((int)$session['user_id'], [1, 2])) {
                $_SESSION['duoplay_user_id'] = (int)$session['user_id'];
                // Update last active
                Database::query("UPDATE user_sessions SET last_active = datetime('now') WHERE session_token = ?", [$token]);
                return (int)$session['user_id'];
            }
        }

        // 3. Fallback persistent player cookie
        if (!empty($_COOKIE[self::PLAYER_COOKIE]) && in_array((int)$_COOKIE[self::PLAYER_COOKIE], [1, 2])) {
            $uid = (int)$_COOKIE[self::PLAYER_COOKIE];
            $_SESSION['duoplay_user_id'] = $uid;
            return $uid;
        }

        // 4. Do not auto-pick! Return null so a new device asks who is playing (Olamilekan or Adunni)
        // 4. Do not auto-pick! Return null so a new device asks who is playing (Olamilekan or Adunni)
        return null;
    }

    /**
     * Log in as Player 1 or Player 2
     */
    public static function login(int $userId): bool {
        if (!in_array($userId, [1, 2])) {
            return false;
        }

        // Generate high-entropy session token
        $token = bin2hex(random_bytes(32));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Store session in database
        Database::query("
            INSERT INTO user_sessions (session_token, user_id, ip_address, user_agent, last_active, created_at)
            VALUES (?, ?, ?, ?, datetime('now'), datetime('now'))
        ", [$token, $userId, $ip, $ua]);

        // Set session and long-lived 30-day cookie
        $_SESSION['duoplay_user_id'] = $userId;
        $_SESSION['duoplay_session_token'] = $token;

        setcookie(self::COOKIE_NAME, $token, [
            'expires' => time() + (86400 * 30),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        setcookie(self::PLAYER_COOKIE, (string)$userId, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'httponly' => false,
            'samesite' => 'Lax'
        ]);

        // Update presence & online status
        self::updatePresence($userId, 'dashboard');

        return true;
    }

    /**
     * Log out of current session
     */
    public static function logout(): void {
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            Database::query("DELETE FROM user_sessions WHERE session_token = ?", [$_COOKIE[self::COOKIE_NAME]]);
        }

        $userId = self::getCurrentUserId();
        if ($userId) {
            Database::query("UPDATE users SET is_online = 0 WHERE id = ?", [$userId]);
        }

        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        setcookie(self::COOKIE_NAME, '', ['expires' => time() - 3600, 'path' => '/']);
        setcookie(self::PLAYER_COOKIE, '', ['expires' => time() - 3600, 'path' => '/']);
    }

    /**
     * Switch device player identity
     */
    public static function switchPlayer(int $userId): bool {
        if (!in_array($userId, [1, 2])) return false;
        return self::login($userId);
    }

    /**
     * Require authentication - redirect to login.php if not logged in
     */
    public static function requireLogin(): int {
        $userId = self::getCurrentUserId();
        if (!$userId) {
            header('Location: /login.php');
            exit;
        }
        return $userId;
    }

    /**
     * Get current user record
     */
    public static function getCurrentUser(): array {
        $id = self::getCurrentUserId() ?? 1;
        $user = Database::fetch("SELECT * FROM users WHERE id = ?", [$id]);
        if (!$user) {
            $user = [
                'id' => $id,
                'username' => 'player' . $id,
                'display_name' => 'Player ' . $id,
                'avatar' => $id === 1 ? '👑' : '💖',
                'avatar_bg' => $id === 1 ? '#8B5CF6' : '#EC4899',
                'bio' => '',
                'total_wins' => 0,
                'total_losses' => 0,
                'total_draws' => 0,
                'total_points' => 0,
                'is_online' => 1
            ];
        }
        return $user;
    }

    /**
     * Get partner record (the other of the 2 players)
     */
    public static function getPartner(): array {
        $currentId = self::getCurrentUserId() ?? 1;
        $partnerId = ($currentId === 1) ? 2 : 1;
        $partner = Database::fetch("SELECT * FROM users WHERE id = ?", [$partnerId]);
        if (!$partner) {
            $partner = [
                'id' => $partnerId,
                'username' => 'player' . $partnerId,
                'display_name' => 'Player ' . $partnerId,
                'avatar' => $partnerId === 1 ? '👑' : '💖',
                'avatar_bg' => $partnerId === 1 ? '#8B5CF6' : '#EC4899',
                'bio' => '',
                'total_wins' => 0,
                'total_losses' => 0,
                'total_draws' => 0,
                'total_points' => 0,
                'is_online' => 0
            ];
        }

        // Presence check (active in last 35 seconds)
        $presence = Database::fetch("SELECT last_heartbeat, current_page, is_in_game, current_game_id FROM user_presence WHERE user_id = ?", [$partnerId]);
        if ($presence) {
            $lastHeartbeat = strtotime($presence['last_heartbeat']);
            $isOnline = (time() - $lastHeartbeat) < 35;
            $partner['is_online'] = $isOnline ? 1 : 0;
            $partner['current_page'] = $presence['current_page'];
            $partner['is_in_game'] = $presence['is_in_game'];
            $partner['current_game_id'] = $presence['current_game_id'];
            $partner['last_seen'] = $presence['last_heartbeat'];
        } else {
            $partner['is_online'] = 0;
            $partner['is_in_game'] = 0;
            $partner['current_page'] = 'offline';
        }

        return $partner;
    }

    /**
     * Update heartbeat and page status
     */
    public static function updatePresence(int $userId, string $page = 'dashboard', int $isInGame = 0, ?string $gameId = null): void {
        Database::query("
            INSERT INTO user_presence (user_id, last_heartbeat, current_page, is_in_game, current_game_id)
            VALUES (?, datetime('now'), ?, ?, ?)
            ON CONFLICT(user_id) DO UPDATE SET
                last_heartbeat = datetime('now'),
                current_page = excluded.current_page,
                is_in_game = excluded.is_in_game,
                current_game_id = excluded.current_game_id
        ", [$userId, $page, $isInGame, $gameId]);

        Database::query("UPDATE users SET is_online = 1, last_active = datetime('now') WHERE id = ?", [$userId]);
    }

    /**
     * Update user profile information
     */
    public static function updateProfile(int $userId, string $displayName, string $avatar, string $avatarBg, string $bio): bool {
        return Database::execute("
            UPDATE users SET 
                display_name = ?,
                avatar = ?,
                avatar_bg = ?,
                bio = ?
            WHERE id = ?
        ", [$displayName, $avatar, $avatarBg, $bio, $userId]);
    }
}
