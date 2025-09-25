<?php
require_once 'includes/config.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->query("SELECT COUNT(*) as user_count FROM users");
    $result = $stmt->fetch();
    
    echo "<h1>✅ الاتصال بقاعدة البيانات ناجح!</h1>";
    echo "<p>عدد المستخدمين في النظام: " . $result['user_count'] . "</p>";
    
    $stmt = $conn->query("SELECT username, email, role FROM users");
    echo "<h3>المستخدمين:</h3>";
    while ($row = $stmt->fetch()) {
        echo "👤 {$row['username']} - {$row['email']} ({$row['role']})<br>";
    }
    
} catch (Exception $e) {
    echo "<h1>❌ خطأ في الاتصال بقاعدة البيانات</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p>تأكد من:</p>";
    echo "<ul>";
    echo "<li>تشغيل خادم MySQL</li>";
    echo "<li>إنشاء قاعدة البيانات 'taskflow_pro'</li>";
    echo "<li>تعديل إعدادات الاتصال في includes/config.php إذا لزم الأمر</li>";
    echo "</ul>";
}
?>