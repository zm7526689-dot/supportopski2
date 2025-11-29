<?php
// manage_clients.php - إدارة العملاء الكاملة
// هذا الملف يدير إضافة، تعديل، وحذف العملاء مع التحقق الأمني الكامل

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // ضروري للإشعارات
require_once __DIR__ . '/includes/security.php'; // ضروري للحماية

// التحقق من الصلاحيات - المدير والدعم الفني فقط
requireRole(['admin', 'support']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// معالجة النماذج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من رمز CSRF للحماية
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($csrfToken)) {
        $error = 'طلب غير صالح، رمز الأمان CSRF غير صحيح. يرجى تحديث الصفحة.';
    } else {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // إضافة عميل جديد
                    $name = sanitizeInput($_POST['name'] ?? '');
                    $phone = sanitizeInput($_POST['phone'] ?? '');
                    $email = sanitizeInput($_POST['email'] ?? '');
                    $address = sanitizeInput($_POST['address'] ?? '');
                    $city = sanitizeInput($_POST['city'] ?? '');
                    $notes = sanitizeInput($_POST['notes'] ?? '');
                    
                    if (empty($name) || empty($phone)) {
                        $error = 'الاسم ورقم الهاتف حقول مطلوبة';
                    } else {
                        try {
                            $stmt = $pdo->prepare("INSERT INTO clients (name, phone, email, address, city, notes) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$name, $phone, $email, $address, $city, $notes]);
                            $success = 'تم إضافة العميل بنجاح';
                            
                            // إنشاء إشعار
                            if (function_exists('createNotification')) {
                                createNotification(getCurrentUserId(), 'client_added', 'عميل جديد', "تم إضافة العميل: $name");
                            }
                        } catch (Exception $e) {
                            $error = 'خطأ في إضافة العميل: ' . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'update':
                    // تحديث بيانات عميل
                    $id = intval($_POST['id'] ?? 0);
                    $name = sanitizeInput($_POST['name'] ?? '');
                    $phone = sanitizeInput($_POST['phone'] ?? '');
                    $email = sanitizeInput($_POST['email'] ?? '');
                    $address = sanitizeInput($_POST['address'] ?? '');
                    $city = sanitizeInput($_POST['city'] ?? '');
                    $notes = sanitizeInput($_POST['notes'] ?? '');
                    
                    if (empty($name) || empty($phone)) {
                        $error = 'الاسم ورقم الهاتف حقول مطلوبة';
                    } else {
                        try {
                            $stmt = $pdo->prepare("UPDATE clients SET name = ?, phone = ?, email = ?, address = ?, city = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                            $stmt->execute([$name, $phone, $email, $address, $city, $notes, $id]);
                            $success = 'تم تحديث بيانات العميل بنجاح';
                            
                            if (function_exists('createNotification')) {
                                createNotification(getCurrentUserId(), 'client_updated', 'تحديث عميل', "تم تحديث بيانات العميل: $name");
                            }
                        } catch (Exception $e) {
                            $error = 'خطأ في تحديث العميل: ' . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'delete':
                    // حذف عميل (للمدير فقط)
                    if (!isAdmin()) {
                        $error = 'ليس لديك صلاحية حذف العملاء';
                        break;
                    }
                    
                    $id = intval($_POST['id'] ?? 0);
                    try {
                        // جلب الاسم قبل الحذف للإشعار
                        $stmt = $pdo->prepare("SELECT name FROM clients WHERE id = ?");
                        $stmt->execute([$id]);
                        $client = $stmt->fetch();
                        
                        if ($client) {
                            $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
                            $stmt->execute([$id]);
                            $success = 'تم حذف العميل بنجاح';
                            
                            if (function_exists('createNotification')) {
                                createNotification(getCurrentUserId(), 'client_deleted', 'حذف عميل', "تم حذف العميل: {$client['name']}");
                            }
                        }
                    } catch (Exception $e) {
                        $error = 'خطأ في حذف العميل: ' . $e->getMessage();
                    }
                    break;
            }
        }
    }
}

// إعدادات البحث والفلتر
$search = $_GET['search'] ?? '';
$city = $_GET['city'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';

// بناء الاستعلام
$query = "SELECT * FROM clients WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

if (!empty($city)) {
    $query .= " AND city = ?";
    $params[] = $city;
}

// التحقق من عمود الترتيب
$allowedSorts = ['name', 'phone', 'city', 'created_at', 'updated_at'];
if (!in_array($sort, $allowedSorts)) {
    $sort = 'created_at';
}

$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
$query .= " ORDER BY $sort $order";

// التقسيم للصفحات (Pagination)
$page = intval($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

// حساب العدد الكلي
$countQuery = str_replace('SELECT *', 'SELECT COUNT(*) as count', $query);
$stmt = $pdo->prepare($countQuery);
if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$totalClients = $stmt->fetchColumn();
$totalPages = ceil($totalClients / $perPage);

// جلب البيانات للصفحة الحالية
$query .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$clients = $stmt->fetchAll();

// جلب قائمة المدن للفلتر
$stmt = $pdo->query("SELECT DISTINCT city FROM clients WHERE city IS NOT NULL AND city != '' ORDER BY city");
$cities = $stmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "إدارة العملاء - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-users text-blue-600 ml-2"></i>
                    إدارة العملاء
                </h1>
                <p class="text-gray-600">إدارة بيانات العملاء والتعامل معهم</p>
            </div>
            <div class="flex items-center space-x-4 space-x-reverse">
                <button onclick="showAddModal()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-plus ml-2"></i>
                    عميل جديد
                </button>
                <a href="export_clients.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-download ml-2"></i>
                    تصدير
                </a>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">البحث</label>
                <div class="relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="اسم، هاتف، أو بريد..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <div class="absolute left-3 top-2.5 text-gray-400">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">المدينة</label>
                <select name="city" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="">جميع المدن</option>
                    <?php foreach ($cities as $cityOption): ?>
                        <option value="<?php echo htmlspecialchars($cityOption); ?>" <?php echo $city === $cityOption ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cityOption); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الترتيب</label>
                <select name="sort" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>الاسم</option>
                    <option value="city" <?php echo $sort === 'city' ? 'selected' : ''; ?>>المدينة</option>
                    <option value="created_at" <?php echo $sort === 'created_at' ? 'selected' : ''; ?>>تاريخ الإضافة</option>
                    <option value="updated_at" <?php echo $sort === 'updated_at' ? 'selected' : ''; ?>>آخر تحديث</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الإجراء</label>
                <div class="flex space-x-2 space-x-reverse">
                    <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="manage_clients.php" class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors text-center">
                        <i class="fas fa-refresh"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>
    
    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 shadow-sm flex items-center">
            <i class="fas fa-check-circle ml-2 text-xl"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 shadow-sm flex items-center">
            <i class="fas fa-exclamation-triangle ml-2 text-xl"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-lg font-bold text-gray-800">
                <i class="fas fa-list text-blue-600 ml-2"></i>
                قائمة العملاء
            </h2>
            <div class="text-sm text-gray-600 bg-gray-100 px-3 py-1 rounded-full">
                إجمالي: <strong><?php echo number_format($totalClients); ?></strong>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">العميل</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المدينة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-users text-4xl mb-4 block text-gray-300"></i>
                                <p class="text-lg">لا توجد نتائج</p>
                                <?php if (empty($search) && empty($city)): ?>
                                    <button onclick="showAddModal()" class="mt-4 text-blue-600 hover:underline">إضافة أول عميل</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $client): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 text-blue-600 font-bold">
                                            <?php echo mb_substr($client['name'], 0, 1); ?>
                                        </div>
                                        <div class="mr-4">
                                            <div class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($client['name']); ?></div>
                                            <div class="text-sm text-gray-500"><i class="fas fa-phone ml-1 text-xs"></i> <?php echo htmlspecialchars($client['phone']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                    <?php echo htmlspecialchars($client['city'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $client['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $client['is_active'] ? 'نشط' : 'غير نشط'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                    <div class="flex items-center justify-center space-x-2 space-x-reverse">
                                        <a href="client_view.php?id=<?php echo $client['id']; ?>" class="text-blue-600 hover:text-blue-900 bg-blue-50 p-2 rounded-lg" title="عرض التفاصيل">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button onclick="showEditModal(<?php echo $client['id']; ?>)" class="text-green-600 hover:text-green-900 bg-green-50 p-2 rounded-lg" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="showClientTickets(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['name']); ?>'); open = false;" class="text-green-600 hover:text-green-900 bg-green-50 p-2 rounded-lg" title="سجل التذاكر">
											<i class="fas fa-ticket-alt"></i>
										</button>
                                        <?php if (isAdmin()): ?>
                                            <button onclick="confirmDelete(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['name']); ?>')" class="text-red-600 hover:text-red-900 bg-red-50 p-2 rounded-lg" title="حذف">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    الصفحة <?php echo $page; ?> من <?php echo $totalPages; ?>
                </div>
                <div class="flex space-x-2 space-x-reverse">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&city=<?php echo urlencode($city); ?>&sort=<?php echo urlencode($sort); ?>" 
                           class="px-3 py-2 text-sm bg-white border rounded hover:bg-gray-100">السابق</a>
                    <?php endif; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&city=<?php echo urlencode($city); ?>&sort=<?php echo urlencode($sort); ?>" 
                           class="px-3 py-2 text-sm bg-white border rounded hover:bg-gray-100">التالي</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="clientModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-screen overflow-y-auto transform transition-all scale-100">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h2 id="modalTitle" class="text-xl font-bold text-gray-800">إضافة عميل جديد</h2>
            <button onclick="closeModal()" class="text-gray-400 hover:text-red-500 text-2xl">&times;</button>
        </div>
        
        <div class="p-6">
            <form id="clientForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="clientId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">الاسم الكامل <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="clientName" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">رقم الهاتف <span class="text-red-500">*</span></label>
                        <input type="tel" name="phone" id="clientPhone" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني</label>
                        <input type="email" name="email" id="clientEmail"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">المدينة</label>
                        <input type="text" name="city" id="clientCity"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">العنوان</label>
                        <input type="text" name="address" id="clientAddress"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">ملاحظات</label>
                        <textarea name="notes" id="clientNotes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-4 space-x-reverse mt-6 pt-6 border-t">
                    <button type="button" onclick="closeModal()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        إلغاء
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center">
                        <i class="fas fa-save ml-2"></i> حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// دوال النافذة المنبثقة (Modal)
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة عميل جديد';
    document.getElementById('formAction').value = 'add';
    document.getElementById('clientForm').reset();
    document.getElementById('clientModal').classList.remove('hidden');
}

function showEditModal(id) {
    // جلب بيانات العميل باستخدام AJAX
    fetch(`get_client.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if(data.error) {
                alert(data.error);
                return;
            }
            document.getElementById('modalTitle').textContent = 'تعديل بيانات العميل';
            document.getElementById('formAction').value = 'update';
            document.getElementById('clientId').value = id;
            document.getElementById('clientName').value = data.name;
            document.getElementById('clientPhone').value = data.phone;
            document.getElementById('clientEmail').value = data.email || '';
            document.getElementById('clientCity').value = data.city || '';
            document.getElementById('clientAddress').value = data.address || '';
            document.getElementById('clientNotes').value = data.notes || '';
            document.getElementById('clientModal').classList.remove('hidden');
        })
        .catch(error => {
            alert('حدث خطأ أثناء جلب البيانات. يرجى المحاولة مرة أخرى.');
            console.error(error);
        });
}

function closeModal() {
    document.getElementById('clientModal').classList.add('hidden');
}

function confirmDelete(id, name) {
    if (confirm(`هل أنت متأكد تماماً من حذف العميل "${name}"؟\n\nتنبيه: سيؤدي هذا الإجراء إلى حذف جميع التذاكر والأصول المرتبطة به.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// إغلاق النافذة عند النقر خارجها
document.getElementById('clientModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// إخفاء رسائل التنبيه تلقائياً
setTimeout(() => {
    const alerts = document.querySelectorAll('.bg-green-100, .bg-red-100');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 4000);
</script>



<div id="clientTicketsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full max-h-[80vh] flex flex-col">
        <div class="p-5 border-b flex justify-between items-center bg-gray-50 rounded-t-xl">
            <div>
                <h3 class="text-lg font-bold text-gray-800">تذاكر العميل</h3>
                <p id="ct_client_name" class="text-sm text-gray-500 mt-1">-</p>
            </div>
            <button onclick="document.getElementById('clientTicketsModal').classList.add('hidden')" class="text-gray-400 hover:text-red-500 text-2xl transition">&times;</button>
        </div>
        
        <div class="p-0 overflow-y-auto flex-1">
            <table class="w-full text-right">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase sticky top-0">
                    <tr>
                        <th class="px-6 py-3">رقم التذكرة</th>
                        <th class="px-6 py-3">الموضوع</th>
                        <th class="px-6 py-3">الحالة</th>
                        <th class="px-6 py-3">المهندس</th>
                        <th class="px-6 py-3">التاريخ</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody id="ct_table_body" class="divide-y divide-gray-100">
                    </tbody>
            </table>
            
            <div id="ct_loading" class="text-center py-10 text-gray-500">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>جاري تحميل البيانات...</p>
            </div>
            <div id="ct_empty" class="hidden text-center py-10 text-gray-500">
                <i class="fas fa-clipboard-check text-4xl mb-3 text-gray-300"></i>
                <p>لا توجد تذاكر لهذا العميل</p>
            </div>
        </div>
        
        <div class="p-4 border-t bg-gray-50 rounded-b-xl flex justify-between items-center">
            <a id="ct_new_ticket_link" href="#" class="text-blue-600 hover:underline text-sm font-medium">
                <i class="fas fa-plus ml-1"></i> إنشاء تذكرة جديدة
            </a>
            <button onclick="document.getElementById('clientTicketsModal').classList.add('hidden')" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-white transition text-sm">إغلاق</button>
        </div>
    </div>
</div>

<script>
function showClientTickets(clientId, clientName) {
    // 1. فتح المودال وتعيين اسم العميل
    const modal = document.getElementById('clientTicketsModal');
    modal.classList.remove('hidden');
    document.getElementById('ct_client_name').innerText = clientName;
    document.getElementById('ct_new_ticket_link').href = `ticket_create.php?client_id=${clientId}`;
    
    // 2. إعادة تعيين الحالة (إظهار التحميل، إخفاء الجدول)
    const tbody = document.getElementById('ct_table_body');
    tbody.innerHTML = '';
    document.getElementById('ct_loading').classList.remove('hidden');
    document.getElementById('ct_empty').classList.add('hidden');

    // 3. جلب البيانات
    fetch(`get_client_tickets.php?client_id=${clientId}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('ct_loading').classList.add('hidden');
            
            if (data.length === 0) {
                document.getElementById('ct_empty').classList.remove('hidden');
                return;
            }

            // تعبئة الجدول
            data.forEach(ticket => {
                const row = `
                    <tr class="hover:bg-blue-50 transition duration-150">
                        <td class="px-6 py-4 font-mono text-blue-600 font-bold text-sm">#${ticket.ticket_number}</td>
                        <td class="px-6 py-4 font-medium text-gray-800 text-sm">${ticket.subject}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded text-xs font-bold ${ticket.status_color}">
                                ${ticket.status_name}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">${ticket.engineer_name || 'غير معين'}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">${ticket.date}</td>
                        <td class="px-6 py-4 text-center">
                            <a href="ticket_view.php?id=${ticket.id}" class="text-blue-600 hover:text-blue-800 p-2 rounded hover:bg-blue-100 transition" title="عرض التفاصيل">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </td>
                    </tr>
                `;
                tbody.insertAdjacentHTML('beforeend', row);
            });
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('ct_loading').innerHTML = '<p class="text-red-500">حدث خطأ في تحميل البيانات</p>';
        });
}

// إغلاق عند النقر في الخارج
document.getElementById('clientTicketsModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.add('hidden');
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>