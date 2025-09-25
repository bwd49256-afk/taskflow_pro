<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = trans('reset_password', 'إعادة تعيين كلمة المرور');
$error = '';
$success = '';

$token = $_GET['token'] ?? '';

if (!$token) {
    $error = "رابط غير صحيح";
} else {
    // التحقق من صحة الـ token
    $sql = "SELECT * FROM password_resets WHERE token = ? AND used = FALSE AND expires_at > NOW()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    $reset_request = $stmt->fetch();
    
    if (!$reset_request) {
        $error = "رابط الاستعادة غير صالح أو منتهي الصلاحية";
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (strlen($password) < 6) {
            $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل";
        } elseif ($password !== $confirm_password) {
            $error = "كلمتا المرور غير متطابقتين";
        } else {
            // تحديث كلمة المرور
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "UPDATE users SET password = ? WHERE email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hashed_password, $reset_request['email']]);
            
            // تعليم الـ token كمستخدم
            $sql = "UPDATE password_resets SET used = TRUE WHERE token = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$token]);
            
            $success = "تم إعادة تعيين كلمة المرور بنجاح. يمكنك <a href='login.php'>تسجيل الدخول الآن</a>.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; }
        .login-container { max-width: 400px; margin: 100px auto; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="text-center mb-4"><?php echo trans('reset_password', 'إعادة تعيين كلمة المرور'); ?></h2>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php elseif ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php else: ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="password" class="form-label"><?php echo trans('new_password', 'كلمة المرور الجديدة'); ?></label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label"><?php echo trans('confirm_password', 'تأكيد كلمة المرور'); ?></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100"><?php echo trans('reset_password', 'إعادة تعيين كلمة المرور'); ?></button>
                    </form>
                    
                    <?php endif; ?>
                    
                    <div class="text-center mt-3">
                        <a href="login.php"><?php echo trans('back_to_login', 'العودة إلى تسجيل الدخول'); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
