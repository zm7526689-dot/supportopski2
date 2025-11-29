<?php
// includes/bottom_nav.php - Enhanced bottom navigation for mobile devices

$currentPage = basename($_SERVER['PHP_SELF']);
$role = getCurrentUserRole();

// Bottom navigation items based on role
$bottomNavItems = [];

if (isAdmin()) {
    $bottomNavItems = [
        ['dashboard_admin.php', 'fas fa-tachometer-alt', 'الرئيسية'],
        ['manage_clients.php', 'fas fa-users', 'العملاء'],
        ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول'],
        ['reports.php', 'fas fa-chart-bar', 'التقارير']
    ];
} elseif (isSupport()) {
    $bottomNavItems = [
        ['dashboard_support.php', 'fas fa-tachometer-alt', 'الرئيسية'],
        ['manage_clients.php', 'fas fa-users', 'العملاء'],
        ['ticket_create.php', 'fas fa-plus-circle', 'تذكرة'],
        ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول']
    ];
} elseif (isFieldEngineer()) {
    $bottomNavItems = [
        ['dashboard_engineer.php', 'fas fa-tachometer-alt', 'الرئيسية'],
        ['engineer_report_submit.php', 'fas fa-file-alt', 'تقارير'],
        ['manage_assets.php', 'fas fa-battery-three-quarters', 'الأصول'],
        ['knowledge.php', 'fas fa-book', 'المعرفة']
    ];
}

function isBottomNavActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}

if (!empty($bottomNavItems)): 
?>
<!-- Bottom Navigation -->
<nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 z-30 md:hidden">
    <div class="flex items-center justify-around py-2">
        <?php foreach ($bottomNavItems as $item): ?>
            <a href="<?php echo $item[0]; ?>" 
               class="flex flex-col items-center p-2 rounded-lg transition-all duration-200 <?php echo isBottomNavActive($item[0]) ? 'text-blue-600 bg-blue-50' : 'text-gray-600 hover:text-blue-600'; ?>">
                <i class="<?php echo $item[1]; ?> text-lg mb-1"></i>
                <span class="text-xs font-medium"><?php echo $item[2]; ?></span>
                
                <?php if (isBottomNavActive($item[0])): ?>
                    <div class="w-1 h-1 bg-blue-600 rounded-full mt-1"></div>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<!-- Add bottom padding to body to prevent content overlap -->
<style>
    body {
        padding-bottom: 70px;
    }
    
    .bottom-nav-active {
        color: #3b82f6 !important;
        background-color: #eff6ff !important;
    }
</style>
<?php endif; ?>