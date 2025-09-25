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
            $response = getProjects($auth);
            break;

        case 'getById':
            $response = getProjectById($auth);
            break;

        case 'create':
        case 'add':
            $response = createProject($auth);
            break;

        case 'update':
        case 'edit':
            $response = updateProject($auth);
            break;

        case 'delete':
        case 'remove':
            $response = deleteProject($auth);
            break;

        case 'getStats':
            $response = getProjectStats($auth);
            break;

        case 'getTeam':
            $response = getProjectTeam($auth);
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

function getProjects($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;

    $query = "SELECT p.*, 
                     u.username as created_by_name,
                     COUNT(t.id) as tasks_count,
                     COUNT(CASE WHEN t.status = 'completed' THEN 1 END) as completed_tasks
              FROM projects p 
              LEFT JOIN users u ON p.created_by = u.id 
              LEFT JOIN tasks t ON p.id = t.project_id 
              WHERE 1=1";

    $params = [];
    $conditions = [];

    if ($user_role === 'user') {
        $conditions[] = "p.id IN (SELECT pt.project_id FROM project_teams pt 
                                 JOIN team_members tm ON pt.team_id = tm.team_id 
                                 WHERE tm.user_id = ?)";
        $params[] = $user_id;
    }

    if (!empty($status)) {
        $conditions[] = "p.status = ?";
        $params[] = $status;
    }

    if (!empty($search)) {
        $conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }

    $query .= " GROUP BY p.id 
                ORDER BY p.created_at DESC 
                LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();

    $countQuery = "SELECT COUNT(DISTINCT p.id) as total 
                   FROM projects p 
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
        'data' => $projects,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'totalPages' => $totalPages
        ]
    ];
}

function getProjectById($auth) {
    $db = (new Database())->getConnection();
    $project_id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

    if ($project_id <= 0) {
        throw new Exception('معرف المشروع غير صالح');
    }

    if (!canAccessProject($auth, $project_id)) {
        throw new Exception('غير مصرح بالوصول إلى هذا المشروع');
    }

    $query = "SELECT p.*, 
                     u.username as created_by_name,
                     u.full_name as created_by_fullname,
                     COUNT(t.id) as tasks_count,
                     COUNT(CASE WHEN t.status = 'completed' THEN 1 END) as completed_tasks,
                     COUNT(CASE WHEN t.status = 'in_progress' THEN 1 END) as in_progress_tasks,
                     COUNT(CASE WHEN t.status = 'pending' THEN 1 END) as pending_tasks
              FROM projects p 
              LEFT JOIN users u ON p.created_by = u.id 
              LEFT JOIN tasks t ON p.id = t.project_id 
              WHERE p.id = ? 
              GROUP BY p.id";

    $stmt = $db->prepare($query);
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();

    if (!$project) {
        throw new Exception('المشروع غير موجود');
    }

    $teamQuery = "SELECT t.name as team_name, tm.role, 
                         u.id as user_id, u.username, u.full_name, u.job_title
                  FROM project_teams pt 
                  JOIN teams t ON pt.team_id = t.id 
                  JOIN team_members tm ON t.id = tm.team_id 
                  JOIN users u ON tm.user_id = u.id 
                  WHERE pt.project_id = ?";
    
    $teamStmt = $db->prepare($teamQuery);
    $teamStmt->execute([$project_id]);
    $team = $teamStmt->fetchAll();

    $project['team'] = $team;

    return [
        'success' => true,
        'data' => $project
    ];
}

