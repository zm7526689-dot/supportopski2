<?php
// dashboard_engineer.php - Complete engineer dashboard for field operations
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Check field engineer permissions
requireRole(['field', 'admin']);

$pdo = getDatabaseConnection();
$userId = getCurrentUserId();

// Get engineer-specific statistics
$stats = [];

// My assigned tickets
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('open', 'in_progress')");
$stmt->execute([$userId]);
$stats['my_tasks'] = $stmt->fetchColumn();

// Completed tasks this month
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'resolved' AND strftime('%Y-%m', updated_at) = strftime('%Y-%m', 'now')");
$stmt->execute([$userId]);
$stats['completed_this_month'] = $stmt->fetchColumn();

// Total visits this month
$stmt = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE engineer_id = ? AND strftime('%Y-%m', visit_date) = strftime('%Y-%m', 'now')");
$stmt->execute([$userId]);
$stats['visits_this_month'] = $stmt->fetchColumn();

// Average resolution time (hours)
$stmt = $pdo->prepare("SELECT AVG((julianday(resolved_at) - julianday(created_at)) * 24) as avg_hours 
                      FROM tickets 
                      WHERE assigned_to = ? AND status = 'resolved' AND resolved_at IS NOT NULL");
$stmt->execute([$userId]);
$stats['avg_resolution_hours'] = round($stmt->fetchColumn() ?? 0, 1);

// My upcoming visits
$stmt = $pdo->prepare("SELECT v.*, t.ticket_number, t.subject, c.name as client_name, c.address, c.phone
                      FROM visits v 
                      JOIN tickets t ON v.ticket_id = t.id 
                      JOIN clients c ON t.client_id = c.id 
                      WHERE v.engineer_id = ? AND v.visit_date >= date('now') 
                      ORDER BY v.visit_date ASC, v.visit_time ASC LIMIT 5");
$stmt->execute([$userId]);
$upcomingVisits = $stmt->fetchAll();

// My recent tasks
$stmt = $pdo->prepare("SELECT t.*, c.name as client_name 
                      FROM tickets t 
                      LEFT JOIN clients c ON t.client_id = c.id 
                      WHERE t.assigned_to = ? 
                      ORDER BY t.created_at DESC LIMIT 10");
$stmt->execute([$userId]);
$recentTasks = $stmt->fetchAll();

// Available tools and resources
$tools = [
    ['engineer_report_submit.php', 'fas fa-file-alt', 'تقارير المهام', 'إرسال تقارير الزيارات الميدانية'],
    ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول', 'الاطلاع على أجهزة العملاء'],
    ['knowledge.php', 'fas fa-book', 'قاعدة المعرفة', 'الدليل الفني والإرشادات'],
    ['dashboard_support.php', 'fas fa-headset', 'الدعم الفني', 'للتواصل مع فريق الدعم']
];

$pageTitle = "لوحة المهندس الميداني - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<!-- Dashboard Content -->
<div class="max-w-7xl mx-auto">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-orange-600 to-red-600 rounded-2xl shadow-lg p-6 mb-8 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold mb-2">
                    مرحباً، <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>
                </h1>
                <p class="text-orange-100">
                    <i class="fas fa-hard-hat ml-2"></i>
                    مهندس ميداني - جاهز للمهام
                </p>
            </div>
            <div class="hidden md:block">
                <div class="text-right">
                    <p class="text-sm text-orange-100">التاريخ</p>
                    <p class="text-lg font-bold"><?php echo date('Y/m/d'); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- My Tasks -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">مهامي</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['my_tasks']); ?></p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-tasks text-red-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <a href="#my-tasks" class="text-xs text-red-600 hover:text-red-800">
                    <i class="fas fa-eye ml-1"></i>
                    عرض المهام
                </a>
            </div>
        </div>
        
        <!-- Completed This Month -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">أنجزتها</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['completed_this_month']); ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-xs text-green-600">
                    <i class="fas fa-arrow-up ml-1"></i>
                    هذا الشهر
                </span>
            </div>
        </div>
        
        <!-- Visits This Month -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">زياراتي</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['visits_this_month']); ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-map-marker-alt text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-xs text-blue-600">
                    <i class="fas fa-calendar ml-1"></i>
                    هذا الشهر
                </span>
            </div>
        </div>
        
        <!-- Average Resolution Time -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">متوسط الحل</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo $stats['avg_resolution_hours']; ?> س</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-purple-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <span class="text-xs text-purple-600">
                    <i class="fas fa-hourglass ml-1"></i>
                    ساعة
                </span>
            </div>
        </div>
    </div>
    
    <!-- Main Dashboard Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- My Tasks -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-tasks text-red-600 ml-2"></i>
                            مهامي الحالية
                        </h2>
                        <a href="engineer_report_submit.php" class="bg-orange-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-orange-700 transition-colors">
                            <i class="fas fa-plus ml-1"></i>
                            تقرير جديد
                        </a>
                    </div>
                </div>
                
                <div class="p-6">
                    <?php if (empty($recentTasks)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-clipboard-check text-4xl mb-4"></i>
                            <p>لا توجد مهام حالية</p>
                            <p class="text-sm mt-2">تواصل مع مديرك للحصول على مهام جديدة</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recentTasks as $task): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center space-x-3 space-x-reverse">
                                            <span class="bg-red-100 text-red-800 text-xs px-2 py-1 rounded">
                                                <?php echo htmlspecialchars($task['ticket_number']); ?>
                                            </span>
                                            <span class="text-sm text-gray-600">
                                                <?php echo htmlspecialchars($task['client_name'] ?? 'عميل غير محدد'); ?>
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-2 space-x-reverse">
                                            <?php
                                            $priorityColors = [
                                                'low' => 'bg-green-100 text-green-800',
                                                'medium' => 'bg-yellow-100 text-yellow-800',
                                                'high' => 'bg-orange-100 text-orange-800',
                                                'urgent' => 'bg-red-100 text-red-800'
                                            ];
                                            $priorityColor = $priorityColors[$task['priority']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="text-xs px-2 py-1 rounded <?php echo $priorityColor; ?>">
                                                <?php echo htmlspecialchars($task['priority'] ?? 'medium'); ?>
                                            </span>
                                            <?php
                                            $statusColors = [
                                                'open' => 'bg-blue-100 text-blue-800',
                                                'in_progress' => 'bg-orange-100 text-orange-800',
                                                'pending' => 'bg-yellow-100 text-yellow-800',
                                                'resolved' => 'bg-green-100 text-green-800',
                                                'closed' => 'bg-gray-100 text-gray-800'
                                            ];
                                            $statusColor = $statusColors[$task['status']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="text-xs px-2 py-1 rounded <?php echo $statusColor; ?>">
                                                <?php echo htmlspecialchars($task['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <h3 class="font-medium text-gray-800 mb-2"><?php echo htmlspecialchars($task['subject']); ?></h3>
                                    <p class="text-sm text-gray-600 mb-3 line-clamp-2"><?php echo htmlspecialchars($task['description']); ?></p>
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span>
                                            <i class="fas fa-calendar ml-1"></i>
                                            <?php echo date('Y/m/d H:i', strtotime($task['created_at'])); ?>
                                        </span>
                                        <div class="flex space-x-2 space-x-reverse">
                                            <a href="engineer_report_submit.php?ticket_id=<?php echo $task['id']; ?>" class="text-orange-600 hover:text-orange-800">
                                                <i class="fas fa-file-alt"></i>
                                                تقرير
                                            </a>
                                            <a href="ticket_view.php?id=<?php echo $task['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-eye"></i>
                                                عرض
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Upcoming Visits -->
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-calendar-alt text-blue-600 ml-2"></i>
                        زياراتي القادمة
                    </h2>
                </div>
                <div class="p-6">
                    <?php if (empty($upcomingVisits)): ?>
                        <div class="text-center py-4 text-gray-500">
                            <i class="fas fa-calendar text-2xl mb-2"></i>
                            <p class="text-sm">لا توجد زيارات مجدولة</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($upcomingVisits as $visit): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($visit['ticket_number']); ?></span>
                                        <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">
                                            <?php echo date('Y/m/d', strtotime($visit['visit_date'])); ?>
                                        </span>
                                    </div>
                                    <h4 class="font-medium text-gray-800 mb-1"><?php echo htmlspecialchars($visit['subject']); ?></h4>
                                    <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($visit['client_name']); ?></p>
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span>
                                            <i class="fas fa-clock ml-1"></i>
                                            <?php echo htmlspecialchars($visit['visit_time'] ?? 'غير محدد'); ?>
                                        </span>
                                        <a href="ticket_view.php?id=<?php echo $visit['ticket_id']; ?>" class="text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-eye ml-1"></i>
                                            التفاصيل
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Tools and Resources -->
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-toolbox text-green-600 ml-2"></i>
                        الأدوات والموارد
                    </h2>
                </div>
                <div class="p-6 space-y-3">
                    <?php foreach ($tools as $tool): ?>
                        <a href="<?php echo $tool[0]; ?>" 
                           class="flex items-center space-x-3 space-x-reverse p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                            <i class="<?php echo $tool[1]; ?> text-blue-600 w-5"></i>
                            <div class="flex-1">
                                <span class="text-sm font-medium text-gray-800"><?php echo $tool[2]; ?></span>
                                <p class="text-xs text-gray-600"><?php echo $tool[3]; ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Performance Summary -->
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-chart-line text-purple-600 ml-2"></i>
                        أدائي هذا الشهر
                    </h2>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">المهام المكتملة</span>
                        <span class="font-bold text-green-600"><?php echo number_format($stats['completed_this_month']); ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">الزيارات الميدانية</span>
                        <span class="font-bold text-blue-600"><?php echo number_format($stats['visits_this_month']); ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">متوسط وقت الحل</span>
                        <span class="font-bold text-purple-600"><?php echo $stats['avg_resolution_hours']; ?> ساعة</span>
                    </div>
                    <div class="pt-4 border-t">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600">
                                <?php echo $stats['avg_resolution_hours'] <= 24 ? 'ممتاز' : ($stats['avg_resolution_hours'] <= 48 ? 'جيد' : 'يحتاج تحسين'); ?>
                            </div>
                            <div class="text-xs text-gray-500">تقييم الأداء</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>