<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$response = ['success' => false, 'message' => ''];

try {
    if (!$auth->isLoggedIn()) {
        throw new Exception('غير مصرح بالوصول');
    }

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    switch ($action) {
        case 'getAll':
            $response = getAllUsers($auth);
            break;

        case 'getById':
            $response = getUserById($auth);
            break;

        case 'update_profile':
            $response = updateProfile($auth, $user_id);
            break;

        case 'update_notifications':
            $response = updateNotificationSettings($auth, $user_id);
            break;

        case 'getNotificationSettings':
            $response = getNotificationSettings($auth, $user_id);
            break;

        case 'update_user':
            $response = updateUser($auth);
            break;

        case 'create_user':
            $response = createUser($auth);
            break;

        case 'delete_user':
            $response = deleteUser($auth);
            break;

        default:
            throw new Exception('الإجراء غير معروف');
    }

} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);

function getAllUsers($auth) {
    if (!$auth->checkPermission('manager')) {
        throw new Exception('غير مصرح بالوصول إلى قائمة المستخدمين');
    }

    $db = (new Database())->getConnection();
    
    $query = "SELECT id, username, email, full_name, phone, job_title, role, is_active, 
                     last_login, created_at 
              FROM users 
              ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll();

    return [
        'success' => true,
        'data' => $users
    ];
}

function getUserById($auth) {
    $db = (new Database())->getConnection();
    $target_user_id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

    if ($target_user_id <= 0) {
        throw new Exception('معرف المستخدم غير صالح');
    }

    // التحقق من الصلاحيات
    $current_user_id = $_SESSION['user_id'];
    $current_user_role = $_SESSION['role'];
    
    if ($current_user_role !== 'admin' && $target_user_id !== $current_user_id) {
        throw new Exception('غير مصرح بالوصول إلى بيانات هذا المستخدم');
    }

    $query = "SELECT id, username, email, full_name, phone, job_title, role, 
                     bio, is_active, last_login, created_at 
              FROM users 
              WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$target_user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception('المستخدم غير موجود');
    }

    // جلب إعدادات الإشعارات
    $settingsQuery = "SELECT setting_key, setting_value 
                      FROM user_settings 
                      WHERE user_id = ?";
    $settingsStmt = $db->prepare($settingsQuery);
    $settingsStmt->execute([$target_user_id]);
    $settings = $settingsStmt->fetchAll();

    $user['notification_settings'] = [];
    foreach ($settings as $setting) {
        $user['notification_settings'][$setting['setting_key']] = $setting['setting_value'];
    }

    return [
        'success' => true,
        'data' => $user
    ];
}

function updateProfile($auth, $user_id) {
    $db = (new Database())->getConnection();

    $required = ['username', 'email'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("حقل {$field} مطلوب");
        }
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    // التحقق من عدم تكرار اسم المستخدم أو البريد
    $checkQuery = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$username, $email, $user_id]);
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception('اسم المستخدم أو البريد الإلكتروني مسجل مسبقاً');
    }

    $query = "UPDATE users SET 
                username = ?, email = ?, full_name = ?, phone = ?, job_title = ?, bio = ?
              WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $success = $stmt->execute([$username, $email, $full_name, $phone, $job_title, $bio, $user_id]);

    if ($success) {
        // تحديث بيانات الجلسة
        $_SESSION['username'] = $username;
        
        return [
            'success' => true,
            'message' => 'تم تحديث الملف الشخصي بنجاح'
        ];
    } else {
        throw new Exception('فشل في تحديث الملف الشخصي');
    }
}

