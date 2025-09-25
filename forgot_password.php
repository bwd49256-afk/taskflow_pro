<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = trans('forgot_password', 'استعادة كلمة المرور');
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    
    if (!$email) {
        $message = '<div class="alert alert-danger">البريد الإلكتروني غير صحيح</div>';
    } else {
        // التحقق من وجود المستخدم
        $sql = "SELECT id, name FROM users WHERE email = ? AND status = 'active'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // إنشاء token فريد
            $token = bin2hex(random_bytes(50));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // حذف أي طلبات سابقة لنفس البريد
            $sql = "DELETE FROM password_resets WHERE email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            
            // حفظ الطلب الجديد
            $sql = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email, $token, $expires]);
            
            // إنشاء رابط الاستعادة
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
            
            // هنا يمكنك إرسال البريد الإلكتروني
            // mail($email, "استعادة كلمة المرور", "اضغط على الرابط التالي: " . $reset_link);
            
            $message = '<div class="alert alert-success">
                تم إرسال رابط استعادة كلمة المرور إلى بريدك الإلكتروني.
                <br><strong>للتجربة:</strong> <a href="'.$reset_link.'">'.$reset_link.'</a>
            </div>';
        } else {
            $message = '<div class="alert alert-danger">لا يوجد حساب مرتبط بهذا البريد الإلكتروني</div>';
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
                    <h2 class="text-center mb-4"><?php echo trans('forgot_password', 'استعادة كلمة المرور'); ?></h2>
                    
                    <?php echo $message; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="email" class="form-label"><?php echo trans('email', 'البريد الإلكتروني'); ?></label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100"><?php echo trans('send_reset_link', 'إرسال رابط الاستعادة'); ?></button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="login.php"><?php echo trans('back_to_login', 'العودة إلى تسجيل الدخول'); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
