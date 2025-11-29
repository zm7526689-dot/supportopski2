<?php
/*****************************************************
 * SupportOps Tickets API — v3.2 (SQLite)
 * مسار القاعدة: supportops_data.db
 *****************************************************/
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

$dbFile = __DIR__ . '/../supportops_data.db';
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed'
    ]);
    exit;
}
$action = $_GET['action'] ?? '';

/** 🟢 جلب قائمة المهام / التذاكر **/
if ($action == 'list') {
    $where = [];
    $params = [];

    // دعم فلترة الحالة، يمكن إدخال قيم متعددة مفصولة بفواصل
    if (!empty($_GET['status'])) {
        $statuses = array_filter(array_map('trim', explode(',', $_GET['status'])));
        if (count($statuses) > 1) {
            // إنشاء placeholders بعدد العناصر
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $where[] = 't.status IN (' . $placeholders . ')';
            foreach ($statuses as $st) {
                $params[] = $st;
            }
        } else {
            // حالة واحدة
            $where[] = 't.status = ?';
            $params[] = $statuses[0];
        }
    }

    // فلترة العميل إن وجد
    if (!empty($_GET['client_id'])) {
        $where[] = 't.client_id = ?';
        $params[] = $_GET['client_id'];
    }

    // فلترة المهندس المكلف
    if (!empty($_GET['engineer'])) {
        $where[] = 't.assigned_to = ?';
        $params[] = $_GET['engineer'];
    }

    $sql = "SELECT t.*, c.name AS client_name, c.phone 
            FROM tickets t 
            LEFT JOIN clients c ON t.client_id = c.id";
    // دعم البحث بالكلمات المفتاحية في وصف التذكرة أو الجهاز أو الموديل
    if (!empty($_GET['q'])) {
        $keyword = '%' . $_GET['q'] . '%';
        $where[] = '(t.description LIKE ? OR t.device LIKE ? OR t.model LIKE ? OR t.code LIKE ?)';
        for ($i=0; $i<4; $i++) $params[] = $keyword;
    }
    // بناء شرط WHERE في حال وجود عناصر
    if ($where) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    $sql .= " ORDER BY t.id DESC LIMIT 200";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/** 🟢 عرض تفاصيل تذكرة **/
if ($action == 'detail') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT t.*, c.name AS client_name, c.phone, c.address, c.id AS client_id
                           FROM tickets t LEFT JOIN clients c ON t.client_id=c.id WHERE t.id=?");
    $stmt->execute([$id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket && $ticket['client_id']) {
        // جلب منظومة العميل
        $assets = $pdo->prepare("SELECT category,brand,model,quantity FROM client_assets WHERE client_id=?");
        $assets->execute([$ticket['client_id']]);
        $ticket['assets'] = $assets->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode($ticket ?: ['error' => 'not_found']);
    exit;
}

/** 🟢 سجل أعطال العميل **/
if ($action == 'history') {
    $client_id = intval($_GET['client_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT id,device,status FROM tickets WHERE client_id=? ORDER BY id DESC LIMIT 20");
    $stmt->execute([$client_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

/** 🟢 تحديث حالة التذكرة + رفع الملفات **/
if ($action == 'update_status') {
    try {
        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $note = trim($_POST['note'] ?? '');
        $photo_file = null;
        $audio_file = null;

        // رفع صورة إن وُجدت
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $name = 'photo_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/' . $name);
            $photo_file = 'uploads/' . $name;
        }

        // رفع تسجيل صوتي إن وُجد
        if (isset($_FILES['audio']) && $_FILES['audio']['error'] == UPLOAD_ERR_OK) {
            $name = 'audio_' . time() . '.webm';
            move_uploaded_file($_FILES['audio']['tmp_name'], __DIR__ . '/../uploads/' . $name);
            $audio_file = 'uploads/' . $name;
        }

        $sql = "UPDATE tickets SET status=?, engineer_note=?, updated_at=datetime('now')";
        $params = [$status, $note];
        if ($photo_file) {
            $sql .= ", photo_file=?";
            $params[] = $photo_file;
        }
        if ($audio_file) {
            $sql .= ", audio_file=?";
            $params[] = $audio_file;
        }
        $sql .= " WHERE id=?";
        $params[] = $ticket_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// أضف هذا الجزء في api/tickets.php بعد action == 'update_status'

/** 🟢 تحديث التذكرة من قبل المدير **/
if ($action == 'update_admin') {
    try {
        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $device = trim($_POST['device'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $assigned_to = trim($_POST['assigned_to'] ?? '');
        $status = trim($_POST['status'] ?? '');
        $note = trim($_POST['note'] ?? '');
        
        $photo_file = null;
        $audio_file = null;

        // رفع صورة إن وُجدت
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $name = 'photo_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/' . $name);
            $photo_file = 'uploads/' . $name;
        }

        // رفع تسجيل صوتي إن وُجد
        if (isset($_FILES['audio']) && $_FILES['audio']['error'] == UPLOAD_ERR_OK) {
            $name = 'audio_' . time() . '.webm';
            move_uploaded_file($_FILES['audio']['tmp_name'], __DIR__ . '/../uploads/' . $name);
            $audio_file = 'uploads/' . $name;
        }

        $sql = "UPDATE tickets SET device=?, model=?, code=?, description=?, assigned_to=?, status=?, engineer_note=?, updated_at=datetime('now')";
        $params = [$device, $model, $code, $description, $assigned_to, $status, $note];
        
        if ($photo_file) {
            $sql .= ", photo_file=?";
            $params[] = $photo_file;
        }
        if ($audio_file) {
            $sql .= ", audio_file=?";
            $params[] = $audio_file;
        }
        
        $sql .= " WHERE id=?";
        $params[] = $ticket_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}





/** 🟢 في حال لم يتطابق أي إجراء **/
echo json_encode(['error' => 'invalid_action']);
exit;
?>