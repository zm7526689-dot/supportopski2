<?php
// includes/header.php - Enhanced unified header with navigation
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/auth.php';

/*
 * Add a set of sensible security headers to every page.  These headers
 * mitigate a number of client‑side attacks including click‑jacking,
 * MIME‑type sniffing and cross‑site content injection.  If you choose
 * to adjust these values for your deployment you can modify them here.
 */
if (!headers_sent()) {
    // Prevent the page from being framed to avoid click‑jacking attacks
    header('X-Frame-Options: DENY');
    // Instruct the browser not to attempt MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    // Enforce a basic content security policy: allow resources only from the
    // same origin and approved CDNs used by this application.  You can add
    // additional domains (e.g. fonts.gstatic.com) as needed.  The use of
    // "https://" is intentional to restrict to HTTPS.
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com; style-src 'self' https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:;");
    // Disable referrer leaking across origins
    header('Referrer-Policy: no-referrer');
}

$currentPage = basename($_SERVER['PHP_SELF']);
$role = getCurrentUserRole();
$userName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'مستخدم';
$unreadNotifications = getUnreadNotificationsCount();

// Navigation items based on role
$navItems = [];

if (isAdmin()) {
    $navItems = [
        ['dashboard_admin.php', 'fas fa-tachometer-alt', 'لوحة التحكم'],
        ['manage_clients.php', 'fas fa-users', 'العملاء'],
        ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول'],
        ['manage_engineers.php', 'fas fa-users-cog', 'المهندسون'],
        ['reports.php', 'fas fa-chart-bar', 'التقارير'],
        ['knowledge.php', 'fas fa-book', 'قاعدة المعرفة']
    ];
} elseif (isSupport()) {
    $navItems = [
        ['dashboard_support.php', 'fas fa-tachometer-alt', 'لوحة التحكم'],
        ['manage_clients.php', 'fas fa-users', 'العملاء'],
        ['ticket_create.php', 'fas fa-plus-circle', 'تذكرة جديدة'],
        ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول'],
        ['knowledge.php', 'fas fa-book', 'قاعدة المعرفة']
    ];
} elseif (isFieldEngineer()) {
    $navItems = [
        ['dashboard_engineer.php', 'fas fa-tachometer-alt', 'لوحة التحكم'],
        ['engineer_report_submit.php', 'fas fa-file-alt', 'تقارير المهام'],
        ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول'],
        ['knowledge.php', 'fas fa-book', 'قاعدة المعرفة']
    ];
}

