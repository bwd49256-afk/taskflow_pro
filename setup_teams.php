<?php
require_once 'config/database.php';

try {
    // إنشاء جدول الفرق
    $sql = "CREATE TABLE IF NOT EXISTS teams (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        leader_id INT NOT NULL,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (leader_id) REFERENCES users(id),
        FOREIGN KEY (created_by) REFERENCES users(id)
    )";
    $pdo->exec($sql);

    // إنشاء جدول أعضاء الفريق
    $sql = "CREATE TABLE IF NOT EXISTS team_members (
        id INT PRIMARY KEY AUTO_INCREMENT,
        team_id INT NOT NULL,
        user_id INT NOT NULL,
        role ENUM('leader', 'member') DEFAULT 'member',
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        added_by INT NOT NULL,
        FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (added_by) REFERENCES users(id),
        UNIQUE KEY unique_team_member (team_id, user_id)
    )";
    $pdo->exec($sql);

    // تحديث جدول المشاريع لإضافة team_id
    $sql = "ALTER TABLE projects ADD COLUMN IF NOT EXISTS team_id INT";
    $pdo->exec($sql);
    
    $sql = "ALTER TABLE projects ADD CONSTRAINT fk_project_team 
            FOREIGN KEY (team_id) REFERENCES teams(id)";
    $pdo->exec($sql);

    echo "✅ تم إنشاء نظام الفرق بنجاح!<br>";

} catch (PDOException $e) {
    echo "❌ خطأ في إنشاء نظام الفرق: " . $e->getMessage();
}
?>
