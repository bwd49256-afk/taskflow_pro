<?php
require_once 'includes/header.php';
require_once 'includes/auth.php';
require_once 'includes/permissions.php';

requireLogin();
$permissionSystem->requirePermission('view_teams');

$page_title = trans('teams', 'الفرق');

// معالجة عمليات الإضافة والتعديل والحذف
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_team'])) {
        // إضافة فريق جديد
        if ($permissionSystem->hasPermission('create_teams')) {
            $name = sanitize_input($_POST['name']);
            $description = sanitize_input($_POST['description']);
            $leader_id = intval($_POST['leader_id']);
            
            $sql = "INSERT INTO teams (name, description, leader_id, created_by) 
                    VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$name, $description, $leader_id, $_SESSION['user_id']])) {
                $team_id = $pdo->lastInsertId();
                
                // إضافة القائد كعضو في الفريق
                $sql = "INSERT INTO team_members (team_id, user_id, role, added_by) 
                        VALUES (?, ?, 'leader', ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$team_id, $leader_id, $_SESSION['user_id']]);
                
                $_SESSION['success'] = "تم إنشاء الفريق بنجاح";
            } else {
                $_SESSION['error'] = "خطأ في إنشاء الفريق";
            }
        }
    }
    
    if (isset($_POST['add_member'])) {
        // إضافة عضو للفريق
        $team_id = intval($_POST['team_id']);
        $user_id = intval($_POST['user_id']);
        
        // التحقق من صلاحية إضافة أعضاء
        if ($permissionSystem->hasPermission('edit_teams')) {
            $sql = "INSERT INTO team_members (team_id, user_id, added_by) 
                    VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$team_id, $user_id, $_SESSION['user_id']])) {
                $_SESSION['success'] = "تم إضافة العضو للفريق";
            } else {
                $_SESSION['error'] = "خطأ في إضافة العضو";
            }
        }
    }
    
    if (isset($_POST['remove_member'])) {
        // إزالة عضو من الفريق
        $member_id = intval($_POST['member_id']);
        
        if ($permissionSystem->hasPermission('edit_teams')) {
            $sql = "DELETE FROM team_members WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$member_id])) {
                $_SESSION['success'] = "تم إزالة العضو من الفريق";
            } else {
                $_SESSION['error'] = "خطأ في إزالة العضو";
            }
        }
    }
}

// جلب قائمة الفرق
$sql = "SELECT t.*, u.name as leader_name, 
        (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) as member_count
        FROM teams t 
        LEFT JOIN users u ON t.leader_id = u.id 
        ORDER BY t.created_at DESC";
$teams = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// جلب قائمة المستخدمين لإضافتهم للفرق
$users_sql = "SELECT id, name, email FROM users WHERE status = 'active'";
$users = $pdo->query($users_sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="bi bi-people"></i> <?php echo trans('teams', 'الفرق'); ?></h1>
            <?php if ($permissionSystem->hasPermission('create_teams')): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamModal">
                <i class="bi bi-plus-circle"></i> إضافة فريق جديد
            </button>
            <?php endif; ?>
        </div>

        <!-- بطاقات الفرق -->
        <div class="row">
            <?php foreach ($teams as $team): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0"><?php echo $team['name']; ?></h5>
                        <span class="badge bg-primary"><?php echo $team['member_count']; ?> أعضاء</span>
                    </div>
                    <div class="card-body">
                        <p class="card-text"><?php echo $team['description'] ?: 'لا يوجد وصف'; ?></p>
                        <p class="text-muted small">
                            <i class="bi bi-person"></i> القائد: <?php echo $team['leader_name']; ?>
                        </p>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between">
                            <a href="team_details.php?id=<?php echo $team['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> التفاصيل
                            </a>
                            <?php if ($permissionSystem->hasPermission('edit_teams')): ?>
                            <button class="btn btn-sm btn-outline-success" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#addMemberModal"
                                    data-team-id="<?php echo $team['id']; ?>"
                                    data-team-name="<?php echo $team['name']; ?>">
                                <i class="bi bi-person-plus"></i> إضافة عضو
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($teams)): ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle"></i> لا توجد فرق حتى الآن.
                    <?php if ($permissionSystem->hasPermission('create_teams')): ?>
                    <a href="#" data-bs-toggle="modal" data-bs-target="#addTeamModal">أنشئ فريقك الأول</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal إضافة فريق جديد -->
<div class="modal fade" id="addTeamModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة فريق جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label"><?php echo trans('name', 'الاسم'); ?></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label"><?php echo trans('description', 'الوصف'); ?></label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="leader_id" class="form-label">قائد الفريق</label>
                        <select class="form-select" id="leader_id" name="leader_id" required>
                            <option value="">اختر قائد الفريق</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo $user['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" name="add_team" class="btn btn-primary">إنشاء الفريق</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal إضافة عضو -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة عضو للفريق</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="modal_team_id" name="team_id">
                    <p>إضافة عضو لفريق: <strong id="modal_team_name"></strong></p>
                    
                    <div class="mb-3">
                        <label for="user_id" class="form-label">اختر المستخدم</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">اختر المستخدم</option>
                            <?php foreach ($users as $user): ?>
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

<script>
// script لإدارة Modals
document.addEventListener('DOMContentLoaded', function() {
    // Modal إضافة عضو
    var addMemberModal = document.getElementById('addMemberModal');
    addMemberModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var teamId = button.getAttribute('data-team-id');
        var teamName = button.getAttribute('data-team-name');
        
        var modalTeamId = addMemberModal.querySelector('#modal_team_id');
        var modalTeamName = addMemberModal.querySelector('#modal_team_name');
        
        modalTeamId.value = teamId;
        modalTeamName.textContent = teamName;
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
