<?php
// add_asset.php - صفحة مستقلة لإضافة أصل جديد (اختياري)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// التحقق من الصلاحيات
requireRole(['admin', 'support', 'field']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// معالجة البيانات المرسلة
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = intval($_POST['client_id'] ?? 0);
    $type = sanitizeInput($_POST['type'] ?? '');
    $brand = sanitizeInput($_POST['brand'] ?? '');
    $model = sanitizeInput($_POST['model'] ?? '');
    $serialNumber = sanitizeInput($_POST['serial_number'] ?? '');
    $capacity = sanitizeInput($_POST['capacity'] ?? '');
    $installationDate = sanitizeInput($_POST['installation_date'] ?? '');
    $warrantyEnd = sanitizeInput($_POST['warranty_end'] ?? '');
    $qty = intval($_POST['qty'] ?? 1);
    $status = sanitizeInput($_POST['status'] ?? 'active');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if (empty($clientId) || empty($type)) {
        $error = 'العميل ونوع الجهاز حقول مطلوبة';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO assets (client_id, type, brand, model, serial_number, capacity, installation_date, warranty_end, qty, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$clientId, $type, $brand, $model, $serialNumber, $capacity, $installationDate, $warrantyEnd, $qty, $status, $notes]);
            
            $success = 'تم إضافة الأصل بنجاح! <a href="manage_assets.php" class="underline">العودة للأصول</a>';
            
            // إنشاء إشعار
            if (function_exists('createNotification')) {
                createNotification(getCurrentUserId(), 'asset_added', 'أصل جديد', "تم إضافة أصل جديد");
            }
        } catch (Exception $e) {
            $error = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    }
}

// جلب قائمة العملاء
$clients = $pdo->query("SELECT id, name FROM clients ORDER BY name")->fetchAll();

// الأنواع والحالات
$assetTypes = ['battery', 'inverter', 'panel', 'controller', 'other'];
$assetStatuses = ['active', 'inactive', 'maintenance'];

$pageTitle = "إضافة أصل جديد";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg p-8">
    <div class="flex items-center justify-between mb-6 border-b pb-4">
        <h1 class="text-2xl font-bold text-gray-800">
            <i class="fas fa-plus-circle text-blue-600 ml-2"></i>
            إضافة أصل جديد
        </h1>
        <a href="manage_assets.php" class="text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-right ml-1"></i> عودة للقائمة
        </a>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <p class="font-bold">خطأ!</p>
            <p><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p class="font-bold">نجاح!</p>
            <p><?php echo $success; ?></p>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">العميل <span class="text-red-500">*</span></label>
                <select name="client_id" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">اختر العميل...</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo $client['id']; ?>"><?php echo htmlspecialchars($client['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">نوع الجهاز <span class="text-red-500">*</span></label>
                <select name="type" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <?php foreach ($assetTypes as $t): ?>
                        <option value="<?php echo $t; ?>"><?php echo getAssetTypeName($t); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الماركة</label>
                <input type="text" name="brand" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الموديل</label>
                <input type="text" name="model" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الرقم التسلسلي</label>
                <input type="text" name="serial_number" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">السعة / القدرة</label>
                <input type="text" name="capacity" placeholder="مثلاً: 200Ah أو 5kW" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">تاريخ التركيب</label>
                <input type="date" name="installation_date" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">انتهاء الضمان</label>
                <input type="date" name="warranty_end" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الكمية</label>
                <input type="number" name="qty" value="1" min="1" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                <select name="status" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                    <?php foreach ($assetStatuses as $s): ?>
                        <option value="<?php echo $s; ?>"><?php echo getAssetStatusName($s); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mt-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">ملاحظات إضافية</label>
            <textarea name="notes" rows="3" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
        </div>

        <div class="pt-6 border-t flex justify-end">
            <button type="submit" class="bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700 transition shadow-lg flex items-center">
                <i class="fas fa-save ml-2"></i>
                حفظ الأصل
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>