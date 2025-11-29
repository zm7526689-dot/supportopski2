<?php
// client_view.php - عرض تفاصيل العميل (مصحح)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // <--- ضروري جداً للدوال (كان مفقوداً)

// التحقق من الصلاحيات (استبدال RBAC بـ requireRole المعتمدة)
// يسمح للمدير، الدعم، والمهندس الميداني بالوصول
requireRole(['admin', 'support', 'field']);

$pdo = getDatabaseConnection();
$clientId = intval($_GET['id'] ?? 0);

// التحقق من صحة المعرف
if ($clientId <= 0) {
    header('Location: manage_clients.php?error=invalid_client');
    exit;
}

// جلب تفاصيل العميل
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

if (!$client) {
    // توجيه في حال عدم وجود العميل
    header('Location: manage_clients.php?error=client_not_found');
    exit;
}

// جلب أصول العميل
$assetsStmt = $pdo->prepare("SELECT * FROM assets WHERE client_id = ? ORDER BY created_at DESC");
$assetsStmt->execute([$clientId]);
$assets = $assetsStmt->fetchAll();

// جلب تذاكر العميل (آخر 10)
$ticketsStmt = $pdo->prepare(
    "SELECT t.*, u.full_name AS engineer_name
     FROM tickets t
     LEFT JOIN users u ON t.assigned_to = u.id
     WHERE t.client_id = ?
     ORDER BY t.created_at DESC
     LIMIT 10"
);
$ticketsStmt->execute([$clientId]);
$tickets = $ticketsStmt->fetchAll();

