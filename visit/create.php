<?php
// visit/create.php - جدولة زيارة ميدانية جديدة
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/security.php';

// الصلاحيات: المدير والدعم الفني فقط هم من يجدولون الزيارات
requireRole(['admin', 'support']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';
$ticketId = intval($_GET['ticket_id'] ?? 0);

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($csrfToken)) {
        $error = 'رمز الأمان غير صالح. حاول مرة أخرى.';
    } else {
        $ticketId = intval($_POST['ticket_id']);
        $engineerId = intval($_POST['engineer_id']);
        $visitDate = $_POST['visit_date'];
        $visitTime = $_POST['visit_time'];
        $notes = sanitizeInput($_POST['notes']);

        if (empty($ticketId) || empty($engineerId) || empty($visitDate)) {
            $error = 'جميع الحقول الأساسية مطلوبة.';
        } else {
            try {
                // التحقق من أن التذكرة موجودة
                $stmt = $pdo->prepare("SELECT ticket_number FROM tickets WHERE id = ?");
                $stmt->execute([$ticketId]);
                $ticket = $stmt->fetch();

                if ($ticket) {
                    $stmt = $pdo->prepare("
                        INSERT INTO visits (ticket_id, engineer_id, visit_date, visit_time, status, notes, created_at) 
                        VALUES (?, ?, ?, ?, 'scheduled', ?, CURRENT_TIMESTAMP)
                    ");
                    $stmt->execute([$ticketId, $engineerId, $visitDate, $visitTime, $notes]);
                    
                    // تحديث التذكرة لتعيين المهندس إذا لم يكن معيناً
                    $pdo->prepare("UPDATE tickets SET assigned_to = ? WHERE id = ? AND assigned_to IS NULL")
                        ->execute([$engineerId, $ticketId]);

                    // إشعار المهندس
                    createNotification($engineerId, 'visit_scheduled', 'زيارة مجدولة', "تم جدولة زيارة جديدة للتذكرة #{$ticket['ticket_number']} بتاريخ $visitDate", $ticketId, 'ticket');

                    $success = 'تم جدولة الزيارة بنجاح!';
                } else {
                    $error = 'التذكرة غير موجودة.';
                }
            } catch (Exception $e) {
                $error = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
            }
        }
    }
}

// جلب التذاكر المفتوحة/قيد التنفيذ
$tickets = $pdo->query("SELECT id, ticket_number, subject FROM tickets WHERE status IN ('open', 'in_progress') ORDER BY created_at DESC")->fetchAll();

// جلب المهندسين الميدانيين
$engineers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'field' AND is_active = 1")->fetchAll();

$pageTitle = "جدولة زيارة ميدانية";
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex items-center justify-between mb-6 border-b pb-4">
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-calendar-plus text-blue-600 ml-2"></i>
                جدولة زيارة ميدانية
            </h1>
            <a href="../dashboard_support.php" class="text-gray-600 hover:text-gray-800">
                <i class="fas fa-arrow-right ml-1"></i> عودة
            </a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                <?php echo $success; ?>
                <div class="mt-2 text-sm">
                    <a href="../dashboard_support.php" class="underline">العودة للوحة التحكم</a>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">التذكرة *</label>
                <select name="ticket_id" required class="w-full rounded-lg border-gray-300 focus:ring-blue-500 p-2 border">
                    <option value="">-- اختر التذكرة --</option>
                    <?php foreach ($tickets as $t): ?>
                        <option value="<?php echo $t['id']; ?>" <?php echo $ticketId == $t['id'] ? 'selected' : ''; ?>>
                            #<?php echo htmlspecialchars($t['ticket_number'] . ' - ' . $t['subject']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">المهندس الميداني *</label>
                <select name="engineer_id" required class="w-full rounded-lg border-gray-300 focus:ring-blue-500 p-2 border">
                    <option value="">-- اختر المهندس --</option>
                    <?php foreach ($engineers as $eng): ?>
                        <option value="<?php echo $eng['id']; ?>"><?php echo htmlspecialchars($eng['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">التاريخ *</label>
                    <input type="date" name="visit_date" required min="<?php echo date('Y-m-d'); ?>" class="w-full rounded-lg border-gray-300 focus:ring-blue-500 p-2 border">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">الوقت (تقريبي)</label>
                    <input type="time" name="visit_time" class="w-full rounded-lg border-gray-300 focus:ring-blue-500 p-2 border">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">تعليمات للزيارة</label>
                <textarea name="notes" rows="3" class="w-full rounded-lg border-gray-300 focus:ring-blue-500 p-2 border" placeholder="أي تعليمات خاصة للمهندس..."></textarea>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="bg-blue-600 text-white px-8 py-2 rounded-lg hover:bg-blue-700 shadow-lg font-bold">
                    <i class="fas fa-save ml-2"></i> حفظ الجدولة
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>