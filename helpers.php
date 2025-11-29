<?php
// includes/helpers.php - Helper functions for the system

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

/**
 * Compress and resize image
 */
function compressImage($source, $destination, $quality = 75, $max_width = 1920, $max_height = 1080) {
    $info = getimagesize($source);
    
    if (!$info) {
        return false;
    }
    
    // Create image resource
    switch ($info['mime']) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    if (!$image) {
        return false;
    }
    
    // Get original dimensions
    $width = imagesx($image);
    $height = imagesy($image);
    
    // Calculate new dimensions
    $ratio = $width / $height;
    
    if ($width > $max_width || $height > $max_height) {
        if ($max_width / $max_height > $ratio) {
            $new_width = $max_height * $ratio;
            $new_height = $max_height;
        } else {
            $new_width = $max_width;
            $new_height = $max_width / $ratio;
        }
    } else {
        $new_width = $width;
        $new_height = $height;
    }
    
    // Create new image
    $new_image = imagecreatetruecolor($new_width, $new_height);
    
    // Preserve transparency for PNG and GIF
    if ($info['mime'] == 'image/png' || $info['mime'] == 'image/gif') {
        imagecolortransparent($new_image, imagecolorallocatealpha($new_image, 0, 0, 0, 127));
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
    }
    
    // Resize image
    imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    
    // Save compressed image
    $success = false;
    switch ($info['mime']) {
        case 'image/jpeg':
        case 'image/jpg':
            $success = imagejpeg($new_image, $destination, $quality);
            break;
        case 'image/png':
            $quality = intval(($quality - 1) / 10); // PNG quality is 0-9
            $success = imagepng($new_image, $destination, $quality);
            break;
        case 'image/gif':
            $success = imagegif($new_image, $destination);
            break;
        case 'image/webp':
            $success = imagewebp($new_image, $destination, $quality);
            break;
    }
    
    // Free memory
    imagedestroy($image);
    imagedestroy($new_image);
    
    return $success;
}

/**
 * Generate unique filename
 */
function generateUniqueFilename($original_name, $prefix = '') {
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    return $prefix . $timestamp . '_' . $random . '.' . $extension;
}

/**
 * Validate file upload
 */
function validateFileUpload($file, $allowed_types = [], $max_size = 10485760) { // 10MB default
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'error' => 'Upload error'];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['valid' => false, 'error' => 'File size too large'];
    }
    
    // Check file type
    if (!empty($allowed_types)) {
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($file_info, $file['tmp_name']);
        finfo_close($file_info);
        
        if (!in_array($mime_type, $allowed_types)) {
            return ['valid' => false, 'error' => 'Invalid file type'];
        }
    }
    
    return ['valid' => true];
}

function getAssetTypeName($type) {
    $types = [
        'battery' => 'بطارية',
        'inverter' => 'عاكس',
        'panel' => 'لوح شمسي',
        'controller' => 'وحدة تحكم',
        'other' => 'أخرى'
    ];
    return $types[$type] ?? $type;
}

function getAssetTypeIcon($type) {
    $icons = [
        'battery' => 'fas fa-battery-three-quarters',
        'inverter' => 'fas fa-bolt',
        'panel' => 'fas fa-solar-panel',
        'controller' => 'fas fa-microchip',
        'other' => 'fas fa-cog'
    ];
    return $icons[$type] ?? 'fas fa-cog';
}

function getAssetTypeColor($type) {
    $colors = [
        'battery' => 'bg-red-100 text-red-800',
        'inverter' => 'bg-yellow-100 text-yellow-800',
        'panel' => 'bg-blue-100 text-blue-800',
        'controller' => 'bg-purple-100 text-purple-800',
        'other' => 'bg-gray-100 text-gray-800'
    ];
    return $colors[$type] ?? 'bg-gray-100 text-gray-800';
}

function getAssetStatusName($status) {
    $statuses = [
        'active' => 'نشط',
        'inactive' => 'غير نشط',
        'maintenance' => 'صيانة'
    ];
    return $statuses[$status] ?? $status;
}

function getAssetStatusColor($status) {
    $colors = [
        'active' => 'bg-green-100 text-green-800',
        'inactive' => 'bg-red-100 text-red-800',
        'maintenance' => 'bg-orange-100 text-orange-800'
    ];
    return $colors[$status] ?? 'bg-gray-100 text-gray-800';
}

