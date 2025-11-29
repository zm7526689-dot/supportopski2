<?php
// get_client_tickets.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

requireLogin();
header('Content-Type: application/json');

$clientId = intval($_GET['client_id'] ?? 0);
$pdo = getDatabaseConnection();

// جلب التذاكر
$stmt = $pdo->prepare("
    SELECT t.id, t.ticket_number, t.subject, t.status, t.created_at, 
           u.full_name as engineer_name 
    FROM tickets t 
    LEFT JOIN users u ON t.assigned_to = u.id 
    WHERE t.client_id = ? 
    ORDER BY t.created_at DESC
");
$stmt->execute([$clientId]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// تجهيز البيانات للعرض (الألوان والنصوص)
foreach ($tickets as &$t) {
    $t['status_name'] = getTicketStatusName($t['status']);
    $t['status_color'] = getTicketStatusColor($t['status']); // يرجع كلاسات Tailwind
    $t['date'] = date('Y/m/d', strtotime($t['created_at']));
}

echo json_encode($tickets);
?>