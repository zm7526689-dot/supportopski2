<?php
// profile.php - إدارة الملف الشخصي الكاملة
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // <--- ضروري جداً للدوال

// التحقق من تسجيل الدخول
requireLogin();

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// جلب معلومات المستخدم الحالي
$currentUser = getUserInfo();

// معالجة النماذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                // تحديث المعلومات الشخصية
                $fullName = sanitizeInput($_POST['full_name'] ?? '');
                $email = sanitizeInput($_POST['email'] ?? '');
                $phone = sanitizeInput($_POST['phone'] ?? '');
                
                if (empty($fullName)) {
                    $error = 'الاسم الكامل مطلوب';
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
                        $stmt->execute([$fullName, $email, $phone, getCurrentUserId()]);
                        
                        // تحديث الجلسة
                        $_SESSION['full_name'] = $fullName;
                        $_SESSION['email'] = $email;
                        
                        $success = 'تم تحديث الملف الشخصي بنجاح';
                        
                        // تحديث البيانات المعروضة
                        $currentUser = getUserInfo();
                    } catch (Exception $e) {
                        $error = 'خطأ في تحديث الملف الشخصي: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'change_password':
                // تغيير كلمة المرور
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                
                if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                    $error = 'جميع حقول كلمة المرور مطلوبة';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'كلمة المرور الجديدة غير متطابقة';
                } elseif (strlen($newPassword) < 6) {
                    $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
                } else {
                    // التحقق من كلمة المرور الحالية
                    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
                    $stmt->execute([getCurrentUserId()]);
                    $user = $stmt->fetch();
                    
                    // ملاحظة: يفترض هذا الكود أنك تستخدم password_verify وتخزين هاش حديث
                    // إذا كنت تستخدم SHA256 القديم كما في install.php، يجب تعديل هذا الجزء
                    $isPasswordCorrect = false;
                    if (preg_match('/^\$2y\$|^\$argon2/', $user['password_hash'])) {
                        $isPasswordCorrect = password_verify($currentPassword, $user['password_hash']);
                    } else {
                        $isPasswordCorrect = (hash('sha256', $currentPassword) === $user['password_hash']);
                    }

                    if ($isPasswordCorrect) {
                        try {
                            // استخدام التشفير الحديث دائماً عند التغيير
                            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                            $stmt->execute([$newHash, getCurrentUserId()]);
                            $success = 'تم تغيير كلمة المرور بنجاح';
                        } catch (Exception $e) {
                            $error = 'خطأ في تغيير كلمة المرور: ' . $e->getMessage();
                        }
                    } else {
                        $error = 'كلمة المرور الحالية غير صحيحة';
                    }
                }
                break;
                
            case 'upload_avatar':
                // رفع الصورة الشخصية
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/uploads/avatars/';
                    
                    // إنشاء المجلد إذا لم يكن موجوداً
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $file = $_FILES['avatar'];
                    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (!in_array($extension, $allowedExtensions)) {
                        $error = 'نوع الملف غير مسموح به. الرجاء استخدام JPG, PNG, أو GIF';
                    } elseif ($file['size'] > 2 * 1024 * 1024) { // 2MB limit
                        $error = 'حجم الملف كبير جداً. الحد الأقصى 2MB';
                    } else {
                        $newName = 'avatar_' . getCurrentUserId() . '_' . time() . '.' . $extension;
                        $uploadPath = $uploadDir . $newName;
                        
                        // حذف الصورة القديمة
                        $oldAvatars = glob($uploadDir . 'avatar_' . getCurrentUserId() . '_*');
                        foreach ($oldAvatars as $oldAvatar) {
                            @unlink($oldAvatar);
                        }
                        
                        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                            // تحديث المسار في قاعدة البيانات
                            // نخزن المسار النسبي للوصول إليه من المتصفح
                            $dbPath = 'uploads/avatars/' . $newName;
                            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                            $stmt->execute([$dbPath, getCurrentUserId()]);
                            
                            $success = 'تم رفع الصورة الشخصية بنجاح';
                            $currentUser['avatar'] = $dbPath;
                        } else {
                            $error = 'فشل في نقل الملف المرفوع. تأكد من صلاحيات المجلد uploads';
                        }
                    }
                } else {
                    $error = 'يرجى اختيار صورة للرفع';
                }
                break;
        }
    }
}

// جلب إحصائيات المستخدم
$stats = [];

// عدد التذاكر المنشأة
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ?");
$stmt->execute([getCurrentUserId()]);
$stats['tickets_created'] = $stmt->fetchColumn();

// التذاكر المسندة (للمهندسين والدعم)
if (isFieldEngineer() || isSupport()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ?");
    $stmt->execute([getCurrentUserId()]);
    $stats['tickets_assigned'] = $stmt->fetchColumn();
}

// الملاحظات المضافة
$stmt = $pdo->prepare("SELECT COUNT(*) FROM ticket_notes WHERE user_id = ?");
$stmt->execute([getCurrentUserId()]);
$stats['notes_added'] = $stmt->fetchColumn();

// المقالات (للمدير)
if (isAdmin()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_base WHERE created_by = ?");
    $stmt->execute([getCurrentUserId()]);
    $stats['articles_written'] = $stmt->fetchColumn();
}