function getTicketStatusName($status) {
    $statuses = [
        'open' => 'مفتوحة',
        'in_progress' => 'قيد التنفيذ',
        'pending' => 'معلقة',
        'resolved' => 'مكتملة',
        'closed' => 'مغلقة'
    ];
    return $statuses[$status] ?? $status;
}

function getTicketStatusColor($status) {
    $colors = [
        'open' => 'bg-blue-100 text-blue-800',
        'in_progress' => 'bg-orange-100 text-orange-800',
        'pending' => 'bg-yellow-100 text-yellow-800',
        'resolved' => 'bg-green-100 text-green-800',
        'closed' => 'bg-gray-100 text-gray-800'
    ];
    return $colors[$status] ?? 'bg-gray-100 text-gray-800';
}

function getPriorityName($priority) {
    $priorities = [
        'low' => 'منخفضة',
        'medium' => 'متوسطة',
        'high' => 'عالية',
        'urgent' => 'عاجلة'
    ];
    return $priorities[$priority] ?? $priority;
}

function getPriorityColor($priority) {
    $colors = [
        'low' => 'bg-green-100 text-green-800',
        'medium' => 'bg-yellow-100 text-yellow-800',
        'high' => 'bg-orange-100 text-orange-800',
        'urgent' => 'bg-red-100 text-red-800'
    ];
    return $colors[$priority] ?? 'bg-gray-100 text-gray-800';
}

function getProblemTypeName($type) {
    $types = [
        'not_charging' => 'لا يشحن',
        'low_efficiency' => 'كفاءة منخفضة',
        'error_code' => 'كود خطأ',
        'physical_damage' => 'تلف مادي',
        'noise' => 'صوت غير طبيعي',
        'overheating' => 'ارتفاع درجة الحرارة',
        'connection_issue' => 'مشكلة اتصال',
        'other' => 'أخرى'
    ];
    return $types[$type] ?? $type;
}

function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}

function formatDate($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return 'الآن';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "منذ $minutes دقيقة";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "منذ $hours ساعة";
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return "منذ $days يوم";
    } else {
        return date('Y/m/d', $timestamp);
    }
}

function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // Check if phone number is between 10-15 digits
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

function maskPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) >= 10) {
        return substr($phone, 0, 3) . '***' . substr($phone, -3);
    }
    return $phone;
}

function maskEmail($email) {
    $parts = explode('@', $email);
    if (count($parts) === 2) {
        $name = $parts[0];
        $domain = $parts[1];
        $maskedName = substr($name, 0, 2) . '***';
        return $maskedName . '@' . $domain;
    }
    return $email;
}

function getClientIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function isValidJSON($string) {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

function highlightSearchTerm($text, $term) {
    if (empty($term)) {
        return $text;
    }
    $highlight = '<span class="bg-yellow-200">$0</span>';
    return preg_replace('/' . preg_quote($term, '/') . '/i', $highlight, $text);
}

function getMonthName($month) {
    $months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
    ];
    return $months[$month] ?? $month;
}

function getDayName($day) {
    $days = [
        0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء',
        4 => 'الخميس', 5 => 'الجمعة', 6 => 'السبت'
    ];
    return $days[$day] ?? $day;
}

function calculateAge($birthDate) {
    $birth = new DateTime($birthDate);
    $now = new DateTime();
    $age = $now->diff($birth);
    return $age->y;
}

function isWeekend($date) {
    $dayOfWeek = date('w', strtotime($date));
    return $dayOfWeek == 5 || $dayOfWeek == 6; // Friday or Saturday
}

function getWorkingDays($startDate, $endDate) {
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end);
    
    $workingDays = 0;
    foreach ($period as $day) {
        if (!isWeekend($day->format('Y-m-d'))) {
            $workingDays++;
        }
    }
    
    return $workingDays;
}

function sanitizeFileName($filename) {
    // Remove special characters
    $filename = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $filename);
    // Remove multiple underscores
    $filename = preg_replace('/_+/', '_', $filename);
    // Remove leading/trailing underscores
    $filename = trim($filename, '_');
    return $filename;
}

function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

function isImageFile($filename) {
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    return in_array(getFileExtension($filename), $imageExtensions);
}

