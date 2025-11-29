<?php
// install.php - مثبت النظام الشامل والمحدث
// يقوم بإنشاء قاعدة البيانات، الجداول، والمستخدمين الافتراضيين بتشفير آمن

$dbFile = __DIR__ . '/supportops_data.db';
$message = "";
$status = "info"; // info, success, error

// 1. إنشاء المجلدات الضرورية
$dirs = [
    __DIR__ . '/uploads',
    __DIR__ . '/uploads/avatars',
    __DIR__ . '/backups'
];

foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0755, true)) {
            $message .= "✅ تم إنشاء المجلد: " . basename($dir) . "<br>";
        }
    }
}

// 2. التحقق من قاعدة البيانات
if (file_exists($dbFile) && !isset($_GET['force'])) {
    $status = "warning";
    $message .= "⚠️ قاعدة البيانات موجودة بالفعل.<br>";
    $message .= "إذا كنت ترغب في إعادة التثبيت (سيتم حذف البيانات القديمة)، <a href='?force=1' class='text-red-600 underline'>اضغط هنا</a>.";
} else {
    try {
        if (file_exists($dbFile)) {
            unlink($dbFile); // حذف القديمة عند الإجبار
        }
        
        $pdo = new PDO("sqlite:" . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // تفعيل المفاتيح الأجنبية
        $pdo->exec("PRAGMA foreign_keys = ON");

        // 3. إنشاء الجداول
        $sql = <<<SQL
        -- جدول الإعدادات
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT,
            description TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );

        -- جدول المستخدمين
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL CHECK (role IN ('admin', 'support', 'field')),
            full_name TEXT,
            email TEXT,
            phone TEXT,
            avatar TEXT,
            is_active INTEGER DEFAULT 1,
            last_login TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );

        -- جدول العملاء
        CREATE TABLE IF NOT EXISTS clients (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            phone TEXT,
            email TEXT,
            address TEXT,
            city TEXT,
            notes TEXT,
            is_active INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );

        -- جدول أنواع الأجهزة (جديد)
        CREATE TABLE IF NOT EXISTS device_types (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            type_name TEXT NOT NULL UNIQUE, -- e.g. battery
            display_name TEXT NOT NULL,     -- e.g. بطارية
            models TEXT,                    -- JSON array of models
            is_active INTEGER DEFAULT 1,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );

        -- جدول الأصول
        CREATE TABLE IF NOT EXISTS assets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            type TEXT NOT NULL,
            brand TEXT,
            model TEXT,
            serial_number TEXT,
            capacity TEXT,
            qty INTEGER DEFAULT 1,
            status TEXT DEFAULT 'active',
            installation_date TEXT,
            warranty_end TEXT,
            notes TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
        );

        -- جدول التذاكر
        CREATE TABLE IF NOT EXISTS tickets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ticket_number TEXT UNIQUE NOT NULL,
            client_id INTEGER NOT NULL,
            subject TEXT NOT NULL,
            description TEXT,
            status TEXT DEFAULT 'open',
            priority TEXT DEFAULT 'medium',
            device_type TEXT,
            device_model TEXT,
            device_serial TEXT,
            problem_type TEXT,
            assigned_to INTEGER,
            created_by INTEGER NOT NULL,
            estimated_cost REAL DEFAULT 0,
            actual_cost REAL DEFAULT 0,
            file_urls TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
            closed_at TEXT,
            FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id)
        );

        -- جدول ملاحظات التذاكر
        CREATE TABLE IF NOT EXISTS ticket_notes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ticket_id INTEGER NOT NULL,
            user_id INTEGER,
            note TEXT NOT NULL,
            note_type TEXT DEFAULT 'internal', -- internal, external, technical
            is_internal INTEGER DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );

        -- جدول الزيارات الميدانية
        CREATE TABLE IF NOT EXISTS visits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ticket_id INTEGER NOT NULL,
            engineer_id INTEGER NOT NULL,
            visit_date TEXT NOT NULL,
            visit_time TEXT,
            status TEXT DEFAULT 'scheduled',
            report TEXT,
            photos TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
            FOREIGN KEY (engineer_id) REFERENCES users(id)
        );

        -- جدول قاعدة المعرفة
        CREATE TABLE IF NOT EXISTS knowledge_base (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            category TEXT,
            tags TEXT,
            is_public INTEGER DEFAULT 0,
            view_count INTEGER DEFAULT 0,
            created_by INTEGER,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id)
        );
        
        -- جدول FTS للبحث السريع في المعرفة
        CREATE VIRTUAL TABLE IF NOT EXISTS knowledge_fts USING fts5(title, content, content='knowledge_base', content_rowid='id');

        -- جدول الإشعارات
        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL,
            title TEXT NOT NULL,
            message TEXT,
            related_id INTEGER,
            related_type TEXT,
            is_read INTEGER DEFAULT 0,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
