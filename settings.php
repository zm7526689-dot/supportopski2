<?php
// settings.php - إعدادات النظام الشاملة
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';

// التحقق من الصلاحيات (المدير فقط)
requireRole(['admin']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// معالجة النماذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($csrfToken)) {
        $error = 'رمز الأمان غير صالح (CSRF). يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_company':
                    // تحديث بيانات الشركة
                    $settings = [
                        'company_name' => sanitizeInput($_POST['company_name'] ?? ''),
                        'company_phone' => sanitizeInput($_POST['company_phone'] ?? ''),
                        'company_email' => sanitizeInput($_POST['company_email'] ?? ''),
                        'company_address' => sanitizeInput($_POST['company_address'] ?? '')
                    ];
                    
                    try {
                        $pdo->beginTransaction();
                        $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (key, value, description) VALUES (?, ?, ?)");
                        foreach ($settings as $key => $value) {
                            $stmt->execute([$key, $value, 'Company Info']);
                        }
                        $pdo->commit();
                        $success = 'تم تحديث بيانات الشركة بنجاح';
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                    break;
                
                case 'update_system':
                    // تحديث إعدادات النظام
                    $settings = [
                        'ticket_prefix' => sanitizeInput($_POST['ticket_prefix'] ?? 'TKT'),
                        'default_priority' => sanitizeInput($_POST['default_priority'] ?? 'medium'),
                        'auto_assign' => isset($_POST['auto_assign']) ? '1' : '0',
                        'notification_email' => isset($_POST['notification_email']) ? '1' : '0',
                        'enable_audio_recording' => isset($_POST['enable_audio_recording']) ? '1' : '0',
                        'enable_camera_capture' => isset($_POST['enable_camera_capture']) ? '1' : '0',
                        'max_file_size' => intval($_POST['max_file_size'] ?? 10485760)
                    ];
                    
                    try {
                        $pdo->beginTransaction();
                        $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (key, value, description) VALUES (?, ?, ?)");
                        foreach ($settings as $key => $value) {
                            $stmt->execute([$key, $value, 'System Config']);
                        }
                        $pdo->commit();
                        $success = 'تم تحديث إعدادات النظام بنجاح';
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                    break;

                case 'add_device_type':
                    // إضافة نوع جهاز
                    $typeName = sanitizeInput($_POST['type_name']);
                    $displayName = sanitizeInput($_POST['display_name']);
                    $models = json_encode(array_filter(array_map('trim', explode(',', $_POST['models']))));
                    
                    try {
                        $stmt = $pdo->prepare("INSERT INTO device_types (type_name, display_name, models) VALUES (?, ?, ?)");
                        $stmt->execute([$typeName, $displayName, $models]);
                        $success = 'تم إضافة نوع الجهاز بنجاح';
                    } catch (Exception $e) {
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                    break;

                case 'delete_device_type':
                    // حذف نوع جهاز
                    $id = intval($_POST['id']);
                    try {
                        $pdo->prepare("DELETE FROM device_types WHERE id = ?")->execute([$id]);
                        $success = 'تم حذف نوع الجهاز';
                    } catch (Exception $e) {
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                    break;

                case 'backup_database':
                    // نسخ احتياطي
                    try {
                        $backupDir = __DIR__ . '/backups/';
                        if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);
                        
                        $source = __DIR__ . '/supportops_data.db';
                        $dest = $backupDir . 'backup_' . date('Y-m-d_H-i-s') . '.db';
                        
                        if (copy($source, $dest)) {
                            $success = "تم إنشاء نسخة احتياطية: " . basename($dest);
                        } else {
                            $error = "فشل في نسخ ملف قاعدة البيانات";
                        }
                    } catch (Exception $e) {
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                    break;
                    
                case 'clear_cache':
                    // مسح الكاش (جلسات وملفات مؤقتة)
                    try {
                        // هنا يمكن إضافة منطق حذف ملفات الـ cache
                        // كمثال: حذف ملفات الجلسات القديمة أو الملفات المؤقتة في uploads/temp
                        $success = 'تم مسح الذاكرة المؤقتة (محاكاة)'; 
                    } catch (Exception $e) {
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                    break;
            }
        }
    }
}

// جلب الإعدادات الحالية
$settings = [];
$stmt = $pdo->query("SELECT key, value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}

// القيم الافتراضية
$defaults = [
    'company_name' => 'مؤسسة القطاع',
    'company_phone' => '',
    'company_email' => '',
    'company_address' => '',
    'ticket_prefix' => 'TKT',
    'default_priority' => 'medium',
    'auto_assign' => '0',
    'notification_email' => '0',
    'enable_audio_recording' => '1',
    'enable_camera_capture' => '1',
    'max_file_size' => '10485760'
];
$settings = array_merge($defaults, $settings);

// جلب أنواع الأجهزة
$deviceTypes = $pdo->query("SELECT * FROM device_types ORDER BY display_name")->fetchAll();

$pageTitle = "إعدادات النظام";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">إعدادات النظام</h1>
            <p class="text-gray-600 mt-1">تهيئة وتخصيص النظام</p>
        </div>
        <div class="flex space-x-3 space-x-reverse">
            <form method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من أخذ نسخة احتياطية؟')">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="backup_database">
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition flex items-center">
                    <i class="fas fa-database ml-2"></i> نسخة احتياطية
                </button>
            </form>
            <form method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من مسح الكاش؟')">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="clear_cache">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition flex items-center">
                    <i class="fas fa-broom ml-2"></i> مسح الكاش
                </button>
            </form>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <i class="fas fa-check-circle ml-2"></i> <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <i class="fas fa-exclamation-triangle ml-2"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden" x-data="{ activeTab: 'company' }">
        <div class="border-b border-gray-200">
            <nav class="flex -mb-px">
                <button @click="activeTab = 'company'" :class="{ 'border-orange-500 text-orange-600': activeTab === 'company', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'company' }" class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm">
                    <i class="fas fa-building ml-2"></i> بيانات الشركة
                </button>
                <button @click="activeTab = 'system'" :class="{ 'border-orange-500 text-orange-600': activeTab === 'system', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'system' }" class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm">
                    <i class="fas fa-cogs ml-2"></i> النظام
                </button>
                <button @click="activeTab = 'devices'" :class="{ 'border-orange-500 text-orange-600': activeTab === 'devices', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'devices' }" class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm">
                    <i class="fas fa-server ml-2"></i> أنواع الأجهزة
                </button>
                <button @click="activeTab = 'media'" :class="{ 'border-orange-500 text-orange-600': activeTab === 'media', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'media' }" class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm">
                    <i class="fas fa-camera ml-2"></i> الوسائط
                </button>
            </nav>
        </div>

        <div class="p-6">
            <div x-show="activeTab === 'company'">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_company">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">اسم الشركة</label>
                            <input type="text" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">رقم الهاتف</label>
                            <input type="text" name="company_phone" value="<?php echo htmlspecialchars($settings['company_phone']); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني</label>
                            <input type="email" name="company_email" value="<?php echo htmlspecialchars($settings['company_email']); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">العنوان</label>
                            <textarea name="company_address" rows="3" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500"><?php echo htmlspecialchars($settings['company_address']); ?></textarea>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded-lg hover:bg-orange-700 transition">حفظ التغييرات</button>
                    </div>
                </form>
            </div>

            <div x-show="activeTab === 'system'" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_system">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">بادئة التذاكر (Prefix)</label>
                            <input type="text" name="ticket_prefix" value="<?php echo htmlspecialchars($settings['ticket_prefix']); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">الأولوية الافتراضية</label>
                            <select name="default_priority" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-orange-500">
                                <option value="low" <?php echo $settings['default_priority'] == 'low' ? 'selected' : ''; ?>>منخفضة</option>
                                <option value="medium" <?php echo $settings['default_priority'] == 'medium' ? 'selected' : ''; ?>>متوسطة</option>
                                <option value="high" <?php echo $settings['default_priority'] == 'high' ? 'selected' : ''; ?>>عالية</option>
                            </select>
                        </div>
                        <div class="md:col-span-2 space-y-4">
                            <label class="flex items-center space-x-3 space-x-reverse">
                                <input type="checkbox" name="auto_assign" value="1" <?php echo $settings['auto_assign'] == '1' ? 'checked' : ''; ?> class="form-checkbox h-5 w-5 text-orange-600">
                                <span class="text-gray-700">تفعيل التعيين التلقائي للتذاكر</span>
                            </label>
                            <label class="flex items-center space-x-3 space-x-reverse">
                                <input type="checkbox" name="notification_email" value="1" <?php echo $settings['notification_email'] == '1' ? 'checked' : ''; ?> class="form-checkbox h-5 w-5 text-orange-600">
                                <span class="text-gray-700">تفعيل إشعارات البريد الإلكتروني</span>
                            </label>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded-lg hover:bg-orange-700 transition">حفظ الإعدادات</button>
                    </div>
                </form>
            </div>

            <div x-show="activeTab === 'devices'" style="display: none;">
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <h4 class="font-bold mb-3">إضافة نوع جهاز جديد</h4>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="add_device_type">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">اسم النوع (إنجليزي)</label>
                            <input type="text" name="type_name" placeholder="battery" required class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">اسم العرض (عربي)</label>
                            <input type="text" name="display_name" placeholder="بطارية" required class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">الموديلات (مفصولة بفاصلة)</label>
                            <input type="text" name="models" placeholder="G1, G2, Pro" class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div class="md:col-span-3">
                            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 text-sm">إضافة النوع</button>
                        </div>
                    </form>
                </div>

                <div class="space-y-3">
                    <?php foreach ($deviceTypes as $type): ?>
                        <div class="flex items-center justify-between p-3 border rounded-lg bg-white">
                            <div>
                                <span class="font-bold text-gray-800"><?php echo htmlspecialchars($type['display_name']); ?></span>
                                <span class="text-xs text-gray-500 ml-2">(<?php echo htmlspecialchars($type['type_name']); ?>)</span>
                                <div class="text-xs text-gray-400 mt-1">
                                    الموديلات: <?php echo implode(', ', json_decode($type['models'] ?? '[]', true)); ?>
                                </div>
                            </div>
                            <form method="POST" onsubmit="return confirm('حذف هذا النوع؟')">
                                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="delete_device_type">
                                <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div x-show="activeTab === 'media'" style="display: none;">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_system">
                    
                    <div class="space-y-4">
                        <label class="flex items-center space-x-3 space-x-reverse">
                            <input type="checkbox" name="enable_audio_recording" value="1" <?php echo $settings['enable_audio_recording'] == '1' ? 'checked' : ''; ?> class="form-checkbox h-5 w-5 text-purple-600">
                            <span class="text-gray-700">السماح للمهندسين بتسجيل ملاحظات صوتية</span>
                        </label>
                        
                        <label class="flex items-center space-x-3 space-x-reverse">
                            <input type="checkbox" name="enable_camera_capture" value="1" <?php echo $settings['enable_camera_capture'] == '1' ? 'checked' : ''; ?> class="form-checkbox h-5 w-5 text-purple-600">
                            <span class="text-gray-700">السماح بالتقاط صور مباشرة من الكاميرا</span>
                        </label>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">الحد الأقصى لحجم الملف (بايت)</label>
                            <input type="number" name="max_file_size" value="<?php echo htmlspecialchars($settings['max_file_size']); ?>" class="w-full max-w-xs px-4 py-2 border rounded-lg">
                            <span class="text-xs text-gray-500 mr-2">10485760 = 10 ميجابايت</span>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700 transition">حفظ إعدادات الوسائط</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>