function isVideoFile($filename) {
    $videoExtensions = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm'];
    return in_array(getFileExtension($filename), $videoExtensions);
}

function isAudioFile($filename) {
    $audioExtensions = ['mp3', 'wav', 'ogg', 'm4a', 'flac'];
    return in_array(getFileExtension($filename), $audioExtensions);
}

function isDocumentFile($filename) {
    $documentExtensions = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'];
    return in_array(getFileExtension($filename), $documentExtensions);
}

function createThumbnail($source, $destination, $width = 150, $height = 150) {
    if (!file_exists($source)) {
        return false;
    }
    
    $extension = getFileExtension($source);
    
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'png':
            $image = imagecreatefrompng($source);
            break;
        case 'gif':
            $image = imagecreatefromgif($source);
            break;
        default:
            return false;
    }
    
    if (!$image) {
        return false;
    }
    
    $originalWidth = imagesx($image);
    $originalHeight = imagesy($image);
    
    // Calculate new dimensions while maintaining aspect ratio
    $ratio = min($width / $originalWidth, $height / $originalHeight);
    $newWidth = round($originalWidth * $ratio);
    $newHeight = round($originalHeight * $ratio);
    
    // Create thumbnail
    $thumbnail = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency
    if ($extension == 'png' || $extension == 'gif') {
        imagecolortransparent($thumbnail, imagecolorallocatealpha($thumbnail, 0, 0, 0, 127));
        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
    }
    
    imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
    
    // Save thumbnail
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($thumbnail, $destination, 85);
            break;
        case 'png':
            imagepng($thumbnail, $destination, 9);
            break;
        case 'gif':
            imagegif($thumbnail, $destination);
            break;
    }
    
    // Free memory
    imagedestroy($image);
    imagedestroy($thumbnail);
    
    return true;
}

function generateQRCode($data, $size = 200) {
    // This would require a QR code library
    // For now, return a placeholder
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
}

function generateBarcode($data, $type = 'code128') {
    // This would require a barcode library
    // For now, return a placeholder
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
}

function formatCurrency($amount, $currency = 'YER') {
    return number_format($amount, 0) . ' ' . $currency;
}

function convertCurrency($amount, $fromCurrency, $toCurrency) {
    // This would require a currency conversion API
    // For now, return the same amount
    return $amount;
}

function getWeatherInfo($city) {
    // This would require a weather API
    // For now, return dummy data
    return [
        'temperature' => 25,
        'condition' => 'sunny',
        'humidity' => 60,
        'wind_speed' => 10
    ];
}

function getExchangeRate($fromCurrency, $toCurrency) {
    // This would require an exchange rate API
    // For now, return 1:1 ratio
    return 1;
}

function sendSMS($phone, $message) {
    // This would require an SMS gateway API
    // For now, return true (simulated success)
    return true;
}

function sendEmail($to, $subject, $body, $attachments = []) {
    // This would require an email library
    // For now, return true (simulated success)
    return true;
}

function generatePDF($content, $filename = 'document.pdf') {
    // This would require a PDF library
    // For now, return true (simulated success)
    return true;
}

function readPDF($filename) {
    // This would require a PDF library
    // For now, return empty string
    return '';
}

function compressImage($source, $destination, $quality = 75) {
    $info = getimagesize($source);
    
    if ($info['mime'] == 'image/jpeg') {
        $image = imagecreatefromjpeg($source);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
    } elseif ($info['mime'] == 'image/gif') {
        $image = imagecreatefromgif($source);
    } else {
        return false;
    }
    
    imagejpeg($image, $destination, $quality);
    imagedestroy($image);
    
    return true;
}