SQL;
        
        // تنفيذ إنشاء الجداول (نقسمها لأوامر منفصلة لتجنب أخطاء السائق)
        $statements = explode(';', $sql);
        foreach ($statements as $stmt) {
            if (trim($stmt)) {
                $pdo->exec($stmt);
            }
        }
        
        // 4. إدخال البيانات الافتراضية
        
        // المستخدمين (كلمة المرور الافتراضية للكل: 123456 أو admin123 حسب المسمى)
        // سيتم استخدام password_hash لضمان التوافق مع login.php
        $passwordAdmin = password_hash('admin123', PASSWORD_DEFAULT);
        $passwordSupport = password_hash('support123', PASSWORD_DEFAULT);
        $passwordEng = password_hash('engineer123', PASSWORD_DEFAULT);
        
        $usersSql = "INSERT INTO users (username, password_hash, role, full_name, email) VALUES 
            ('admin', '$passwordAdmin', 'admin', 'مدير النظام', 'admin@supportops.com'),
            ('support', '$passwordSupport', 'support', 'مأمور الدعم', 'support@supportops.com'),
            ('engineer', '$passwordEng', 'field', 'مهندس ميداني 1', 'eng@supportops.com')";
        $pdo->exec($usersSql);
        
        // الإعدادات الافتراضية
        $settingsSql = "INSERT OR IGNORE INTO settings (key, value, description) VALUES 
            ('company_name', 'مؤسسة القطاع', 'اسم الشركة'),
            ('ticket_prefix', 'TKT', 'بادئة التذاكر'),
            ('default_priority', 'medium', 'الأولوية الافتراضية'),
            ('enable_audio_recording', '1', 'تفعيل الصوت'),
            ('version', '2.0', 'الإصدار')";
        $pdo->exec($settingsSql);
        
        // أنواع الأجهزة الافتراضية
        $deviceTypesSql = "INSERT INTO device_types (type_name, display_name, models) VALUES 
            ('battery', 'بطارية', '[\"Pylontech US2000\", \"Pylontech US3000\", \"Gell 200Ah\"]'),
            ('inverter', 'عاكس', '[\"Voltronic 5KW\", \"Growatt 5KW\", \"Deye 8KW\"]'),
            ('panel', 'لوح شمسي', '[\"Jinko 550W\", \"Longi 450W\"]')";
        $pdo->exec($deviceTypesSql);

        $status = "success";
        $message .= "✅ تم إنشاء الجداول بنجاح.<br>";
        $message .= "✅ تم إضافة المستخدمين الافتراضيين.<br>";
        $message .= "✅ تم تهيئة الإعدادات الأساسية.<br>";
        
    } catch (PDOException $e) {
        $status = "error";
        $message .= "❌ خطأ في قاعدة البيانات: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تثبيت النظام</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Tajawal', sans-serif; }</style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-xl shadow-2xl overflow-hidden">
        <div class="p-6 text-center border-b bg-gray-50">
            <h1 class="text-2xl font-bold text-gray-800">مثبت نظام SupportOps</h1>
        </div>
        
        <div class="p-8">
            <?php if ($status === 'success'): ?>
                <div class="mb-6 text-center">
                    <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                        ✓
                    </div>
                    <h2 class="text-xl font-bold text-green-700 mb-2">تم التثبيت بنجاح!</h2>
                    <div class="text-sm text-gray-600 text-right bg-gray-50 p-4 rounded-lg border">
                        <?php echo $message; ?>
                    </div>
                </div>
                
                <div class="bg-blue-50 p-4 rounded-lg mb-6 text-right text-sm">
                    <p class="font-bold text-blue-800 mb-2">بيانات الدخول:</p>
                    <ul class="space-y-1 text-blue-700">
                        <li>المدير: <strong>admin</strong> / <strong>admin123</strong></li>
                        <li>الدعم: <strong>support</strong> / <strong>support123</strong></li>
                        <li>المهندس: <strong>engineer</strong> / <strong>engineer123</strong></li>
                    </ul>
                </div>
                
                <a href="login.php" class="block w-full bg-blue-600 text-white text-center py-3 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    انتقال لصفحة الدخول
                </a>
            <?php elseif ($status === 'warning'): ?>
                <div class="text-center mb-6">
                    <div class="text-orange-500 text-5xl mb-4">⚠️</div>
                    <div class="text-gray-700"><?php echo $message; ?></div>
                </div>
                <a href="index.php" class="block w-full bg-gray-600 text-white text-center py-3 rounded-lg hover:bg-gray-700 transition">
                    الذهاب للصفحة الرئيسية
                </a>
            <?php else: ?>
                <div class="text-center mb-6">
                    <div class="text-red-500 text-5xl mb-4">✕</div>
                    <div class="text-red-600 font-bold mb-2">فشل التثبيت</div>
                    <div class="text-sm text-gray-600 bg-red-50 p-3 rounded text-right"><?php echo $message; ?></div>
                </div>
                <button onclick="location.reload()" class="block w-full bg-gray-600 text-white text-center py-3 rounded-lg hover:bg-gray-700 transition">
                    إعادة المحاولة
                </button>
            <?php endif; ?>
        </div>
        
        <div class="bg-gray-50 p-4 text-center text-xs text-gray-500 border-t">
            مؤسسة القطاع لتقنية الطاقة &copy; <?php echo date('Y'); ?>
        </div>
    </div>
</body>
</html>
<?php
// ملاحظة أمنية: في بيئة الإنتاج، قم بإزالة التعليق عن السطر التالي لحذف ملف التثبيت
// unlink(__FILE__); 
?>