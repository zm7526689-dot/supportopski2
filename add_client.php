<?php
// add_client.php - صفحة مستقلة لإضافة عميل جديد
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// التحقق من الصلاحيات (Admin & Support)
requireRole(['admin', 'support']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $city = sanitizeInput($_POST['city'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');

    if (empty($name)) {
        $error = 'اسم العميل مطلوب';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO clients (name, phone, email, address, city, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $address, $city, $notes]);
            
            $success = 'تم إضافة العميل بنجاح! <a href="manage_clients.php" class="underline">العودة للعملاء</a>';
            
            // إشعار
            if (function_exists('createNotification')) {
                createNotification(getCurrentUserId(), 'client_added', 'عميل جديد', "تم إضافة العميل: $name");
            }
        } catch (Exception $e) {
            $error = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    }
}

$pageTitle = "إضافة عميل جديد";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg p-8">
    <div class="flex items-center justify-between mb-6 border-b pb-4">
        <h1 class="text-2xl font-bold text-gray-800">
            <i class="fas fa-user-plus text-green-600 ml-2"></i>
            إضافة عميل جديد
        </h1>
        <a href="manage_clients.php" class="text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-right ml-1"></i> عودة للقائمة
        </a>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded">
            <p class="font-bold">خطأ!</p>
            <p><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded">
            <p class="font-bold">نجاح!</p>
            <p><?php echo $success; ?></p>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">اسم العميل <span class="text-red-500">*</span></label>
            <input type="text" name="name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500" placeholder="اسم الشركة أو الشخص">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">رقم الهاتف</label>
                <input type="text" name="phone" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني</label>
                <input type="email" name="email" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">العنوان</label>
            <input type="text" name="address" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">المدينة</label>
            <input type="text" name="city" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">ملاحظات</label>
            <textarea name="notes" rows="3" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500"></textarea>
        </div>

        <div class="pt-6 border-t flex justify-end">
            <button type="submit" class="bg-green-600 text-white px-8 py-3 rounded-lg hover:bg-green-700 transition shadow-lg flex items-center">
                <i class="fas fa-save ml-2"></i>
                حفظ العميل
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>