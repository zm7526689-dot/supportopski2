<?php
// config/database.php - Database configuration and connection

function getDatabaseConnection() {
    $dbFile = __DIR__ . '/../supportops_data.db';

    // ✅ Environment validation for PDO + SQLite
    if (!class_exists('PDO')) {
        die("❌ خطأ في إعداد الخادم: امتداد PDO غير متوفر. يرجى تفعيله من لوحة التحكم في الاستضافة أو التواصل مع مزود الخدمة.");
    }
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        die("❌ خطأ في إعداد الخادم: امتداد PDO SQLite غير مفعّل. يرجى تفعيل pdo_sqlite أو طلب دعم الاستضافة.");
    }

    
    if (!file_exists($dbFile)) {
        // Try to create database if it doesn't exist
        try {
            $db = new PDO("sqlite:" . $dbFile);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
        // Create basic tables if they don't exist
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL CHECK (role IN ('admin', 'support', 'field')),
  full_name TEXT,
  email TEXT,
  phone TEXT,
  is_active INTEGER DEFAULT 1,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  last_login TEXT
);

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

CREATE TABLE IF NOT EXISTS assets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  client_id INTEGER NOT NULL,
  type TEXT NOT NULL,
  brand TEXT,
  model TEXT,
  serial_number TEXT,
  capacity TEXT,
  installation_date TEXT,
  warranty_end TEXT,
  qty INTEGER DEFAULT 1,
  status TEXT DEFAULT 'active',
  notes TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tickets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ticket_number TEXT UNIQUE NOT NULL,
  client_id INTEGER NOT NULL,
  device_type TEXT,
  device_model TEXT,
  device_serial TEXT,
  problem_type TEXT,
  priority TEXT DEFAULT 'medium',
  subject TEXT NOT NULL,
  description TEXT,
  status TEXT DEFAULT 'open',
  assigned_to INTEGER,
  created_by INTEGER NOT NULL,
  file_urls TEXT,
  audio_notes TEXT,
  estimated_cost REAL,
  actual_cost REAL,
  resolution_notes TEXT,
  closed_at TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS ticket_notes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ticket_id INTEGER NOT NULL,
  user_id INTEGER NOT NULL,
  note TEXT NOT NULL,
  is_internal INTEGER DEFAULT 1,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS knowledge_base (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  content TEXT,
  category TEXT,
  tags TEXT,
  is_public INTEGER DEFAULT 0,
  view_count INTEGER DEFAULT 0,
  created_by INTEGER NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  type TEXT NOT NULL,
  title TEXT NOT NULL,
  message TEXT,
  related_id INTEGER,
  related_type TEXT,
  is_read INTEGER DEFAULT 0,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
  key TEXT PRIMARY KEY,
  value TEXT,
  description TEXT,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

-- Insert default users if table is empty
-- Default users will be inserted in PHP after the tables are created.  Leaving this
-- INSERT here would store insecure, legacy SHA‑256 password hashes.  See
-- getDatabaseConnection() below for the new insertion logic.

-- Insert default settings
INSERT OR IGNORE INTO settings (key, value, description) VALUES 
('company_name', 'مؤسسة القطاع لتقنية الطاقة', 'اسم الشركة'),
('version', '2.0', 'إصدار النظام');
SQL;
            
            $db->exec($sql);

            // After creating the schema ensure there is at least one default user.  We
            // avoid storing static SHA‑256 hashes in the SQL definition and
            // instead compute secure password_hash() values at runtime.  This
            // block executes only if the users table is empty.  Note that you
            // should remove or change these credentials in a production system.
            $checkUserCount = $db->query("SELECT COUNT(*) as cnt FROM users");
            $countRow = $checkUserCount->fetch();
            if ((int)$countRow['cnt'] === 0) {
                $defaultUsers = [
                    [
                        'username'    => 'admin',
                        'password'    => 'admin123',
                        'role'        => 'admin',
                        'full_name'   => 'مدير النظام',
                        'email'       => 'admin@supportops.com',
                        'phone'       => '+967777777777'
                    ],
                    [
                        'username'    => 'support1',
                        'password'    => 'support123',
                        'role'        => 'support',
                        'full_name'   => 'أحمد الداعم الفني',
                        'email'       => 'support1@supportops.com',
                        'phone'       => '+967711111111'
                    ],
                    [
                        'username'    => 'engineer1',
                        'password'    => 'engineer123',
                        'role'        => 'field',
                        'full_name'   => 'محمد المهندس الميداني',
                        'email'       => 'engineer1@supportops.com',
                        'phone'       => '+967733333333'
                    ]
                ];
                $userInsert = $db->prepare("INSERT INTO users (username, password_hash, role, full_name, email, phone) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($defaultUsers as $user) {
                    $hash = password_hash($user['password'], PASSWORD_DEFAULT);
                    $userInsert->execute([
                        $user['username'],
                        $hash,
                        $user['role'],
                        $user['full_name'],
                        $user['email'],
                        $user['phone']
                    ]);
                }
            }

            // Create indexes for better performance
            $indexes = <<<SQL
CREATE INDEX IF NOT EXISTS idx_tickets_client_id ON tickets(client_id);
CREATE INDEX IF NOT EXISTS idx_tickets_assigned_to ON tickets(assigned_to);
CREATE INDEX IF NOT EXISTS idx_tickets_status ON tickets(status);
CREATE INDEX IF NOT EXISTS idx_tickets_created_at ON tickets(created_at);
CREATE INDEX IF NOT EXISTS idx_assets_client_id ON assets(client_id);
CREATE INDEX IF NOT EXISTS idx_ticket_notes_ticket_id ON ticket_notes(ticket_id);
CREATE INDEX IF NOT EXISTS idx_notifications_user_id ON notifications(user_id);
SQL;
            $db->exec($indexes);
            
        } catch (Exception $e) {
            die("❌ خطأ في إنشاء قاعدة البيانات: " . $e->getMessage());
        }
    }
    
    try {
        $pdo = new PDO("sqlite:" . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (Exception $e) {
        die("❌ خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
    }
}

function generateTicketNumber() {
    $year = date('Y');
    $month = date('m');
    $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return "TKT{$year}{$month}{$random}";
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function showNotification($message, $type = 'success') {
    $colors = [
        'success' => 'bg-green-100 border-green-400 text-green-700',
        'error' => 'bg-red-100 border-red-400 text-red-700',
        'warning' => 'bg-yellow-100 border-yellow-400 text-yellow-700',
        'info' => 'bg-blue-100 border-blue-400 text-blue-700'
    ];
    
    $color = $colors[$type] ?? $colors['success'];
    
    return "
    <div class='fixed top-4 right-4 z-50'>
        <div class='{$color} px-4 py-3 rounded-lg border shadow-lg' role='alert'>
            <span class='block sm:inline'>{$message}</span>
            <button onclick='this.parentElement.parentElement.remove()' class='absolute top-0 bottom-0 right-0 px-4 py-3'>
                <i class='fas fa-times'></i>
            </button>
        </div>
    </div>
    <script>
        setTimeout(() => {
            const notification = document.querySelector('.fixed.top-4.right-4');
            if (notification) {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }
        }, 3000);
    </script>
    ";
}
?>