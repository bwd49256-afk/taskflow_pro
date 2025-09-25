<?php
// login.php
session_start();
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/config.php';
require_once 'includes/Auth.php';

$auth = new Auth();
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    try {
        $result = $auth->login($identifier, $password, $remember);
        
        if ($result['success']) {
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = $result['message'];
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

$page_title = trans('login', 'تسجيل الدخول');
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - TaskFlow Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header text-center mb-4">
                <h2 class="logo-text"><?php echo trans('site_name', 'TaskFlow Pro'); ?></h2>
                <p class="text-muted"><?php echo trans('site_description', 'نظام إدارة المهام والمشاريع'); ?></p>
            </div>
            
            <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label for="username" class="form-label"><?php echo trans('username_or_email', 'اسم المستخدم أو البريد الإلكتروني'); ?></label>
                    <input type="text" class="form-control" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label"><?php echo trans('password', 'كلمة المرور'); ?></label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" 
                           <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="remember">تذكرني</label>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mb-3"><?php echo trans('login', 'تسجيل الدخول'); ?></button>
            </form>
            
            <div class="text-center mt-3">
                <a href="forgot-password.php" class="text-decoration-none">نسيت كلمة المرور؟</a>
            </div>
            
            <div class="text-center mt-3">
                <small class="text-muted">
                    بيانات الاختبار:<br>
                    المسؤول: admin / password<br>
                    المدير: manager1 / password<br>
                    المستخدم: user1 / password
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php require_once 'includes/footer.php'; ?>
