<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/config.php';
require_once 'includes/Auth.php';

$auth = new Auth();
$current_user = $auth->getCurrentUser();

$page_title = trans('tasks', 'المهام');
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المهام - TaskFlow Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/tasks.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-tasks me-2"></i>TaskFlow Pro
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-home"></i> الرئيسية
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="projects.php">
                            <i class="fas fa-project-diagram"></i> المشاريع
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="tasks.php">
                            <i class="fas fa-tasks"></i> المهام
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar"></i> التقارير
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($current_user['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-user"></i> الملف الشخصي</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid main-container">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="sidebar-sticky pt-3">
                    <div class="sidebar-section">
                        <h6 class="sidebar-heading">إدارة المهام</h6>
                        <ul class="nav flex-column">
                            <li class="nav-item">
                                <a class="nav-link active" href="tasks.php?filter=all">
                                    <i class="fas fa-list"></i> جميع المهام
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="tasks.php?filter=my_tasks">
                                    <i class="fas fa-user"></i> مهامي
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="tasks.php?filter=overdue">
                                    <i class="fas fa-exclamation-triangle"></i> المهام المتأخرة
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="tasks.php?filter=today">
                                    <i class="fas fa-calendar-day"></i> مهام اليوم
                                </a>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="sidebar-section">
                        <h6 class="sidebar-heading">عرض المهام</h6>
                        <ul class="nav flex-column">
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0)" onclick="toggleView('list')">
                                    <i class="fas fa-list"></i> عرض قائمة
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0)" onclick="toggleView('board')">
                                    <i class="fas fa-th"></i> عرض لوحة
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="bi bi-list-task"></i> <?php echo trans('tasks', 'المهام'); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button class="btn btn-outline-secondary" onclick="toggleView('list')">
                                <i class="fas fa-list"></i> عرض قائمة
                            </button>
                            <button class="btn btn-outline-secondary" onclick="toggleView('board')">
                                <i class="fas fa-th"></i> عرض لوحة
                            </button>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                            <i class="fas fa-plus"></i> إضافة مهمة
                        </button>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="بحث في المهام..." id="taskSearch">
                            <button class="btn btn-outline-secondary" onclick="searchTasks()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="projectFilter" onchange="filterTasks()">
                            <option value="">جميع المشاريع</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="statusFilter" onchange="filterTasks()">
                            <option value="">جميع الحالات</option>
                            <option value="pending">معلقة</option>
                            <option value="in_progress">قيد التنفيذ</option>
                            <option value="review">مراجعة</option>
                            <option value="completed">مكتملة</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" id="priorityFilter" onchange="filterTasks()">
                            <option value="">جميع الأولويات</option>
                            <option value="high">عالي</option>
                            <option value="medium">متوسط</option>
                            <option value="low">منخفض</option>
                        </select>
                    </div>
                </div>

                <!-- عرض اللوحة (Board View) -->
                <div id="boardView" class="tasks-board d-none">
                    <div class="row">
                        <div class="col-lg-3">
                            <div class="status-column">
                                <h6 class="status-header bg-secondary text-white">معلقة</h6>
                                <div class="tasks-list" data-status="pending" id="pendingTasks">
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-spinner fa-spin"></i> جاري التحميل...
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="status-column">
                                <h6 class="status-header bg-primary text-white">قيد التنفيذ</h6>
                                <div class="tasks-list" data-status="in-progress" id="inProgressTasks">
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-spinner fa-spin"></i> جاري التحميل...
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="status-column">
                                <h6 class="status-header bg-warning text-white">مراجعة</h6>
                                <div class="tasks-list" data-status="review" id="reviewTasks">
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-spinner fa-spin"></i> جاري التحميل...
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="status-column">
                                <h6 class="status-header bg-success text-white">مكتملة</h6>
                                <div class="tasks-list" data-status="completed" id="completedTasks">
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-spinner fa-spin"></i> جاري التحميل...
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- عرض القائمة (List View) -->
                <div id="listView">
                    <div class="card">
                        <div class="card-header">
                            <div class="row">
                                <div class="col-md-3"><strong>المهمة</strong></div>
                                <div class="col-md-2"><strong>المشروع</strong></div>
                                <div class="col-md-2"><strong>الحالة</strong></div>
                                <div class="col-md-2"><strong>الأولوية</strong></div>
                                <div class="col-md-2"><strong>الموعد النهائي</strong></div>
                                <div class="col-md-1"><strong>الإجراءات</strong></div>
                            </div>
                        </div>
                        <div class="card-body" id="tasksListContainer">
                            <div class="text-center py-4 text-muted">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">جاري التحميل...</span>
                                </div>
                                <p class="mt-3">جاري تحميل المهام...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal إضافة مهمة -->
    <div class="modal fade" id="addTaskModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة مهمة جديدة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addTaskForm">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label"><?php echo trans('title', 'عنوان المهمة'); ?></label>
                                    <input type="text" class="form-control" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">الأولوية</label>
                                    <select class="form-select" name="priority" required>
                                        <option value="low">منخفض</option>
                                        <option value="medium" selected>متوسط</option>
                                        <option value="high">عالي</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label"><?php echo trans('description', 'الوصف'); ?></label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">المشروع</label>
                                    <select class="form-select" name="project_id" required id="projectSelect">
                                        <option value="">اختر المشروع</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">الحالة</label>
                                    <select class="form-select" name="status" required>
                                        <option value="pending">معلقة</option>
                                        <option value="in-progress">قيد التنفيذ</option>
                                        <option value="review">مراجعة</option>
                                        <option value="completed">مكتملة</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">تاريخ البدء</label>
                                    <input type="date" class="form-control" name="start_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">الموعد النهائي</label>
                                    <input type="date" class="form-control" name="due_date" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">تعيين إلى</label>
                            <select class="form-select" name="assigned_to" id="usersSelect">
                                <option value="">اختر المستخدم</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الساعات المتوقعة</label>
                            <input type="number" class="form-control" name="estimated_hours" step="0.5" min="0" placeholder="0">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-primary" onclick="addTask()">حفظ المهمة</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/tasks.js"></script>
</body>
</html>

<?php require_once 'includes/footer.php'; ?>