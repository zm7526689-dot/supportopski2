<?php
// manage_engineers.php - Complete engineers management system
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';

// Check admin permissions only
requireRole(['admin']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token for all engineer management actions
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($csrfToken)) {
        $error = 'طلب غير صالح، رمز CSRF غير صحيح';
    } else {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Add new engineer
                $username = sanitizeInput($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $fullName = sanitizeInput($_POST['full_name'] ?? '');
                $email = sanitizeInput($_POST['email'] ?? '');
                $phone = sanitizeInput($_POST['phone'] ?? '');
                
                if (empty($username) || empty($password) || empty($fullName)) {
                    $error = 'اسم المستخدم، كلمة المرور، والاسم الكامل مطلوبون';
                } else {
                    try {
                        // Always store new passwords using PHP's password_hash() API.  This
                        // generates a salted, adaptive hash which improves security
                        // over plain SHA‑256 digests.
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, full_name, email, phone) VALUES (?, ?, 'field', ?, ?, ?)");
                        $stmt->execute([$username, $passwordHash, $fullName, $email, $phone]);
                        $success = 'تم إضافة المهندس بنجاح';
                        
                        // Create notification
                        createNotification(getCurrentUserId(), 'engineer_added', 'مهندس جديد', "تم إضافة المهندس: $fullName");
                    } catch (Exception $e) {
                        $error = 'خطأ في إضافة المهندس: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update':
                // Update engineer
                $id = intval($_POST['id'] ?? 0);
                $fullName = sanitizeInput($_POST['full_name'] ?? '');
                $email = sanitizeInput($_POST['email'] ?? '');
                $phone = sanitizeInput($_POST['phone'] ?? '');
                $isActive = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($fullName)) {
                    $error = 'الاسم الكامل مطلوب';
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = ? WHERE id = ? AND role = 'field'");
                        $stmt->execute([$fullName, $email, $phone, $isActive, $id]);
                        $success = 'تم تحديث بيانات المهندس بنجاح';
                        
                        // Create notification
                        createNotification(getCurrentUserId(), 'engineer_updated', 'تحديث مهندس', "تم تحديث بيانات المهندس: $fullName");
                    } catch (Exception $e) {
                        $error = 'خطأ في تحديث المهندس: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'delete':
                // Delete engineer
                $id = intval($_POST['id'] ?? 0);
                try {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'field'");
                    $stmt->execute([$id]);
                    $success = 'تم حذف المهندس بنجاح';
                    
                    // Create notification
                    createNotification(getCurrentUserId(), 'engineer_deleted', 'حذف مهندس', "تم حذف مهندس من النظام");
                } catch (Exception $e) {
                    $error = 'خطأ في حذف المهندس: ' . $e->getMessage();
                }
                break;
                
            case 'reset_password':
                // Reset engineer password
                $id = intval($_POST['id'] ?? 0);
                $newPassword = $_POST['new_password'] ?? '';
                
                if (empty($newPassword)) {
                    $error = 'كلمة المرور الجديدة مطلوبة';
                } else {
                    try {
                        // When resetting a password use password_hash() to generate a new
                        // secure digest.  See: https://www.php.net/manual/en/function.password-hash.php
                        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'field'");
                        $stmt->execute([$newHash, $id]);
                        $success = 'تم إعادة تعيين كلمة المرور بنجاح';
                    } catch (Exception $e) {
                        $error = 'خطأ في إعادة تعيين كلمة المرور: ' . $e->getMessage();
                    }
                }
                break;
        }
    }
    // Close CSRF verification block
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';

// Build query
$query = "SELECT * FROM users WHERE role = 'field'";
$params = [];

if (!empty($search)) {
    $query .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

if ($status === 'active') {
    $query .= " AND is_active = 1";
} elseif ($status === 'inactive') {
    $query .= " AND is_active = 0";
}

// Validate sort column
$allowedSorts = ['username', 'full_name', 'email', 'created_at', 'last_login'];
if (!in_array($sort, $allowedSorts)) {
    $sort = 'created_at';
}

$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
$query .= " ORDER BY $sort $order";

// Pagination
$page = intval($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Get total count
$countQuery = str_replace('SELECT *', 'SELECT COUNT(*) as count', $query);
$stmt = $pdo->prepare($countQuery);
if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$totalEngineers = $stmt->fetchColumn();
$totalPages = ceil($totalEngineers / $perPage);

// Get engineers for current page
$query .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$engineers = $stmt->fetchAll();

$pageTitle = "إدارة المهندسين - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<!-- Page Content -->
<div class="max-w-7xl mx-auto">
    <!-- Page Header -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-hard-hat text-purple-600 ml-2"></i>
                    إدارة المهندسين الميدانيين
                </h1>
                <p class="text-gray-600">إدارة فريق المهندسين وصلاحياتهم</p>
            </div>
            <div class="flex items-center space-x-4 space-x-reverse">
                <button onclick="showAddModal()" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors">
                    <i class="fas fa-plus ml-2"></i>
                    مهندس جديد
                </button>
                <a href="export_engineers.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-download ml-2"></i>
                    تصدير
                </a>
            </div>
        </div>
    </div>
    
    <!-- Search and Filter -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">البحث</label>
                <div class="relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="اسم المستخدم، الاسم الكامل، أو البريد" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    <div class="absolute left-3 top-2.5 text-gray-400">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    <option value="">جميع الحالات</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>نشط</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الترتيب</label>
                <select name="sort" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    <option value="created_at" <?php echo $sort === 'created_at' ? 'selected' : ''; ?>>تاريخ الإضافة</option>
                    <option value="full_name" <?php echo $sort === 'full_name' ? 'selected' : ''; ?>>الاسم</option>
                    <option value="username" <?php echo $sort === 'username' ? 'selected' : ''; ?>>اسم المستخدم</option>
                    <option value="last_login" <?php echo $sort === 'last_login' ? 'selected' : ''; ?>>آخر دخول</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الإجراءات</label>
                <div class="flex space-x-2 space-x-reverse">
                    <button type="submit" class="flex-1 bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="manage_engineers.php" class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors text-center">
                        <i class="fas fa-refresh"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6" role="alert">
            <div class="flex items-center">
                <i class="fas fa-check-circle ml-2"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6" role="alert">
            <div class="flex items-center">
                <i class="fas fa-exclamation-triangle ml-2"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Engineers Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-list text-purple-600 ml-2"></i>
                    قائمة المهندسين
                </h2>
                <div class="text-sm text-gray-600">
                    إجمالي: <?php echo number_format($totalEngineers); ?> مهندس
                </div>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المهندس</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">البريد الإلكتروني</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الهاتف</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">آخر دخول</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($engineers)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-hard-hat text-4xl mb-4"></i>
                                <p>لا يوجد مهندسين</p>
                                <?php if (empty($search) && empty($status)): ?>
                                    <button onclick="showAddModal()" class="mt-4 inline-block bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700 transition-colors">
                                        <i class="fas fa-plus ml-1"></i>
                                        إضافة أول مهندس
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($engineers as $engineer): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user text-purple-600"></i>
                                        </div>
                                        <div class="mr-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($engineer['full_name']); ?></div>
                                            <div class="text-sm text-gray-500">@<?php echo htmlspecialchars($engineer['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($engineer['email'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($engineer['phone'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $engineer['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $engineer['is_active'] ? 'نشط' : 'غير نشط'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $engineer['last_login'] ? date('Y/m/d H:i', strtotime($engineer['last_login'])) : 'لم يسجل دخول'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2 space-x-reverse">
                                        <button onclick="showEditModal(<?php echo $engineer['id']; ?>)" class="text-blue-600 hover:text-blue-900">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="showResetPasswordModal(<?php echo $engineer['id']; ?>)" class="text-orange-600 hover:text-orange-900">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        <a href="engineer_performance.php?engineer_id=<?php echo $engineer['id']; ?>" class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $engineer['id']; ?>, '<?php echo htmlspecialchars($engineer['full_name']); ?>')" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        عرض <?php echo number_format($offset + 1); ?> إلى <?php echo number_format(min($offset + $perPage, $totalEngineers)); ?> من <?php echo number_format($totalEngineers); ?> نتيجة
                    </div>
                    <div class="flex space-x-2 space-x-reverse">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                               class="px-3 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                                السابق
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                               class="px-3 py-2 text-sm rounded-lg <?php echo $i === $page ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                               class="px-3 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                                التالي
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="engineerModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-screen overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h2 id="modalTitle" class="text-xl font-bold text-gray-800">إضافة مهندس جديد</h2>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        
        <div class="p-6">
            <form id="engineerForm" method="POST">
                <!-- CSRF token -->
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="engineerId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">اسم المستخدم *</label>
                        <input type="text" name="username" id="engineerUsername" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    </div>
                    
                    <div id="passwordField">
                        <label class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور *</label>
                        <input type="password" name="password" id="engineerPassword"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">الاسم الكامل *</label>
                        <input type="text" name="full_name" id="engineerFullName" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني</label>
                        <input type="email" name="email" id="engineerEmail"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">رقم الهاتف</label>
                        <input type="tel" name="phone" id="engineerPhone"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="flex items-center">
                            <input type="checkbox" name="is_active" id="engineerIsActive" value="1" checked
                                   class="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                            <label for="engineerIsActive" class="mr-2 text-sm text-gray-700">تفعيل الحساب</label>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-4 space-x-reverse mt-6 pt-6 border-t">
                    <button type="button" onclick="closeModal()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        إلغاء
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                        <i class="fas fa-save ml-2"></i>
                        حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetPasswordModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">إعادة تعيين كلمة المرور</h2>
                <button onclick="closeResetPasswordModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        
        <div class="p-6">
            <form id="resetPasswordForm" method="POST">
                <!-- CSRF token -->
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" id="resetPasswordId">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور الجديدة *</label>
                    <input type="password" name="new_password" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                </div>
                
                <div class="flex items-center justify-end space-x-4 space-x-reverse">
                    <button type="button" onclick="closeResetPasswordModal()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        إلغاء
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                        <i class="fas fa-key ml-2"></i>
                        تحديث
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Modal functions
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة مهندس جديد';
    document.getElementById('formAction').value = 'add';
    document.getElementById('engineerForm').reset();
    document.getElementById('engineerUsername').disabled = false;
    document.getElementById('engineerPassword').disabled = false;
    document.getElementById('engineerPassword').required = true;
    document.getElementById('passwordField').style.display = 'block';
    document.getElementById('engineerModal').classList.remove('hidden');
}

function showEditModal(id) {
    // Fetch engineer data
    fetch(`get_engineer.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('modalTitle').textContent = 'تعديل بيانات المهندس';
            document.getElementById('formAction').value = 'update';
            document.getElementById('engineerId').value = id;
            document.getElementById('engineerUsername').value = data.username;
            document.getElementById('engineerUsername').disabled = true;
            document.getElementById('engineerFullName').value = data.full_name;
            document.getElementById('engineerEmail').value = data.email || '';
            document.getElementById('engineerPhone').value = data.phone || '';
            document.getElementById('engineerIsActive').checked = data.is_active == 1;
            document.getElementById('engineerPassword').disabled = true;
            document.getElementById('engineerPassword').required = false;
            document.getElementById('passwordField').style.display = 'none';
            document.getElementById('engineerModal').classList.remove('hidden');
        })
        .catch(error => {
            alert('خطأ في تحميل بيانات المهندس');
        });
}

function showResetPasswordModal(id) {
    document.getElementById('resetPasswordId').value = id;
    document.getElementById('resetPasswordModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('engineerModal').classList.add('hidden');
}

function closeResetPasswordModal() {
    document.getElementById('resetPasswordModal').classList.add('hidden');
}

function confirmDelete(id, name) {
    if (confirm(`هل أنت متأكد من حذف المهندس "${name}"؟`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Close modals when clicking outside
document.getElementById('engineerModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

document.getElementById('resetPasswordModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeResetPasswordModal();
    }
});

// Auto-hide success/error messages
setTimeout(() => {
    const alerts = document.querySelectorAll('.bg-green-100, .bg-red-100');
    alerts.forEach(alert => {
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 300);
    });
}, 5000);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>