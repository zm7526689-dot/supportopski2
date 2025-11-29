<?php
// dashboard_admin.php - لوحة تحكم المدير
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// التحقق من صلاحية المدير فقط
requireRole(['admin']);

$pdo = getDatabaseConnection();
$userId = getCurrentUserId();

// --- جلب الإحصائيات ---

// 1. إحصائيات التذاكر
$stats = [
    'total_tickets' => $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn(),
    'open_tickets' => $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn(),
    'in_progress' => $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'")->fetchColumn(),
    'completed' => $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'resolved' OR status = 'closed'")->fetchColumn()
];

// 2. إحصائيات عامة
$totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$totalAssets = $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn();
$totalEngineers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'field'")->fetchColumn();

// 3. جلب أحدث 5 تذاكر
$stmt = $pdo->query("
    SELECT t.*, c.name as client_name, u.full_name as engineer_name 
    FROM tickets t 
    LEFT JOIN clients c ON t.client_id = c.id 
    LEFT JOIN users u ON t.assigned_to = u.id 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$recentTickets = $stmt->fetchAll();

$pageTitle = "لوحة تحكم المدير";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">مرحباً، <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'المدير'); ?> 👋</h1>
            <p class="text-gray-600 mt-1">إليك نظرة عامة على أداء النظام اليوم.</p>
        </div>
        <div>
            <span class="bg-blue-100 text-blue-800 px-4 py-2 rounded-lg font-medium">
                <?php echo date('Y/m/d'); ?> <i class="fas fa-calendar-alt ml-2"></i>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm p-6 border-r-4 border-red-500 flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium">تذاكر مفتوحة</p>
                <h3 class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats['open_tickets']); ?></h3>
            </div>
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center text-red-600">
                <i class="fas fa-exclamation-circle text-xl"></i>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border-r-4 border-yellow-500 flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium">قيد التنفيذ</p>
                <h3 class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats['in_progress']); ?></h3>
            </div>
            <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center text-yellow-600">
                <i class="fas fa-spinner text-xl"></i>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border-r-4 border-blue-500 flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium">إجمالي العملاء</p>
                <h3 class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($totalClients); ?></h3>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                <i class="fas fa-users text-xl"></i>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 border-r-4 border-green-500 flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm font-medium">الأصول المسجلة</p>
                <h3 class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($totalAssets); ?></h3>
            </div>
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center text-green-600">
                <i class="fas fa-solar-panel text-xl"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-800 text-lg">
                    <i class="fas fa-ticket-alt text-blue-600 ml-2"></i> أحدث التذاكر
                </h3>
                <a href="manage_tickets.php" class="text-sm text-blue-600 hover:text-blue-800 font-medium">عرض الكل &larr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">التذكرة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">العميل</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">المهندس</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">إجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($recentTickets)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">لا توجد تذاكر حديثة</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentTickets as $ticket): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-bold text-gray-900">#<?php echo htmlspecialchars($ticket['ticket_number']); ?></div>
                                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($ticket['subject']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($ticket['client_name'] ?? 'عميل محذوف'); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo getTicketStatusColor($ticket['status']); ?>">
                                            <?php echo getTicketStatusName($ticket['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($ticket['engineer_name'] ?? '-'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-8">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 text-lg mb-4 border-b pb-2">
                    <i class="fas fa-bolt text-yellow-500 ml-2"></i> وصول سريع
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <a href="manage_clients.php?action=add" class="p-4 bg-blue-50 rounded-lg text-center hover:bg-blue-100 transition">
                        <i class="fas fa-user-plus text-blue-600 text-xl mb-2 block"></i>
                        <span class="text-sm font-medium text-blue-800">إضافة عميل</span>
                    </a>
                    <a href="ticket_create.php" class="p-4 bg-purple-50 rounded-lg text-center hover:bg-purple-100 transition">
                        <i class="fas fa-plus-circle text-purple-600 text-xl mb-2 block"></i>
                        <span class="text-sm font-medium text-purple-800">تذكرة جديدة</span>
                    </a>
                    <a href="manage_assets.php?action=add" class="p-4 bg-green-50 rounded-lg text-center hover:bg-green-100 transition">
                        <i class="fas fa-box-open text-green-600 text-xl mb-2 block"></i>
                        <span class="text-sm font-medium text-green-800">إضافة أصل</span>
                    </a>
                    <a href="reports.php" class="p-4 bg-orange-50 rounded-lg text-center hover:bg-orange-100 transition">
                        <i class="fas fa-chart-pie text-orange-600 text-xl mb-2 block"></i>
                        <span class="text-sm font-medium text-orange-800">التقارير</span>
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="font-bold text-gray-800 text-lg mb-4 border-b pb-2">
                    <i class="fas fa-server text-gray-600 ml-2"></i> حالة النظام
                </h3>
                <ul class="space-y-3">
                    <li class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">إصدار النظام</span>
                        <span class="font-mono bg-gray-100 px-2 rounded">v2.0.0</span>
                    </li>
                    <li class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">عدد المهندسين</span>
                        <span class="font-bold text-gray-800"><?php echo $totalEngineers; ?></span>
                    </li>
                    <li class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">إجمالي التذاكر</span>
                        <span class="font-bold text-gray-800"><?php echo number_format($stats['total_tickets']); ?></span>
                    </li>
                    <li class="flex justify-between items-center text-sm">
                        <span class="text-gray-600">حالة الخادم</span>
                        <span class="text-green-600 font-bold"><i class="fas fa-check-circle"></i> ممتاز</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>