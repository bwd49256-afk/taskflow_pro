<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'taskflow_pro';
    private $username = 'root';
    private $password = '';
    public $conn;
    
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username, 
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            throw new Exception("فشل في الاتصال بقاعدة البيانات. تأكد من أن قاعدة البيانات 'taskflow_pro' موجودة.");
        }
        
        return $this->conn;
    }
}

function secureSessionStart() {
    $sessionName = 'taskflow_session';
    $secure = false;
    $httponly = true;
    
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    
    if ($secure) {
        ini_set('session.cookie_secure', 1);
    }
    
    session_name($sessionName);
    session_start();
    session_regenerate_id(true);
}

secureSessionStart();
?>