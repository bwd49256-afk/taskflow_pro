<?php
// index.php - التوجيه إلى صفحة التهيئة أو تسجيل الدخول
// إعادة التوجيه إلى صفحة التهيئة إذا لم يكن النظام مهيئاً
if (!file_exists('config/database.php') || filesize('config/database.php') < 100) {
    header('Location: final_setup.php');
    exit();
}

// التحقق إذا كان المستخدم مسجلاً
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
} else {
    header('Location: login.php');
    exit();
}
?>
