<?php
// export_engineers.php - تصدير المهندسين
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// المدير فقط
requireRole(['admin']);

if (ob_get_level()) ob_end_clean();

$pdo = getDatabaseConnection();

$filename = "engineers_export_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['ID', 'اسم المستخدم', 'الاسم الكامل', 'البريد الإلكتروني', 'الهاتف', 'الحالة', 'آخر تسجيل دخول']);

$stmt = $pdo->query("SELECT * FROM users WHERE role = 'field' ORDER BY full_name");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['username'],
        $row['full_name'],
        $row['email'],
        $row['phone'],
        $row['is_active'] ? 'نشط' : 'غير نشط',
        $row['last_login']
    ]);
}

fclose($output);
exit;