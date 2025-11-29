<?php
// api/assignments.php - إدارة زيارات المهندسين (assignments)
// يوفر واجهة لإضافة وعرض وتحديث وحذف زيارات المهندسين المرتبطة بالتذاكر

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

// يُسمح للمدراء والدعم الفني والمهندسين بالمشاهدة، بينما الإضافة/التعديل تتطلب دعم أو مدير
$action = $_GET['action'] ?? $_POST['action'] ?? '';

/**
 * جلب زيارات تذكرة
 * المعلمات: ticket_id
 */
if ($action === 'list') {
    $ticket_id = intval($_GET['ticket_id'] ?? 0);
    if (!$ticket_id) {
        echo json_encode(['success' => false, 'error' => 'ticket_id required']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM assignments WHERE ticket_id=? ORDER BY visit_date DESC, id DESC");
    $stmt->execute([$ticket_id]);
    echo json_encode(['success' => true, 'assignments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

// التحقق من الصلاحيات للإضافة أو التعديل أو الحذف
function requireWriteAccess() {
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['admin', 'support'])) {
        echo json_encode(['success' => false, 'error' => 'permission denied']);
        exit;
    }
}

/**
 * إضافة زيارة جديدة
 * المعلمات: ticket_id, engineer, visit_date, notes
 */
if ($action === 'add') {
    requireWriteAccess();
    $ticket_id = intval($_POST['ticket_id'] ?? 0);
    $engineer = trim($_POST['engineer'] ?? '');
    $visit_date = trim($_POST['visit_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if (!$ticket_id || !$engineer || !$visit_date) {
        echo json_encode(['success' => false, 'error' => 'بيانات ناقصة']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO assignments (ticket_id, engineer, visit_date, notes, created_at) VALUES (?, ?, ?, ?, datetime('now'))");
    $stmt->execute([$ticket_id, $engineer, $visit_date, $notes]);
    $id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'assignment_id' => $id]);
    exit;
}

/**
 * تحديث زيارة
 * المعلمات: id, engineer, visit_date, notes
 */
if ($action === 'update') {
    requireWriteAccess();
    $id = intval($_POST['id'] ?? 0);
    $engineer = trim($_POST['engineer'] ?? '');
    $visit_date = trim($_POST['visit_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if (!$id || !$engineer || !$visit_date) {
        echo json_encode(['success' => false, 'error' => 'بيانات ناقصة']);
        exit;
    }
    $stmt = $pdo->prepare("UPDATE assignments SET engineer=?, visit_date=?, notes=? WHERE id=?");
    $stmt->execute([$engineer, $visit_date, $notes, $id]);
    echo json_encode(['success' => true]);
    exit;
}

/**
 * حذف زيارة
 * المعلمات: id
 */
if ($action === 'delete') {
    requireWriteAccess();
    $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id required']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM assignments WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'invalid action']);
exit;