function createProject($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];

    if (!$auth->checkPermission('manager')) {
        throw new Exception('غير مصرح بإنشاء مشاريع جديدة');
    }

    $required = ['name', 'description', 'start_date', 'end_date'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("حقل {$field} مطلوب");
        }
    }

    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = $_POST['status'] ?? 'planned';
    $priority = $_POST['priority'] ?? 'medium';
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $budget = floatval($_POST['budget'] ?? 0);

    if (strtotime($start_date) > strtotime($end_date)) {
        throw new Exception('تاريخ البدء يجب أن يكون قبل تاريخ الانتهاء');
    }

    $query = "INSERT INTO projects 
              (name, description, status, priority, start_date, end_date, budget, created_by) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($query);
    $success = $stmt->execute([
        $name, $description, $status, $priority, $start_date, $end_date, $budget, $user_id
    ]);

    if ($success) {
        $project_id = $db->lastInsertId();
        
        logActivity($user_id, 'project_create', "إنشاء مشروع جديد: {$name}");

        return [
            'success' => true,
            'message' => 'تم إنشاء المشروع بنجاح',
            'project_id' => $project_id
        ];
    } else {
        throw new Exception('فشل في إنشاء المشروع');
    }
}

function updateProject($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];
    $project_id = intval($_POST['id'] ?? 0);

    if ($project_id <= 0) {
        throw new Exception('معرف المشروع غير صالح');
    }

    if (!canModifyProject($auth, $project_id)) {
        throw new Exception('غير مصرح بتعديل هذا المشروع');
    }

    $currentQuery = "SELECT * FROM projects WHERE id = ?";
    $currentStmt = $db->prepare($currentQuery);
    $currentStmt->execute([$project_id]);
    $current = $currentStmt->fetch();

    if (!$current) {
        throw new Exception('المشروع غير موجود');
    }

    $fields = ['name', 'description', 'status', 'priority', 'start_date', 'end_date', 'budget', 'progress'];
    $updates = [];
    $params = [];

    foreach ($fields as $field) {
        if (isset($_POST[$field]) && $_POST[$field] != $current[$field]) {
            $updates[] = "{$field} = ?";
            $params[] = $_POST[$field];
        }
    }

    if (empty($updates)) {
        throw new Exception('لا توجد تغييرات للحفظ');
    }

    $params[] = $project_id;
    $query = "UPDATE projects SET " . implode(', ', $updates) . " WHERE id = ?";

    $stmt = $db->prepare($query);
    $success = $stmt->execute($params);

    if ($success) {
        logActivity($user_id, 'project_update', "تحديث المشروع: {$current['name']}");

        return [
            'success' => true,
            'message' => 'تم تحديث المشروع بنجاح'
        ];
    } else {
        throw new Exception('فشل في تحديث المشروع');
    }
}

function deleteProject($auth) {
    $db = (new Database())->getConnection();
    $user_id = $_SESSION['user_id'];
    $project_id = intval($_POST['id'] ?? $_GET['id'] ?? 0);

    if ($project_id <= 0) {
        throw new Exception('معرف المشروع غير صالح');
    }

    if (!$auth->checkPermission('manager')) {
        throw new Exception('غير مصرح بحذف المشاريع');
    }

    $nameQuery = "SELECT name FROM projects WHERE id = ?";
    $nameStmt = $db->prepare($nameQuery);
    $nameStmt->execute([$project_id]);
    $project = $nameStmt->fetch();

    if (!$project) {
        throw new Exception('المشروع غير موجود');
    }

    $query = "DELETE FROM projects WHERE id = ?";
    $stmt = $db->prepare($query);
    $success = $stmt->execute([$project_id]);

    if ($success) {
        logActivity($user_id, 'project_delete', "حذف المشروع: {$project['name']}");

        return [
            'success' => true,
            'message' => 'تم حذف المشروع بنجاح'
        ];
    } else {
        throw new Exception('فشل في حذف المشروع');
    }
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

function canModifyProject($auth, $project_id) {
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    if ($user_role === 'admin') {
        return true;
    }

    if ($user_role === 'manager') {
        $db = (new Database())->getConnection();
        $query = "SELECT created_by FROM projects WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$project_id]);
        $project = $stmt->fetch();
        
        return $project && ($project['created_by'] == $user_id || $user_role === 'admin');
    }

    return false;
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