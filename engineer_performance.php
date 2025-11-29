<?php
// engineer_performance.php - تقرير أداء المهندس
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// الصلاحيات: المدير فقط
requireRole(['admin']);

$pdo = getDatabaseConnection();
$engineerId = intval($_GET['engineer_id'] ?? 0);

if ($engineerId <= 0) {
    header('Location: manage_engineers.php');
    exit;
}

// 1. جلب بيانات المهندس
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'field'");
$stmt->execute([$engineerId]);
$engineer = $stmt->fetch();

if (!$engineer) {
    die("❌ المهندس غير موجود.");
}

// 2. حساب الإحصائيات
// إجمالي التذاكر المسندة
$totalTickets = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ?");
$totalTickets->execute([$engineerId]);
$totalCount = $totalTickets->fetchColumn();

// التذاكر المنجزة
$completedTickets = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('resolved', 'closed')");
$completedTickets->execute([$engineerId]);
$completedCount = $completedTickets->fetchColumn();

// نسبة الإنجاز
$completionRate = $totalCount > 0 ? round(($completedCount / $totalCount) * 100, 1) : 0;

// متوسط زمن الحل (بالساعات)
// نستخدم julianday للفرق بين التواريخ في SQLite
$avgTime = $pdo->prepare("
    SELECT AVG((julianday(updated_at) - julianday(created_at)) * 24) 
    FROM tickets 
    WHERE assigned_to = ? AND status IN ('resolved', 'closed')
");
$avgTime->execute([$engineerId]);
$avgHours = round($avgTime->fetchColumn() ?? 0, 1);

// التذاكر الحالية (قيد التنفيذ)
$activeTickets = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('open', 'in_progress')");
$activeTickets->execute([$engineerId]);
$activeCount = $activeTickets->fetchColumn();

$pageTitle = "أداء المهندس: " . htmlspecialchars($engineer['full_name']);
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 flex items-center justify-between">
        <div class="flex items-center space-x-4 space-x-reverse">
            <div class="w-20 h-20 bg-purple-100 rounded-full flex items-center justify-center border-2 border-purple-200">
                <i class="fas fa-user-astronaut text-purple-600 text-3xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($engineer['full_name']); ?></h1>
                <p class="text-gray-500"><i class="fas fa-envelope ml-1"></i> <?php echo htmlspecialchars($engineer['email']); ?></p>
                <p class="text-gray-500"><i class="fas fa-phone ml-1"></i> <?php echo htmlspecialchars($engineer['phone']); ?></p>
            </div>
        </div>
        <div class="text-left">
            <a href="manage_engineers.php" class="text-gray-500 hover:text-gray-700 font-medium">
                <i class="fas fa-arrow-right ml-1"></i> عودة للقائمة
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow p-6 border-t-4 border-green-500">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">نسبة الإنجاز</p>
                    <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $completionRate; ?>%</h3>
                </div>
                <div class="p-2 bg-green-50 rounded-lg text-green-600">
                    <i class="fas fa-chart-pie text-xl"></i>
                </div>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-4">
                <div class="bg-green-500 h-2 rounded-full" style="width: <?php echo $completionRate; ?>%"></div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 border-t-4 border-blue-500">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">المهام المنجزة</p>
                    <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($completedCount); ?></h3>
                    <p class="text-xs text-gray-500 mt-1">من أصل <?php echo $totalCount; ?> تذكرة</p>
                </div>
                <div class="p-2 bg-blue-50 rounded-lg text-blue-600">
                    <i class="fas fa-check-double text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 border-t-4 border-yellow-500">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">متوسط زمن الحل</p>
                    <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $avgHours; ?></h3>
                    <p class="text-xs text-gray-500 mt-1">ساعة / تذكرة</p>
                </div>
                <div class="p-2 bg-yellow-50 rounded-lg text-yellow-600">
                    <i class="fas fa-stopwatch text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 border-t-4 border-red-500">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase">قيد التنفيذ حالياً</p>
                    <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($activeCount); ?></h3>
                    <p class="text-xs text-gray-500 mt-1">تذاكر نشطة</p>
                </div>
                <div class="p-2 bg-red-50 rounded-lg text-red-600">
                    <i class="fas fa-hard-hat text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h3 class="font-bold text-gray-800 text-lg">
                <i class="fas fa-history text-gray-600 ml-2"></i> آخر النشاطات
            </h3>
        </div>
        <?php
        $historyStmt = $pdo->prepare("
            SELECT t.*, c.name as client_name 
            FROM tickets t 
            LEFT JOIN clients c ON t.client_id = c.id 
            WHERE t.assigned_to = ? 
            ORDER BY t.updated_at DESC 
            LIMIT 10
        ");
        $historyStmt->execute([$engineerId]);
        $history = $historyStmt->fetchAll();
        ?>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">التذكرة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">العميل</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">الحالة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">آخر تحديث</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($history)): ?>
                        <tr><td colspan="4" class="p-6 text-center text-gray-500">لا يوجد سجل نشاط حديث.</td></tr>
                    <?php else: ?>
                        <?php foreach($history as $record): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <span class="font-bold text-blue-600">#<?php echo htmlspecialchars($record['ticket_number']); ?></span>
                                <br><span class="text-xs text-gray-500"><?php echo htmlspecialchars($record['subject']); ?></span>
                            </td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($record['client_name']); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php echo getTicketStatusColor($record['status']); ?>">
                                    <?php echo getTicketStatusName($record['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500" dir="ltr">
                                <?php echo date('Y/m/d H:i', strtotime($record['updated_at'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>