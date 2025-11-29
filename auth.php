<?php
// includes/auth.php - Authentication and authorization system

session_start();

// Initialize CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/config/database.php';

function requireLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: login.php");
        exit;
    }
}

function requireRole($allowedRoles = ['admin', 'support', 'field']) {
    requireLogin();
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        die("❌ ليس لديك الصلاحية للوصول إلى هذه الصفحة");
    }
}

function getCurrentUserRole() {
    return $_SESSION['role'] ?? 'guest';
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? 0;
}

function getCurrentUserName() {
    return $_SESSION['username'] ?? 'مستخدم';
}

function isAdmin() {
    return getCurrentUserRole() === 'admin';
}

function isSupport() {
    return getCurrentUserRole() === 'support';
}

function isFieldEngineer() {
    return getCurrentUserRole() === 'field';
}

function checkPermission($permission) {
    $role = getCurrentUserRole();
    $permissions = [
        'admin' => [
            'view_all_tickets', 'manage_users', 'manage_clients', 'manage_assets', 
            'view_reports', 'manage_knowledge', 'system_settings', 'delete_data'
        ],
        'support' => [
            'view_assigned_tickets', 'create_tickets', 'manage_clients', 
            'view_assets', 'update_tickets', 'view_reports'
        ],
        'field' => [
            'view_assigned_tickets', 'update_tickets', 'submit_reports', 
            'view_clients', 'view_assets'
        ]
    ];
    
    return isset($permissions[$role]) && in_array($permission, $permissions[$role]);
}

function loginUser($username, $password) {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && hash('sha256', $password) === $user['password_hash']) {
        // Update last login
        $updateStmt = $pdo->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
        $updateStmt->execute([$user['id']]);
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        
        return true;
    }
    
    return false;
}

function logoutUser() {
    session_destroy();
    header("Location: login.php");
    exit;
}

function getUserInfo($userId = null) {
    if ($userId === null) {
        $userId = getCurrentUserId();
    }
    
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function updateUserLastActivity() {
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

function isSessionExpired($timeout = 1800) { // 30 minutes default
    if (!isset($_SESSION['last_activity'])) {
        return false;
    }
    
    return (time() - $_SESSION['last_activity']) > $timeout;
}

function checkAndExtendSession() {
    if (isSessionExpired()) {
        logoutUser();
    } else {
        updateUserLastActivity();
    }
}

function getUnreadNotificationsCount() {
    $pdo = getDatabaseConnection();
    $userId = getCurrentUserId();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

function createNotification($userId, $type, $title, $message = '', $relatedId = null, $relatedType = null) {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $type, $title, $message, $relatedId, $relatedType]);
    
    return $pdo->lastInsertId();
}

function markNotificationAsRead($notificationId) {
    $pdo = getDatabaseConnection();
    $userId = getCurrentUserId();
    
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $userId]);
}

function getRecentNotifications($limit = 10) {
    $pdo = getDatabaseConnection();
    $userId = getCurrentUserId();
    
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

// Check session on every page load
checkAndExtendSession();
?>