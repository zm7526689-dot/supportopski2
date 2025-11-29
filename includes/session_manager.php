<?php
// Advanced Session Management
class SessionManager {
    
    /**
     * Initialize secure session
     */
    public static function init() {
        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_cookies', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.cookie_samesite', 'Strict');
        
        session_start();
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['last_regenerate'])) {
            $_SESSION['last_regenerate'] = time();
        } elseif (time() - $_SESSION['last_regenerate'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['last_regenerate'] = time();
        }
        
        // Check fingerprint
        self::verifyFingerprint();
    }
    
    /**
     * Create session fingerprint
     */
    private static function createFingerprint() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        
        return hash('sha256', $userAgent . $ipAddress . $acceptLanguage);
    }
    
    /**
     * Verify session fingerprint
     */
    private static function verifyFingerprint() {
        $fingerprint = self::createFingerprint();
        
        if (!isset($_SESSION['fingerprint'])) {
            $_SESSION['fingerprint'] = $fingerprint;
        } elseif ($_SESSION['fingerprint'] !== $fingerprint) {
            // Possible session hijacking
            self::destroy();
            header('Location: login.php?error=session_hijack');
            exit;
        }
    }
    
    /**
     * Destroy session
     */
    public static function destroy() {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Get active sessions for user
     */
    public static function getActiveSessions($userId) {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT * FROM sessions WHERE user_id = ? AND expires_at > CURRENT_TIMESTAMP");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * End all sessions for user (logout from all devices)
     */
    public static function endAllSessions($userId) {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("DELETE FROM sessions WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
}