function watermarkImage($source, $watermark, $destination, $position = 'bottom-right') {
    $image = imagecreatefromstring(file_get_contents($source));
    $watermark = imagecreatefromstring(file_get_contents($watermark));
    
    $imageWidth = imagesx($image);
    $imageHeight = imagesy($image);
    $watermarkWidth = imagesx($watermark);
    $watermarkHeight = imagesy($watermark);
    
    switch ($position) {
        case 'top-left':
            $x = 0;
            $y = 0;
            break;
        case 'top-right':
            $x = $imageWidth - $watermarkWidth;
            $y = 0;
            break;
        case 'bottom-left':
            $x = 0;
            $y = $imageHeight - $watermarkHeight;
            break;
        case 'bottom-right':
        default:
            $x = $imageWidth - $watermarkWidth;
            $y = $imageHeight - $watermarkHeight;
            break;
    }
    
    imagecopy($image, $watermark, $x, $y, 0, 0, $watermarkWidth, $watermarkHeight);
    
    $extension = pathinfo($source, PATHINFO_EXTENSION);
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($image, $destination, 85);
            break;
        case 'png':
            imagepng($image, $destination, 9);
            break;
        case 'gif':
            imagegif($image, $destination);
            break;
    }
    
    imagedestroy($image);
    imagedestroy($watermark);
    
    return true;
}

function cropImage($source, $destination, $x, $y, $width, $height) {
    $image = imagecreatefromstring(file_get_contents($source));
    
    $cropped = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);
    
    if ($cropped !== false) {
        $extension = pathinfo($source, PATHINFO_EXTENSION);
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                imagejpeg($cropped, $destination, 85);
                break;
            case 'png':
                imagepng($cropped, $destination, 9);
                break;
            case 'gif':
                imagegif($cropped, $destination);
                break;
        }
        imagedestroy($cropped);
    }
    
    imagedestroy($image);
    
    return $cropped !== false;
}

function rotateImage($source, $destination, $angle) {
    $image = imagecreatefromstring(file_get_contents($source));
    
    $rotated = imagerotate($image, $angle, 0);
    
    $extension = pathinfo($source, PATHINFO_EXTENSION);
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($rotated, $destination, 85);
            break;
        case 'png':
            imagepng($rotated, $destination, 9);
            break;
        case 'gif':
            imagegif($rotated, $destination);
            break;
    }
    
    imagedestroy($image);
    imagedestroy($rotated);
    
    return true;
}

function resizeImage($source, $destination, $width, $height, $maintainAspectRatio = true) {
    $image = imagecreatefromstring(file_get_contents($source));
    
    $originalWidth = imagesx($image);
    $originalHeight = imagesy($image);
    
    if ($maintainAspectRatio) {
        $ratio = min($width / $originalWidth, $height / $originalHeight);
        $newWidth = round($originalWidth * $ratio);
        $newHeight = round($originalHeight * $ratio);
    } else {
        $newWidth = $width;
        $newHeight = $height;
    }
    
    $resized = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency
    $extension = pathinfo($source, PATHINFO_EXTENSION);
    if ($extension == 'png' || $extension == 'gif') {
        imagecolortransparent($resized, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
    }
    
    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
    
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($resized, $destination, 85);
            break;
        case 'png':
            imagepng($resized, $destination, 9);
            break;
        case 'gif':
            imagegif($resized, $destination);
            break;
    }
    
    imagedestroy($image);
    imagedestroy($resized);
    
    return true;
}

function getImageInfo($filename) {
    if (!file_exists($filename)) {
        return false;
    }
    
    $info = getimagesize($filename);
    if (!$info) {
        return false;
    }
    
    return [
        'width' => $info[0],
        'height' => $info[1],
        'type' => $info[2],
        'mime' => $info['mime'],
        'size' => filesize($filename)
    ];
}

function optimizeImage($source, $destination, $quality = 85) {
    $info = getimagesize($source);
    
    switch ($info['mime']) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            imagejpeg($image, $destination, $quality);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            imagepng($image, $destination, 9);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            imagegif($image, $destination);
            break;
        default:
            return false;
    }
    
    imagedestroy($image);
    return true;
}

function createImageFromText($text, $width = 400, $height = 200, $backgroundColor = [255, 255, 255], $textColor = [0, 0, 0]) {
    $image = imagecreatetruecolor($width, $height);
    
    $bgColor = imagecolorallocate($image, $backgroundColor[0], $backgroundColor[1], $backgroundColor[2]);
    $fgColor = imagecolorallocate($image, $textColor[0], $textColor[1], $textColor[2]);
    
    imagefill($image, 0, 0, $bgColor);
    
    // Calculate text position
    $fontSize = 5;
    $textWidth = imagefontwidth($fontSize) * strlen($text);
    $textHeight = imagefontheight($fontSize);
    
    $x = ($width - $textWidth) / 2;
    $y = ($height - $textHeight) / 2;
    
    imagestring($image, $fontSize, $x, $y, $text, $fgColor);
    
    return $image;
}

