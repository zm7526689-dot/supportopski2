<?php
// engineer_report_submit.php - تقديم تقرير زيارة ميدانية
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// الصلاحيات: مهندس ميداني أو مدير
requireRole(['field', 'admin']);

$pdo = getDatabaseConnection();
$userId = getCurrentUserId();
$ticketId = intval($_GET['ticket_id'] ?? 0);
$error = '';
$success = '';

// التحقق من التذكرة
if ($ticketId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? AND (assigned_to = ? OR ? = 'admin')");
    $stmt->execute([$ticketId, $userId, $_SESSION['role']]); // المدير يمكنه رؤية أي تذكرة
    $ticket = $stmt->fetch();
    if (!$ticket) {
        die("❌ التذكرة غير موجودة أو غير مسندة إليك.");
    }
} else {
    // إذا لم يتم تحديد تذكرة، جلب قائمة التذاكر المفتوحة للمهندس
    $stmt = $pdo->prepare("SELECT id, ticket_number, subject FROM tickets WHERE assigned_to = ? AND status IN ('open', 'in_progress')");
    $stmt->execute([$userId]);
    $myTickets = $stmt->fetchAll();
}

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticketId = intval($_POST['ticket_id']);
    $visitDate = $_POST['visit_date'];
    $visitTime = $_POST['visit_time'];
    $reportContent = sanitizeInput($_POST['report']);
    $statusUpdate = $_POST['status_update'] ?? '';
    
    // 1. معالجة رفع الصور
    $uploadedFiles = [];
    if (!empty($_FILES['photos']['name'][0])) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        foreach ($_FILES['photos']['name'] as $key => $name) {
            if ($_FILES['photos']['error'][$key] === 0) {
                $tmpName = $_FILES['photos']['tmp_name'][$key];
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                
                if (in_array($ext, $allowed)) {
                    $newName = uniqid('visit_') . '.' . $ext;
                    if (move_uploaded_file($tmpName, $uploadDir . $newName)) {
                        $uploadedFiles[] = $newName;
                    }
                }
            }
        }
    }
    $photosJson = json_encode($uploadedFiles);

    try {
        $pdo->beginTransaction();

        // 2. حفظ الزيارة
        $stmt = $pdo->prepare("
            INSERT INTO visits (ticket_id, engineer_id, visit_date, visit_time, report, photos, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'completed')
        ");
        $stmt->execute([$ticketId, $userId, $visitDate, $visitTime, $reportContent, $photosJson]);

        // 3. تحديث حالة التذكرة (إذا تم اختيار ذلك)
        if (!empty($statusUpdate)) {
            $updateStmt = $pdo->prepare("UPDATE tickets SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $updateStmt->execute([$statusUpdate, $ticketId]);
            
            // إضافة ملاحظة في سجل التذكرة
            $noteStmt = $pdo->prepare("INSERT INTO ticket_notes (ticket_id, user_id, note, is_internal) VALUES (?, ?, ?, 0)");
            $noteStmt->execute([$ticketId, $userId, "تم تقديم تقرير زيارة وتحديث الحالة إلى: " . getTicketStatusName($statusUpdate)]);
        }

        $pdo->commit();
        $success = "تم إرسال التقرير بنجاح!";
        
        // إعادة التوجيه بعد ثانية
        header("refresh:2;url=dashboard_engineer.php");

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "حدث خطأ: " . $e->getMessage();
    }
}

$pageTitle = "تقديم تقرير زيارة";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto bg-white rounded-xl shadow-lg p-8">
    <div class="mb-6 border-b pb-4">
        <h1 class="text-2xl font-bold text-gray-800">
            <i class="fas fa-file-signature text-orange-600 ml-2"></i>
            تقديم تقرير زيارة ميدانية
        </h1>
        <?php if(isset($ticket)): ?>
            <p class="text-gray-600 mt-1">خاص بالتذكرة: <span class="font-bold text-blue-600">#<?php echo $ticket['ticket_number']; ?></span></p>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded">
            <i class="fas fa-check-circle ml-2"></i> <?php echo $success; ?>
        </div>
    <?php elseif ($error): ?>
        <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded">
            <i class="fas fa-exclamation-triangle ml-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="space-y-6">
        
        <?php if (!isset($ticket) && !empty($myTickets)): ?>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">اختر التذكرة</label>
                <select name="ticket_id" required class="w-full px-4 py-2 border rounded-lg bg-gray-50 focus:ring-2 focus:ring-orange-500">
                    <option value="">-- اختر من القائمة --</option>
                    <?php foreach ($myTickets as $t): ?>
                        <option value="<?php echo $t['id']; ?>">#<?php echo $t['ticket_number']; ?> - <?php echo htmlspecialchars($t['subject']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php elseif (isset($ticket)): ?>
            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
        <?php else: ?>
            <div class="p-4 bg-yellow-50 text-yellow-700 rounded">لا توجد تذاكر نشطة متاحة لتقديم تقارير عنها.</div>
        <?php endif; ?>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">تاريخ الزيارة</label>
                <input type="date" name="visit_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">وقت الوصول</label>
                <input type="time" name="visit_time" value="<?php echo date('H:i'); ?>" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">تفاصيل ما تم إنجازه</label>
            <textarea name="report" rows="5" required placeholder="اشرح بالتفصيل المشكلة التي وجدتها والحلول التي قمت بتطبيقها..." class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500"></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">صور من الموقع (اختياري)</label>
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:bg-gray-50 transition">
                <input type="file" name="photos[]" multiple accept="image/*,.pdf" class="hidden" id="fileInput">
                <label for="fileInput" class="cursor-pointer">
                    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                    <p class="text-sm text-gray-500">انقر لرفع الصور أو اسحبها هنا</p>
                    <p class="text-xs text-gray-400 mt-1">JPG, PNG, PDF (Max 5MB)</p>
                </label>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">تحديث حالة التذكرة</label>
            <select name="status_update" class="w-full px-4 py-2 border rounded-lg bg-blue-50 focus:ring-2 focus:ring-blue-500">
                <option value="">-- إبقاء الحالة كما هي --</option>
                <option value="in_progress">⏳ قيد التنفيذ (تحتاج زيارة أخرى)</option>
                <option value="pending">⏸️ معلقة (انتظار قطع غيار)</option>
                <option value="resolved">✅ تم الحل (إغلاق التذكرة)</option>
            </select>
        </div>

        <div class="pt-6 border-t flex justify-end space-x-3 space-x-reverse">
            <a href="dashboard_engineer.php" class="px-6 py-2 border rounded-lg text-gray-600 hover:bg-gray-100">إلغاء</a>
            <button type="submit" class="bg-orange-600 text-white px-8 py-2 rounded-lg hover:bg-orange-700 shadow-lg flex items-center">
                <i class="fas fa-paper-plane ml-2"></i> إرسال التقرير
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>