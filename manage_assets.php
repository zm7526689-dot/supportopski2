<?php
// manage_assets.php - نظام إدارة الأصول (النسخة المحسنة)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // ضروري جداً
require_once __DIR__ . '/includes/security.php'; // للحماية

// التحقق من الصلاحيات
requireRole(['admin', 'support', 'field']);

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// معالجة النماذج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($csrfToken)) {
        $error = 'رمز الأمان غير صالح (CSRF). يرجى تحديث الصفحة.';
    } else {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // إضافة أصل جديد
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
                        $error = 'العميل ونوع الجهاز مطلوبان';
                    } else {
                        try {
                            $stmt = $pdo->prepare("INSERT INTO assets (client_id, type, brand, model, serial_number, capacity, installation_date, warranty_end, qty, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$clientId, $type, $brand, $model, $serialNumber, $capacity, $installationDate, $warrantyEnd, $qty, $status, $notes]);
                            $success = 'تم إضافة الأصل بنجاح';
                            
                            if (function_exists('createNotification')) {
                                createNotification(getCurrentUserId(), 'asset_added', 'أصل جديد', "تم إضافة أصل جديد للعميل");
                            }
                        } catch (Exception $e) {
                            $error = 'خطأ في إضافة الأصل: ' . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'update':
                    // تحديث أصل
                    $id = intval($_POST['id'] ?? 0);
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
                        $error = 'العميل ونوع الجهاز مطلوبان';
                    } else {
                        try {
                            $stmt = $pdo->prepare("UPDATE assets SET client_id = ?, type = ?, brand = ?, model = ?, serial_number = ?, capacity = ?, installation_date = ?, warranty_end = ?, qty = ?, status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                            $stmt->execute([$clientId, $type, $brand, $model, $serialNumber, $capacity, $installationDate, $warrantyEnd, $qty, $status, $notes, $id]);
                            $success = 'تم تحديث بيانات الأصل بنجاح';
                            
                            if (function_exists('createNotification')) {
                                createNotification(getCurrentUserId(), 'asset_updated', 'تحديث أصل', "تم تحديث بيانات الأصل");
                            }
                        } catch (Exception $e) {
                            $error = 'خطأ في تحديث الأصل: ' . $e->getMessage();
                        }
                    }
                    break;
                    
                case 'delete':
                    // حذف أصل (للمدير فقط)
                    if (!isAdmin()) {
                        $error = 'ليس لديك صلاحية حذف الأصول';
                        break;
                    }
                    
                    $id = intval($_POST['id'] ?? 0);
                    try {
                        $stmt = $pdo->prepare("DELETE FROM assets WHERE id = ?");
                        $stmt->execute([$id]);
                        $success = 'تم حذف الأصل بنجاح';
                        
                        if (function_exists('createNotification')) {
                            createNotification(getCurrentUserId(), 'asset_deleted', 'حذف أصل', "تم حذف الأصل");
                        }
                    } catch (Exception $e) {
                        $error = 'خطأ في حذف الأصل: ' . $e->getMessage();
                    }
                    break;
            }
        }
    }
}

// إعدادات البحث والفلتر
$search = $_GET['search'] ?? '';
$clientId = $_GET['client_id'] ?? '';
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';

// بناء الاستعلام
$query = "SELECT a.*, c.name as client_name FROM assets a LEFT JOIN clients c ON a.client_id = c.id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (a.brand LIKE ? OR a.model LIKE ? OR a.serial_number LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

if (!empty($clientId)) {
    $query .= " AND a.client_id = ?";
    $params[] = $clientId;
}

if (!empty($type)) {
    $query .= " AND a.type = ?";
    $params[] = $type;
}

if (!empty($status)) {
    $query .= " AND a.status = ?";
    $params[] = $status;
}

// التحقق من الترتيب
$allowedSorts = ['brand', 'model', 'type', 'status', 'created_at', 'updated_at'];
if (!in_array($sort, $allowedSorts)) {
    $sort = 'created_at';
}

$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
$query .= " ORDER BY a.$sort $order";