function convertImageFormat($source, $destination, $format = 'jpeg') {
    $image = imagecreatefromstring(file_get_contents($source));
    
    switch ($format) {
        case 'jpeg':
        case 'jpg':
            imagejpeg($image, $destination, 85);
            break;
        case 'png':
            imagepng($image, $destination, 9);
            break;
        case 'gif':
            imagegif($image, $destination);
            break;
        case 'webp':
            imagewebp($image, $destination, 85);
            break;
        default:
            return false;
    }
    
    imagedestroy($image);
    return true;
}

function getDominantColor($imagePath) {
    $image = imagecreatefromstring(file_get_contents($imagePath));
    $width = imagesx($image);
    $height = imagesy($image);
    
    $colors = [];
    for ($x = 0; $x < $width; $x += 10) {
        for ($y = 0; $y < $height; $y += 10) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            
            $colorKey = "$r,$g,$b";
            $colors[$colorKey] = ($colors[$colorKey] ?? 0) + 1;
        }
    }
    
    arsort($colors);
    $dominantColor = array_key_first($colors);
    list($r, $g, $b) = explode(',', $dominantColor);
    
    imagedestroy($image);
    
    return ['r' => $r, 'g' => $g, 'b' => $b];
}

function calculateImageHash($imagePath) {
    $image = imagecreatefromstring(file_get_contents($imagePath));
    $width = imagesx($image);
    $height = imagesy($image);
    
    // Resize to 8x8
    $resized = imagecreatetruecolor(8, 8);
    imagecopyresampled($resized, $image, 0, 0, 0, 0, 8, 8, $width, $height);
    
    // Convert to grayscale
    $gray = [];
    for ($x = 0; $x < 8; $x++) {
        for ($y = 0; $y < 8; $y++) {
            $rgb = imagecolorat($resized, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $gray[] = round(0.299 * $r + 0.587 * $g + 0.114 * $b);
        }
    }
    
    // Calculate average
    $average = array_sum($gray) / count($gray);
    
    // Create hash
    $hash = '';
    foreach ($gray as $value) {
        $hash .= ($value >= $average) ? '1' : '0';
    }
    
    imagedestroy($image);
    imagedestroy($resized);
    
    return $hash;
}

function compareImages($image1, $image2) {
    $hash1 = calculateImageHash($image1);
    $hash2 = calculateImageHash($image2);
    
    $difference = 0;
    for ($i = 0; $i < strlen($hash1); $i++) {
        if ($hash1[$i] != $hash2[$i]) {
            $difference++;
        }
    }
    
    return $difference;
}

function detectFaces($imagePath) {
    // This would require a face detection library
    // For now, return empty array
    return [];
}

function applyFilter($imagePath, $filter) {
    $image = imagecreatefromstring(file_get_contents($imagePath));
    
    switch ($filter) {
        case 'grayscale':
            imagefilter($image, IMG_FILTER_GRAYSCALE);
            break;
        case 'sepia':
            imagefilter($image, IMG_FILTER_GRAYSCALE);
            imagefilter($image, IMG_FILTER_COLORIZE, 100, 50, 0);
            break;
        case 'negate':
            imagefilter($image, IMG_FILTER_NEGATE);
            break;
        case 'brightness':
            imagefilter($image, IMG_FILTER_BRIGHTNESS, 50);
            break;
        case 'contrast':
            imagefilter($image, IMG_FILTER_CONTRAST, -50);
            break;
        case 'blur':
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
            break;
        case 'sharpen':
            imagefilter($image, IMG_FILTER_MEAN_REMOVAL);
            break;
        case 'emboss':
            imagefilter($image, IMG_FILTER_EMBOSS);
            break;
        case 'edge':
            imagefilter($image, IMG_FILTER_EDGEDETECT);
            break;
        default:
            return false;
    }
    
    $extension = pathinfo($imagePath, PATHINFO_EXTENSION);
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($image, $imagePath, 85);
            break;
        case 'png':
            imagepng($image, $imagePath, 9);
            break;
        case 'gif':
            imagegif($image, $imagePath);
            break;
    }
    
    imagedestroy($image);
    
    return true;
}
?>