<?php
// reports.php - نظام التقارير والتحليلات المتقدم
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';
requireRole(['admin', 'support']);

try {
    // معاملات التصفية
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');
    $device = $_GET['device'] ?? '';
    $engineer = $_GET['engineer'] ?? '';
    $status = $_GET['status'] ?? '';
    $priority = $_GET['priority'] ?? '';
    $export = $_GET['export'] ?? '';

    // جلب بيانات للتصفية
    $engineers = $pdo->query("SELECT DISTINCT assigned_to FROM tickets WHERE assigned_to IS NOT NULL AND assigned_to <> '' ORDER BY assigned_to")->fetchAll(PDO::FETCH_COLUMN);
    $devices = $pdo->query("SELECT DISTINCT device FROM tickets ORDER BY device")->fetchAll(PDO::FETCH_COLUMN);

    // بناء الاستعلام الأساسي
    $where_conditions = ["DATE(t.created_at) BETWEEN ? AND ?"];
    $params = [$from, $to];

    if ($device) {
        $where_conditions[] = "t.device = ?";
        $params[] = $device;
    }
    if ($engineer) {
        $where_conditions[] = "t.assigned_to = ?";
        $params[] = $engineer;
    }
    if ($status) {
        $where_conditions[] = "t.status = ?";
        $params[] = $status;
    }
    if ($priority) {
        $where_conditions[] = "t.priority = ?";
        $params[] = $priority;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // إحصائيات شاملة
    $stats = [];

    // إجمالي التذاكر
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets t WHERE $where_clause");
    $stmt->execute($params);
    $stats['total_tickets'] = $stmt->fetchColumn();

    // التذاكر حسب الحالة
    $status_stats = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM tickets t 
        WHERE $where_clause 
        GROUP BY status
    ");
    $status_stats->execute($params);
    $stats['by_status'] = $status_stats->fetchAll(PDO::FETCH_KEY_PAIR);

    // التذاكر حسب الأولوية
    $priority_stats = $pdo->prepare("
        SELECT priority, COUNT(*) as count 
        FROM tickets t 
        WHERE $where_clause 
        GROUP BY priority
    ");
    $priority_stats->execute($params);
    $stats['by_priority'] = $priority_stats->fetchAll(PDO::FETCH_KEY_PAIR);

    // التذاكر حسب نوع الجهاز
    $device_stats = $pdo->prepare("
        SELECT device, COUNT(*) as count 
        FROM tickets t 
        WHERE $where_clause 
        GROUP BY device 
        ORDER BY count DESC
    ");
    $device_stats->execute($params);
    $stats['by_device'] = $device_stats->fetchAll(PDO::FETCH_KEY_PAIR);

    // أداء المهندسين
    $engineer_performance = $pdo->prepare("
        SELECT 
            t.assigned_to as engineer,
            COUNT(*) as total_tickets,
            SUM(CASE WHEN t.status = 'resolved' THEN 1 ELSE 0 END) as resolved_tickets,
            AVG(CASE 
                WHEN t.status = 'resolved' AND t.resolved_at IS NOT NULL 
                THEN CAST((JULIANDAY(t.resolved_at) - JULIANDAY(t.created_at)) * 24 AS INTEGER)
                ELSE NULL 
            END) as avg_resolution_hours
        FROM tickets t 
        WHERE $where_clause AND t.assigned_to IS NOT NULL
        GROUP BY t.assigned_to
    ");
    $engineer_performance->execute($params);
    $stats['engineer_performance'] = $engineer_performance->fetchAll();

    // الاتجاهات الزمنية (آخر 30 يوم)
    $trend_data = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as tickets_count,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count
        FROM tickets 
        WHERE DATE(created_at) >= date('now', '-30 days')
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    $trend_data->execute();
    $stats['trends'] = $trend_data->fetchAll();

    // العملاء الأكثر طلباً
    $top_clients = $pdo->prepare("
        SELECT 
            c.name,
            COUNT(t.id) as ticket_count,
            SUM(CASE WHEN t.status = 'resolved' THEN 1 ELSE 0 END) as resolved_count
        FROM tickets t
        JOIN clients c ON c.id = t.client_id
        WHERE $where_clause
        GROUP BY c.id, c.name
        ORDER BY ticket_count DESC
        LIMIT 10
    ");
    $top_clients->execute($params);
    $stats['top_clients'] = $top_clients->fetchAll();

    // جلب التذاكر للعرض
    $sql = "
        SELECT t.*, c.name as client_name, c.phone, u.full_name as created_by_name
        FROM tickets t
        LEFT JOIN clients c ON c.id = t.client_id
        LEFT JOIN users u ON u.id = t.created_by
        WHERE $where_clause
        ORDER BY t.created_at DESC
        LIMIT 100
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();

    // تصدير البيانات
    if ($export === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tickets_report_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['رقم التذكرة', 'العميل', 'الجهاز', 'الموديل', 'الوصف', 'الحالة', 'الأولوية', 'المهندس', 'تاريخ الإنشاء', 'تاريخ الحل']);
        
        foreach ($tickets as $ticket) {
            fputcsv($output, [
                $ticket['ticket_number'],
                $ticket['client_name'],
                $ticket['device'],
                $ticket['model'],
                $ticket['description'],
                $ticket['status'],
                $ticket['priority'],
                $ticket['assigned_to'],
                $ticket['created_at'],
                $ticket['resolved_at']
            ]);
        }
        fclose($output);
        exit;
    }

} catch (Exception $e) {
    $error = "خطأ في جلب البيانات: " . $e->getMessage();
}

require_once __DIR__ . '/unified_header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- العنوان والمرشحات -->
    <div class="bg-white rounded-xl shadow-sm border p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
            <div class="flex items-center space-x-3 space-x-reverse">
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-chart-line text-blue-600 text-xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">التقارير والتحليلات</h1>
                    <p class="text-gray-600">تحليل شامل لأداء النظام</p>
                </div>
            </div>
            
            <div class="flex items-center space-x-2 space-x-reverse">
                <a href="?export=csv&<?= http_build_query($_GET) ?>" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-download ml-2"></i>
                    تصدير CSV
                </a>
            </div>
        </div>
    </div>

    <!-- فلاتر التصفية -->
    <div class="bg-white rounded-xl shadow-sm border p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">من تاريخ</label>
                <input type="date" name="from" value="<?= $from ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">إلى تاريخ</label>
                <input type="date" name="to" value="<?= $to ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">نوع الجهاز</label>
                <select name="device" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">جميع الأجهزة</option>
                    <?php foreach ($devices as $dev): ?>
                        <option value="<?= $dev ?>" <?= $device == $dev ? 'selected' : '' ?>><?= $dev ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">المهندس</label>
                <select name="engineer" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">جميع المهندسين</option>
                    <?php foreach ($engineers as $eng): ?>
                        <option value="<?= $eng ?>" <?= $engineer == $eng ? 'selected' : '' ?>><?= $eng ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">جميع الحالات</option>
                    <option value="open" <?= $status == 'open' ? 'selected' : '' ?>>مفتوح</option>
                    <option value="in_progress" <?= $status == 'in_progress' ? 'selected' : '' ?>>قيد المعالجة</option>
                    <option value="resolved" <?= $status == 'resolved' ? 'selected' : '' ?>>محلول</option>
                    <option value="closed" <?= $status == 'closed' ? 'selected' : '' ?>>مغلق</option>
                </select>
            </div>
            
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    تطبيق الفلاتر
                </button>
            </div>
        </form>
    </div>

    <!-- الإحصائيات السريعة -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl p-6 shadow-sm border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">إجمالي التذاكر</p>
                    <p class="text-3xl font-bold text-gray-800"><?= $stats['total_tickets'] ?? 0 ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-ticket-alt text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 shadow-sm border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">التذاكر المحلولة</p>
                    <p class="text-3xl font-bold text-green-600"><?= $stats['by_status']['resolved'] ?? 0 ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 shadow-sm border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">التذاكر المفتوحة</p>
                    <p class="text-3xl font-bold text-orange-600"><?= $stats['by_status']['open'] ?? 0 ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-orange-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 shadow-sm border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">معدل الحل</p>
                    <p class="text-3xl font-bold text-purple-600">
                        <?= $stats['total_tickets'] > 0 ? round((($stats['by_status']['resolved'] ?? 0) / $stats['total_tickets']) * 100, 1) : 0 ?>%
                    </p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-percentage text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- الرسوم البيانية والإحصائيات المفصلة -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- التذاكر حسب نوع الجهاز -->
        <div class="bg-white rounded-xl shadow-sm border">
            <div class="p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-800">التذاكر حسب نوع الجهاز</h3>
            </div>
            <div class="p-6">
                <?php if (empty($stats['by_device'])): ?>
                    <p class="text-gray-500 text-center py-8">لا توجد بيانات</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($stats['by_device'] as $device_name => $count): ?>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-700"><?= htmlspecialchars($device_name) ?></span>
                            <div class="flex items-center space-x-3 space-x-reverse">
                                <div class="w-32 bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?= ($count / array_sum($stats['by_device'])) * 100 ?>%"></div>
                                </div>
                                <span class="text-sm font-medium text-gray-900"><?= $count ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- أداء المهندسين -->
        <div class="bg-white rounded-xl shadow-sm border">
            <div class="p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-800">أداء المهندسين</h3>
            </div>
            <div class="p-6">
                <?php if (empty($stats['engineer_performance'])): ?>
                    <p class="text-gray-500 text-center py-8">لا توجد بيانات</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($stats['engineer_performance'] as $engineer_data): ?>
                        <div class="border rounded-lg p-4">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="font-medium text-gray-800"><?= htmlspecialchars($engineer_data['engineer']) ?></h4>
                                <span class="text-sm text-gray-500"><?= $engineer_data['resolved_tickets'] ?>/<?= $engineer_data['total_tickets'] ?> محلولة</span>
                            </div>
                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <div>
                                    <p class="text-gray-500">إجمالي</p>
                                    <p class="font-medium"><?= $engineer_data['total_tickets'] ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-500">محلولة</p>
                                    <p class="font-medium text-green-600"><?= $engineer_data['resolved_tickets'] ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-500">متوسط الوقت (ساعة)</p>
                                    <p class="font-medium text-blue-600"><?= $engineer_data['avg_resolution_hours'] ? round($engineer_data['avg_resolution_hours'], 1) : 'N/A' ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- قائمة التذاكر -->
    <div class="bg-white rounded-xl shadow-sm border">
        <div class="p-6 border-b">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800">تفاصيل التذاكر</h3>
                <span class="text-sm text-gray-500">عرض أول 100 تذكرة</span>
            </div>
        </div>
        
        <?php if (empty($tickets)): ?>
            <div class="p-6 text-center">
                <i class="fas fa-inbox text-4xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">لا توجد تذاكر في الفترة المحددة</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم التذكرة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">العميل</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الجهاز</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الأولوية</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المهندس</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">تاريخ الإنشاء</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($tickets as $ticket): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                <?= htmlspecialchars($ticket['ticket_number']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= htmlspecialchars($ticket['client_name']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= htmlspecialchars($ticket['device'] . ($ticket['model'] ? ' - ' . $ticket['model'] : '')) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                    <?php 
                                    switch($ticket['status']) {
                                        case 'resolved': echo 'bg-green-100 text-green-800'; break;
                                        case 'in_progress': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'closed': echo 'bg-gray-100 text-gray-800'; break;
                                        default: echo 'bg-orange-100 text-orange-800'; break;
                                    }
                                    ?>">
                                    <?= $ticket['status'] === 'open' ? 'مفتوح' : ($ticket['status'] === 'in_progress' ? 'قيد المعالجة' : ($ticket['status'] === 'resolved' ? 'محلول' : 'مغلق')) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                    <?php 
                                    switch($ticket['priority']) {
                                        case 'urgent': echo 'bg-red-100 text-red-800'; break;
                                        case 'high': echo 'bg-orange-100 text-orange-800'; break;
                                        case 'medium': echo 'bg-yellow-100 text-yellow-800'; break;
                                        default: echo 'bg-green-100 text-green-800'; break;
                                    }
                                    ?>">
                                    <?= $ticket['priority'] === 'urgent' ? 'طارئة' : ($ticket['priority'] === 'high' ? 'عالية' : ($ticket['priority'] === 'medium' ? 'متوسطة' : 'منخفضة')) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= htmlspecialchars($ticket['assigned_to'] ?? 'غير محدد') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= date('Y-m-d H:i', strtotime($ticket['created_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/unified_bottom_nav.php'; ?>
<?php require_once __DIR__ . '/unified_footer.php'; ?>