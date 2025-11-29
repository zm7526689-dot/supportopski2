<?php
// get_engineer.php - API בּבָ ָםַהַÊ ַבדוהֿ׃
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireRole(['admin']); // בבדֿםׁ ÝÞ״
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

$pdo = getDatabaseConnection();
// ַ׃ÊָÚַֿ ßבדֹ ַבדׁזׁ בֳ׃ַָָ ֳדהםֹ
$stmt = $pdo->prepare("SELECT id, username, full_name, email, phone, role, is_active, last_login FROM users WHERE id = ? AND role = 'field'");
$stmt->execute([$id]);
$engineer = $stmt->fetch(PDO::FETCH_ASSOC);

if ($engineer) {
    echo json_encode($engineer);
} else {
    echo json_encode(['error' => 'Engineer not found']);
}
?>