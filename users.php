<?php
// users.php - إدارة المستخدمين
$page_title = trans('users', 'المستخدمين');
require_once 'includes/header.php';
require_once 'includes/navbar.php';
require_once 'includes/sidebar.php';
require_once 'includes/auth.php';
require_once 'includes/permissions.php';

requireLogin();
$permissionSystem->requirePermission('view_users');
?>
<h1><i class="bi bi-person-gear"></i> <?php echo trans('users', 'المستخدمين'); ?></h1>
<!-- نموذج إضافة مستخدم جديد -->
<form action="add_user.php" method="POST">
    <div class="mb-3">
        <label for="name" class="form-label"><?php echo trans('name', 'الاسم'); ?></label>
        <input type="text" class="form-control" id="name" name="name" required>
    </div>
    <div class="mb-3">
        <label for="email" class="form-label"><?php echo trans('email', 'البريد الإلكتروني'); ?></label>
        <input type="email" class="form-control" id="email" name="email" required>
    </div>
    <button type="submit" class="btn btn-primary"><?php echo trans('add_user', 'إضافة مستخدم'); ?></button>
</form>
<?php require_once 'includes/footer.php'; ?>