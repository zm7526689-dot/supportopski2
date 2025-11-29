<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
requireLogin();
header('Content-Type: application/json');
$id = intval($_GET['id'] ?? 0);
$pdo = getDatabaseConnection();
$stmt = $pdo->prepare("SELECT t.*, c.name as client_name, u.full_name as engineer_name FROM tickets t LEFT JOIN clients c ON t.client_id = c.id LEFT JOIN users u ON t.assigned_to = u.id WHERE t.id = ?");
$stmt->execute([$id]);
echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: ['error' => 'Not found']);
?>