<?php
// reports.php - نظام التقارير والتحليلات الشامل
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // <--- ضروري جداً للدوال المساعدة

// التحقق من الصلاحيات - المدير والدعم الفني فقط يمكنهم عرض التقارير
requireRole(['admin', 'support']);

$pdo = getDatabaseConnection();

// استلام معاملات التقرير
$reportType = $_GET['type'] ?? 'overview';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01'); // بداية الشهر الحالي افتراضياً
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$clientId = $_GET['client_id'] ?? '';
$engineerId = $_GET['engineer_id'] ?? '';

// مصفوفة لتخزين بيانات التقارير
$reports = [];

switch ($reportType) {
    case 'tickets':
        // --- تقرير التذاكر ---
        $query = "SELECT 
                    t.*, 
                    c.name as client_name, 
                    u.full_name as assigned_name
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
        $tickets = $stmt->fetchAll();
        
        $reports['tickets'] = $tickets;
        break;
        
    case 'clients':
        // --- تقرير العملاء ---
        $query = "SELECT 
                    c.*, 
                    COUNT(t.id) as tickets_count,
                    COUNT(a.id) as assets_count,
                    MAX(t.created_at) as last_ticket_date
                  FROM clients c 
                  LEFT JOIN tickets t ON c.id = t.client_id 
                  LEFT JOIN assets a ON c.id = a.client_id 
                  WHERE 1=1";
        
        $params = [];
        // فلتر التاريخ يطبق هنا على تاريخ تسجيل العميل
        if (!empty($dateFrom)) {
            $query .= " AND DATE(c.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $query .= " AND DATE(c.created_at) <= ?";
            $params[] = $dateTo;
        }
        if (!empty($clientId)) {
            $query .= " AND c.id = ?";
            $params[] = $clientId;
        }
        
        $query .= " GROUP BY c.id ORDER BY c.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $clients = $stmt->fetchAll();
        
        $reports['clients'] = $clients;
        break;
        
    case 'assets':
        // --- تقرير الأصول ---
        $query = "SELECT 
                    a.*, 
                    c.name as client_name,
                    COUNT(CASE WHEN t.status IN ('open', 'in_progress') THEN 1 END) as active_tickets
                  FROM assets a 
                  LEFT JOIN clients c ON a.client_id = c.id 
                  LEFT JOIN tickets t ON a.client_id = t.client_id 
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
        
        $query .= " GROUP BY a.id ORDER BY a.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $assets = $stmt->fetchAll();
        
        $reports['assets'] = $assets;
        break;
        
    case 'performance':
        // --- تقرير الأداء ---
        // نستخدم julianday لحساب الفرق بين الأيام في SQLite
        $query = "SELECT 
                    u.full_name,
                    u.role,
                    COUNT(t.id) as total_tickets,
                    COUNT(CASE WHEN t.status = 'resolved' THEN 1 END) as resolved_tickets,
                    AVG(CASE WHEN t.resolved_at IS NOT NULL THEN (julianday(t.resolved_at) - julianday(t.created_at)) * 24 ELSE NULL END) as avg_resolution_hours
                  FROM users u 
                  LEFT JOIN tickets t ON u.id = t.assigned_to 
                  WHERE u.role IN ('field', 'support')";
        
        $params = [];
        // هنا نطبق فلتر التاريخ على التذاكر المرتبطة لتقييم الأداء في الفترة المحددة
        if (!empty($dateFrom)) {
            $query .= " AND DATE(t.created_at) >= ?";
            $params[] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $query .= " AND DATE(t.created_at) <= ?";
            $params[] = $dateTo;
        }
        if (!empty($engineerId)) {
            $query .= " AND u.id = ?";
            $params[] = $engineerId;
        }
        
        $query .= " GROUP BY u.id ORDER BY total_tickets DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $performance = $stmt->fetchAll();
        
        $reports['performance'] = $performance;
        break;
        
    default: // overview
        // --- تقرير النظرة العامة ---
        $overview = [];
        
        // إجمالي التذاكر
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets");
        $overview['total_tickets'] = $stmt->fetchColumn();
        
        // التذاكر المفتوحة وقيد التنفيذ
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'in_progress')");
        $overview['open_tickets'] = $stmt->fetchColumn();
        
        // التذاكر المنجزة هذا الشهر
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'resolved' AND strftime('%Y-%m', created_at) = strftime('%Y-%m', 'now')");
        $overview['resolved_this_month'] = $stmt->fetchColumn();
        
        // إجمالي العملاء
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients");
        $overview['total_clients'] = $stmt->fetchColumn();
        
        // إجمالي الأصول
        $stmt = $pdo->query("SELECT COUNT(*) FROM assets");
        $overview['total_assets'] = $stmt->fetchColumn();
        
        // المهندسون النشطون
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'field' AND is_active = 1");
        $overview['active_engineers'] = $stmt->fetchColumn();
        
        // أحدث التذاكر (للعرض في الملخص)
        $stmt = $pdo->query("SELECT t.*, c.name as client_name FROM tickets t LEFT JOIN clients c ON t.client_id = c.id ORDER BY t.created_at DESC LIMIT 5");
        $overview['recent_tickets'] = $stmt->fetchAll();
        
        $reports['overview'] = $overview;
        break;
}

// جلب قوائم العملاء والمهندسين لاستخدامها في الفلاتر
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name");
$clientsList = $clients->fetchAll();

$engineers = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('field', 'support') ORDER BY full_name");
$engineersList = $engineers->fetchAll();

