<?php
class Auth {
    private $db;
    private $user;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->user = new User($this->db);
    }
    
    public function login($identifier, $password, $remember = false) {
        try {
            $this->user->username = $identifier;
            $this->user->password = $password;
            
            $user_data = $this->user->login();
            
            if ($user_data) {
                $this->createSession($user_data);
                
                if ($remember) {
                    $this->createRememberMeCookie($user_data['id']);
                }
                
                return [
                    'success' => true,
                    'message' => 'تم تسجيل الدخول بنجاح',
                    'user' => $user_data
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    public function logout() {
        $this->destroySession();
        $this->destroyRememberMeCookie();
        
        return [
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح'
        ];
    }
    
    public function isLoggedIn() {
        if (isset($_SESSION['user_id']) && isset($_SESSION['user_agent'])) {
            if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
                $this->logout();
                return false;
            }
            
            return true;
        }
        
        return $this->checkRememberMeCookie();
    }
    
    private function createSession($user_data) {
        $_SESSION['user_id'] = $user_data['id'];
        $_SESSION['username'] = $user_data['username'];
        $_SESSION['role'] = $user_data['role'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
    }
    
    private function destroySession() {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    private function createRememberMeCookie($user_id) {
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $hashed_validator = hash('sha256', $validator);
        
        $expires = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));
        
        $query = "INSERT INTO remember_me_tokens (user_id, selector, hashed_validator, expires) 
                  VALUES (:user_id, :selector, :hashed_validator, :expires)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":selector", $selector);
        $stmt->bindParam(":hashed_validator", $hashed_validator);
        $stmt->bindParam(":expires", $expires);
        $stmt->execute();
        
        $cookie_value = $selector . ':' . $validator;
        setcookie('remember_me', $cookie_value, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    }
    
    private function checkRememberMeCookie() {
        if (!isset($_COOKIE['remember_me'])) {
            return false;
        }
        
        list($selector, $validator) = explode(':', $_COOKIE['remember_me']);
        
        $query = "SELECT rt.*, u.username, u.role, u.is_active 
                  FROM remember_me_tokens rt 
                  JOIN users u ON rt.user_id = u.id 
                  WHERE rt.selector = :selector AND rt.expires > NOW()";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(":selector", $selector);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $token = $stmt->fetch();
            
            if (hash_equals($token['hashed_validator'], hash('sha256', $validator))) {
                $this->createSession([
                    'id' => $token['user_id'],
                    'username' => $token['username'],
                    'role' => $token['role']
                ]);
                
                $this->updateRememberMeToken($selector);
                
                return true;
            }
        }
        
        $this->destroyRememberMeCookie();
        return false;
    }
    
    private function updateRememberMeToken($selector) {
        $new_validator = bin2hex(random_bytes(32));
        $hashed_validator = hash('sha256', $new_validator);
        $expires = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));
        
        $query = "UPDATE remember_me_tokens 
                  SET hashed_validator = :hashed_validator, expires = :expires 
                  WHERE selector = :selector";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(":hashed_validator", $hashed_validator);
        $stmt->bindParam(":expires", $expires);
        $stmt->bindParam(":selector", $selector);
        $stmt->execute();
        
        $cookie_value = $selector . ':' . $new_validator;
        setcookie('remember_me', $cookie_value, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    }
    
    private function destroyRememberMeCookie() {
        if (isset($_COOKIE['remember_me'])) {
            list($selector, $validator) = explode(':', $_COOKIE['remember_me']);
            
            $query = "DELETE FROM remember_me_tokens WHERE selector = :selector";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":selector", $selector);
            $stmt->execute();
            
            setcookie('remember_me', '', time() - 3600, '/', '', false, true);
        }
    }
    
    public function checkPermission($required_role) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $user_role = $_SESSION['role'];
        $roles_hierarchy = ['user' => 1, 'manager' => 2, 'admin' => 3];
        
        if (!isset($roles_hierarchy[$user_role]) || !isset($roles_hierarchy[$required_role])) {
            return false;
        }
        
        return $roles_hierarchy[$user_role] >= $roles_hierarchy[$required_role];
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return $this->user->getUserById($_SESSION['user_id']);
    }
}

// التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// إعادة التوجيه إذا لم يكن مسجلاً
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = "يجب تسجيل الدخول أولاً";
        header('Location: login.php');
        exit();
    }
}

// التحقق من الصلاحيات (دالة مساعدة)
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        $_SESSION['error'] = "غير مصرح لك بالوصول إلى هذه الصفحة";
        header('Location: dashboard.php');
        exit();
    }
}

// الحصول على معلومات المستخدم الحالي
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    global $pdo;
    $sql = "SELECT u.*, r.name as role_name, r.description as role_description 
            FROM users u 
            LEFT JOIN roles r ON u.role_id = r.id 
            WHERE u.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
