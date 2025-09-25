<?php
// dashboard.php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/config.php';
require_once 'includes/Auth.php';

$auth = new Auth();
$current_user = $auth->getCurrentUser();
$page_title = trans('dashboard', 'لوحة التحكم');
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - TaskFlow Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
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
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-home"></i> <?php echo trans('home', 'الرئيسية'); ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="projects.php">
                            <i class="fas fa-project-diagram"></i> <?php echo trans('projects', 'المشاريع'); ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tasks.php">
                            <i class="fas fa-tasks"></i> <?php echo trans('tasks', 'المهام'); ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="fas fa-chart-bar"></i> <?php echo trans('reports', 'التقارير'); ?>
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($current_user['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-user"></i> <?php echo trans('profile', 'الملف الشخصي'); ?></a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i> <?php echo trans('settings', 'الإعدادات'); ?></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout', 'تسجيل الخروج'); ?></a></li>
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
                        <h6 class="sidebar-heading"><?php echo trans('project_management', 'إدارة المشاريع'); ?></h6>
                        <ul class="nav flex-column">
                            <li class="nav-item">
                                <a class="nav-link" href="projects.php?filter=all">
                                    <i class="fas fa-list"></i> <?php echo trans('all_projects', 'جميع المشاريع'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="projects.php?filter=active">
                                    <i class="fas fa-play-circle"></i> <?php echo trans('active_projects', 'المشاريع النشطة'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="projects.php?filter=completed">
                                    <i class="fas fa-check-circle"></i> <?php echo trans('completed_projects', 'المشاريع المكتملة'); ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="sidebar-section">
                        <h6 class="sidebar-heading"><?php echo trans('task_management', 'إدارة المهام'); ?></h6>
                        <ul class="nav flex-column">
                            <li class="nav-item">
                                <a class="nav-link" href="tasks.php?filter=my_tasks">
                                    <i class="fas fa-user"></i> <?php echo trans('my_tasks', 'مهامي'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="tasks.php?filter=overdue">
                                    <i class="fas fa-exclamation-triangle"></i> <?php echo trans('overdue_tasks', 'المهام المتأخرة'); ?>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="tasks.php?filter=today">
                                    <i class="fas fa-calendar-day"></i> <?php echo trans('tasks_due_today', 'مهام اليوم'); ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><?php echo $page_title; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-sm btn-outline-primary" onclick="refreshDashboard()">
                            <i class="fas fa-sync-alt"></i> <?php echo trans('refresh', 'تحديث'); ?>
                        </button>
                    </div>
                </div>

                <div class="row stats-cards">
                    <div class="col-xl-3 col-lg-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            <?php echo trans('active_projects', 'المشاريع النشطة'); ?>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="activeProjects">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-project-diagram fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            <?php echo trans('completed_tasks', 'المهام المكتملة'); ?>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="completedTasks">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            <?php echo trans('in_progress_tasks', 'المهام قيد التنفيذ'); ?>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="inProgressTasks">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-spinner fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-6 mb-4">
                        <div class="card border-left-danger shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                            <?php echo trans('overdue_tasks', 'المهام المتأخرة'); ?>
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="overdueTasks">0</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary"><?php echo trans('recent_tasks', 'أحدث المهام'); ?></h6>
                            </div>
                            <div class="card-body">
                                <div id="recentTasksList">
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-spinner fa-spin"></i> <?php echo trans('loading', 'جاري تحميل البيانات...'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary"><?php echo trans('recent_activity', 'النشاط الأخير'); ?></h6>
                            </div>
                            <div class="card-body">
                                <div id="recentActivity">
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-spinner fa-spin"></i> <?php echo trans('loading', 'جاري تحميل البيانات...'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
