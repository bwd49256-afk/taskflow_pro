<?php
require_once 'config/database.php';

try {
    // إنشاء جدول الأدوار
    $sql = "CREATE TABLE IF NOT EXISTS roles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(50) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    // إنشاء جدول الصلاحيات
    $sql = "CREATE TABLE IF NOT EXISTS permissions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        category VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    // إنشاء جدول ربط الأدوار بالصلاحيات
    $sql = "CREATE TABLE IF NOT EXISTS role_permissions (
        role_id INT,
        permission_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (role_id, permission_id),
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);

    // إضافة عمود role_id لجدول المستخدمين إذا لم يكن موجوداً
    $sql = "ALTER TABLE users ADD COLUMN IF NOT EXISTS role_id INT DEFAULT 1";
    $pdo->exec($sql);

    // إضافة المفتاح الخارجي
    $sql = "ALTER TABLE users ADD CONSTRAINT fk_user_role 
            FOREIGN KEY (role_id) REFERENCES roles(id)";
    $pdo->exec($sql);

    // إدخال البيانات الأساسية
    // 1. الأدوار الأساسية
    $roles = [
        ['super_admin', 'مدير النظام - صلاحيات كاملة'],
        ['admin', 'مدير - صلاحيات إدارية'],
        ['manager', 'مدير مشاريع - إدارة المشاريع والفريق'],
        ['user', 'مستخدم عادي - صلاحيات محدودة']
    ];

    foreach ($roles as $role) {
        $sql = "INSERT IGNORE INTO roles (name, description) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$role[0], $role[1]]);
    }

    // 2. الصلاحيات الأساسية
    $permissions = [
        // إدارة المستخدمين
        ['view_users', 'عرض المستخدمين', 'users'],
        ['create_users', 'إضافة مستخدمين', 'users'],
        ['edit_users', 'تعديل المستخدمين', 'users'],
        ['delete_users', 'حذف المستخدمين', 'users'],
        
        // إدارة المشاريع
        ['view_projects', 'عرض المشاريع', 'projects'],
        ['create_projects', 'إضافة مشاريع', 'projects'],
        ['edit_projects', 'تعديل المشاريع', 'projects'],
        ['delete_projects', 'حذف المشاريع', 'projects'],
        ['assign_projects', 'تعيين مشاريع', 'projects'],
        
        // إدارة المهام
        ['view_tasks', 'عرض المهام', 'tasks'],
        ['create_tasks', 'إضافة مهام', 'tasks'],
        ['edit_tasks', 'تعديل المهام', 'tasks'],
        ['delete_tasks', 'حذف المهام', 'tasks'],
        ['assign_tasks', 'تعيين مهام', 'tasks'],
        
        // إدارة الفرق
        ['view_teams', 'عرض الفرق', 'teams'],
        ['create_teams', 'إضافة فرق', 'teams'],
        ['edit_teams', 'تعديل الفرق', 'teams'],
        ['delete_teams', 'حذف الفرق', 'teams'],
        
        // التقارير
        ['view_reports', 'عرض التقارير', 'reports'],
        ['export_reports', 'تصدير التقارير', 'reports'],
        
        // الإعدادات
        ['manage_settings', 'إدارة إعدادات النظام', 'settings']
    ];

    foreach ($permissions as $perm) {
        $sql = "INSERT IGNORE INTO permissions (name, description, category) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$perm[0], $perm[1], $perm[2]]);
    }

    // 3. تعيين الصلاحيات للأدوار
    $role_permissions = [
        // Super Admin - كل الصلاحيات
        'super_admin' => array_column($permissions, 0),
        
        // Admin - معظم الصلاحيات بدون إعدادات النظام
        'admin' => array_filter(array_column($permissions, 0), function($perm) {
            return $perm !== 'manage_settings';
        }),
        
        // Manager - صلاحيات إدارة المشاريع والمهام والفرق
        'manager' => [
            'view_users', 'view_projects', 'create_projects', 'edit_projects', 
            'view_tasks', 'create_tasks', 'edit_tasks', 'assign_tasks',
            'view_teams', 'create_teams', 'edit_teams', 'view_reports'
        ],
        
        // User - صلاحيات أساسية
        'user' => [
            'view_projects', 'view_tasks', 'edit_tasks'
        ]
    ];

    foreach ($role_permissions as $role_name => $perms) {
        // الحصول على role_id
        $sql = "SELECT id FROM roles WHERE name = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$role_name]);
        $role_id = $stmt->fetchColumn();

        if ($role_id) {
            foreach ($perms as $perm_name) {
                // الحصول على permission_id
                $sql = "SELECT id FROM permissions WHERE name = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$perm_name]);
                $perm_id = $stmt->fetchColumn();

                if ($perm_id) {
                    $sql = "INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$role_id, $perm_id]);
                }
            }
        }
    }

    // إنشاء جدول استعادة كلمة المرور
    $sql = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT PRIMARY KEY AUTO_INCREMENT,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_token (token),
        INDEX idx_email (email)
    )";
    $pdo->exec($sql);

    echo "✅ تم إنشاء نظام الصلاحيات بنجاح!<br>";
    echo "✅ تم إنشاء جدول استعادة كلمة المرور!<br>";

} catch (PDOException $e) {
    echo "❌ خطأ في إنشاء نظام الصلاحيات: " . $e->getMessage();
}
?>
