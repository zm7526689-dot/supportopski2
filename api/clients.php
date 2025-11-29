<?php
header('Content-Type: application/json; charset=utf-8');
try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../supportops_data.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed'
    ]);
    exit;
}
if($_GET['action']=='list'){
  $stmt=$pdo->query("SELECT id, name FROM clients ORDER BY name ASC");
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC)); exit;
}
echo json_encode(['error'=>'invalid_action']);
?>