function updateNotificationSettings($auth, $user_id) {
    $db = (new Database())->getConnection();
    
    // الإعدادات المتاحة
    $settings = [
        'email_task_assign' => $_POST['email_task_assign'] ?? '0',
        'email_task_update' => $_POST['email_task_update'] ?? '0',
        'email_project_update' => $_POST['email_project_update'] ?? '0',
        'app_mention' => $_POST['app_mention'] ?? '0',
        'app_deadline' => $_POST['app_deadline'] ?? '0',
        'email_daily_summary' => $_POST['email_daily_summary'] ?? '0',
        'app_new_comment' => $_POST['app_new_comment'] ?? '0'
    ];

    foreach ($settings as $key => $value) {
        $value = ($value === 'on' || $value === '1') ? '1' : '0';
        
        $query = "INSERT INTO user_settings (user_id, setting_key, setting_value) 
                  VALUES (?, ?, ?) 
                  ON DUPLICATE KEY UPDATE setting_value = ?";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id, $key, $value, $value]);
    }

    return [
        'success' => true,
        'message' => 'تم حفظ إعدادات الإشعارات بنجاح'
    ];
}

function getNotificationSettings($auth, $user_id) {
    $db = (new Database())->getConnection();
    
    $query = "SELECT setting_key, setting_value 
              FROM user_settings 
              WHERE user_id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $settings = $stmt->fetchAll();

    $notification_settings = [];
    foreach ($settings as $setting) {
        $notification_settings[$setting['setting_key']] = $setting['setting_value'];
    }

    return [
        'success' => true,
        'data' => $notification_settings
    ];
}

function createUser($auth) {
    if (!$auth->checkPermission('admin')) {
        throw new Exception('غير مصرح بإنشاء مستخدمين جدد');
    }

    $db = (new Database())->getConnection();

    $required = ['username', 'email', 'password', 'role'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("حقل {$field} مطلوب");
        }
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');

    // التحقق من عدم التكرار
    $checkQuery = "SELECT id FROM users WHERE username = ? OR email = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$username, $email]);
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception('اسم المستخدم أو البريد الإلكتروني مسجل مسبقاً');
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $query = "INSERT INTO users (username, email, password, role, full_name, phone, job_title) 
              VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    $success = $stmt->execute([$username, $email, $hashed_password, $role, $full_name, $phone, $job_title]);

    if ($success) {
        $new_user_id = $db->lastInsertId();
        
        return [
            'success' => true,
            'message' => 'تم إنشاء المستخدم بنجاح',
            'user_id' => $new_user_id
        ];
    } else {
        throw new Exception('فشل في إنشاء المستخدم');
    }
}

function updateUser($auth) {
    if (!$auth->checkPermission('admin')) {
        throw new Exception('غير مصرح بتعديل بيانات المستخدمين');
    }

    $db = (new Database())->getConnection();
    $user_id = intval($_POST['id'] ?? 0);

    if ($user_id <= 0) {
        throw new Exception('معرف المستخدم غير صالح');
    }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // التحقق من عدم التكرار
    $checkQuery = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$username, $email, $user_id]);
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception('اسم المستخدم أو البريد الإلكتروني مسجل مسبقاً');
    }

    $query = "UPDATE users SET 
                username = ?, email = ?, role = ?, full_name = ?, 
                phone = ?, job_title = ?, is_active = ?
              WHERE id = ?";
    
    $stmt = $db->prepare($query);
    $success = $stmt->execute([$username, $email, $role, $full_name, $phone, $job_title, $is_active, $user_id]);

    if ($success) {
        return [
            'success' => true,
            'message' => 'تم تحديث بيانات المستخدم بنجاح'
        ];
    } else {
        throw new Exception('فشل في تحديث بيانات المستخدم');
    }
}

function deleteUser($auth) {
    if (!$auth->checkPermission('admin')) {
        throw new Exception('غير مصرح بحذف المستخدمين');
    }

    $db = (new Database())->getConnection();
    $user_id = intval($_POST['id'] ?? $_GET['id'] ?? 0);

    if ($user_id <= 0) {
        throw new Exception('معرف المستخدم غير صالح');
    }

    // منع حذف المستخدم الحالي
    if ($user_id == $_SESSION['user_id']) {
        throw new Exception('لا يمكن حذف حسابك الخاص');
    }

    $query = "DELETE FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $success = $stmt->execute([$user_id]);

    if ($success) {
        return [
            'success' => true,
            'message' => 'تم حذف المستخدم بنجاح'
        ];
    } else {
        throw new Exception('فشل في حذف المستخدم');
    }
}
?>