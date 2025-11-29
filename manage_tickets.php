<?php
// manage_tickets.php - إدارة التذاكر (النسخة المحسنة)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/security.php';

requireRole(['admin', 'support']);

$pdo = getDatabaseConnection();

// جلب التذاكر
$stmt = $pdo->query("
    SELECT t.*, c.name AS client_name, u.full_name as engineer_name
    FROM tickets t
    LEFT JOIN clients c ON t.client_id = c.id
    LEFT JOIN users u ON t.assigned_to = u.id
    ORDER BY t.created_at DESC
");
$tickets = $stmt->fetchAll();

$pageTitle = "إدارة التذاكر";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-ticket-alt text-orange-600 ml-2"></i> إدارة التذاكر</h1>
            <p class="text-gray-600">عرض وإدارة جميع تذاكر الدعم الفني</p>
        </div>
        <div class="flex gap-2">
            <a href="export_tickets.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-file-excel ml-2"></i> تصدير
            </a>
            <a href="ticket_create.php" class="bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition">
                <i class="fas fa-plus ml-2"></i> تذكرة جديدة
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">رقم التذكرة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">العميل</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">الموضوع</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">الأولوية</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">الحالة</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">المهندس</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500">التاريخ</th>
                        <th class="px-6 py-3 text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($tickets as $ticket): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 font-bold text-blue-600">
                                #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($ticket['client_name']); ?></td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($ticket['subject']); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php echo getPriorityColor($ticket['priority']); ?>">
                                    <?php echo getPriorityName($ticket['priority']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php echo getTicketStatusColor($ticket['status']); ?>">
                                    <?php echo getTicketStatusName($ticket['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?php echo htmlspecialchars($ticket['engineer_name'] ?? 'غير معين'); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500" dir="ltr">
                                <?php echo date('Y/m/d', strtotime($ticket['created_at'])); ?>
                            </td>
                            
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div x-data="{ open: false }" class="relative inline-block text-left">
                                    <button @click="open = !open" type="button" class="text-gray-400 hover:text-gray-600 focus:outline-none p-2 rounded-full hover:bg-gray-100">
                                        <i class="fas fa-ellipsis-v text-lg"></i>
                                    </button>
                                    <div x-show="open" @click.away="open = false" class="origin-top-left absolute left-0 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-20 text-right" style="display: none;">
                                        <div class="py-1">
                                            <button onclick="showTicketModal(<?php echo $ticket['id']; ?>); open = false;" class="w-full text-right block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-blue-600">
                                                <i class="fas fa-eye w-5 ml-2 text-gray-400"></i> نظرة سريعة
                                            </button>
                                            <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-purple-600">
                                                <i class="fas fa-external-link-alt w-5 ml-2 text-gray-400"></i> فتح التذكرة
                                            </a>
                                            <a href="ticket_create.php?edit=<?php echo $ticket['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-green-600">
                                                <i class="fas fa-edit w-5 ml-2 text-gray-400"></i> تعديل
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="viewTicketModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full transform transition-all">
        <div class="p-5 border-b flex justify-between items-center bg-gray-50 rounded-t-xl">
            <h3 class="text-lg font-bold text-gray-800">
                تذكرة <span id="q_ticket_no" class="text-blue-600 font-mono"></span>
            </h3>
            <button onclick="document.getElementById('viewTicketModal').classList.add('hidden')" class="text-gray-400 hover:text-red-500 text-2xl transition">&times;</button>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="text-xs text-gray-500 font-bold block uppercase mb-1">الموضوع</label>
                <p id="q_ticket_subj" class="font-bold text-gray-900 text-lg">-</p>
            </div>
            <div class="flex gap-4">
                <div class="flex-1 bg-gray-50 p-3 rounded">
                    <label class="text-xs text-gray-500 font-bold block mb-1">العميل</label>
                    <p id="q_ticket_client" class="text-gray-800 font-medium">-</p>
                </div>
                <div class="flex-1 bg-gray-50 p-3 rounded">
                    <label class="text-xs text-gray-500 font-bold block mb-1">المهندس</label>
                    <p id="q_ticket_eng" class="text-gray-800 font-medium">-</p>
                </div>
            </div>
            <div class="bg-yellow-50 p-3 rounded border border-yellow-100">
                <label class="text-xs text-yellow-600 font-bold block mb-1">الوصف</label>
                <p id="q_ticket_desc" class="text-sm text-gray-700 whitespace-pre-wrap leading-relaxed">-</p>
            </div>
        </div>
        <div class="p-4 border-t bg-gray-50 rounded-b-xl flex justify-end">
            <a id="q_ticket_link" href="#" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">فتح التذكرة والردود</a>
        </div>
    </div>
</div>

<script>
function showTicketModal(id) {
    document.getElementById('viewTicketModal').classList.remove('hidden');
    document.getElementById('q_ticket_subj').innerText = 'جاري التحميل...';
    
    // يتطلب ملف get_ticket.php الذي أنشأناه سابقاً
    fetch(`get_ticket.php?id=${id}`).then(r => r.json()).then(d => {
        if(d.error) { alert('خطأ'); return; }
        
        document.getElementById('q_ticket_no').innerText = '#' + d.ticket_number;
        document.getElementById('q_ticket_subj').innerText = d.subject;
        document.getElementById('q_ticket_client').innerText = d.client_name;
        document.getElementById('q_ticket_eng').innerText = d.engineer_name || 'غير معين';
        document.getElementById('q_ticket_desc').innerText = d.description;
        document.getElementById('q_ticket_link').href = `ticket_view.php?id=${id}`;
    });
}

// إغلاق المودال عند النقر بالخارج
document.getElementById('viewTicketModal').addEventListener('click', function(e) {
    if (e.target === this) this.classList.add('hidden');
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>