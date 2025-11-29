<?php
// ticket_view.php - عرض وإدارة تفاصيل التذكرة
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';

requireLogin();

$ticketId = intval($_GET['id'] ?? 0);
if ($ticketId <= 0) {
    header('Location: manage_tickets.php');
    exit;
}

$pdo = getDatabaseConnection();
$userId = getCurrentUserId();

// جلب تفاصيل التذكرة
$stmt = $pdo->prepare("
    SELECT t.*, 
           c.name as client_name, c.phone as client_phone, c.email as client_email,
           u.full_name as engineer_name,
           creator.full_name as creator_name
    FROM tickets t
    LEFT JOIN clients c ON t.client_id = c.id
    LEFT JOIN users u ON t.assigned_to = u.id
    LEFT JOIN users creator ON t.created_by = creator.id
    WHERE t.id = ?
");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) die('التذكرة غير موجودة.');

// معالجة تحديث الحالة (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (Security::verifyCSRFToken($csrfToken)) {
        
        if ($_POST['action'] === 'update_status') {
            $newStatus = sanitizeInput($_POST['status']);
            $stmt = $pdo->prepare("UPDATE tickets SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$newStatus, $ticketId]);
            
            // إضافة ملاحظة تلقائية
            $note = "تم تغيير حالة التذكرة إلى: " . getTicketStatusName($newStatus);
            $pdo->prepare("INSERT INTO ticket_notes (ticket_id, user_id, note) VALUES (?, ?, ?)")->execute([$ticketId, $userId, $note]);
            
            createNotification($ticket['created_by'], 'ticket_updated', 'تحديث التذكرة', "تذكرة #{$ticket['ticket_number']} تم تحديث حالتها.", $ticketId, 'ticket');
        }
        
        if ($_POST['action'] === 'add_note') {
            $noteContent = sanitizeInput($_POST['note']);
            if (!empty($noteContent)) {
                $stmt = $pdo->prepare("INSERT INTO ticket_notes (ticket_id, user_id, note) VALUES (?, ?, ?)");
                $stmt->execute([$ticketId, $userId, $noteContent]);
            }
        }
        
        // إعادة التوجيه لتجنب إعادة الإرسال
        header("Location: ticket_view.php?id=$ticketId");
        exit;
    }
}

// جلب الملاحظات
$notes = $pdo->prepare("SELECT n.*, u.full_name FROM ticket_notes n LEFT JOIN users u ON n.user_id = u.id WHERE ticket_id = ? ORDER BY created_at DESC");
$notes->execute([$ticketId]);
$ticketNotes = $notes->fetchAll();

// جلب المرفقات (إذا كانت مخزنة كـ JSON)
$attachments = json_decode($ticket['file_urls'] ?? '[]', true);

