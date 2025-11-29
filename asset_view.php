<?php
// asset_view.php – صفحة عرض تفاصيل الأصل
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// يسمح للمستخدمين ذوي الأدوار (المدير، الدعم، المهندس الميداني) بالوصول لهذه الصفحة
requireRole(['admin', 'support', 'field']);

$pdo = getDatabaseConnection();
$assetId = intval($_GET['id'] ?? 0);

if ($assetId <= 0) {
    header('Location: manage_assets.php');
    exit;
}

// جلب تفاصيل الأصل مع اسم العميل
$stmt = $pdo->prepare(
    "SELECT a.*, c.name AS client_name, c.phone AS client_phone
     FROM assets a
     LEFT JOIN clients c ON a.client_id = c.id
     WHERE a.id = ?"
);
$stmt->execute([$assetId]);
$asset = $stmt->fetch();

if (!$asset) {
    header('Location: manage_assets.php?error=asset_not_found');
    exit;
}

$pageTitle = 'تفاصيل الأصل - ' . htmlspecialchars($asset['brand'] . ' ' . $asset['model']);
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div class="flex items-center space-x-4 space-x-reverse mb-4 md:mb-0">
                <div class="w-16 h-16 rounded-full flex items-center justify-center <?php echo getAssetTypeColor($asset['type']); ?>">
                    <i class="<?php echo getAssetTypeIcon($asset['type']); ?> text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        <?php echo htmlspecialchars(getAssetTypeName($asset['type'])); ?>
                    </h1>
                    <p class="text-gray-600">
                        <?php echo htmlspecialchars($asset['brand'] . ' ' . $asset['model']); ?>
                    </p>
                </div>
            </div>
            
            <div class="flex items-center space-x-2 space-x-reverse">
                <?php if (isAdmin() || isSupport()): ?>
                    <a href="manage_assets.php?action=edit&id=<?php echo $asset['id']; ?>" onclick="alert('للتحرير، يرجى استخدام زر التعديل في القائمة الرئيسية'); return false;" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-edit ml-1"></i> تعديل
                    </a>
                    
                    <?php if (isAdmin()): ?>
                    <form method="post" action="manage_assets.php" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا الأصل؟');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $asset['id']; ?>">
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                            <i class="fas fa-trash ml-1"></i> حذف
                        </button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
                
                <a href="manage_assets.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition flex items-center">
                    <i class="fas fa-arrow-left ml-2"></i> عودة
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h3 class="font-bold text-gray-800 text-lg">
                <i class="fas fa-info-circle text-blue-500 ml-2"></i> المعلومات الفنية
            </h3>
        </div>
        
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <h4 class="text-sm font-bold text-gray-500 uppercase mb-4 border-b pb-2">بيانات العميل</h4>
                <ul class="space-y-3">
                    <li class="flex justify-between">
                        <span class="text-gray-600">المالك:</span>
                        <span class="font-medium">
                            <a href="client_view.php?id=<?php echo $asset['client_id']; ?>" class="text-blue-600 hover:underline">
                                <?php echo htmlspecialchars($asset['client_name']); ?>
                            </a>
                        </span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">هاتف العميل:</span>
                        <span class="font-medium dir-ltr"><?php echo htmlspecialchars($asset['client_phone'] ?? '-'); ?></span>
                    </li>
                </ul>

                <h4 class="text-sm font-bold text-gray-500 uppercase mt-6 mb-4 border-b pb-2">بيانات الجهاز</h4>
                <ul class="space-y-3">
                    <li class="flex justify-between">
                        <span class="text-gray-600">الماركة:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($asset['brand']); ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">الموديل:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($asset['model']); ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">الرقم التسلسلي:</span>
                        <span class="font-mono bg-gray-100 px-2 rounded"><?php echo htmlspecialchars($asset['serial_number'] ?: 'غير متوفر'); ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">الكمية:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($asset['qty']); ?></span>
                    </li>
                </ul>
            </div>

            <div>
                <h4 class="text-sm font-bold text-gray-500 uppercase mb-4 border-b pb-2">الحالة والضمان</h4>
                <ul class="space-y-3">
                    <li class="flex justify-between items-center">
                        <span class="text-gray-600">الحالة الحالية:</span>
                        <span class="inline-block px-3 py-1 text-sm font-semibold rounded-full <?php echo getAssetStatusColor($asset['status']); ?>">
                            <?php echo htmlspecialchars(getAssetStatusName($asset['status'])); ?>
                        </span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">السعة / القدرة:</span>
                        <span class="font-medium"><?php echo htmlspecialchars($asset['capacity'] ?: '-'); ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">تاريخ التركيب:</span>
                        <span class="font-medium"><?php echo $asset['installation_date'] ? date('Y/m/d', strtotime($asset['installation_date'])) : '-'; ?></span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">انتهاء الضمان:</span>
                        <span class="font-medium <?php echo (strtotime($asset['warranty_end']) < time()) ? 'text-red-600 font-bold' : 'text-green-600'; ?>">
                            <?php echo $asset['warranty_end'] ? date('Y/m/d', strtotime($asset['warranty_end'])) : '-'; ?>
                            <?php if(strtotime($asset['warranty_end']) < time()) echo " (منتهي)"; ?>
                        </span>
                    </li>
                    <li class="flex justify-between">
                        <span class="text-gray-600">تاريخ الإضافة:</span>
                        <span class="font-medium text-gray-500 text-sm"><?php echo date('Y/m/d H:i', strtotime($asset['created_at'])); ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <?php if (!empty($asset['notes'])): ?>
            <div class="bg-yellow-50 p-6 border-t border-yellow-100">
                <h4 class="font-bold text-yellow-800 mb-2">
                    <i class="fas fa-sticky-note ml-1"></i> ملاحظات إضافية
                </h4>
                <p class="text-yellow-900 whitespace-pre-line leading-relaxed">
                    <?php echo htmlspecialchars($asset['notes']); ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>