<?php
// export_tickets.php - تصدير التذاكر بتنسيق Excel/CSV
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// التحقق من الصلاحيات (المدير فقط)
requireRole(['admin']);

// تنظيف المخرجات السابقة
if (ob_get_level()) ob_end_clean();

$pdo = getDatabaseConnection();

// إعداد ترويسة الملف
$filename = "tickets_report_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
// إضافة BOM لدعم اللغة العربية
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// العناوين
fputcsv($output, ['#', 'العميل', 'الهاتف', 'الجهاز', 'الموديل', 'المشكلة', 'المهندس', 'الحالة', 'تاريخ الإنشاء']);

// الفلاتر
$from = $_GET['from'] ?? '2000-01-01';
$to = $_GET['to'] ?? date('Y-m-d');
$device = $_GET['device'] ?? '';
$engineerId = $_GET['engineer'] ?? '';

// الاستعلام
$sql = "SELECT t.*, c.name AS client_name, c.phone, u.full_name as engineer_name 
        FROM tickets t 
        LEFT JOIN clients c ON c.id = t.client_id 
        LEFT JOIN users u ON u.id = t.assigned_to
        WHERE DATE(t.created_at) BETWEEN ? AND ?";

$params = [$from, $to];

if ($device) { 
    $sql .= " AND t.device_type=?"; 
    $params[] = $device; 
}
if ($engineerId) { 
    $sql .= " AND t.assigned_to=?"; 
    $params[] = $engineerId; 
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

while ($t = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $t['ticket_number'], 
        $t['client_name'], 
        $t['phone'], 
        $t['device_type'], 
        $t['device_model'],
        $t['problem_type'], 
        $t['engineer_name'] ?? 'غير معين', 
        $t['status'], 
        $t['created_at']
    ]);
}

fclose($output);
exit;
?>