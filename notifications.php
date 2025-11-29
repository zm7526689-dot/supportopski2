<?php
// notifications.php - نظام الإشعارات
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // <--- ضروري للدوال

requireLogin();

$pdo = getDatabaseConnection();
$userId = getCurrentUserId();

// تحديد إشعار كمقروء
if (isset($_POST['mark_read'])) {
    $notifId = intval($_POST['notification_id']);
    
    if ($notifId > 0) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notifId, $userId]);
    } elseif ($notifId === 0) {
        // تحديد الكل كمقروء
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    
    header('Location: notifications.php?updated=1');
    exit;
}

// إعدادات التصفح
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$filterType = $_GET['type'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// بناء الاستعلام
$where = ["user_id = ?"];
$params = [$userId];

if ($filterType) {
    $where[] = "type = ?";
    $params[] = $filterType;
}

if ($filterStatus === 'unread') {
    $where[] = "is_read = 0";
} elseif ($filterStatus === 'read') {
    $where[] = "is_read = 1";
}

$whereClause = "WHERE " . implode(" AND ", $where);

// عدد الإشعارات
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications $whereClause");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// جلب الإشعارات
$sql = "SELECT * FROM notifications $whereClause ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// عدد غير المقروءة
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$userId]);
$unreadCount = $stmt->fetchColumn();

// دوال مساعدة محلية للعرض
function getNotifIcon($type) {
    $icons = [
        'ticket_created' => 'fas fa-ticket-alt',
        'ticket_updated' => 'fas fa-edit',
        'client_added' => 'fas fa-user-plus',
        'knowledge_added' => 'fas fa-book',
        'alert' => 'fas fa-exclamation-circle'
    ];
    return $icons[$type] ?? 'fas fa-bell';
}

function getNotifColor($type) {
    $colors = [
        'ticket_created' => 'bg-blue-100 text-blue-600',
        'ticket_updated' => 'bg-yellow-100 text-yellow-600',
        'alert' => 'bg-red-100 text-red-600',
        'success' => 'bg-green-100 text-green-600'
    ];
    return $colors[$type] ?? 'bg-gray-100 text-gray-600';
}

$pageTitle = "الإشعارات";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">الإشعارات</h1>
            <p class="text-gray-600">لديك <?php echo $unreadCount; ?> إشعار غير مقروء</p>
        </div>
        <?php if ($unreadCount > 0): ?>
        <form method="POST">
            <input type="hidden" name="mark_read" value="1">
            <input type="hidden" name="notification_id" value="0">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm">
                <i class="fas fa-check-double ml-1"></i> تحديد الكل كمقروء
            </button>
        </form>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-4">
            <select name="status" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">كل الحالات</option>
                <option value="unread" <?php echo $filterStatus == 'unread' ? 'selected' : ''; ?>>غير مقروء</option>
                <option value="read" <?php echo $filterStatus == 'read' ? 'selected' : ''; ?>>مقروء</option>
            </select>
            <button type="submit" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 text-sm">تصفية</button>
        </form>
    </div>

    <div class="space-y-4">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-12 text-gray-500 bg-white rounded-xl shadow">
                <i class="fas fa-bell-slash text-4xl mb-3"></i>
                <p>لا توجد إشعارات</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="bg-white rounded-xl shadow p-4 flex items-start space-x-4 space-x-reverse transition <?php echo $n['is_read'] ? 'opacity-75' : 'border-r-4 border-blue-500'; ?>">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center <?php echo getNotifColor($n['type']); ?>">
                            <i class="<?php echo getNotifIcon($n['type']); ?>"></i>
                        </div>
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-start">
                            <h3 class="font-bold text-gray-800 text-sm"><?php echo htmlspecialchars($n['title']); ?></h3>
                            <span class="text-xs text-gray-400"><?php echo date('Y/m/d H:i', strtotime($n['created_at'])); ?></span>
                        </div>
                        <p class="text-gray-600 text-sm mt-1"><?php echo htmlspecialchars($n['message']); ?></p>
                    </div>
                    <?php if (!$n['is_read']): ?>
                        <form method="POST">
                            <input type="hidden" name="mark_read" value="1">
                            <input type="hidden" name="notification_id" value="<?php echo $n['id']; ?>">
                            <button type="submit" class="text-blue-600 hover:text-blue-800" title="تحديد كمقروء">
                                <i class="fas fa-check-circle"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="mt-6 flex justify-center space-x-2 space-x-reverse">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>" class="px-4 py-2 bg-white rounded shadow text-sm">السابق</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>" class="px-4 py-2 bg-white rounded shadow text-sm">التالي</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>