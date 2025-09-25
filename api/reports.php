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

    $action = $_GET['action'] ?? 'getOverview';
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    switch ($action) {
        case 'getOverview':
            $response = getOverviewReport($auth, $user_id, $user_role);
            break;

        case 'getPerformance':
            $response = getPerformanceReport($auth, $user_id, $user_role);
            break;

        case 'getProjectProgress':
            $response = getProjectProgressReport($auth, $user_id, $user_role);
            break;

        case 'getTeamPerformance':
            $response = getTeamPerformanceReport($auth, $user_id, $user_role);
            break;

        case 'getFinancial':
            $response = getFinancialReport($auth, $user_id, $user_role);
            break;

        case 'getTaskAnalytics':
            $response = getTaskAnalytics($auth, $user_id, $user_role);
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

function getOverviewReport($auth, $user_id, $user_role) {
    $db = (new Database())->getConnection();

    // الإحصائيات العامة
    $statsQuery = "SELECT 
        (SELECT COUNT(*) FROM projects WHERE status = 'active') as active_projects,
        (SELECT COUNT(*) FROM projects WHERE status = 'completed') as completed_projects,
        (SELECT COUNT(*) FROM tasks WHERE status = 'completed') as completed_tasks,
        (SELECT COUNT(*) FROM tasks WHERE status = 'in_progress') as in_progress_tasks,
        (SELECT COUNT(*) FROM tasks WHERE due_date < CURDATE() AND status != 'completed') as overdue_tasks,
        (SELECT COUNT(DISTINCT user_id) FROM time_entries WHERE DATE(start_time) = CURDATE()) as active_users_today";

    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->execute();
    $stats = $statsStmt->fetch();

    // توزيع المهام حسب الحالة
    $tasksDistributionQuery = "SELECT status, COUNT(*) as count FROM tasks GROUP BY status";
    $tasksDistributionStmt = $db->prepare($tasksDistributionQuery);
    $tasksDistributionStmt->execute();
    $tasksDistribution = $tasksDistributionStmt->fetchAll();

    // توزيع المشاريع حسب الأولوية
    $projectsPriorityQuery = "SELECT priority, COUNT(*) as count FROM projects GROUP BY priority";
    $projectsPriorityStmt = $db->prepare($projectsPriorityQuery);
    $projectsPriorityStmt->execute();
    $projectsPriority = $projectsPriorityStmt->fetchAll();

    // المهام المتأخرة
    $overdueTasksQuery = "SELECT t.title, t.due_date, p.name as project_name, u.username as assigned_to 
                         FROM tasks t 
                         LEFT JOIN projects p ON t.project_id = p.id 
                         LEFT JOIN users u ON t.assigned_to = u.id 
                         WHERE t.due_date < CURDATE() AND t.status != 'completed' 
                         ORDER BY t.due_date ASC 
                         LIMIT 10";
    $overdueTasksStmt = $db->prepare($overdueTasksQuery);
    $overdueTasksStmt->execute();
    $overdueTasks = $overdueTasksStmt->fetchAll();

    // النشاط الأخير
    $recentActivityQuery = "SELECT al.*, u.username 
                           FROM activity_log al 
                           LEFT JOIN users u ON al.user_id = u.id 
                           ORDER BY al.created_at DESC 
                           LIMIT 10";
    $recentActivityStmt = $db->prepare($recentActivityQuery);
    $recentActivityStmt->execute();
    $recentActivity = $recentActivityStmt->fetchAll();

    return [
        'success' => true,
        'data' => [
            'stats' => $stats,
            'tasks_distribution' => $tasksDistribution,
            'projects_priority' => $projectsPriority,
            'overdue_tasks' => $overdueTasks,
            'recent_activity' => $recentActivity
        ]
    ];
}

function getPerformanceReport($auth, $user_id, $user_role) {
    $db = (new Database())->getConnection();

    // أداء المستخدمين
    $userPerformanceQuery = "
        SELECT u.username, u.full_name,
               COUNT(t.id) as total_tasks,
               COUNT(CASE WHEN t.status = 'completed' THEN 1 END) as completed_tasks,
               COUNT(CASE WHEN t.due_date < CURDATE() AND t.status != 'completed' THEN 1 END) as overdue_tasks,
               AVG(TIMESTAMPDIFF(HOUR, t.created_at, t.updated_at)) as avg_completion_time
        FROM users u 
        LEFT JOIN tasks t ON u.id = t.assigned_to 
        WHERE t.id IS NOT NULL
        GROUP BY u.id 
        ORDER BY completed_tasks DESC
    ";

    $userPerformanceStmt = $db->prepare($userPerformanceQuery);
    $userPerformanceStmt->execute();
    $userPerformance = $userPerformanceStmt->fetchAll();

    // إنتاجية الفريق (آخر 7 أيام)
    $teamProductivityQuery = "
        SELECT DATE(te.start_time) as date,
               COUNT(DISTINCT te.user_id) as active_users,
               COUNT(te.id) as time_entries,
               SUM(te.duration_minutes) as total_minutes
        FROM time_entries te 
        WHERE te.start_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(te.start_time)
        ORDER BY date
    ";

    $teamProductivityStmt = $db->prepare($teamProductivityQuery);
    $teamProductivityStmt->execute();
    $teamProductivity = $teamProductivityStmt->fetchAll();

    return [
        'success' => true,
        'data' => [
            'user_performance' => $userPerformance,
            'team_productivity' => $teamProductivity
        ]
    ];
}

function getProjectProgressReport($auth, $user_id, $user_role) {
    $db = (new Database())->getConnection();

    $projectProgressQuery = "
        SELECT p.name, p.status, p.priority, p.progress, p.start_date, p.end_date,
               COUNT(t.id) as total_tasks,
               COUNT(CASE WHEN t.status = 'completed' THEN 1 END) as completed_tasks,
               DATEDIFF(p.end_date, CURDATE()) as days_remaining
        FROM projects p 
        LEFT JOIN tasks t ON p.id = t.project_id 
        GROUP BY p.id 
        ORDER BY p.priority DESC, days_remaining ASC
    ";

    $projectProgressStmt = $db->prepare($projectProgressQuery);
    $projectProgressStmt->execute();
    $projectProgress = $projectProgressStmt->fetchAll();

    // تقدم المشاريع بمرور الوقت
    $projectTimelineQuery = "
        SELECT p.name,
               DATE(t.created_at) as date,
               COUNT(t.id) as tasks_created,
               COUNT(CASE WHEN t.status = 'completed' THEN 1 END) as tasks_completed
        FROM projects p 
        LEFT JOIN tasks t ON p.id = t.project_id 
        WHERE t.created_at IS NOT NULL
        GROUP BY p.id, DATE(t.created_at)
        ORDER BY date
    ";

    $projectTimelineStmt = $db->prepare($projectTimelineQuery);
    $projectTimelineStmt->execute();
    $projectTimeline = $projectTimelineStmt->fetchAll();

    return [
        'success' => true,
        'data' => [
            'project_progress' => $projectProgress,
            'project_timeline' => $projectTimeline
        ]
    ];
}

function getTaskAnalytics($auth, $user_id, $user_role) {
    $db = (new Database())->getConnection();

    // تحليل المهام حسب الأولوية
    $taskPriorityQuery = "
        SELECT priority, 
               COUNT(*) as total,
               AVG(TIMESTAMPDIFF(DAY, created_at, updated_at)) as avg_duration,
               AVG(progress) as avg_progress
        FROM tasks 
        GROUP BY priority
    ";

    $taskPriorityStmt = $db->prepare($taskPriorityQuery);
    $taskPriorityStmt->execute();
    $taskPriority = $taskPriorityStmt->fetchAll();

    // المهام الأكثر تعقيداً
    $complexTasksQuery = "
        SELECT t.title, t.priority, t.progress,
               COUNT(c.id) as comments_count,
               COUNT(a.id) as attachments_count,
               te.total_time
        FROM tasks t 
        LEFT JOIN comments c ON t.id = c.task_id 
        LEFT JOIN attachments a ON t.id = a.task_id 
        LEFT JOIN (
            SELECT task_id, SUM(duration_minutes) as total_time 
            FROM time_entries 
            GROUP BY task_id
        ) te ON t.id = te.task_id
        GROUP BY t.id 
        ORDER BY comments_count + attachments_count DESC 
        LIMIT 10
    ";

    $complexTasksStmt = $db->prepare($complexTasksQuery);
    $complexTasksStmt->execute();
    $complexTasks = $complexTasksStmt->fetchAll();

    return [
        'success' => true,
        'data' => [
            'task_priority_analysis' => $taskPriority,
            'complex_tasks' => $complexTasks
        ]
    ];
}
?>