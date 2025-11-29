<?php
// export_reports.php - Export reports data as CSV
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Only admin and support can export reports
requireRole(['admin', 'support']);

$pdo = getDatabaseConnection();

$reportType = $_GET['type'] ?? 'overview';
$dateFrom   = $_GET['date_from'] ?? '';
$dateTo     = $_GET['date_to'] ?? '';
$clientId   = $_GET['client_id'] ?? '';
$engineerId = $_GET['engineer_id'] ?? '';

// Prepare HTTP headers
$filename = 'report_' . $reportType . '_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Output buffer
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fwrite($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

function write_row($output, $row) {
    fputcsv($output, $row, ',');
}

switch ($reportType) {
    case 'tickets':
        // Detailed tickets export
        $query = "SELECT 
                    t.ticket_number,
                    t.subject,
                    t.status,
                    t.priority,
                    t.created_at,
                    t.closed_at,
                    c.name AS client_name,
                    u.full_name AS engineer_name
                  FROM tickets t
                  LEFT JOIN clients c ON t.client_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  WHERE 1=1";
        $params = [];

        if (!empty($dateFrom)) {
            $query .= " AND DATE(t.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $query .= " AND DATE(t.created_at) <= ?";
            $params[] = $dateTo;
        }
        if (!empty($clientId)) {
            $query .= " AND t.client_id = ?";
            $params[] = $clientId;
        }
        if (!empty($engineerId)) {
            $query .= " AND t.assigned_to = ?";
            $params[] = $engineerId;
        }

        $query .= " ORDER BY t.created_at DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Header row
        write_row($output, [
            'رقم التذكرة',
            'الموضوع',
            'الحالة',
            'الأولوية',
            'العميل',
            'المهندس',
            'تاريخ الإنشاء',
            'تاريخ الإغلاق'
        ]);

        foreach ($rows as $row) {
            write_row($output, [
                $row['ticket_number'],
                $row['subject'],
                $row['status'],
                $row['priority'],
                $row['client_name'],
                $row['engineer_name'],
                $row['created_at'],
                $row['closed_at']
            ]);
        }
        break;

    case 'clients':
        // Clients summary export
        $query = "SELECT 
                    c.name,
                    c.phone,
                    c.email,
                    c.city,
                    COUNT(t.id) AS tickets_count,
                    COUNT(a.id) AS assets_count
                  FROM clients c
                  LEFT JOIN tickets t ON c.id = t.client_id
                  LEFT JOIN assets a ON c.id = a.client_id
                  WHERE 1=1";
        $params = [];

        if (!empty($dateFrom)) {
            $query .= " AND DATE(c.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $query .= " AND DATE(c.created_at) <= ?";
            $params[] = $dateTo;
        }

        $query .= " GROUP BY c.id ORDER BY c.created_at DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        write_row($output, [
            'اسم العميل',
            'الهاتف',
            'البريد الإلكتروني',
            'المدينة',
            'عدد التذاكر',
            'عدد الأصول'
        ]);

        foreach ($rows as $row) {
            write_row($output, [
                $row['name'],
                $row['phone'],
                $row['email'],
                $row['city'],
                $row['tickets_count'],
                $row['assets_count']
            ]);
        }
        break;

    case 'assets':
        // Assets export
        $query = "SELECT 
                    a.asset_tag,
                    a.asset_type,
                    a.asset_model,
                    a.serial_number,
                    a.location,
                    a.warranty_date,
                    c.name AS client_name
                  FROM assets a
                  LEFT JOIN clients c ON a.client_id = c.id
                  WHERE 1=1";
        $params = [];

        if (!empty($dateFrom)) {
            $query .= " AND DATE(a.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $query .= " AND DATE(a.created_at) <= ?";
            $params[] = $dateTo;
        }
        if (!empty($clientId)) {
            $query .= " AND a.client_id = ?";
            $params[] = $clientId;
        }

        $query .= " ORDER BY a.created_at DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        write_row($output, [
            'رقم الأصل',
            'نوع الأصل',
            'الموديل',
            'الرقم التسلسلي',
            'الموقع',
            'تاريخ انتهاء الضمان',
            'العميل'
        ]);

        foreach ($rows as $row) {
            write_row($output, [
                $row['asset_tag'],
                $row['asset_type'],
                $row['asset_model'],
                $row['serial_number'],
                $row['location'],
                $row['warranty_date'],
                $row['client_name']
            ]);
        }
        break;

    default:
        // Overview summary export
        write_row($output, ['البند', 'القيمة']);

        // Total tickets
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets");
        write_row($output, ['إجمالي التذاكر', $stmt->fetchColumn()]);

        // Open tickets
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'in_progress')");
        write_row($output, ['التذاكر المفتوحة', $stmt->fetchColumn()]);

        // Total clients
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients");
        write_row($output, ['إجمالي العملاء', $stmt->fetchColumn()]);

        // Total assets
        $stmt = $pdo->query("SELECT COUNT(*) FROM assets");
        write_row($output, ['إجمالي الأصول', $stmt->fetchColumn()]);
        break;
}

fclose($output);
exit;
