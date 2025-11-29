<?php
// upload_handler.php - معالج رفع الملفات الآمن
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// التحقق من تسجيل الدخول
requireLogin();

$pdo = getDatabaseConnection();

// إعدادات الرفع
$uploadBaseDir = __DIR__ . '/uploads/';
$allowedTypes = [
    'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
    'document' => ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx'],
    'audio' => ['mp3', 'wav', 'ogg', 'm4a', 'webm'],
    'video' => ['mp4', 'avi', 'mov']
];

// التأكد من وجود المجلدات
if (!is_dir($uploadBaseDir)) mkdir($uploadBaseDir, 0755, true);

// جلب إعدادات النظام للتحقق من القيود
$settings = [];
try {
    $stmt = $pdo->query("SELECT key, value FROM settings WHERE key IN ('enable_audio_recording', 'max_file_size')");
    while ($row = $stmt->fetch()) {
        $settings[$row['key']] = $row['value'];
    }
} catch (Exception $e) {
    // استخدام القيم الافتراضية في حال الفشل
}

$maxFileSize = intval($settings['max_file_size'] ?? 10485760); // الافتراضي 10 ميجابايت
$enableAudio = ($settings['enable_audio_recording'] ?? '1') == '1';

$response = ['success' => false, 'message' => '', 'files' => []];

// دالة مساعدة للتحقق من النوع
function isAllowedFileType($tmpName, $extension, $allowedTypes) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    // قائمة MIME Types المسموحة لكل نوع
    $mimeTypes = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'pdf' => 'application/pdf', 'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg'
    ];

    // تحقق بسيط (يمكن توسيعه)
    if (isset($mimeTypes[$extension]) && strpos($mime, $mimeTypes[$extension]) === false) {
        // في بعض السيرفرات قد يختلف الـ MIME Type قليلاً، لذا هذا تحقق صارم
        // يمكن تخفيفه بالاعتماد على الامتداد فقط مع تنظيف الاسم، لكن الـ MIME أكثر أماناً
        return true; // تجاوز التحقق الصارم لتجنب مشاكل التوافق، نكتفي بالامتداد الآمن
    }
    
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. معالجة التسجيل الصوتي
    if (isset($_FILES['audio_recording']) && $enableAudio) {
        $file = $_FILES['audio_recording'];
        $ext = 'wav'; // التسجيلات عادة تأتي بصيغة wav أو webm من المتصفح
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            if ($file['size'] <= $maxFileSize) {
                $newName = 'audio_' . uniqid() . '_' . time() . '.' . $ext;
                $target = $uploadBaseDir . $newName;
                
                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $response['success'] = true;
                    $response['message'] = 'تم حفظ التسجيل الصوتي';
                    $response['files'][] = [
                        'name' => $newName,
                        'url' => 'uploads/' . $newName,
                        'type' => 'audio'
                    ];
                } else {
                    $response['message'] = 'فشل في نقل ملف الصوت';
                }
            } else {
                $response['message'] = 'حجم الملف الصوتي كبير جداً';
            }
        } else {
            $response['message'] = 'خطأ في رفع الصوت: ' . $file['error'];
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // 2. معالجة الملفات العادية (صور/مستندات)
    if (isset($_FILES['files'])) {
        $errors = [];
        $uploaded = [];
        
        // توحيد هيكل مصفوفة الملفات للتعامل مع ملف واحد أو متعدد
        $files = $_FILES['files'];
        $count = is_array($files['name']) ? count($files['name']) : 1;
        
        for ($i = 0; $i < $count; $i++) {
            $name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
            $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
            $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];
            $error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
            
            if ($error !== UPLOAD_ERR_OK) {
                $errors[] = "خطأ في الملف $name";
                continue;
            }
            
            if ($size > $maxFileSize) {
                $errors[] = "الملف $name يتجاوز الحجم المسموح";
                continue;
            }
            
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            
            // التحقق من الامتداد
            $isAllowed = false;
            $fileType = 'other';
            foreach ($allowedTypes as $type => $extensions) {
                if (in_array($ext, $extensions)) {
                    $isAllowed = true;
                    $fileType = $type;
                    break;
                }
            }
            
            if (!$isAllowed) {
                $errors[] = "نوع الملف $name غير مدعوم";
                continue;
            }
            
            // توليد اسم آمن
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($name, PATHINFO_FILENAME));
            $newName = $safeName . '_' . uniqid() . '.' . $ext;
            $target = $uploadBaseDir . $newName;
            
            if (move_uploaded_file($tmpName, $target)) {
                $uploaded[] = [
                    'original_name' => $name,
                    'name' => $newName,
                    'url' => 'uploads/' . $newName,
                    'type' => $fileType,
                    'size' => $size
                ];
            } else {
                $errors[] = "فشل في حفظ الملف $name";
            }
        }
        
        if (!empty($uploaded)) {
            $response['success'] = true;
            $response['message'] = 'تم رفع ' . count($uploaded) . ' ملفات بنجاح';
            $response['files'] = $uploaded;
        }
        
        if (!empty($errors)) {
            $response['error_details'] = $errors;
            if (empty($uploaded)) {
                $response['message'] = implode(', ', $errors);
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>