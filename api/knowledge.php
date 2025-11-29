<?php
/**
 * API متقدم لإدارة قاعدة المعرفة
 * يدعم البحث النصي الكامل عبر FTS5، وإضافة وتعديل مقالات جديدة
 */

header('Content-Type: application/json; charset=utf-8');
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'unauthorized']);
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

// 🟢 البحث في قاعدة المعرفة
if ($action === 'search') {
    $q = trim($_GET['q'] ?? '');
    if ($q === '') {
        echo json_encode([]);
        exit;
    }
    
    // استخدام FTS5 للبحث المتقدم
    $stmt = $pdo->prepare("
        SELECT k.id, k.title, k.category, k.difficulty, substr(k.content,1,200) AS snippet,
               k.view_count, k.estimated_time
        FROM knowledge_fts f 
        JOIN knowledge k ON k.id=f.rowid 
        WHERE knowledge_fts MATCH ? AND k.is_published = 1
        ORDER BY rank DESC, k.view_count DESC
        LIMIT 20
    ");
    $stmt->execute([$q]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
    exit;
}

// 🟢 قراءة مقالة مفردة
if ($action === 'detail') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM knowledge WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row) {
        // التحقق من الصلاحيات
        if (!$row['is_published'] && $row['author'] !== $_SESSION['username'] && $_SESSION['role'] !== 'admin') {
            echo json_encode(['error' => 'unauthorized']);
            exit;
        }
        
        // زيادة عداد المشاهدة
        $stmt = $pdo->prepare("UPDATE knowledge SET view_count = view_count + 1 WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode($row);
    } else {
        echo json_encode(['error' => 'not_found']);
    }
    exit;
}

// 🟢 إضافة مقالة جديدة
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // تحقق من الدور
    if (!in_array($_SESSION['role'], ['admin', 'support'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }
    
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $keywords = trim($_POST['keywords'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'medium';
    $estimated_time = intval($_POST['estimated_time'] ?? 30);
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    
    if ($title === '' || $content === '') {
        echo json_encode(['success' => false, 'error' => 'missing_fields']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO knowledge (title, content, category, tags, keywords, difficulty, estimated_time, author, is_published) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $content, $category, $tags, $keywords, $difficulty, $estimated_time, $_SESSION['username'], $is_published]);
        $rowId = $pdo->lastInsertId();
        
        // تحديث FTS
        $pdo->prepare("INSERT INTO knowledge_fts (rowid, title, content, tags) VALUES (?, ?, ?, ?)")
            ->execute([$rowId, $title, $content, $tags]);
            
        echo json_encode(['success' => true, 'id' => $rowId]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 🟢 تحديث مقالة
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // تحقق من الدور
    if (!in_array($_SESSION['role'], ['admin', 'support'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }
    
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $keywords = trim($_POST['keywords'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'medium';
    $estimated_time = intval($_POST['estimated_time'] ?? 30);
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    
    if ($id === 0 || $title === '' || $content === '') {
        echo json_encode(['success' => false, 'error' => 'missing_fields']);
        exit;
    }
    
    try {
        // التحقق من الصلاحية للتعديل
        $stmt = $pdo->prepare("SELECT author FROM knowledge WHERE id = ?");
        $stmt->execute([$id]);
        $article = $stmt->fetch();
        
        if (!$article || ($_SESSION['role'] !== 'admin' && $article['author'] !== $_SESSION['username'])) {
            echo json_encode(['success' => false, 'error' => 'unauthorized']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE knowledge SET 
                title = ?, content = ?, category = ?, tags = ?, keywords = ?, 
                difficulty = ?, estimated_time = ?, is_published = ?, updated_at = datetime('now')
            WHERE id = ?
        ");
        $stmt->execute([$title, $content, $category, $tags, $keywords, $difficulty, $estimated_time, $is_published, $id]);
        
        // تحديث FTS
        $pdo->prepare("INSERT OR REPLACE INTO knowledge_fts (rowid, title, content, tags) VALUES (?, ?, ?, ?)")
            ->execute([$id, $title, $content, $tags]);
            
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 🟢 حذف مقالة
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // تحقق من الدور
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }
    
    $id = intval($_POST['id'] ?? 0);
    if ($id === 0) {
        echo json_encode(['success' => false, 'error' => 'invalid_id']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM knowledge WHERE id = ?");
        $stmt->execute([$id]);
        
        // حذف من FTS
        $pdo->prepare("DELETE FROM knowledge_fts WHERE rowid = ?")->execute([$id]);
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 🟢 جلب قائمة المقالات مع فلترة
if ($action === 'list') {
    $category = $_GET['category'] ?? '';
    $difficulty = $_GET['difficulty'] ?? '';
    
    $where_conditions = ['is_published = 1'];
    $params = [];
    
    if (!empty($category)) {
        $where_conditions[] = "category = ?";
        $params[] = $category;
    }
    
    if (!empty($difficulty)) {
        $where_conditions[] = "difficulty = ?";
        $params[] = $difficulty;
    }
    
    if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'support') {
        $where_conditions[] = "author = ?";
        $params[] = $_SESSION['username'];
    }
    
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    
    $stmt = $pdo->prepare("
        SELECT id, title, category, difficulty, view_count, estimated_time, created_at 
        FROM knowledge $where_clause 
        ORDER BY created_at DESC LIMIT 50
    ");
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($results);
    exit;
}

echo json_encode(['error' => 'invalid_action']);