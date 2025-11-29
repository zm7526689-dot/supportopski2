<?php
// get_asset.php - Get asset data for AJAX requests
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Asset ID is required']);
    exit;
}

$assetId = intval($_GET['id']);
$pdo = getDatabaseConnection();

try {
    $stmt = $pdo->prepare("SELECT a.*, c.name as client_name FROM assets a LEFT JOIN clients c ON a.client_id = c.id WHERE a.id = ?");
    $stmt->execute([$assetId]);
    $asset = $stmt->fetch();
    
    if ($asset) {
        echo json_encode($asset);
    } else {
        echo json_encode(['error' => 'Asset not found']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>