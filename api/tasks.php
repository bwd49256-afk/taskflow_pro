<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/config.php';
require_once '../includes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$auth = new Auth();
$response = ['success' => false, 'message' => ''];

try {
    if (!$auth->isLoggedIn()) {
        throw new Exception('غير مصرح بالوصول. يرجى تسجيل الدخول.');
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if (empty($action)) {
        switch ($method) {
            case 'GET': $action = 'get'; break;
            case 'POST': $action = 'create'; break;
            case 'PUT': $action = 'update'; break;
            case 'DELETE': $action = 'delete'; break;
            default: $action = 'get';
        }
    }

    switch ($action) {
        case 'getAll':
        case 'get':
            $response = getTasks($auth);
            break;

        case 'getById':
            $response = getTaskById($auth);
            break;

        case 'create':
        case 'add':
            $response = createTask($auth);
            break;

        case 'update':
        case 'edit':
            $response = updateTask($auth);
            break;

        case 'updateStatus':
            $response = updateTaskStatus($auth);
            break;

        case 'delete':
        case 'remove':
            $response = deleteTask($auth);
            break;

        case 'getByProject':
            $response = getTasksByProject($auth);
            break;

        case 'getMyTasks':
            $response = getMyTasks($auth);
            break;

        case 'addComment':
            $response = addComment($auth);
            break;

        case 'getComments':
            $response = getComments($auth);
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

function getTasks($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    $status = $_GET['status'] ?? '';
    $priority = $_GET['priority'] ?? '';
    $project_id = intval($_GET['project_id'] ?? 0);
    $assigned_to = intval($_GET['assigned_to'] ?? 0);
    $search = $_GET['search'] ?? '';
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;

    $query = "SELECT t.*, 
                     p.name as project_name,
                     u_assigned.username as assigned_to_username,
                     u_assigned.full_name as assigned_to_fullname,
                     u_created.username as created_by_username,
                     TIMESTAMPDIFF(DAY, NOW(), t.due_date) as days_remaining,
                     (SELECT COUNT(*) FROM comments c WHERE c.task_id = t.id) as comments_count
              FROM tasks t 
              LEFT JOIN projects p ON t.project_id = p.id 
              LEFT JOIN users u_assigned ON t.assigned_to = u_assigned.id 
              LEFT JOIN users u_created ON t.created_by = u_created.id 
              WHERE 1=1";

    $params = [];
    $conditions = [];

    if ($user_role === 'user') {
        $conditions[] = "(t.assigned_to = ? OR t.created_by = ? OR 
                         p.id IN (SELECT pt.project_id FROM project_teams pt 
                                 JOIN team_members tm ON pt.team_id = tm.team_id 
                                 WHERE tm.user_id = ?))";
        $params[] = $user_id;
        $params[] = $user_id;
        $params[] = $user_id;
    }

    if (!empty($status)) {
        $conditions[] = "t.status = ?";
        $params[] = $status;
    }

    if (!empty($priority)) {
        $conditions[] = "t.priority = ?";
        $params[] = $priority;
    }

    if ($project_id > 0) {
        $conditions[] = "t.project_id = ?";
        $params[] = $project_id;
    }

    if ($assigned_to > 0) {
        $conditions[] = "t.assigned_to = ?";
        $params[] = $assigned_to;
    }

    if (!empty($search)) {
        $conditions[] = "(t.title LIKE ? OR t.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }

    $query .= " ORDER BY 
                CASE 
                    WHEN t.status = 'completed' THEN 3
                    WHEN t.due_date < CURDATE() THEN 0
                    ELSE 1 
                END,
                t.priority DESC,
                t.due_date ASC 
                LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    $countQuery = "SELECT COUNT(*) as total FROM tasks t 
                   LEFT JOIN projects p ON t.project_id = p.id 
                   WHERE 1=1";
    
    if (!empty($conditions)) {
        $countQuery .= " AND " . implode(" AND ", $conditions);
    }

    $countStmt = $db->prepare($countQuery);
    $countParams = array_slice($params, 0, count($params) - 2);
    $countStmt->execute($countParams);
    $total = $countStmt->fetch()['total'];
    $totalPages = ceil($total / $limit);

    return [
        'success' => true,
        'data' => $tasks,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'totalPages' => $totalPages
        ]
    ];
}

function createTask($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];

    $required = ['title', 'project_id', 'due_date'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("حقل {$field} مطلوب");
        }
    }

    $project_id = intval($_POST['project_id']);
    if (!canAccessProject($auth, $project_id)) {
        throw new Exception('غير مصرح بإضافة مهام لهذا المشروع');
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'pending';
    $priority = $_POST['priority'] ?? 'medium';
    $start_date = $_POST['start_date'] ?? null;
    $due_date = $_POST['due_date'];
    $assigned_to = intval($_POST['assigned_to'] ?? 0);
    $estimated_hours = floatval($_POST['estimated_hours'] ?? 0);

    if ($assigned_to <= 0) {
        $assigned_to = $user_id;
    }

    $query = "INSERT INTO tasks 
              (title, description, status, priority, start_date, due_date, 
               estimated_hours, project_id, assigned_to, created_by) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    $success = $stmt->execute([
        $title, $description, $status, $priority, $start_date, $due_date,
        $estimated_hours, $project_id, $assigned_to, $user_id
    ]);

    if ($success) {
        $task_id = $db->lastInsertId();
        
        if ($assigned_to != $user_id) {
            sendNotification($assigned_to, 'مهمة جديدة', 
                "تم تعيينك في مهمة جديدة: {$title}", 'task', $task_id);
        }

        logActivity($user_id, 'task_create', "إنشاء مهمة جديدة: {$title}");

        return [
            'success' => true,
            'message' => 'تم إنشاء المهمة بنجاح',
            'task_id' => $task_id
        ];
    } else {
        throw new Exception('فشل في إنشاء المهمة');
    }
}

function updateTaskStatus($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];
    
    $task_id = intval($_POST['task_id'] ?? $_GET['task_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    if ($task_id <= 0 || empty($new_status)) {
        throw new Exception('بيانات غير صالحة');
    }

    if (!canAccessTask($auth, $task_id)) {
        throw new Exception('غير مصرح بتعديل هذه المهمة');
    }

    $currentQuery = "SELECT t.*, u_assigned.username as assigned_to_username 
                     FROM tasks t 
                     LEFT JOIN users u_assigned ON t.assigned_to = u_assigned.id 
                     WHERE t.id = ?";
    $currentStmt = $db->prepare($currentQuery);
    $currentStmt->execute([$task_id]);
    $task = $currentStmt->fetch();

    if (!$task) {
        throw new Exception('المهمة غير موجودة');
    }

    $query = "UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($query);
    $success = $stmt->execute([$new_status, $task_id]);

    if ($success) {
        if ($task['assigned_to'] != $user_id) {
            $status_text = getStatusText($new_status);
            sendNotification($task['assigned_to'], 'تحديث حالة المهمة',
                "تم تغيير حالة المهمة '{$task['title']}' إلى {$status_text}", 'task', $task_id);
        }

        logActivity($user_id, 'task_update', 
            "تحديث حالة المهمة '{$task['title']}' إلى {$new_status}");

        return [
            'success' => true,
            'message' => 'تم تحديث حالة المهمة بنجاح'
        ];
    } else {
        throw new Exception('فشل في تحديث حالة المهمة');
    }
}

function canAccessTask($auth, $task_id) {
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    if ($user_role === 'admin') {
        return true;
    }

    $db = (new Database())->getConnection();
    $query = "SELECT t.* FROM tasks t 
              LEFT JOIN projects p ON t.project_id = p.id 
              WHERE t.id = ? AND (
                  t.assigned_to = ? OR 
                  t.created_by = ? OR
                  p.id IN (SELECT pt.project_id FROM project_teams pt 
                          JOIN team_members tm ON pt.team_id = tm.team_id 
                          WHERE tm.user_id = ?)
              )";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$task_id, $user_id, $user_id, $user_id]);
    
    return $stmt->rowCount() > 0;
}

function getStatusText($status) {
    $statuses = [
        'pending' => 'معلقة',
        'in_progress' => 'قيد التنفيذ',
        'review' => 'تحت المراجعة',
        'completed' => 'مكتملة',
        'cancelled' => 'ملغاة'
    ];
    
    return $statuses[$status] ?? $status;
}

function sendNotification($user_id, $title, $message, $type, $related_id = null) {
    $db = (new Database())->getConnection();
    
    $query = "INSERT INTO notifications 
              (user_id, title, message, type, related_type, related_id) 
              VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    return $stmt->execute([$user_id, $title, $message, 'info', $type, $related_id]);
}

function canAccessProject($auth, $project_id) {
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    if ($user_role === 'admin' || $user_role === 'manager') {
        return true;
    }

    $db = (new Database())->getConnection();
    $query = "SELECT 1 FROM project_teams pt 
              JOIN team_members tm ON pt.team_id = tm.team_id 
              WHERE pt.project_id = ? AND tm.user_id = ?";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$project_id, $user_id]);
    
    return $stmt->rowCount() > 0;
}

function logActivity($user_id, $action, $description) {
    $db = (new Database())->getConnection();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $query = "INSERT INTO activity_log (user_id, action, description, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id, $action, $description, $ip_address, $user_agent]);
}
?>