$pageTitle = "تفاصيل العميل - " . htmlspecialchars($client['name']);
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <div class="flex flex-col md:flex-row items-center justify-between">
            <div class="flex items-center space-x-4 space-x-reverse mb-4 md:mb-0">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-user text-blue-600 text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($client['name']); ?></h1>
                    <p class="text-gray-600 dir-ltr text-right"><?php echo htmlspecialchars($client['phone']); ?></p>
                </div>
            </div>
            
            <div class="flex items-center space-x-2 space-x-reverse">
                <?php if (isAdmin() || isSupport()): ?>
                    <a href="manage_clients.php?action=edit&id=<?php echo $client['id']; ?>" onclick="alert('يرجى استخدام زر التعديل في صفحة إدارة العملاء حالياً'); return false;" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-edit ml-2"></i> تعديل
                    </a>
                    <?php if (isAdmin()): ?>
                    <form method="POST" action="manage_clients.php" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا العميل وكافة بياناته؟');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $client['id']; ?>">
                        <?php if (class_exists('Security')): ?>
                        <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                        <?php endif; ?>
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                            <i class="fas fa-trash ml-2"></i> حذف
                        </button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
                
                <a href="manage_clients.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                    <i class="fas fa-arrow-left ml-2"></i> عودة
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden" x-data="{ activeTab: 'info' }">
        <div class="border-b border-gray-200 bg-gray-50">
            <nav class="flex -mb-px px-6" aria-label="Tabs">
                <button @click="activeTab = 'info'" 
                        :class="activeTab === 'info' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                        class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-info-circle ml-2"></i> المعلومات
                </button>
                <button @click="activeTab = 'assets'" 
                        :class="activeTab === 'assets' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                        class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-solar-panel ml-2"></i> الأصول (<?php echo count($assets); ?>)
                </button>
                <button @click="activeTab = 'tickets'" 
                        :class="activeTab === 'tickets' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                        class="w-1/4 py-4 px-1 text-center border-b-2 font-medium text-sm transition-colors">
                    <i class="fas fa-ticket-alt ml-2"></i> التذاكر (<?php echo count($tickets); ?>)
                </button>
            </nav>
        </div>

        <div class="p-6">
            <div x-show="activeTab === 'info'" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-bold text-gray-800 mb-4 border-b pb-2"><i class="fas fa-id-card ml-2 text-blue-500"></i> البيانات الشخصية</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-500">الاسم الكامل:</span>
                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($client['name']); ?></span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-500">رقم الهاتف:</span>
                                <span class="font-medium text-gray-900" dir="ltr"><?php echo htmlspecialchars($client['phone']); ?></span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-500">البريد الإلكتروني:</span>
                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($client['email'] ?? '-'); ?></span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-500">المدينة:</span>
                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($client['city'] ?? '-'); ?></span>
                            </div>
                            <div class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-500">العنوان:</span>
                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($client['address'] ?? '-'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <h3 class="font-bold text-gray-800 mb-4 border-b pb-2"><i class="fas fa-chart-pie ml-2 text-green-500"></i> ملخص النشاط</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-blue-50 p-4 rounded-lg text-center">
                                <div class="text-sm text-blue-600 mb-1">إجمالي الأصول</div>
                                <div class="text-3xl font-bold text-blue-800"><?php echo number_format(count($assets)); ?></div>
                            </div>
                            <div class="bg-green-50 p-4 rounded-lg text-center">
                                <div class="text-sm text-green-600 mb-1">التذاكر المسجلة</div>
                                <div class="text-3xl font-bold text-green-800"><?php echo number_format(count($tickets)); ?></div>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-lg text-center col-span-2">
                                <div class="text-sm text-gray-600 mb-1">تاريخ التسجيل</div>
                                <div class="font-bold text-gray-800"><?php echo date('Y/m/d', strtotime($client['created_at'])); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($client['notes'])): ?>
                    <div class="bg-yellow-50 border-r-4 border-yellow-400 p-4 rounded">
                        <h4 class="font-bold text-yellow-800 mb-2">ملاحظات</h4>
                        <p class="text-yellow-700 whitespace-pre-line"><?php echo htmlspecialchars($client['notes']); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div x-show="activeTab === 'assets'" style="display: none;">
                <?php if (empty($assets)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-box-open text-4xl mb-3"></i>
                        <p>لا توجد أصول مسجلة لهذا العميل.</p>
                        <?php if (isAdmin() || isSupport()): ?>
                        <a href="manage_assets.php?action=add&client_id=<?php echo $client['id']; ?>" class="inline-block mt-4 text-blue-600 hover:underline">إضافة أصل جديد</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($assets as $asset): ?>
                            <div class="border rounded-lg p-4 hover:shadow-md transition bg-white">
                                <div class="flex justify-between items-start">
                                    <div class="flex items-center space-x-3 space-x-reverse">
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center <?php echo getAssetTypeColor($asset['type']); ?>">
                                            <i class="<?php echo getAssetTypeIcon($asset['type']); ?>"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($asset['brand'] . ' ' . $asset['model']); ?></h4>
                                            <p class="text-sm text-gray-500">S/N: <?php echo htmlspecialchars($asset['serial_number'] ?? 'N/A'); ?></p>
                                        </div>
                                    </div>
                                    <span class="px-2 py-1 text-xs rounded-full <?php echo getAssetStatusColor($asset['status']); ?>">
                                        <?php echo getAssetStatusName($asset['status']); ?>
                                    </span>
                                </div>
                                <div class="mt-3 flex justify-between items-center text-sm">
                                    <span class="text-gray-600">الضمان: <?php echo htmlspecialchars($asset['warranty_end'] ?? '-'); ?></span>
                                    <a href="asset_view.php?id=<?php echo $asset['id']; ?>" class="text-blue-600 hover:text-blue-800"><i class="fas fa-eye"></i> التفاصيل</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div x-show="activeTab === 'tickets'" style="display: none;">
                <?php if (empty($tickets)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-clipboard-check text-4xl mb-3"></i>
                        <p>لا توجد تذاكر مسجلة.</p>
                        <?php if (isAdmin() || isSupport()): ?>
                        <a href="ticket_create.php?client_id=<?php echo $client['id']; ?>" class="inline-block mt-4 text-blue-600 hover:underline">إنشاء تذكرة جديدة</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-right">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="p-3">رقم التذكرة</th>
                                    <th class="p-3">الموضوع</th>
                                    <th class="p-3">الحالة</th>
                                    <th class="p-3">المهندس</th>
                                    <th class="p-3">التاريخ</th>
                                    <th class="p-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($tickets as $ticket): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="p-3 font-mono text-blue-600 font-bold">#<?php echo htmlspecialchars($ticket['ticket_number']); ?></td>
                                        <td class="p-3 font-medium"><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 text-xs rounded-full <?php echo getTicketStatusColor($ticket['status']); ?>">
                                                <?php echo getTicketStatusName($ticket['status']); ?>
                                            </span>
                                        </td>
                                        <td class="p-3 text-gray-600"><?php echo htmlspecialchars($ticket['engineer_name'] ?? 'غير معين'); ?></td>
                                        <td class="p-3 text-gray-500"><?php echo date('Y/m/d', strtotime($ticket['created_at'])); ?></td>
                                        <td class="p-3">
                                            <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>