$pageTitle = "الملف الشخصي - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 border-t-4 border-blue-600">
        <div class="flex flex-col md:flex-row items-center md:space-x-6 md:space-x-reverse">
            <div class="flex-shrink-0 mb-4 md:mb-0 relative group">
                <div class="w-24 h-24 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center overflow-hidden border-4 border-white shadow-md">
                    <?php if (!empty($currentUser['avatar']) && file_exists(__DIR__ . '/' . $currentUser['avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($currentUser['avatar']); ?>" alt="Avatar" class="w-full h-full object-cover">
                    <?php else: ?>
                        <i class="fas fa-user text-white text-4xl"></i>
                    <?php endif; ?>
                </div>
                <button onclick="document.getElementById('avatarInput').click()" class="absolute bottom-0 right-0 bg-gray-800 text-white p-2 rounded-full shadow-lg hover:bg-gray-700 transition opacity-0 group-hover:opacity-100" title="تغيير الصورة">
                    <i class="fas fa-camera text-xs"></i>
                </button>
            </div>
            <div class="text-center md:text-right flex-1">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($currentUser['full_name']); ?></h1>
                <div class="flex flex-col md:flex-row md:items-center mt-2 space-y-1 md:space-y-0 md:space-x-4 md:space-x-reverse text-sm text-gray-600">
                    <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full font-medium">
                        <?php
                        $roles = ['admin' => 'مدير النظام', 'support' => 'دعم فني', 'field' => 'مهندس ميداني'];
                        echo $roles[$currentUser['role']] ?? 'مستخدم';
                        ?>
                    </span>
                    <span><i class="fas fa-at ml-1"></i> @<?php echo htmlspecialchars($currentUser['username']); ?></span>
                    <span><i class="fas fa-calendar-alt ml-1"></i> عضو منذ <?php echo date('Y/m/d', strtotime($currentUser['created_at'])); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="bg-green-100 border-r-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center">
            <i class="fas fa-check-circle ml-2 text-xl"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-100 border-r-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm flex items-center">
            <i class="fas fa-exclamation-triangle ml-2 text-xl"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-user-edit text-blue-600 ml-2"></i> المعلومات الشخصية
                    </h2>
                </div>
                <div class="p-6">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">الاسم الكامل</label>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">اسم المستخدم</label>
                                <input type="text" value="<?php echo htmlspecialchars($currentUser['username']); ?>" disabled class="w-full px-4 py-2 border rounded-lg bg-gray-50 text-gray-500 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">رقم الهاتف</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition shadow">
                                حفظ التغييرات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-lock text-green-600 ml-2"></i> الأمان وكلمة المرور
                    </h2>
                </div>
                <div class="p-6">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور الحالية</label>
                                <input type="password" name="current_password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور الجديدة</label>
                                    <input type="password" name="new_password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">تأكيد كلمة المرور</label>
                                    <input type="password" name="confirm_password" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500">
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition shadow">
                                تحديث كلمة المرور
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="space-y-8">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-camera text-purple-600 ml-2"></i> الصورة الشخصية
                    </h2>
                </div>
                <div class="p-6">
                    <form method="POST" enctype="multipart/form-data" id="avatarForm">
                        <input type="hidden" name="action" value="upload_avatar">
                        
                        <div class="text-center mb-4">
                            <div class="relative inline-block">
                                <div class="w-32 h-32 bg-gray-100 rounded-full flex items-center justify-center overflow-hidden border-2 border-dashed border-gray-300 mx-auto">
                                    <?php if (!empty($currentUser['avatar']) && file_exists(__DIR__ . '/' . $currentUser['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars($currentUser['avatar']); ?>" id="avatarPreview" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i class="fas fa-image text-gray-400 text-4xl" id="avatarIcon"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 mt-2">JPG, PNG, GIF (Max 2MB)</p>
                        </div>
                        
                        <input type="file" name="avatar" id="avatarInput" accept="image/*" class="hidden" onchange="previewImage(this)">
                        
                        <button type="button" onclick="document.getElementById('avatarInput').click()" class="w-full bg-gray-100 text-gray-700 py-2 rounded-lg hover:bg-gray-200 transition mb-2">
                            اختر صورة
                        </button>
                        <button type="submit" class="w-full bg-purple-600 text-white py-2 rounded-lg hover:bg-purple-700 transition shadow">
                            رفع وحفظ
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-chart-pie text-orange-600 ml-2"></i> ملخص نشاطي
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="flex justify-between items-center border-b border-gray-50 pb-2">
                            <span class="text-gray-600">تذاكر أنشأتها</span>
                            <span class="font-bold text-gray-800"><?php echo number_format($stats['tickets_created']); ?></span>
                        </div>
                        <?php if (isset($stats['tickets_assigned'])): ?>
                        <div class="flex justify-between items-center border-b border-gray-50 pb-2">
                            <span class="text-gray-600">تذاكر مسندة لي</span>
                            <span class="font-bold text-blue-600"><?php echo number_format($stats['tickets_assigned']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="flex justify-between items-center border-b border-gray-50 pb-2">
                            <span class="text-gray-600">ملاحظات مضافة</span>
                            <span class="font-bold text-green-600"><?php echo number_format($stats['notes_added']); ?></span>
                        </div>
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-gray-600 text-sm">آخر تسجيل دخول</span>
                            <span class="text-xs bg-gray-100 px-2 py-1 rounded">
                                <?php echo $currentUser['last_login'] ? date('Y/m/d H:i', strtotime($currentUser['last_login'])) : '-'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var preview = document.getElementById('avatarPreview');
            var icon = document.getElementById('avatarIcon');
            
            if (preview) {
                preview.src = e.target.result;
            } else {
                // If there was no image before, create one and hide icon
                if (icon) icon.style.display = 'none';
                var container = document.querySelector('.w-32.h-32');
                container.innerHTML = '<img src="' + e.target.result + '" id="avatarPreview" class="w-full h-full object-cover">';
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// إخفاء التنبيهات تلقائياً
setTimeout(() => {
    const alerts = document.querySelectorAll('.bg-green-100, .bg-red-100');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 4000);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>