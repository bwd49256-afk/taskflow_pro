<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    switch ($action) {
        case 'login':
            $identifier = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $remember = isset($_POST['remember']);
            
            if (empty($identifier) || empty($password)) {
                throw new Exception("يرجى ملء جميع الحقول");
            }
            
            $result = $auth->login($identifier, $password, $remember);
            $response = $result;
            break;
            
        case 'logout':
            $result = $auth->logout();
            $response = $result;
            break;
            
        case 'check':
            $response = [
                'success' => $auth->isLoggedIn(),
                'user' => $auth->getCurrentUser()
            ];
            break;
            
        case 'change_password':
            if (!$auth->isLoggedIn()) {
                throw new Exception("غير مصرح بالوصول");
            }
            
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                throw new Exception("يرجى ملء جميع الحقول");
            }
            
            if ($new_password !== $confirm_password) {
                throw new Exception("كلمة المرور الجديدة غير متطابقة");
            }
            
            if (strlen($new_password) < 6) {
                throw new Exception("كلمة المرور يجب أن تكون 6 أحرف على الأقل");
            }
            
            $user_id = $_SESSION['user_id'];
            $auth->user->changePassword($user_id, $current_password, $new_password);
            
            $response = [
                'success' => true,
                'message' => 'تم تغيير كلمة المرور بنجاح'
            ];
            break;
            
        default:
            throw new Exception("إجراء غير معروف");
    }
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>