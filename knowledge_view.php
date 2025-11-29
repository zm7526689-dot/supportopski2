<?php
// knowledge_view.php – صفحة عرض مقالة من قاعدة المعرفة
// هذه الصفحة تعرض تفاصيل المقالة من جدول knowledge_base وتزيد عدد المشاهدات.

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// يجب أن يكون المستخدم مسجلاً للدخول لرؤية المقالات
requireLogin();

$pdo = getDatabaseConnection();
$articleId = intval($_GET['id'] ?? 0);

if ($articleId <= 0) {
    // إذا كان رقم المقال غير صحيح، نعيد المستخدم إلى قائمة المقالات
    header('Location: knowledge.php');
    exit;
}

// جلب تفاصيل المقال مع اسم الكاتب
$stmt = $pdo->prepare(
    "SELECT k.*, u.full_name AS author_name
     FROM knowledge_base k
     LEFT JOIN users u ON k.created_by = u.id
     WHERE k.id = ?"
);
$stmt->execute([$articleId]);
$article = $stmt->fetch();

if (!$article) {
    // لا يوجد مقال بهذا المعرف
    header('Location: knowledge.php');
    exit;
}

// التحقق من صلاحية الوصول: إذا كان المقال غير عام، يسمح فقط للمدير أو الكاتب بعرضه
if (!$article['is_public'] && !isAdmin() && $article['created_by'] !== getCurrentUserId()) {
    header('Location: knowledge.php?error=access_denied');
    exit;
}

// زيادة عداد المشاهدات
$updateView = $pdo->prepare("UPDATE knowledge_base SET view_count = view_count + 1 WHERE id = ?");
$updateView->execute([$articleId]);

// إعداد عنوان الصفحة
$pageTitle = 'تفاصيل المقال - ' . htmlspecialchars($article['title']);

include __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <!-- عنوان المقال -->
        <h1 class="text-3xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($article['title']); ?></h1>
        <div class="flex items-center text-sm text-gray-500 space-x-4 space-x-reverse mb-4">
            <span><i class="fas fa-user ml-1"></i> <?php echo htmlspecialchars($article['author_name'] ?? ''); ?></span>
            <span><i class="fas fa-calendar ml-1"></i> <?php echo date('Y/m/d H:i', strtotime($article['created_at'])); ?></span>
            <span><i class="fas fa-eye ml-1"></i> <?php echo number_format($article['view_count'] + 1); // تمت الزيادة سابقاً ?></span>
        </div>
        <?php if (!empty($article['category'])): ?>
            <div class="mb-2">
                <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded text-xs mr-2">فئة: <?php echo htmlspecialchars($article['category']); ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($article['tags'])): ?>
            <div class="mb-4">
                <?php
                // عرض الوسوم بشكل شارات منفصلة
                $tags = explode(',', $article['tags']);
                foreach ($tags as $tag):
                    $tag = trim($tag);
                    if ($tag === '') continue;
                    ?>
                    <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs mr-2"><?php echo htmlspecialchars($tag); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <!-- محتوى المقال -->
        <div class="prose max-w-none text-gray-800 leading-relaxed">
            <?php
            // استخدم nl2br لتحويل الأسطر الجديدة لعلامات <br>، وقم بتعقيم المحتوى لمنع XSS
            echo nl2br(htmlspecialchars($article['content']));
            ?>
        </div>
    </div>

    <!-- روابط التحكم للمشرف -->
    <?php if (isAdmin()): ?>
        <div class="flex space-x-4 space-x-reverse mb-8">
            <a href="knowledge.php?action=edit&id=<?php echo $article['id']; ?>" class="bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600">
                <i class="fas fa-edit ml-2"></i> تعديل
            </a>
            <form method="post" action="knowledge.php" onsubmit="return confirm('هل أنت متأكد من حذف هذا المقال؟');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo $article['id']; ?>">
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                    <i class="fas fa-trash ml-2"></i> حذف
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>