function isActivePage($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'نظام الدعم الفني'; ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Enhanced Features CSS -->
    <link rel="stylesheet" href="css/enhanced-features.css">
    <link rel="stylesheet" href="css/enhanced-icons.css">
    
    <!-- Custom Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Tajawal', sans-serif;
        }
        
        .nav-link {
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            transform: translateY(-1px);
        }
        
        .nav-link.active {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
        }
        
        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            right: 50%;
            transform: translateX(50%);
            width: 6px;
            height: 6px;
            background: #3b82f6;
            border-radius: 50%;
        }
        
        .notification-badge {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .mobile-menu {
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        
        .mobile-menu.active {
            transform: translateX(0);
        }
        
        .overlay {
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .overlay.active {
            opacity: 1;
            visibility: visible;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-lg border-b-2 border-blue-500 sticky top-0 z-40">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <!-- Logo and Company Name -->
                <div class="flex items-center space-x-4 space-x-reverse">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                        <i class="fas fa-tools text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-gray-800">مؤسسة القطاع</h1>
                        <p class="text-xs text-gray-500">نظام إدارة الدعم الفني</p>
                    </div>
                </div>
                
                <!-- Desktop Navigation -->
                <nav class="hidden md:flex items-center space-x-2 space-x-reverse">
                    <?php foreach ($navItems as $item): ?>
                        <a href="<?php echo $item[0]; ?>" 
                           class="nav-link px-4 py-2 rounded-lg text-sm font-medium <?php echo isActivePage($item[0]) ? 'active' : 'text-gray-600 hover:text-blue-600'; ?>">
                            <i class="<?php echo $item[1]; ?> ml-2"></i>
                            <?php echo $item[2]; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                
                <!-- User Menu -->
                <div class="flex items-center space-x-4 space-x-reverse">
                    <!-- Notifications -->
                    <div class="relative">
                        <button onclick="toggleNotifications()" class="relative p-2 text-gray-600 hover:text-blue-600 transition-colors">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($unreadNotifications > 0): ?>
                                <span class="notification-badge absolute -top-1 -left-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                                    <?php echo $unreadNotifications; ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Notifications Dropdown -->
                        <div id="notifications-dropdown" class="hidden absolute left-0 mt-2 w-80 bg-white rounded-lg shadow-xl border z-50">
                            <div class="p-4 border-b">
                                <h3 class="font-bold text-gray-800">الإشعارات</h3>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <?php
                                $notifications = getRecentNotifications(10);
                                if (empty($notifications)):
                                ?>
                                    <div class="p-4 text-center text-gray-500">
                                        <i class="fas fa-bell-slash text-2xl mb-2"></i>
                                        <p>لا توجد إشعارات جديدة</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notification): ?>
                                        <div class="p-4 border-b hover:bg-gray-50 <?php echo $notification['is_read'] ? 'opacity-60' : ''; ?>">
                                            <div class="flex items-start space-x-3 space-x-reverse">
                                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-info text-blue-600 text-sm"></i>
                                                </div>
                                                <div class="flex-1">
                                                    <h4 class="font-medium text-sm text-gray-800"><?php echo htmlspecialchars($notification['title']); ?></h4>
                                                    <?php if ($notification['message']): ?>
                                                        <p class="text-xs text-gray-600 mt-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                    <?php endif; ?>
                                                    <p class="text-xs text-gray-400 mt-1"><?php echo date('Y/m/d H:i', strtotime($notification['created_at'])); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="p-3 border-t">
                                <a href="notifications.php" class="text-sm text-blue-600 hover:text-blue-800">عرض كل الإشعارات</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Profile -->
                    <div class="relative">
                        <button onclick="toggleUserMenu()" class="flex items-center space-x-3 space-x-reverse p-2 rounded-lg hover:bg-gray-100 transition-colors">
                            <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-white text-sm"></i>
                            </div>
                            <div class="hidden md:block text-right">
                                <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500">
                                    <?php
                                    switch ($role) {
                                        case 'admin':
                                            echo 'مدير النظام';
                                            break;
                                        case 'support':
                                            echo 'دعم فني';
                                            break;
                                        case 'field':
                                            echo 'مهندس ميداني';
                                            break;
                                        default:
                                            echo 'مستخدم';
                                            break;
                                    }
                                    ?>
                                </p>
                            </div>
                        </button>
                        
                        <!-- User Dropdown -->
                        <div id="user-dropdown" class="hidden absolute left-0 mt-2 w-48 bg-white rounded-lg shadow-xl border z-50">
                            <div class="p-4 border-b">
                                <div class="flex items-center space-x-3 space-x-reverse">
                                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($userName); ?></h3>
                                        <p class="text-xs text-gray-500">
                                            <?php
                                            switch ($role) {
                                                case 'admin':
                                                    echo 'مدير النظام';
                                                    break;
                                                case 'support':
                                                    echo 'دعم فني';
                                                    break;
                                                case 'field':
                                                    echo 'مهندس ميداني';
                                                    break;
                                                default:
                                                    echo 'مستخدم';
                                                    break;
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="py-2">
                                <a href="profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-user-cog ml-2"></i>
                                    الملف الشخصي
                                </a>
                                <a href="settings.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-cog ml-2"></i>
                                    الإعدادات
                                </a>
                                <hr class="my-2">
                                <a href="logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <i class="fas fa-sign-out-alt ml-2"></i>
                                    تسجيل الخروج
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mobile Menu Button -->
                    <button onclick="toggleMobileMenu()" class="md:hidden p-2 text-gray-600 hover:text-blue-600">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Mobile Menu Overlay -->
    <div id="overlay" class="overlay fixed inset-0 bg-black bg-opacity-50 z-40"></div>
    
    <!-- Mobile Menu -->
    <div id="mobile-menu" class="mobile-menu fixed top-0 right-0 w-80 h-full bg-white shadow-xl z-50 overflow-y-auto">
        <div class="p-6">
            <!-- Mobile Menu Header -->
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-bold text-gray-800">القائمة</h2>
                <button onclick="toggleMobileMenu()" class="p-2 text-gray-600 hover:text-red-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <!-- Mobile Navigation -->
            <nav class="space-y-2">
                <?php foreach ($navItems as $item): ?>
                    <a href="<?php echo $item[0]; ?>" 
                       class="flex items-center space-x-3 space-x-reverse p-3 rounded-lg hover:bg-gray-100 <?php echo isActivePage($item[0]) ? 'bg-blue-50 text-blue-600 border-r-4 border-blue-500' : 'text-gray-700'; ?>">
                        <i class="<?php echo $item[1]; ?> w-5"></i>
                        <span><?php echo $item[2]; ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="container mx-auto px-4 py-6">

<script>
// Toggle notifications dropdown
function toggleNotifications() {
    const dropdown = document.getElementById('notifications-dropdown');
    const userDropdown = document.getElementById('user-dropdown');
    
    // Close user dropdown if open
    userDropdown.classList.add('hidden');
    
    dropdown.classList.toggle('hidden');
}

// Toggle user menu dropdown
function toggleUserMenu() {
    const dropdown = document.getElementById('user-dropdown');
    const notificationsDropdown = document.getElementById('notifications-dropdown');
    
    // Close notifications dropdown if open
    notificationsDropdown.classList.add('hidden');
    
    dropdown.classList.toggle('hidden');
}

// Toggle mobile menu
function toggleMobileMenu() {
    const mobileMenu = document.getElementById('mobile-menu');
    const overlay = document.getElementById('overlay');
    
    mobileMenu.classList.toggle('active');
    overlay.classList.toggle('active');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    const notificationsDropdown = document.getElementById('notifications-dropdown');
    const userDropdown = document.getElementById('user-dropdown');
    const notificationsButton = event.target.closest('[onclick="toggleNotifications()"]');
    const userButton = event.target.closest('[onclick="toggleUserMenu()"]');
    
    if (!notificationsButton && !notificationsDropdown.contains(event.target)) {
        notificationsDropdown.classList.add('hidden');
    }
    
    if (!userButton && !userDropdown.contains(event.target)) {
        userDropdown.classList.add('hidden');
    }
});

// Close mobile menu when clicking overlay
document.getElementById('overlay').addEventListener('click', function() {
    toggleMobileMenu();
});

// Auto-hide mobile menu on large screens
window.addEventListener('resize', function() {
    if (window.innerWidth >= 768) {
        document.getElementById('mobile-menu').classList.remove('active');
        document.getElementById('overlay').classList.remove('active');
    }
});
</script>

<!-- Enhanced Features JavaScript -->
<script src="js/enhanced-features.js"></script>