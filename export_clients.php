<?php
// export_clients.php - تصدير العملاء
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireRole(['admin', 'support']);

if (ob_get_level()) ob_end_clean();

$pdo = getDatabaseConnection();

$filename = "clients_export_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// العناوين
fputcsv($output, ['ID', 'الاسم', 'الهاتف', 'البريد الإلكتروني', 'العنوان', 'المدينة', 'تاريخ التسجيل', 'ملاحظات']);

// البيانات
$stmt = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['name'],
        $row['phone'],
        $row['email'],
        $row['address'],
        $row['city'],
        $row['created_at'],
        $row['notes']
    ]);
}

fclose($output);
exit;