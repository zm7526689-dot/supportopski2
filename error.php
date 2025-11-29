<?php
// error.php - صفحة عرض الأخطاء الموحدة
// لا نقم بتضمين ملفات النظام الأساسية هنا لضمان عمل الصفحة حتى في حال تعطل النظام

$errorCode = isset($_GET['code']) ? intval($_GET['code']) : 404;
$errorTitle = 'خطأ غير معروف';
$errorMessage = 'حدث خطأ غير متوقع.';
$icon = 'fa-exclamation-triangle';
$color = 'red';

switch ($errorCode) {
    case 403:
        $errorTitle = '403 - ممنوع الوصول';
        $errorMessage = 'عذراً، ليس لديك الصلاحية للوصول إلى هذه الصفحة.';
        $icon = 'fa-lock';
        $color = 'orange';
        break;
    case 404:
        $errorTitle = '404 - الصفحة غير موجودة';
        $errorMessage = 'عذراً، الصفحة التي تبحث عنها غير موجودة أو تم نقلها.';
        $icon = 'fa-search';
        $color = 'blue';
        break;
    case 500:
        $errorTitle = '500 - خطأ في الخادم';
        $errorMessage = 'حدث خطأ داخلي في الخادم. يرجى المحاولة لاحقاً أو الاتصال بالدعم.';
        $icon = 'fa-server';
        $color = 'red';
        break;
    default:
        $errorTitle = 'خطأ';
        $errorMessage = 'حدث خطأ غير متوقع أثناء معالجة طلبك.';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($errorTitle); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Tajawal', sans-serif; }</style>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">
    <div class="max-w-lg w-full bg-white rounded-2xl shadow-xl p-8 text-center mx-4">
        <div class="w-24 h-24 bg-<?php echo $color; ?>-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fas <?php echo $icon; ?> text-<?php echo $color; ?>-600 text-5xl"></i>
        </div>
        
        <h1 class="text-3xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($errorTitle); ?></h1>
        <p class="text-gray-600 mb-8"><?php echo htmlspecialchars($errorMessage); ?></p>
        
        <div class="space-y-3">
            <a href="index.php" class="block w-full bg-blue-600 text-white py-3 rounded-xl hover:bg-blue-700 transition shadow-lg">
                <i class="fas fa-home ml-2"></i> العودة للرئيسية
            </a>
            <button onclick="history.back()" class="block w-full bg-gray-100 text-gray-700 py-3 rounded-xl hover:bg-gray-200 transition">
                <i class="fas fa-arrow-right ml-2"></i> الرجوع للصفحة السابقة
            </button>
        </div>
    </div>
</body>
</html>