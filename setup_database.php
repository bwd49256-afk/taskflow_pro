<?php
// setup_database.php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // الاتصال بدون تحديد قاعدة بيانات
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // قراءة ملف SQL
    $sql = file_get_contents('taskflow_pro.sql');
    
    // تنفيذ SQL
    $pdo->exec($sql);
    
    echo "✅ تم إنشاء قاعدة البيانات بنجاح!";
    echo "<br>يمكنك الآن <a href='login.php'>الدخول إلى النظام</a>";
    
} catch(PDOException $e) {
    echo "❌ خطأ: " . $e->getMessage();
}
?>
