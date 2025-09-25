<?php
class PermissionSystem {
    private $pdo;
    private $user_id;
    private $user_permissions = [];

    public function __construct($pdo, $user_id) {
        $this->pdo = $pdo;
        $this->user_id = $user_id;
        $this->loadUserPermissions();
    }

    // تحميل صلاحيات المستخدم
    private function loadUserPermissions() {
        $sql = "SELECT p.name 
                FROM permissions p
                JOIN role_permissions rp ON p.id = rp.permission_id
                JOIN users u ON u.role_id = rp.role_id
                WHERE u.id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->user_id]);
        
        $this->user_permissions = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    }

    // التحقق من وجود صلاحية
    public function hasPermission($permission_name) {
        return in_array($permission_name, $this->user_permissions);
    }

    // التحقق من مجموعة صلاحيات
    public function hasAnyPermission($permissions) {
        foreach ($permissions as $perm) {
            if ($this->hasPermission($perm)) {
                return true;
            }
        }
        return false;
    }

    // الحصول على جميع صلاحيات المستخدم
    public function getUserPermissions() {
        return $this->user_permissions;
    }

    // التحقق من صلاحية وعرض خطأ إذا لم تكن موجودة
    public function requirePermission($permission_name, $error_message = "غير مصرح لك بالوصول إلى هذه الصفحة") {
        if (!$this->hasPermission($permission_name)) {
            $_SESSION['error'] = $error_message;
            header('Location: dashboard.php');
            exit();
        }
    }
}

// دالة مساعدة للتحقق السريع من الصلاحيات
function hasPermission($permission_name) {
    if (!isset($_SESSION['user_id']) || !isset($GLOBALS['permissionSystem'])) {
        return false;
    }
    return $GLOBALS['permissionSystem']->hasPermission($permission_name);
}

// تهيئة نظام الصلاحيات عند تحميل الصفحة
if (isset($_SESSION['user_id'])) {
    require_once 'config/database.php';
    $permissionSystem = new PermissionSystem($pdo, $_SESSION['user_id']);
}
?>
