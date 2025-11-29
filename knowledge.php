<?php
// knowledge.php - نظام قاعدة المعرفة مع بحث متقدم
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // <--- تم الإضافة (ضروري جداً)

// التحقق من تسجيل الدخول
requireLogin();

$pdo = getDatabaseConnection();
$error = '';
$success = '';

// معالجة النماذج (للمدير فقط)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = sanitizeInput($_POST['title'] ?? '');
                $content = $_POST['content'] ?? ''; // المحتوى قد يحتوي على HTML لا نقم بتنظيفه بقوة
                $category = sanitizeInput($_POST['category'] ?? '');
                $tags = sanitizeInput($_POST['tags'] ?? '');
                $isPublic = isset($_POST['is_public']) ? 1 : 0;
                
                if (empty($title) || empty($content)) {
                    $error = 'العنوان والمحتوى مطلوبان';
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO knowledge_base (title, content, category, tags, is_public, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$title, $content, $category, $tags, $isPublic, getCurrentUserId()]);
                        $success = 'تم إضافة المقال بنجاح';
                        createNotification(getCurrentUserId(), 'knowledge_added', 'مقال جديد', "تم إضافة: $title");
                    } catch (Exception $e) {
                        $error = 'خطأ: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update':
                $id = intval($_POST['id'] ?? 0);
                $title = sanitizeInput($_POST['title'] ?? '');
                $content = $_POST['content'] ?? '';
                $category = sanitizeInput($_POST['category'] ?? '');
                $tags = sanitizeInput($_POST['tags'] ?? '');
                $isPublic = isset($_POST['is_public']) ? 1 : 0;
                
                try {
                    $stmt = $pdo->prepare("UPDATE knowledge_base SET title = ?, content = ?, category = ?, tags = ?, is_public = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$title, $content, $category, $tags, $isPublic, $id]);
                    $success = 'تم تحديث المقال بنجاح';
                } catch (Exception $e) {
                    $error = 'خطأ: ' . $e->getMessage();
                }
                break;

            case 'delete':
                $id = intval($_POST['id'] ?? 0);
                try {
                    $pdo->prepare("DELETE FROM knowledge_base WHERE id = ?")->execute([$id]);
                    $success = 'تم حذف المقال بنجاح';
                } catch (Exception $e) {
                    $error = 'خطأ: ' . $e->getMessage();
                }
                break;
        }
    }
}

// إعدادات البحث والفلتر
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$query = "SELECT k.*, u.full_name as author_name FROM knowledge_base k LEFT JOIN users u ON k.created_by = u.id WHERE 1=1";
$params = [];

if (!isAdmin()) {
    $query .= " AND k.is_public = 1";
}
if (!empty($search)) {
    $query .= " AND (k.title LIKE ? OR k.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($category)) {
    $query .= " AND k.category = ?";
    $params[] = $category;
}

$query .= " ORDER BY k.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$articles = $stmt->fetchAll();

// جلب الفئات للقائمة
$categories = $pdo->query("SELECT DISTINCT category FROM knowledge_base WHERE category != ''")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "قاعدة المعرفة";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fas fa-book text-purple-600 ml-2"></i> قاعدة المعرفة</h1>
            <p class="text-gray-600">دليلك الشامل للحلول والإرشادات</p>
        </div>
        <?php if (isAdmin()): ?>
            <button onclick="showAddModal()" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700">
                <i class="fas fa-plus ml-2"></i> مقال جديد
            </button>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="بحث..." class="px-4 py-2 border rounded-lg">
            <select name="category" class="px-4 py-2 border rounded-lg">
                <option value="">كل الفئات</option>
                <?php foreach($categories as $cat) echo "<option value='$cat' ".($category==$cat?'selected':'').">$cat</option>"; ?>
            </select>
            <button type="submit" class="bg-gray-800 text-white rounded-lg hover:bg-gray-700">بحث</button>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($articles as $article): ?>
            <div class="bg-white rounded-xl shadow hover:shadow-lg transition p-6">
                <div class="flex justify-between items-start mb-2">
                    <span class="bg-purple-100 text-purple-800 text-xs px-2 py-1 rounded-full"><?php echo htmlspecialchars($article['category']); ?></span>
                    <?php if(!$article['is_public']): ?><i class="fas fa-lock text-gray-400" title="خاص"></i><?php endif; ?>
                </div>
                <h3 class="font-bold text-lg mb-2">
                    <a href="knowledge_view.php?id=<?php echo $article['id']; ?>" class="hover:text-purple-600">
                        <?php echo htmlspecialchars($article['title']); ?>
                    </a>
                </h3>
                <p class="text-gray-600 text-sm mb-4 line-clamp-3"><?php echo htmlspecialchars(strip_tags($article['content'])); ?></p>
                <div class="flex justify-between items-center text-xs text-gray-500 border-t pt-3">
                    <span><i class="fas fa-user ml-1"></i> <?php echo htmlspecialchars($article['author_name']); ?></span>
                    <span><?php echo date('Y/m/d', strtotime($article['created_at'])); ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>