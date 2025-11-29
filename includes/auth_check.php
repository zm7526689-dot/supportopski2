<?php
// ------------------------------------------------------------

require_once __DIR__ . '/../config/db.php';// includes/auth_check.php
// يتحقق من تسجيل الدخول وصلاحية المستخدم
// ------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

// أمان إضافي: تحديد صلاحيات الصفحة
function requireRole($roleList = []) {
    if (!in_array($_SESSION['role'], $roleList)) {
        echo "<div class='alert alert-danger m-4 text-center'>
              🚫 لا تملك صلاحية الوصول إلى هذه الصفحة
              </div>";
        require_once __DIR__ . '/footer.php';
        exit;
    }
}
?>