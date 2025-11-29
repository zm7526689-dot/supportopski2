<?php
// ticket_create.php - إنشاء تذكرة جديدة
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';

// التحقق من الصلاحيات (الدعم الفني والمدير)
requireRole(['support', 'admin']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// تحديد العميل المختار (سواء من الرابط GET أو من إعادة إرسال النموذج POST)
$selectedClientId = intval($_POST['client_id'] ?? $_GET['client_id'] ?? 0);

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($csrfToken)) {
        $error = 'رمز الأمان غير صالح (CSRF). يرجى تحديث الصفحة.';
    } else {
        $clientId = intval($_POST['client_id'] ?? 0);
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $priority = sanitizeInput($_POST['priority'] ?? 'medium');
        $status = 'open'; // الحالة الافتراضية
        $description = sanitizeInput($_POST['description'] ?? '');
        $deviceType = sanitizeInput($_POST['device_type'] ?? '');
        $deviceModel = sanitizeInput($_POST['device_model'] ?? '');
        $deviceSerial = sanitizeInput($_POST['device_serial'] ?? '');
        $problemType = sanitizeInput($_POST['problem_type'] ?? '');
        $assignedTo = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
        $estimatedCost = floatval($_POST['estimated_cost'] ?? 0);

        if (empty($clientId) || empty($subject)) {
            $error = 'العميل والموضوع حقول مطلوبة.';
        } else {
            try {
                // توليد رقم تذكرة فريد
                $ticketNumber = 'TKT-' . date('ymd') . '-' . rand(1000, 9999);

                // معالجة رفع الملفات
                $fileUrls = [];
                if (!empty($_FILES['attachments']['name'][0])) {
                    $uploadDir = __DIR__ . '/uploads/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                    foreach ($_FILES['attachments']['name'] as $key => $name) {
                        if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                            $tmpName = $_FILES['attachments']['tmp_name'][$key];
                            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                            $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
                            
                            if (in_array($ext, $allowed)) {
                                $newName = $ticketNumber . '_' . uniqid() . '.' . $ext;
                                if (move_uploaded_file($tmpName, $uploadDir . $newName)) {
                                    $fileUrls[] = 'uploads/' . $newName;
                                }
                            }
                        }
                    }
                }
                $fileUrlsJson = json_encode($fileUrls);

                // إدخال التذكرة
                $stmt = $pdo->prepare("
                    INSERT INTO tickets (
                        ticket_number, client_id, subject, priority, status, description, 
                        device_type, device_model, device_serial, problem_type, 
                        assigned_to, created_by, estimated_cost, file_urls, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ");
                
                $stmt->execute([
                    $ticketNumber, $clientId, $subject, $priority, $status, $description,
                    $deviceType, $deviceModel, $deviceSerial, $problemType,
                    $assignedTo, getCurrentUserId(), $estimatedCost, $fileUrlsJson
                ]);
                
                $ticketId = $pdo->lastInsertId();

                // إرسال إشعار للمهندس المعين
                if ($assignedTo) {
                    createNotification($assignedTo, 'ticket_assigned', 'تذكرة جديدة', "تم تعيين تذكرة جديدة لك: $ticketNumber", $ticketId, 'ticket');
                }

                $success = "تم إنشاء التذكرة بنجاح! رقم التذكرة: <strong>$ticketNumber</strong>";
                
                // تصفير العميل المختار بعد النجاح إذا أردت، أو الاحتفاظ به
                // $selectedClientId = 0; 
                
            } catch (Exception $e) {
                $error = 'خطأ في إنشاء التذكرة: ' . $e->getMessage();
            }
        }
    }
}

// جلب البيانات للقوائم المنسدلة
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();
$engineers = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('field', 'support', 'admin')")->fetchAll();

// أنواع الأجهزة
$deviceTypes = ['battery' => 'بطارية', 'inverter' => 'عاكس', 'panel' => 'ألوح شمسية', 'other' => 'أخرى'];

$pageTitle = "إنشاء تذكرة جديدة";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-plus-circle text-orange-600 ml-2"></i> تذكرة جديدة</h1>
            <a href="manage_tickets.php" class="text-gray-600 hover:text-gray-800"><i class="fas fa-arrow-right ml-1"></i> عودة</a>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                <?php echo $success; ?>
                <div class="mt-2"><a href="manage_tickets.php" class="underline font-bold">الذهاب لقائمة التذاكر</a></div>
            </div>
        <?php else: ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">العميل <span class="text-red-500">*</span></label>
                    <div class="flex">
                        <select name="client_id" required class="flex-1 rounded-r-lg border-gray-300 border focus:ring-blue-500 px-4 py-2">
                            <option value="">-- اختر العميل --</option>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo ($selectedClientId == $c['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <a href="manage_clients.php?show_add=true" class="bg-blue-600 text-white px-3 py-2 rounded-l-lg hover:bg-blue-700" title="إضافة عميل"><i class="fas fa-plus"></i></a>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">الموضوع <span class="text-red-500">*</span></label>
                    <input type="text" name="subject" required class="w-full rounded-lg border-gray-300 border focus:ring-blue-500 px-4 py-2" placeholder="عنوان مختصر للمشكلة">
                </div>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <h3 class="font-bold text-gray-700 mb-3 border-b pb-2">بيانات الجهاز</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">نوع الجهاز</label>
                        <select name="device_type" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
                            <option value="">-- اختر --</option>
                            <?php foreach ($deviceTypes as $k => $v): ?>
                                <option value="<?php echo $k; ?>"><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">الموديل</label>
                        <input type="text" name="device_model" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">الرقم التسلسلي</label>
                        <input type="text" name="device_serial" class="w-full rounded-lg border-gray-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">نوع المشكلة</label>
                    <select name="problem_type" class="w-full rounded-lg border-gray-300 px-4 py-2">
                        <option value="hardware">عطل فني (Hardware)</option>
                        <option value="software">برمجة (Software)</option>
                        <option value="installation">تركيب</option>
                        <option value="maintenance">صيانة دورية</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">الأولوية</label>
                    <select name="priority" class="w-full rounded-lg border-gray-300 px-4 py-2">
                        <option value="low">منخفضة</option>
                        <option value="medium" selected>متوسطة</option>
                        <option value="high">عالية</option>
                        <option value="urgent">عاجلة</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">وصف المشكلة</label>
                <textarea name="description" rows="4" class="w-full rounded-lg border-gray-300 px-4 py-2" placeholder="اكتب تفاصيل المشكلة هنا..."></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">تعيين إلى مهندس</label>
                    <select name="assigned_to" class="w-full rounded-lg border-gray-300 px-4 py-2">
                        <option value="">-- غير معين --</option>
                        <?php foreach ($engineers as $eng): ?>
                            <option value="<?php echo $eng['id']; ?>"><?php echo htmlspecialchars($eng['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">التكلفة التقديرية</label>
                    <input type="number" name="estimated_cost" step="0.01" class="w-full rounded-lg border-gray-300 px-4 py-2">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">المرفقات (صور/مستندات)</label>
                <input type="file" name="attachments[]" multiple class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </div>

            <div class="pt-4 border-t flex justify-end">
                <button type="submit" class="bg-orange-600 text-white px-8 py-3 rounded-lg hover:bg-orange-700 shadow-lg font-bold">
                    <i class="fas fa-save ml-2"></i> إنشاء التذكرة
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>