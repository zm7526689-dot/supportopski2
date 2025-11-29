<?php
// api/assets.php - إدارة أصول العملاء (client_assets)
// يتيح هذا المسار عرض وإضافة وتحديث وحذف أصول العملاء المرتبطة بالأنظمة

header('Content-Type: application/json; charset=utf-8');

// اعتماد آليات التحقق وتحديد الصلاحيات
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

// يُسمح فقط لمستخدمي الدعم والمدراء بتنفيذ هذه العمليات
requireRole(['support', 'admin']);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

/**
 * الحصول على أصول عميل معين
 * المعلمات: client_id
 */
if ($action === 'list') {
    $client_id = intval($_GET['client_id'] ?? 0);
    if (!$client_id) {
        echo json_encode(['success' => false, 'error' => 'client_id required']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM client_assets WHERE client_id = ? ORDER BY id DESC");
    $stmt->execute([$client_id]);
    echo json_encode(['success' => true, 'assets' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

/**
 * إضافة أصل جديد لعميل
 * المعلمات: client_id, category, brand, model, quantity
 */
if ($action === 'add') {
    $client_id = intval($_POST['client_id'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 1);

    if (!$client_id || !$category || !$brand || !$model || $quantity <= 0) {
        echo json_encode(['success' => false, 'error' => 'بيانات غير مكتملة']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO client_assets (client_id, category, brand, model, quantity, created_at) VALUES (?, ?, ?, ?, ?, datetime('now'))");
    $stmt->execute([$client_id, $category, $brand, $model, $quantity]);
    $id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'asset_id' => $id]);
    exit;
}

/**
 * تحديث أصل موجود
 * المعلمات: id, category, brand, model, quantity
 */
if ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 1);
    if (!$id || !$category || !$brand || !$model || $quantity <= 0) {
        echo json_encode(['success' => false, 'error' => 'بيانات غير مكتملة']);
        exit;
    }
    $stmt = $pdo->prepare("UPDATE client_assets SET category=?, brand=?, model=?, quantity=? WHERE id=?");
    $stmt->execute([$category, $brand, $model, $quantity, $id]);
    echo json_encode(['success' => true]);
    exit;
}

/**
 * حذف أصل
 * المعلمات: id
 */
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id required']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM client_assets WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

/**
 * جلب بيانات أصل واحد
 * المعلمات: id
 */
if ($action === 'get_asset') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'id required']);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as client_name 
        FROM assets a 
        LEFT JOIN clients c ON a.client_id = c.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$id]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($asset) {
        echo json_encode($asset);
    } else {
        echo json_encode(['error' => 'asset_not_found']);
    }
    exit;
}

/**
 * جلب قائمة الأصول مع فلترة
 */
if ($action === 'list_assets') {
    $client_filter = $_GET['client_filter'] ?? '';
    $type_filter = $_GET['type_filter'] ?? '';
    $status_filter = $_GET['status_filter'] ?? '';
    
    $where_conditions = [];
    $params = [];
    
    if (!empty($client_filter)) {
        $where_conditions[] = "a.client_id = ?";
        $params[] = $client_filter;
    }
    
    if (!empty($type_filter)) {
        $where_conditions[] = "a.type = ?";
        $params[] = $type_filter;
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);
    
    $sql = "
        SELECT a.*, c.name as client_name, p.category, p.description as product_description
        FROM assets a
        LEFT JOIN clients c ON c.id = a.client_id
        LEFT JOIN products p ON p.id = a.product_id
        $where_clause
        ORDER BY a.created_at DESC
        LIMIT 100
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

echo json_encode(['success' => false, 'error' => 'invalid action']);
exit;