<?php
class User {
    private $conn;
    private $table_name = "users";
    
    public $id;
    public $username;
    public $email;
    public $password;
    public $role;
    public $created_at;
    public $is_active;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function register() {
        if ($this->userExists()) {
            throw new Exception("اسم المستخدم أو البريد الإلكتروني مسجل مسبقاً");
        }
        
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO " . $this->table_name . " 
                  SET username=:username, email=:email, password=:password, 
                      role=:role, is_active=:is_active, created_at=NOW()";
        
        $stmt = $this->conn->prepare($query);
        
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":is_active", $this->is_active);
        
        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        
        return false;
    }
    
    public function login() {
        $user = $this->getUserByUsernameOrEmail();
        
        if (!$user) {
            throw new Exception("اسم المستخدم أو كلمة المرور غير صحيحة");
        }
        
        if (!password_verify($this->password, $user['password'])) {
            throw new Exception("اسم المستخدم أو كلمة المرور غير صحيحة");
        }
        
        if (!$user['is_active']) {
            throw new Exception("الحساب معطل، يرجى التواصل مع المسؤول");
        }
        
        $this->updateLastLogin($user['id']);
        
        return $user;
    }
    
    private function userExists() {
        $query = "SELECT id FROM " . $this->table_name . " 
                  WHERE username = :username OR email = :email 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }
    
    private function getUserByUsernameOrEmail() {
        $query = "SELECT id, username, email, password, role, is_active 
                  FROM " . $this->table_name . " 
                  WHERE (username = :identifier OR email = :identifier) 
                  AND is_active = 1 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":identifier", $this->username);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            return $stmt->fetch();
        }
        
        return false;
    }
    
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET last_login = NOW() 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
    }
    
    public function getUserById($user_id) {
        $query = "SELECT id, username, email, role, full_name, phone, job_title, bio, created_at 
                  FROM " . $this->table_name . " 
                  WHERE id = :id AND is_active = 1 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            return $stmt->fetch();
        }
        
        return false;
    }
    
    public function updateProfile($user_id, $data) {
        $query = "UPDATE " . $this->table_name . " 
                  SET username = :username, email = :email, 
                      full_name = :full_name, phone = :phone, 
                      job_title = :job_title, bio = :bio 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":username", $data['username']);
        $stmt->bindParam(":email", $data['email']);
        $stmt->bindParam(":full_name", $data['full_name']);
        $stmt->bindParam(":phone", $data['phone']);
        $stmt->bindParam(":job_title", $data['job_title']);
        $stmt->bindParam(":bio", $data['bio']);
        $stmt->bindParam(":id", $user_id);
        
        return $stmt->execute();
    }
    
    public function changePassword($user_id, $current_password, $new_password) {
        $query = "SELECT password FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $user_id);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        if (!password_verify($current_password, $user['password'])) {
            throw new Exception("كلمة المرور الحالية غير صحيحة");
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $query = "UPDATE " . $this->table_name . " 
                  SET password = :password 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":id", $user_id);
        
        return $stmt->execute();
    }
}
?>
