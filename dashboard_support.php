<?php
// dashboard_support.php - Complete support dashboard
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Check support permissions
requireRole(['support', 'admin']);

$pdo = getDatabaseConnection();
$userId = getCurrentUserId();

// Get support-specific statistics
$stats = [];

// My assigned tickets
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('open', 'in_progress')");
$stmt->execute([$userId]);
$stats['my_tickets'] = $stmt->fetchColumn();

// Open tickets (all)
$stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'in_progress')");
$stats['open_tickets'] = $stmt->fetchColumn();

// Pending tickets
$stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'pending'");
$stats['pending_tickets'] = $stmt->fetchColumn();

// Resolved by me this month
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'resolved' AND strftime('%Y-%m', updated_at) = strftime('%Y-%m', 'now')");
$stmt->execute([$userId]);
$stats['resolved_by_me'] = $stmt->fetchColumn();

// Total clients
$stmt = $pdo->query("SELECT COUNT(*) FROM clients");
$stats['total_clients'] = $stmt->fetchColumn();

// My recent tickets
$stmt = $pdo->prepare("SELECT t.*, c.name as client_name 
                      FROM tickets t 
                      LEFT JOIN clients c ON t.client_id = c.id 
                      WHERE t.assigned_to = ? OR t.created_by = ?
                      ORDER BY t.created_at DESC LIMIT 10");
$stmt->execute([$userId, $userId]);
$myTickets = $stmt->fetchAll();

// Recent clients
$stmt = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT 5");
$recentClients = $stmt->fetchAll();

// Quick actions available
$quickActions = [
    ['ticket_create.php', 'fas fa-plus-circle', 'تذكرة جديدة', 'blue'],
    ['manage_clients.php', 'fas fa-users', 'العملاء', 'green'],
    ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول', 'red'],
    ['knowledge.php', 'fas fa-book', 'قاعدة المعرفة', 'purple']
];

$pageTitle = "لوحة الدعم الفني - SupportOps";
include __DIR__ . '/includes/header.php';
?>

<!-- Dashboard Content -->
<div class="max-w-7xl mx-auto">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-green-600 to-blue-600 rounded-2xl shadow-lg p-6 mb-8 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold mb-2">
                    مرحباً، <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>
                </h1>
                <p class="text-green-100">
                    <i class="fas fa-headset ml-2"></i>
                    فريق الدعم الفني - جاهز للمساعدة
                </p>
            </div>
            <div class="hidden md:block">
                <div class="text-right">
                    <p class="text-sm text-green-100">التاريخ</p>
                    <p class="text-lg font-bold"><?php echo date('Y/m/d'); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
        <!-- My Tickets -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">تذاكري</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['my_tickets']); ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-tasks text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Open Tickets -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">مفتوحة</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['open_tickets']); ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-orange-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Pending Tickets -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">معلقة</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['pending_tickets']); ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-pause text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Resolved by Me -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">أنجزتها</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['resolved_by_me']); ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-check text-green-600 text-xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Total Clients -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">العملاء</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['total_clients']); ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-users text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Dashboard Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- My Tickets -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-ticket-alt text-blue-600 ml-2"></i>
                            تذاكري الحالية
                        </h2>
                        <a href="ticket_create.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition-colors">
                            <i class="fas fa-plus ml-1"></i>
                            تذكرة جديدة
                        </a>
                    </div>
                </div>
                
                <div class="p-6">
                    <?php if (empty($myTickets)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-4"></i>
                            <p>لا توجد تذاكر م assigned لك حالياً</p>
                            <a href="ticket_create.php" class="mt-4 inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-plus ml-1"></i>
                                إنشاء تذكرة جديدة
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($myTickets as $ticket): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center space-x-3 space-x-reverse">
                                            <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded">
                                                <?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                            </span>
                                            <span class="text-sm text-gray-600">
                                                <?php echo htmlspecialchars($ticket['client_name'] ?? 'عميل غير محدد'); ?>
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
                                            $priorityColor = $priorityColors[$ticket['priority']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="text-xs px-2 py-1 rounded <?php echo $priorityColor; ?>">
                                                <?php echo htmlspecialchars($ticket['priority'] ?? 'medium'); ?>
                                            </span>
                                            <?php
                                            $statusColors = [
                                                'open' => 'bg-blue-100 text-blue-800',
                                                'in_progress' => 'bg-orange-100 text-orange-800',
                                                'pending' => 'bg-yellow-100 text-yellow-800',
                                                'resolved' => 'bg-green-100 text-green-800',
                                                'closed' => 'bg-gray-100 text-gray-800'
                                            ];
                                            $statusColor = $statusColors[$ticket['status']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="text-xs px-2 py-1 rounded <?php echo $statusColor; ?>">
                                                <?php echo htmlspecialchars($ticket['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <h3 class="font-medium text-gray-800 mb-2"><?php echo htmlspecialchars($ticket['subject']); ?></h3>
                                    <p class="text-sm text-gray-600 mb-3 line-clamp-2"><?php echo htmlspecialchars($ticket['description']); ?></p>
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span>
                                            <i class="fas fa-calendar ml-1"></i>
                                            <?php echo date('Y/m/d H:i', strtotime($ticket['created_at'])); ?>
                                        </span>
                                        <div class="flex space-x-2 space-x-reverse">
                                            <a href="ticket_edit.php?id=<?php echo $ticket['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-edit"></i>
                                                تعديل
                                            </a>
                                            <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="text-green-600 hover:text-green-800">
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
            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-bolt text-yellow-600 ml-2"></i>
                        إجراءات سريعة
                    </h2>
                </div>
                <div class="p-6 space-y-3">
                    <?php foreach ($quickActions as $action): ?>
                        <a href="<?php echo $action[0]; ?>" 
                           class="flex items-center space-x-3 space-x-reverse p-3 bg-<?php echo $action[3]; ?>-50 rounded-lg hover:bg-<?php echo $action[3]; ?>-100 transition-colors">
                            <i class="<?php echo $action[1]; ?> text-<?php echo $action[3]; ?>-600"></i>
                            <span class="text-sm font-medium text-<?php echo $action[3]; ?>-800"><?php echo $action[2]; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Recent Clients -->
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-gray-800">
                            <i class="fas fa-users text-purple-600 ml-2"></i>
                            عملاء جدد
                        </h2>
                        <a href="add_client.php" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fas fa-plus"></i>
                        </a>
                    </div>
                </div>
                <div class="p-6">
                    <?php if (empty($recentClients)): ?>
                        <div class="text-center py-4 text-gray-500">
                            <i class="fas fa-users text-2xl mb-2"></i>
                            <p class="text-sm">لا يوجد عملاء جدد</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recentClients as $client): ?>
                                <div class="flex items-center space-x-3 space-x-reverse">
                                    <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-purple-600 text-sm"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800 text-sm"><?php echo htmlspecialchars($client['name']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($client['phone']); ?></p>
                                    </div>
                                    <a href="client_view.php?id=<?php echo $client['id']; ?>" class="text-blue-600 hover:text-blue-800 text-xs">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Knowledge Base Quick Access -->
            <div class="bg-white rounded-xl shadow-lg">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-lightbulb text-yellow-600 ml-2"></i>
                        دليل سريع
                    </h2>
                </div>
                <div class="p-6 space-y-3">
                    <a href="knowledge.php?category=battery_troubleshooting" class="block text-sm text-gray-700 hover:text-blue-600">
                        <i class="fas fa-battery-half text-red-500 ml-2"></i>
                        حل مشكلات البطاريات
                    </a>
                    <a href="knowledge.php?category=inverter_errors" class="block text-sm text-gray-700 hover:text-blue-600">
                        <i class="fas fa-exclamation-triangle text-orange-500 ml-2"></i>
                        أكواد خطأ العاكس
                    </a>
                    <a href="knowledge.php?category=maintenance" class="block text-sm text-gray-700 hover:text-blue-600">
                        <i class="fas fa-tools text-blue-500 ml-2"></i>
                        إرشادات الصيانة
                    </a>
                    <a href="knowledge.php?category=battery_selection" class="block text-sm text-gray-700 hover:text-blue-600">
                        <i class="fas fa-shopping-cart text-green-500 ml-2"></i>
                        اختيار البطارية
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>