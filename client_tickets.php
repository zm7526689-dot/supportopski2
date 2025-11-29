<?php
// client_tickets.php - صفحة عرض تذاكر عميل محدد
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// التحقق من الصلاحيات
requireRole(['admin', 'support', 'field']);

$pdo = getDatabaseConnection();
$clientId = intval($_GET['client_id'] ?? 0);

// التحقق من معرف العميل
if ($clientId <= 0) {
    header('Location: manage_clients.php');
    exit;
}

// جلب بيانات العميل
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

if (!$client) {
    die("❌ العميل غير موجود.");
}

// جلب تذاكر العميل
$stmt = $pdo->prepare("
    SELECT t.*, u.full_name as assigned_name 
    FROM tickets t 
    LEFT JOIN users u ON t.assigned_to = u.id 
    WHERE t.client_id = ? 
    ORDER BY t.created_at DESC
");
$stmt->execute([$clientId]);
$tickets = $stmt->fetchAll();

$pageTitle = "تذاكر العميل: " . htmlspecialchars($client['name']);
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 flex flex-col md:flex-row items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">
                <i class="fas fa-ticket-alt text-blue-600 ml-2"></i>
                سجل تذاكر العميل
            </h1>
            <p class="text-gray-600">
                العميل: <a href="client_view.php?id=<?php echo $client['id']; ?>" class="text-blue-600 hover:underline font-bold"><?php echo htmlspecialchars($client['name']); ?></a>
            </p>
        </div>
        <div class="mt-4 md:mt-0 flex space-x-3 space-x-reverse">
            <a href="ticket_create.php?client_id=<?php echo $client['id']; ?>" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition shadow">
                <i class="fas fa-plus ml-2"></i> تذكرة جديدة
            </a>
            <a href="manage_clients.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition shadow">
                <i class="fas fa-arrow-right ml-2"></i> عودة
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <?php if (empty($tickets)): ?>
            <div class="p-10 text-center">
                <div class="inline-block p-4 rounded-full bg-blue-50 mb-4">
                    <i class="fas fa-clipboard-check text-blue-400 text-4xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900">لا توجد تذاكر</h3>
                <p class="text-gray-500 mt-1">لم يتم إنشاء أي تذاكر دعم فني لهذا العميل بعد.</p>
                <div class="mt-6">
                    <a href="ticket_create.php?client_id=<?php echo $client['id']; ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                        إنشاء أول تذكرة &larr;
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">رقم التذكرة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الموضوع</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الجهاز</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الأولوية</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">المعين له</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">التاريخ</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($tickets as $ticket): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-sm text-blue-600 font-bold">
                                    #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($ticket['subject']); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo htmlspecialchars(getProblemTypeName($ticket['problem_type'])); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php echo htmlspecialchars($ticket['device_model'] ?? 'غير محدد'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo getPriorityColor($ticket['priority']); ?>">
                                        <?php echo getPriorityName($ticket['priority']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo getTicketStatusColor($ticket['status']); ?>">
                                        <?php echo getTicketStatusName($ticket['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php if ($ticket['assigned_name']): ?>
                                        <div class="flex items-center">
                                            <div class="w-6 h-6 bg-gray-200 rounded-full flex items-center justify-center ml-2 text-xs">
                                                <?php echo mb_substr($ticket['assigned_name'], 0, 1); ?>
                                            </div>
                                            <?php echo htmlspecialchars($ticket['assigned_name']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-gray-400 italic">غير معين</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" dir="ltr">
                                    <?php echo date('Y/m/d', strtotime($ticket['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="text-blue-600 hover:text-blue-900 bg-blue-50 hover:bg-blue-100 px-3 py-1 rounded-md text-sm transition">
                                        عرض <i class="fas fa-eye mr-1"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>