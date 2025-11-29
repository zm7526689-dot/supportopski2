<?php
// visit/view.php - عرض تفاصيل الزيارة
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();

$visitId = intval($_GET['id'] ?? 0);
if ($visitId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$pdo = getDatabaseConnection();

// جلب تفاصيل الزيارة مع البيانات المرتبطة
$stmt = $pdo->prepare("
    SELECT v.*, 
           t.ticket_number, t.subject, 
           c.name as client_name, c.phone as client_phone, c.address as client_address,
           u.full_name as engineer_name
    FROM visits v
    JOIN tickets t ON v.ticket_id = t.id
    JOIN clients c ON t.client_id = c.id
    JOIN users u ON v.engineer_id = u.id
    WHERE v.id = ?
");
$stmt->execute([$visitId]);
$visit = $stmt->fetch();

if (!$visit) die('الزيارة غير موجودة.');

// التحقق من الصلاحيات (المدير، الدعم، أو المهندس المعين)
if (!isAdmin() && !isSupport() && getCurrentUserId() != $visit['engineer_id']) {
    die('ليس لديك صلاحية لعرض هذه الزيارة.');
}

$photos = json_decode($visit['photos'] ?? '[]', true);

$pageTitle = "تفاصيل الزيارة - " . $visit['ticket_number'];
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 flex flex-col md:flex-row justify-between items-start md:items-center">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800">زيارة ميدانية</h1>
                <span class="px-3 py-1 rounded-full text-xs font-bold 
                    <?php echo $visit['status'] == 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                    <?php echo $visit['status'] == 'completed' ? 'مكتملة' : 'مجدولة'; ?>
                </span>
            </div>
            <p class="text-gray-600">رقم التذكرة: <a href="../ticket_view.php?id=<?php echo $visit['ticket_id']; ?>" class="text-blue-600 hover:underline font-bold">#<?php echo htmlspecialchars($visit['ticket_number']); ?></a></p>
        </div>
        
        <div class="mt-4 md:mt-0 text-left">
            <p class="text-sm text-gray-500">تاريخ الزيارة</p>
            <p class="font-bold text-lg dir-ltr"><?php echo date('Y/m/d', strtotime($visit['visit_date'])); ?> <span class="text-sm font-normal text-gray-600"><?php echo $visit['visit_time']; ?></span></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">
                    <i class="fas fa-clipboard-list text-purple-600 ml-2"></i> تقرير المهندس
                </h3>
                <?php if (!empty($visit['report'])): ?>
                    <div class="prose max-w-none text-gray-700 bg-gray-50 p-4 rounded-lg">
                        <?php echo nl2br(htmlspecialchars($visit['report'])); ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 italic">لم يتم تقديم التقرير بعد.</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($photos)): ?>
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">
                    <i class="fas fa-images text-blue-600 ml-2"></i> الصور المرفقة
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <?php foreach ($photos as $photo): ?>
                        <a href="../uploads/<?php echo htmlspecialchars($photo); ?>" target="_blank" class="block group relative overflow-hidden rounded-lg border shadow-sm">
                            <img src="../uploads/<?php echo htmlspecialchars($photo); ?>" alt="Visit Photo" class="w-full h-40 object-cover transform group-hover:scale-110 transition duration-300">
                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition flex items-center justify-center">
                                <i class="fas fa-search-plus text-white opacity-0 group-hover:opacity-100 text-2xl"></i>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">معلومات الأطراف</h3>
                
                <div class="mb-4">
                    <p class="text-xs text-gray-500 mb-1">المهندس المنفذ</p>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center text-purple-600">
                            <i class="fas fa-user-hard-hat"></i>
                        </div>
                        <span class="font-medium"><?php echo htmlspecialchars($visit['engineer_name']); ?></span>
                    </div>
                </div>

                <div class="mb-4">
                    <p class="text-xs text-gray-500 mb-1">العميل</p>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="font-medium"><?php echo htmlspecialchars($visit['client_name']); ?></span>
                    </div>
                </div>

                <div>
                    <p class="text-xs text-gray-500 mb-1">العنوان</p>
                    <p class="text-sm text-gray-700 bg-gray-50 p-2 rounded border">
                        <i class="fas fa-map-marker-alt text-red-500 ml-1"></i>
                        <?php echo htmlspecialchars($visit['client_address'] ?? 'غير محدد'); ?>
                    </p>
                </div>
            </div>

            <?php if (!empty($visit['notes'])): ?>
            <div class="bg-white rounded-xl shadow p-6 border-t-4 border-yellow-400">
                <h3 class="font-bold text-gray-800 mb-2 text-sm">تعليمات الزيارة</h3>
                <p class="text-sm text-gray-600 italic">
                    "<?php echo htmlspecialchars($visit['notes']); ?>"
                </p>
            </div>
            <?php endif; ?>
            
            <div class="text-center">
                <button onclick="window.print()" class="w-full bg-gray-800 text-white py-2 rounded-lg hover:bg-gray-700 transition">
                    <i class="fas fa-print ml-2"></i> طباعة التقرير
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>