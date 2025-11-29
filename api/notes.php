<?php
/**
 * API للعمليات على ملاحظات التذاكر
 * يسمح بإضافة الملاحظات الداخلية وعرضها
 * يتوقع أن المستخدم مصادق (session) مع حقل user_id
 */

header('Content-Type: application/json; charset=utf-8');
session_start();

// التحقق من المصادقة
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}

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

// 🟢 إرجاع قائمة الملاحظات لتذكرة
if ($action === 'list') {
    $ticketId = intval($_GET['ticket_id'] ?? 0);
    if ($ticketId <= 0) {
        echo json_encode([]);
        exit;
    }
    $stmt = $pdo->prepare("SELECT n.*, u.username FROM ticket_notes n LEFT JOIN users u ON n.user_id=u.id WHERE n.ticket_id=? ORDER BY n.id DESC");
    $stmt->execute([$ticketId]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($notes);
    exit;
}

// 🟢 إضافة ملاحظة جديدة
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticketId = intval($_POST['ticket_id'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    $userId = intval($_SESSION['user_id']);
    if ($ticketId <= 0 || $note === '') {
        echo json_encode(['success' => false, 'error' => 'invalid_data']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO ticket_notes (ticket_id, user_id, note) VALUES (?, ?, ?)");
    $stmt->execute([$ticketId, $userId, $note]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['error' => 'invalid_action']);