// التقسيم للصفحات
$page = intval($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

// حساب العدد الكلي
$countQuery = str_replace('SELECT a.*, c.name as client_name', 'SELECT COUNT(*) as count', $query);
$stmt = $pdo->prepare($countQuery);
if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$totalAssets = $stmt->fetchColumn();
$totalPages = ceil($totalAssets / $perPage);

// جلب البيانات للصفحة الحالية
$query .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$assets = $stmt->fetchAll();

// جلب العملاء للقائمة المنسدلة
$stmt = $pdo->query("SELECT id, name FROM clients ORDER BY name");
$clients = $stmt->fetchAll();

// أنواع وحالات الأصول
$assetTypes = ['battery', 'inverter', 'panel', 'controller', 'other'];
$assetStatuses = ['active', 'inactive', 'maintenance'];

$pageTitle = "إدارة الأصول - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-battery-three-quarters text-red-600 ml-2"></i>
                    إدارة الأصول
                </h1>
                <p class="text-gray-600">إدارة أنظمة الطاقة الشمسية والبطاريات والعواكس</p>
            </div>
            <div class="flex items-center space-x-4 space-x-reverse">
                <button onclick="showAddModal()" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition-colors">
                    <i class="fas fa-plus ml-2"></i>
                    أصل جديد
                </button>
                <a href="export_assets.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-download ml-2"></i>
                    تصدير
                </a>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">البحث</label>
                <div class="relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="ماركة، موديل، أو رقم تسلسلي" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <div class="absolute left-3 top-2.5 text-gray-400">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">العميل</label>
                <select name="client_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">جميع العملاء</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?php echo $client['id']; ?>" <?php echo $clientId == $client['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($client['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">النوع</label>
                <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">جميع الأنواع</option>
                    <?php foreach ($assetTypes as $typeOption): ?>
                        <option value="<?php echo $typeOption; ?>" <?php echo $type === $typeOption ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(getAssetTypeName($typeOption)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    <option value="">جميع الحالات</option>
                    <?php foreach ($assetStatuses as $statusOption): ?>
                        <option value="<?php echo $statusOption; ?>" <?php echo $status === $statusOption ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(getAssetStatusName($statusOption)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">الترتيب</label>
                <div class="flex space-x-2 space-x-reverse">
                    <button type="submit" class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="manage_assets.php" class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors text-center">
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
                <i class="fas fa-list text-red-600 ml-2"></i>
                قائمة الأصول
            </h2>
            <div class="text-sm text-gray-600 bg-gray-100 px-3 py-1 rounded-full">
                إجمالي: <strong><?php echo number_format($totalAssets); ?></strong>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الأصل</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">العميل</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">النوع</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">السعة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الكمية</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($assets)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-battery-three-quarters text-4xl mb-4 block text-gray-300"></i>
                                <p class="text-lg">لا توجد نتائج</p>
                                <?php if (empty($search) && empty($clientId) && empty($type)): ?>
                                    <button onclick="showAddModal()" class="mt-4 text-red-600 hover:underline">إضافة أول أصل</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($assets as $asset): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                                            <i class="fas <?php echo getAssetTypeIcon($asset['type']); ?> text-red-600"></i>
                                        </div>
                                        <div class="mr-4">
                                            <div class="text-sm font-bold text-gray-900">
                                                <?php echo htmlspecialchars($asset['brand'] ?? ''); ?> <?php echo htmlspecialchars($asset['model'] ?? ''); ?>
                                            </div>
                                            <div class="text-sm text-gray-500 font-mono">
                                                <?php echo htmlspecialchars($asset['serial_number'] ?? 'بدون رقم تسلسلي'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                    <?php echo htmlspecialchars($asset['client_name'] ?? 'عميل محذوف'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo getAssetTypeColor($asset['type']); ?>">
                                        <i class="fas <?php echo getAssetTypeIcon($asset['type']); ?> ml-1"></i>
                                        <?php echo htmlspecialchars(getAssetTypeName($asset['type'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php echo htmlspecialchars($asset['capacity'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo getAssetStatusColor($asset['status']); ?>">
                                        <?php echo htmlspecialchars(getAssetStatusName($asset['status'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold">
                                    <?php echo number_format($asset['qty']); ?>
                                </td>
                                
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                    <div x-data="{ open: false }" class="relative inline-block text-left">
                                        <button @click="open = !open" type="button" class="text-gray-400 hover:text-gray-600 focus:outline-none p-2 rounded-full hover:bg-gray-100">
                                            <i class="fas fa-ellipsis-v text-lg"></i>
                                        </button>
                                        <div x-show="open" @click.away="open = false" class="origin-top-left absolute left-0 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-20 text-right" style="display: none;">
                                            <div class="py-1">
                                                <button onclick="showAssetView(<?php echo $asset['id']; ?>); open = false;" class="w-full text-right block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-blue-600">
                                                    <i class="fas fa-eye w-5 ml-2 text-gray-400"></i> نظرة سريعة
                                                </button>
                                                <a href="asset_view.php?id=<?php echo $asset['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-blue-600">
                                                    <i class="fas fa-external-link-alt w-5 ml-2 text-gray-400"></i> التفاصيل
                                                </a>
                                                <button onclick="showEditModal(<?php echo $asset['id']; ?>); open = false;" class="w-full text-right block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-green-600">
                                                    <i class="fas fa-edit w-5 ml-2 text-gray-400"></i> تعديل
                                                </button>
                                                <?php if (isAdmin()): ?>
                                                    <div class="border-t border-gray-100 my-1"></div>
                                                    <button onclick="confirmDelete(<?php echo $asset['id']; ?>, '<?php echo htmlspecialchars($asset['brand']); ?>'); open = false;" class="w-full text-right block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                                        <i class="fas fa-trash w-5 ml-2 text-red-400"></i> حذف
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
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
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&client_id=<?php echo urlencode($clientId); ?>&type=<?php echo urlencode($type); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                           class="px-3 py-2 text-sm bg-white border rounded hover:bg-gray-100">السابق</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-2 text-sm bg-white border rounded hover:bg-gray-100">التالي</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="assetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-screen overflow-y-auto transform transition-all scale-100">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h2 id="modalTitle" class="text-xl font-bold text-gray-800">إضافة أصل جديد</h2>
            <button onclick="closeModal()" class="text-gray-400 hover:text-red-500 text-2xl">&times;</button>
        </div>
        
        <div class="p-6">
            <form id="assetForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="assetId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">العميل *</label>
                        <select name="client_id" id="assetClientId" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                            <option value="">اختر العميل</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?php echo $client['id']; ?>"><?php echo htmlspecialchars($client['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">النوع *</label>
                        <select name="type" id="assetType" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                            <option value="">اختر النوع</option>
                            <?php foreach ($assetTypes as $typeOption): ?>
                                <option value="<?php echo $typeOption; ?>"><?php echo htmlspecialchars(getAssetTypeName($typeOption)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">الماركة</label>
                        <input type="text" name="brand" id="assetBrand"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">الموديل</label>
                        <input type="text" name="model" id="assetModel"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">الرقم التسلسلي</label>
                        <input type="text" name="serial_number" id="assetSerialNumber"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">السعة</label>
                        <input type="text" name="capacity" id="assetCapacity"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">تاريخ التركيب</label>
                        <input type="date" name="installation_date" id="assetInstallationDate"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">نهاية الضمان</label>
                        <input type="date" name="warranty_end" id="assetWarrantyEnd"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">الكمية</label>
                        <input type="number" name="qty" id="assetQty" min="1" value="1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                        <select name="status" id="assetStatus"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                            <?php foreach ($assetStatuses as $statusOption): ?>
                                <option value="<?php echo $statusOption; ?>"><?php echo htmlspecialchars(getAssetStatusName($statusOption)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">ملاحظات</label>
                        <textarea name="notes" id="assetNotes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"></textarea>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-4 space-x-reverse mt-6 pt-6 border-t">
                    <button type="button" onclick="closeModal()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        إلغاء
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors flex items-center">
                        <i class="fas fa-save ml-2"></i> حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="viewAssetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full">
        <div class="p-5 border-b flex justify-between items-center bg-gray-50 rounded-t-xl">
            <h3 class="text-lg font-bold text-gray-800">بيانات الأصل</h3>
            <button onclick="document.getElementById('viewAssetModal').classList.add('hidden')" class="text-gray-400 hover:text-red-500 text-2xl">&times;</button>
        </div>
        <div class="p-6 space-y-4">
            <div class="flex justify-between border-b pb-2">
                <span class="text-gray-500">النوع:</span>
                <span id="q_asset_type" class="font-bold text-gray-800">-</span>
            </div>
            <div class="flex justify-between border-b pb-2">
                <span class="text-gray-500">الموديل:</span>
                <span id="q_asset_model" class="font-bold text-gray-800">-</span>
            </div>
            <div class="flex justify-between border-b pb-2">
                <span class="text-gray-500">الرقم التسلسلي:</span>
                <span id="q_asset_serial" class="font-mono text-blue-600">-</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">الحالة:</span>
                <span id="q_asset_status" class="px-2 py-1 rounded text-xs font-bold">-</span>
            </div>
        </div>
        <div class="p-4 border-t bg-gray-50 rounded-b-xl flex justify-end">
            <a id="q_asset_link" href="#" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">التفاصيل الكاملة</a>
        </div>
    </div>
</div>

<script>
// Modal functions
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة أصل جديد';
    document.getElementById('formAction').value = 'add';
    document.getElementById('assetForm').reset();
    document.getElementById('assetModal').classList.remove('hidden');
}

function showEditModal(id) {
    // Fetch asset data via AJAX
    fetch(`get_asset.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if(data.error) {
                alert(data.error);
                return;
            }
            document.getElementById('modalTitle').textContent = 'تعديل بيانات الأصل';
            document.getElementById('formAction').value = 'update';
            document.getElementById('assetId').value = id;
            document.getElementById('assetClientId').value = data.client_id;
            document.getElementById('assetType').value = data.type;
            document.getElementById('assetBrand').value = data.brand || '';
            document.getElementById('assetModel').value = data.model || '';
            document.getElementById('assetSerialNumber').value = data.serial_number || '';
            document.getElementById('assetCapacity').value = data.capacity || '';
            document.getElementById('assetInstallationDate').value = data.installation_date || '';
            document.getElementById('assetWarrantyEnd').value = data.warranty_end || '';
            document.getElementById('assetQty').value = data.qty;
            document.getElementById('assetStatus').value = data.status;
            document.getElementById('assetNotes').value = data.notes || '';
            document.getElementById('assetModal').classList.remove('hidden');
        })
        .catch(error => {
            alert('خطأ في تحميل بيانات الأصل');
            console.error(error);
        });
}

function showAssetView(id) {
    document.getElementById('viewAssetModal').classList.remove('hidden');
    
    // استخدام دالة مساعدة لتحويل الأكواد لأسماء (مؤقتة في JS للعرض السريع)
    const typeNames = {'battery':'بطارية', 'inverter':'عاكس', 'panel':'لوح شمسي', 'controller':'منظم', 'other':'أخرى'};
    const statusNames = {'active':'نشط', 'inactive':'غير نشط', 'maintenance':'صيانة'};

    fetch(`get_asset.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            document.getElementById('q_asset_type').innerText = typeNames[data.type] || data.type;
            document.getElementById('q_asset_model').innerText = (data.brand || '') + ' ' + (data.model || '');
            document.getElementById('q_asset_serial').innerText = data.serial_number || 'غير متوفر';
            
            const statusEl = document.getElementById('q_asset_status');
            statusEl.innerText = statusNames[data.status] || data.status;
            statusEl.className = 'px-2 py-1 rounded text-xs font-bold ' + 
                (data.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800');
                
            document.getElementById('q_asset_link').href = `asset_view.php?id=${id}`;
        });
}

function closeModal() {
    document.getElementById('assetModal').classList.add('hidden');
}

function confirmDelete(id, name) {
    if (confirm(`هل أنت متأكد من حذف الأصل "${name}"؟`)) {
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

// Close modals when clicking outside
document.querySelectorAll('.fixed.inset-0').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.add('hidden');
        }
    });
});

// Auto-hide success/error messages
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