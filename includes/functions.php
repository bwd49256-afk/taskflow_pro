<?php
// دوال مساعدة عامة

// تصفية المدخلات
function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// تحويل التاريخ
function format_date($date, $format = 'Y-m-d H:i') {
    return date($format, strtotime($date));
}

// إعادة توجيه
function redirect($url) {
    header("Location: $url");
    exit();
}

// عرض رسائل التنبيه
function display_alerts() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['warning'])) {
        echo '<div class="alert alert-warning">' . $_SESSION['warning'] . '</div>';
        unset($_SESSION['warning']);
    }
}
?>
