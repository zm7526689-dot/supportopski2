<?php
// Role-Based Access Control System
class RBAC {
    private static $permissions = [
        'admin' => [
            'clients.*', 'assets.*', 'tickets.*', 'engineers.*', 
            'reports.view', 'settings.manage', 'system.backup',
            'knowledge.manage', 'notifications.manage', 'audit.view'
        ],
        'support' => [
            'clients.view', 'clients.create', 'clients.update',
            'assets.view', 'assets.create', 'assets.update',
            'tickets.view', 'tickets.create', 'tickets.update.own',
            'tickets.assign', 'knowledge.view', 'knowledge.create',
            'knowledge.update.own', 'reports.view'
        ],
        'field' => [
            'tickets.view.assigned', 'tickets.update.assigned',
            'tickets.close.assigned', 'assets.view',
            'engineer_report.submit', 'visits.view.own',
            'visits.create', 'knowledge.view'
        ]
    ];

    public static function hasPermission($userRole, $permission) {
        if (!isset(self::$permissions[$userRole])) {
            return false;
        }

        foreach (self::$permissions[$userRole] as $allowed) {
            if (fnmatch($allowed, $permission)) {
                return true;
            }
        }
        return false;
    }

    public static function requirePermission($permission) {
        $userRole = getCurrentUserRole();
        if (!self::hasPermission($userRole, $permission)) {
            header('HTTP/1.1 403 Forbidden');
            die("❌ ليس لديك الصلاحية لهذه العملية: $permission");
        }
    }

    public static function filterByClient($userId, $clientId) {
        // Users can only access their assigned clients
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT 1 FROM client_assignments WHERE user_id = ? AND client_id = ?");
        $stmt->execute([$userId, $clientId]);
        return $stmt->fetchColumn() !== false;
    }
}