$pageTitle = "تذكرة #" . $ticket['ticket_number'];
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6 border-t-4 border-blue-600">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold text-gray-800">#<?php echo htmlspecialchars($ticket['ticket_number']); ?></h1>
                    <span class="px-3 py-1 rounded-full text-sm font-bold <?php echo getTicketStatusColor($ticket['status']); ?>">
                        <?php echo getTicketStatusName($ticket['status']); ?>
                    </span>
                </div>
                <h2 class="text-xl text-gray-700 mt-2 font-semibold"><?php echo htmlspecialchars($ticket['subject']); ?></h2>
            </div>
            
            <div class="mt-4 md:mt-0 flex gap-2">
                <a href="manage_tickets.php" class="bg-gray-100 text-gray-600 px-4 py-2 rounded hover:bg-gray-200">عودة</a>
                <?php if (isAdmin() || isSupport()): ?>
                    <a href="ticket_create.php?edit=<?php echo $ticket['id']; ?>" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">تعديل</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">تفاصيل المشكلة</h3>
                <p class="text-gray-700 whitespace-pre-line leading-relaxed">
                    <?php echo htmlspecialchars($ticket['description']); ?>
                </p>
                
                <?php if (!empty($attachments)): ?>
                    <div class="mt-6 pt-4 border-t">
                        <h4 class="font-bold text-sm text-gray-600 mb-2">المرفقات:</h4>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($attachments as $file): ?>
                                <a href="<?php echo htmlspecialchars($file); ?>" target="_blank" class="flex items-center gap-2 bg-gray-50 border px-3 py-2 rounded text-blue-600 hover:bg-blue-50">
                                    <i class="fas fa-paperclip"></i> ملف مرفق
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 border-b pb-2 mb-4">سجل الملاحظات والنشاط</h3>
                
                <form method="POST" class="mb-6 bg-gray-50 p-4 rounded-lg">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add_note">
                    <textarea name="note" rows="3" required class="w-full border-gray-300 rounded-lg p-2 focus:ring-blue-500" placeholder="أضف ملاحظة أو تحديث..."></textarea>
                    <div class="text-left mt-2">
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">إضافة ملاحظة</button>
                    </div>
                </form>

                <div class="space-y-4">
                    <?php foreach ($ticketNotes as $note): ?>
                        <div class="flex gap-4 p-3 border-r-4 border-gray-300 bg-gray-50 rounded">
                            <div class="flex-1">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="font-bold text-sm text-gray-800"><?php echo htmlspecialchars($note['full_name']); ?></span>
                                    <span class="text-xs text-gray-500"><?php echo date('Y/m/d H:i', strtotime($note['created_at'])); ?></span>
                                </div>
                                <p class="text-gray-700 text-sm"><?php echo nl2br(htmlspecialchars($note['note'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">بيانات الحالة</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_status">
                    
                    <div class="mb-4">
                        <label class="block text-sm text-gray-600 mb-1">الحالة الحالية</label>
                        <select name="status" class="w-full border-gray-300 rounded-lg p-2">
                            <option value="open" <?php echo $ticket['status'] == 'open' ? 'selected' : ''; ?>>مفتوحة</option>
                            <option value="in_progress" <?php echo $ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>قيد التنفيذ</option>
                            <option value="pending" <?php echo $ticket['status'] == 'pending' ? 'selected' : ''; ?>>معلقة</option>
                            <option value="resolved" <?php echo $ticket['status'] == 'resolved' ? 'selected' : ''; ?>>مكتملة</option>
                            <option value="closed" <?php echo $ticket['status'] == 'closed' ? 'selected' : ''; ?>>مغلقة</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">تحديث الحالة</button>
                </form>
            </div>

            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">معلومات العميل</h3>
                <ul class="space-y-3 text-sm">
                    <li><span class="text-gray-500 block">الاسم:</span> <?php echo htmlspecialchars($ticket['client_name']); ?></li>
                    <li><span class="text-gray-500 block">الهاتف:</span> <a href="tel:<?php echo htmlspecialchars($ticket['client_phone']); ?>" class="text-blue-600" dir="ltr"><?php echo htmlspecialchars($ticket['client_phone']); ?></a></li>
                    <li><span class="text-gray-500 block">البريد:</span> <?php echo htmlspecialchars($ticket['client_email']); ?></li>
                </ul>
                <div class="mt-4 pt-4 border-t">
                    <a href="client_view.php?id=<?php echo $ticket['client_id']; ?>" class="text-blue-600 text-sm hover:underline">عرض ملف العميل</a>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">الجهاز والمهمة</h3>
                <ul class="space-y-3 text-sm">
                    <li><span class="text-gray-500">النوع:</span> <?php echo htmlspecialchars($ticket['device_type'] ?? '-'); ?></li>
                    <li><span class="text-gray-500">الموديل:</span> <?php echo htmlspecialchars($ticket['device_model'] ?? '-'); ?></li>
                    <li><span class="text-gray-500">S/N:</span> <?php echo htmlspecialchars($ticket['device_serial'] ?? '-'); ?></li>
                    <li class="pt-2 border-t"><span class="text-gray-500">المهندس:</span> <span class="font-bold"><?php echo htmlspecialchars($ticket['engineer_name'] ?? 'غير معين'); ?></span></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>