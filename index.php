<?php
// index.php - ÇבדזÌו ÇבÑÆםÓם
session_start();
require_once __DIR__ . '/config/database.php';

// ÇבÊÍÞÞ ÅÐÇ ‗Çה ÇבדÓÊÎÏד דÓÌבÇנ בבÏÎזב
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    // ÇבÊזÌםו ÍÓÈ ÇבÕבÇÍםÉ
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
            // ÏזÑ ÛםÑ דÚÑזÝ¡ ÊזÌםו בÕÝÍÉ ÚÇדÉ Ãז ÊÓÌםב ÇבÎÑזÌ
            header("Location: login.php");
    }
} else {
    // ÛםÑ דÓÌב ÏÎזב
    header("Location: login.php");
}
exit;
?>