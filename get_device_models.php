<?php
// get_device_models.php - API لجلب موديلات الأجهزة
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

if (empty($type)) {
    echo json_encode([]);
    exit;
}

$pdo = getDatabaseConnection();

// جلب الموديلات الفريدة من جدول الأصول المسجلة سابقاً لتسهيل الاختيار
$stmt = $pdo->prepare("SELECT DISTINCT model FROM assets WHERE type = ? AND model IS NOT NULL AND model != '' ORDER BY model");
$stmt->execute([$type]);
$models = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($models);
?>