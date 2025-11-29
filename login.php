<?php
// login.php - Enhanced login page with security features
session_start();

// If user is already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: dashboard_admin.php");
            break;
        case 'support':
            header("Location: dashboard_support.php");
            break;
        case 'field':
            header("Location: dashboard_engineer.php");
            break;
        default:
            header("Location: dashboard.php");
            break;
    }
    exit;
}

// Include database configuration
require_once __DIR__ . '/config/database.php';
// Load security utilities for CSRF protection
require_once __DIR__ . '/includes/security.php';
// Load authentication helpers – required for loginUser() and permission checks
require_once __DIR__ . '/includes/auth.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token prior to processing credentials
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!Security::verifyCSRFToken($submittedToken)) {
        $error = 'رمز CSRF غير صالح. يرجى إعادة تحميل الصفحة والمحاولة مرة أخرى.';
    } else {
        // Sanitize user input.  We intentionally avoid trimming passwords –
        // leading/trailing spaces may be significant.
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Basic validation
        if ($username === '' || $password === '') {
            $error = 'يرجى إدخال اسم المستخدم وكلمة المرور';
        } else {
            // Attempt login using the authentication helper.  This function
            // transparently handles both legacy SHA‑256 and modern password_hash()
            // digests as well as updating the stored hash where appropriate.
            if (loginUser($username, $password)) {
                // Prevent session fixation by regenerating the ID after authentication
                session_regenerate_id(true);
                // Redirect based on role
                switch ($_SESSION['role']) {
                    case 'admin':
                        header("Location: dashboard_admin.php");
                        break;
                    case 'support':
                        header("Location: dashboard_support.php");
                        break;
                    case 'field':
                        header("Location: dashboard_engineer.php");
                        break;
                    default:
                        header("Location: dashboard.php");
                        break;
                }
                exit;
            } else {
                // Invalid credentials; do not reveal which field was wrong
                $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام الدعم الفني</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .form-input {
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .login-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        
        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        
        .shape:nth-child(1) {
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .shape:nth-child(2) {
            top: 20%;
            right: 10%;
            animation-delay: 2s;
        }
        
        .shape:nth-child(3) {
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .error-shake {
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <!-- Floating Background Shapes -->
    <div class="floating-shapes">
        <div class="shape w-20 h-20 bg-white rounded-full"></div>
        <div class="shape w-16 h-16 bg-white rounded-lg"></div>
        <div class="shape w-24 h-24 bg-white rounded-full"></div>
    </div>
    
    <!-- Login Card -->
    <div class="login-card rounded-2xl shadow-2xl w-full max-w-md p-8">
        <!-- Logo Section -->
        <div class="text-center mb-8">
            <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-tools text-white text-2xl" aria-hidden="true"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">مؤسسة القطاع</h1>
            <p class="text-gray-600 text-sm">نظام إدارة الدعم الفني</p>
            <div class="w-16 h-1 bg-gradient-to-r from-blue-500 to-purple-600 mx-auto mt-3"></div>
        </div>
        
        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="error-shake bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle ml-2" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" class="space-y-6" aria-label="تسجيل الدخول">
            <?php // CSRF token to prevent cross-site request forgery ?>
            <input type="hidden" name="csrf_token" value="<?php echo Security::generateCSRFToken(); ?>">
            <!-- Username Field -->
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-user ml-1" aria-hidden="true"></i> اسم المستخدم
                </label>
                <div class="relative">
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?php echo htmlspecialchars($username); ?>"
                        class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="أدخل اسم المستخدم"
                        required
                        autofocus
                        autocomplete="username"
                    >
                    <div class="absolute left-3 top-3 text-gray-400">
                        <i class="fas fa-user" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
            
            <!-- Password Field -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-lock ml-1" aria-hidden="true"></i> كلمة المرور
                </label>
                <div class="relative">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="أدخل كلمة المرور"
                        required
                        autocomplete="current-password"
                    >
                    <div class="absolute left-3 top-3 text-gray-400">
                        <i class="fas fa-lock" aria-hidden="true"></i>
                    </div>
                    <button 
                        type="button" 
                        class="absolute right-3 top-3 text-gray-400 hover:text-gray-600"
                        onclick="togglePassword()"
                        aria-label="إظهار كلمة المرور"
                    >
                        <i class="fas fa-eye" id="eye-icon" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            
            <!-- Remember Me -->
            <div class="flex items-center">
                <input type="checkbox" id="remember" name="remember" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="remember" class="mr-2 text-sm text-gray-600">تذكرني</label>
            </div>
            
            <!-- Login Button -->
            <button 
                type="submit" 
                class="login-btn w-full text-white py-3 px-4 rounded-lg font-medium shadow-lg"
                aria-label="تسجيل الدخول"
            >
                <i class="fas fa-sign-in-alt ml-2" aria-hidden="true"></i>
                تسجيل الدخول
            </button>
        </form>
        
        <!-- Demo Accounts -->
        <div class="mt-8 pt-6 border-t border-gray-200">
            <p class="text-xs text-gray-500 text-center mb-4">حسابات تجريبية</p>
            <div class="grid grid-cols-1 gap-2 text-xs">
                <div class="bg-gray-50 p-2 rounded text-center">
                    <strong>مدير:</strong> admin / admin123
                </div>
                <div class="bg-gray-50 p-2 rounded text-center">
                    <strong>دعم فني:</strong> support1 / support123
                </div>
                <div class="bg-gray-50 p-2 rounded text-center">
                    <strong>مهندس ميداني:</strong> engineer1 / engineer123
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-6 text-center">
            <p class="text-xs text-gray-500">
                © 2024 مؤسسة القطاع - نظام إدارة الدعم الفني
            </p>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
        
        // Auto-hide error message after 5 seconds
        <?php if ($error): ?>
        setTimeout(() => {
            const errorDiv = document.querySelector('.error-shake');
            if (errorDiv) {
                errorDiv.style.opacity = '0';
                setTimeout(() => errorDiv.remove(), 300);
            }
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>
