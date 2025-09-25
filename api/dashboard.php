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

    $action = $_GET['action'] ?? 'getStats';
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    switch ($action) {
        case 'getStats':
            $response = getDashboardStats($auth, $user_id, $user_role);
            break;

        case 'getRecentActivity':
            $response = getRecentActivity($auth, $user_id, $user_role);
            break;

        case 'getMyTasks':
            $response = getMyTasks($auth, $user_id, $user_role);
            break;

        case 'getQuickStats':
            $response = getQuickStats($auth, $user_id, $user_role);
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

function getDashboardStats($auth, $user_id, $user_role) {
    $db = (new Database())->getConnection();

    // بناء شروط الصلاحيات
    $userCondition = "";
    $params = [];

    if ($user_role === 'user') {
        $userCondition = "AND (t.assigned_to = ? OR t.created_by = ? OR 
                          p.id IN (SELECT pt.project_id FROM project_teams pt 
                                  JOIN team_members tm ON pt.team_id = tm.team_id 
                                  WHERE tm.user_id = ?))";
        $params = [$user_id, $user_id, $user_id];
    }

    // الإحصائيات الأساسية
    $statsQuery = "
        SELECT 
            (SELECT COUNT(*) FROM projects p WHERE p.status = 'active' $userCondition) as active_projects,
            (SELECT COUNT(*) FROM tasks t LEFT JOIN projects p ON t.project_id = p.id 
             WHERE t.status = 'completed' $userCondition) as completed_tasks,
            (SELECT COUNT(*) FROM tasks t LEFT JOIN projects p ON t.project_id = p.id 
             WHERE t.status = 'in_progress' $userCondition) as in_progress_tasks,
            (SELECT COUNT(*) FROM tasks t LEFT JOIN projects p ON t.project_id = p.id 
             WHERE t.due_date < CURDATE() AND t.status != 'completed' $userCondition) as overdue_tasks
    ";

    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->execute($params);
    $stats = $statsStmt->fetch();

    // أحدث المهام
    $recentTasksQuery = "
        SELECT t.*, p.name as project_name, 
               u_assigned.username as assigned_to_username,
               TIMESTAMPDIFF(DAY, NOW(), t.due_date) as days_remaining
        FROM tasks t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN users u_assigned ON t.assigned_to = u_assigned.id 
        WHERE 1=1 $userCondition
        ORDER BY t.created_at DESC 
        LIMIT 5
    ";

    $recentTasksStmt = $db->prepare($recentTasksQuery);
    $recentTasksStmt->execute($params);
    $recentTasks = $recentTasksStmt->fetchAll();

    // النشاط الأخير
    $recentActivityQuery = "
        SELECT al.*, u.username 
        FROM activity_log al 
        LEFT JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC 
        LIMIT 10
    ";

    $recentActivityStmt = $db->prepare($recentActivityQuery);
    $recentActivityStmt->execute();
    $recentActivity = $recentActivityStmt->fetchAll();

    // المهام القادمة (المواعيد الوشيكة)
    $upcomingTasksQuery = "
        SELECT t.*, p.name as project_name, u_assigned.username as assigned_to_username
        FROM tasks t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN users u_assigned ON t.assigned_to = u_assigned.id 
        WHERE t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) 
        AND t.status NOT IN ('completed', 'cancelled')
        $userCondition
        ORDER BY t.due_date ASC 
        LIMIT 5
    ";

    $upcomingTasksStmt = $db->prepare($upcomingTasksQuery);
    $upcomingTasksStmt->execute($params);
    $upcomingTasks = $upcomingTasksStmt->fetchAll();

    return [
        'success' => true,
        'data' => [
            'stats' => $stats,
            'recent_tasks' => $recentTasks,
            'recent_activity' => $recentActivity,
            'upcoming_tasks' => $upcomingTasks
        ]
    ];
}

function getQuickStats($auth, $user_id, $user_role) {
    $db = (new Database())->getConnection();

    $userCondition = "";
    $params = [];

    if ($user_role === 'user') {
        $userCondition = "AND (assigned_to = ? OR created_by = ?)";
        $params = [$user_id, $user_id];
    }

    // إحصائيات سريعة للمستخدم
    $quickStatsQuery = "
        SELECT 
            (SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'pending') as my_pending_tasks,
            (SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'in_progress') as my_in_progress_tasks,
            (SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND due_date < CURDATE() AND status != 'completed') as my_overdue_tasks,
            (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0) as unread_notifications,
            (SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND due_date = CURDATE()) as due_today_tasks
    ";

    $quickStatsStmt = $db->prepare($quickStatsQuery);
    $quickStatsStmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
    $quickStats = $quickStatsStmt->fetch();

    return [
        'success' => true,
        'data' => $quickStats
    ];
}
?>