$pageTitle = "التقارير - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-chart-bar text-green-600 ml-2"></i>
                    التقارير والإحصائيات
                </h1>
                <p class="text-gray-600">تقارير شاملة عن أداء النظام والعمليات</p>
            </div>
            <div class="flex items-center space-x-4 space-x-reverse">
                <a href="export_reports.php?type=<?php echo htmlspecialchars($reportType); ?>&date_from=<?php echo htmlspecialchars($dateFrom); ?>&date_to=<?php echo htmlspecialchars($dateTo); ?>" 
                   class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors shadow">
                    <i class="fas fa-download ml-2"></i>
                    تصدير Excel
                </a>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">نوع التقرير</label>
                <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent" onchange="this.form.submit()">
                    <option value="overview" <?php echo $reportType === 'overview' ? 'selected' : ''; ?>>نظرة عامة</option>
                    <option value="tickets" <?php echo $reportType === 'tickets' ? 'selected' : ''; ?>>التذاكر</option>
                    <option value="clients" <?php echo $reportType === 'clients' ? 'selected' : ''; ?>>العملاء</option>
                    <option value="assets" <?php echo $reportType === 'assets' ? 'selected' : ''; ?>>الأصول</option>
                    <option value="performance" <?php echo $reportType === 'performance' ? 'selected' : ''; ?>>الأداء</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">من تاريخ</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">إلى تاريخ</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">العميل</label>
                <select name="client_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    <option value="">جميع العملاء</option>
                    <?php foreach ($clientsList as $client): ?>
                        <option value="<?php echo $client['id']; ?>" <?php echo $clientId == $client['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($client['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">المهندس</label>
                <select name="engineer_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    <option value="">جميع المهندسين</option>
                    <?php foreach ($engineersList as $engineer): ?>
                        <option value="<?php echo $engineer['id']; ?>" <?php echo $engineerId == $engineer['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($engineer['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الإجراءات</label>
                <div class="flex space-x-2 space-x-reverse">
                    <button type="submit" class="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="reports.php" class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors text-center">
                        <i class="fas fa-refresh"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
    
    <?php if ($reportType === 'overview'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">إجمالي التذاكر</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($reports['overview']['total_tickets']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-ticket-alt text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">قيد التنفيذ</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($reports['overview']['open_tickets']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-clock text-orange-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">مكتملة هذا الشهر</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($reports['overview']['resolved_this_month']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">العملاء</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($reports['overview']['total_clients']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-users text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">الأصول</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($reports['overview']['total_assets']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-battery-three-quarters text-red-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-indigo-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">المهندسون</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($reports['overview']['active_engineers']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-hard-hat text-indigo-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-list-alt text-blue-600 ml-2"></i>
                    أحدث التذاكر
                </h2>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <?php if (empty($reports['overview']['recent_tickets'])): ?>
                        <p class="text-center text-gray-500">لا توجد تذاكر حديثة.</p>
                    <?php else: ?>
                        <?php foreach ($reports['overview']['recent_tickets'] as $ticket): ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-sm transition">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded font-bold">
                                        #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                    </span>
                                    <span class="text-xs px-2 py-1 rounded <?php echo getTicketStatusColor($ticket['status']); ?>">
                                        <?php echo getTicketStatusName($ticket['status']); ?>
                                    </span>
                                </div>
                                <h3 class="font-medium text-gray-800 mb-1"><?php echo htmlspecialchars($ticket['subject']); ?></h3>
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span><?php echo htmlspecialchars($ticket['client_name'] ?? 'عميل غير محدد'); ?></span>
                                    <span><?php echo date('Y/m/d H:i', strtotime($ticket['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($reportType === 'tickets' && isset($reports['tickets'])): ?>
        <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
            <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-ticket-alt text-blue-600 ml-2"></i>
                    تقرير التذاكر
                </h2>
                <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm">
                    العدد: <?php echo count($reports['tickets']); ?>
                </span>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم التذكرة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">العميل</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الموضوع</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الأولوية</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المهندس المعين</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($reports['tickets'])): ?>
                            <tr><td colspan="7" class="p-6 text-center text-gray-500">لا توجد بيانات</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports['tickets'] as $ticket): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                        #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($ticket['client_name'] ?? 'غير محدد'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <?php echo htmlspecialchars($ticket['subject']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo getPriorityColor($ticket['priority']); ?>">
                                            <?php echo getPriorityName($ticket['priority']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo getTicketStatusColor($ticket['status']); ?>">
                                            <?php echo getTicketStatusName($ticket['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($ticket['assigned_name'] ?? 'غير معين'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('Y/m/d', strtotime($ticket['created_at'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($reportType === 'performance' && isset($reports['performance'])): ?>
        <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-chart-line text-green-600 ml-2"></i>
                    تقرير أداء الفريق
                </h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المهندس</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الدور</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">إجمالي التذاكر</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المكتملة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">نسبة الإنجاز</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">متوسط وقت الحل</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($reports['performance'])): ?>
                            <tr><td colspan="6" class="p-6 text-center text-gray-500">لا توجد بيانات</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports['performance'] as $perf): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($perf['full_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo $perf['role'] === 'field' ? 'مهندس ميداني' : 'دعم فني'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold">
                                        <?php echo number_format($perf['total_tickets']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-bold">
                                        <?php echo number_format($perf['resolved_tickets']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php 
                                            $rate = $perf['total_tickets'] > 0 ? round(($perf['resolved_tickets'] / $perf['total_tickets']) * 100, 1) : 0;
                                            $color = $rate >= 80 ? 'text-green-600' : ($rate >= 50 ? 'text-yellow-600' : 'text-red-600');
                                            echo "<span class='$color font-bold'>$rate%</span>";
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo $perf['avg_resolution_hours'] ? round($perf['avg_resolution_hours'], 1) . ' ساعة' : '-'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    
    </div>

<?php include __DIR__ . '/includes/footer.php'; ?>