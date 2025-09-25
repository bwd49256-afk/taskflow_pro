<?php
require_once 'includes/header.php';
require_once 'includes/auth.php';
require_once 'includes/permissions.php';

requireLogin();
$permissionSystem->requirePermission('view_teams');

$team_id = intval($_GET['id'] ?? 0);

if (!$team_id) {
    $_SESSION['error'] = "لم يتم تحديد فريق";
    header('Location: teams.php');
    exit();
}

// جلب بيانات الفريق
$sql = "SELECT t.*, u.name as leader_name, u2.name as created_by_name
        FROM teams t 
        LEFT JOIN users u ON t.leader_id = u.id 
        LEFT JOIN users u2 ON t.created_by = u2.id 
        WHERE t.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$team_id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    $_SESSION['error'] = "الفريق غير موجود";
    header('Location: teams.php');
    exit();
}

// جلب أعضاء الفريق
$sql = "SELECT tm.*, u.name, u.email, u.avatar
        FROM team_members tm 
        LEFT JOIN users u ON tm.user_id = u.id 
        WHERE tm.team_id = ? 
        ORDER BY tm.role DESC, tm.joined_at ASC";
$members = $pdo->prepare($sql);
$members->execute([$team_id]);
$members = $members->fetchAll(PDO::FETCH_ASSOC);

// جلب مشاريع الفريق
$sql = "SELECT p.*, 
        (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count,
        (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'completed') as completed_tasks
        FROM projects p 
        WHERE p.team_id = ? 
        ORDER BY p.created_at DESC";
$projects = $pdo->prepare($sql);
$projects->execute([$team_id]);
$projects = $projects->fetchAll(PDO::FETCH_ASSOC);

$page_title = trans('team_details', 'تفاصيل الفريق') . ': ' . $team['name'];
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="teams.php">الفرق</a></li>
                <li class="breadcrumb-item active"><?php echo $team['name']; ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <!-- معلومات الفريق -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-info-circle"></i> <?php echo trans('team_info', 'معلومات الفريق'); ?></h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th>اسم الفريق:</th>
                        <td><?php echo $team['name']; ?></td>
                    </tr>
                    <tr>
                        <th>الوصف:</th>
                        <td><?php echo $team['description'] ?: 'لا يوجد وصف'; ?></td>
                    </tr>
                    <tr>
                        <th>قائد الفريق:</th>
                        <td><?php echo $team['leader_name']; ?></td>
                    </tr>
                    <tr>
                        <th>تاريخ الإنشاء:</th>
                        <td><?php echo format_date($team['created_at']); ?></td>
                    </tr>
                    <tr>
                        <th>أنشئ بواسطة:</th>
                        <td><?php echo $team['created_by_name']; ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- أعضاء الفريق -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-people"></i> <?php echo trans('team_members', 'أعضاء الفريق'); ?> (<?php echo count($members); ?>)</h5>
                <?php if ($permissionSystem->hasPermission('edit_teams')): ?>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                    <i class="bi bi-person-plus"></i> إضافة عضو
                </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>العضو</th>
                                <th>الدور</th>
                                <th>تاريخ الانضمام</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $member): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm me-2">
                                            <i class="bi bi-person-circle fs-4"></i>
                                        </div>
                                        <div>
                                            <strong><?php echo $member['name']; ?></strong><br>
                                            <small class="text-muted"><?php echo $member['email']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $member['role'] === 'leader' ? 'warning' : 'secondary'; ?>">
                                        <?php echo $member['role'] === 'leader' ? 'قائد' : 'عضو'; ?>
                                    </span>
                                </td>
                                <td><?php echo format_date($member['joined_at']); ?></td>
                                <td>
                                    <?php if ($permissionSystem->hasPermission('edit_teams') && $member['role'] !== 'leader'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete()">
                                        <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                        <button type="submit" name="remove_member" class="btn btn-sm btn-danger">
                                            <i class="bi bi-person-dash"></i> إزالة
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- مشاريع الفريق -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-folder"></i> <?php echo trans('team_projects', 'مشاريع الفريق'); ?></h5>
            </div>
            <div class="card-body">
                <?php if (!empty($projects)): ?>
                <div class="row">
                    <?php foreach ($projects as $project): 
                        $progress = $project['task_count'] > 0 ? 
                            round(($project['completed_tasks'] / $project['task_count']) * 100) : 0;
                    ?>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title"><?php echo $project['name']; ?></h6>
                                <p class="card-text small text-muted"><?php echo $project['description']; ?></p>
                                
                                <div class="progress mb-2" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                                <div class="d-flex justify-content-between small text-muted">
                                    <span><?php echo $progress; ?>% مكتمل</span>
                                    <span><?php echo $project['completed_tasks']; ?> / <?php echo $project['task_count']; ?> مهمة</span>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="project_details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> عرض المشروع
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle"></i> لا توجد مشاريع مرتبطة بهذا الفريق حتى الآن.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal إضافة عضو (مشابه لـ teams.php) -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة عضو للفريق</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="team_id" value="<?php echo $team_id; ?>">
                    <div class="mb-3">
                        <label for="user_id" class="form-label">اختر المستخدم</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">اختر المستخدم</option>
                            <?php 
                            $available_users_sql = "SELECT u.id, u.name, u.email 
                                                  FROM users u 
                                                  WHERE u.status = 'active' 
                                                  AND u.id NOT IN (
                                                      SELECT user_id FROM team_members WHERE team_id = ?
                                                  )";
                            $available_users = $pdo->prepare($available_users_sql);
                            $available_users->execute([$team_id]);
                            $available_users = $available_users->fetchAll(PDO::FETCH_ASSOC);
                            
                            foreach ($available_users as $user): 
                            ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo $user['name']; ?> (<?php echo $user['email']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" name="add_member" class="btn btn-primary">إضافة العضو</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
