<?php
// export_assets.php - تصدير الأصول إلى Excel/CSV
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // للحصول على أسماء الأنواع والحالات

// التحقق من الصلاحيات
requireRole(['admin', 'support']);

// تنظيف أي مخرجات سابقة لمنع تلف الملف
if (ob_get_level()) ob_end_clean();

$pdo = getDatabaseConnection();

// إعداد الترويسة لتحميل الملف
$filename = "assets_export_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// فتح مخرج الملف
$output = fopen('php://output', 'w');

// إضافة BOM لدعم العربية في Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// كتابة عناوين الأعمدة
fputcsv($output, [
    'ID', 
    'العميل', 
    'النوع', 
    'الماركة', 
    'الموديل', 
    'الرقم التسلسلي', 
    'السعة', 
    'الكمية', 
    'الحالة', 
    'تاريخ التركيب', 
    'ملاحظات'
]);

// جلب البيانات
$sql = "SELECT a.*, c.name as client_name 
        FROM assets a 
        LEFT JOIN clients c ON a.client_id = c.id 
        ORDER BY a.created_at DESC";
$stmt = $pdo->query($sql);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['client_name'],
        getAssetTypeName($row['type']), // تحويل الكود لاسم عربي
        $row['brand'],
        $row['model'],
        $row['serial_number'],
        $row['capacity'],
        $row['qty'],
        getAssetStatusName($row['status']), // تحويل الكود لاسم عربي
        $row['installation_date'],
        $row['notes']
    ]);
}

fclose($output);
exit;