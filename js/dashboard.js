class Dashboard {
    constructor() {
        this.init();
    }
    
    init() {
        this.loadDashboardData();
        this.setupEventListeners();
        setInterval(() => this.loadDashboardData(), 30000);
    }
    
    setupEventListeners() {
        const refreshBtn = document.querySelector('button[onclick="refreshDashboard()"]');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                this.loadDashboardData();
            });
        }
    }
    
    async loadDashboardData() {
        try {
            const response = await fetch('api/dashboard.php?action=getStats');
            const data = await response.json();
            
            if (data.success) {
                this.updateStats(data.data.stats);
                this.updateRecentTasks(data.data.recentTasks);
                this.updateRecentActivity(data.data.recentActivity);
            } else {
                this.showMessage(data.message, 'error');
            }
        } catch (error) {
            console.error('Error loading dashboard data:', error);
            this.showMessage('خطأ في تحميل البيانات', 'error');
        }
    }
    
    updateStats(stats) {
        if (stats) {
            document.getElementById('activeProjects').textContent = stats.activeProjects || 0;
            document.getElementById('completedTasks').textContent = stats.completedTasks || 0;
            document.getElementById('inProgressTasks').textContent = stats.inProgressTasks || 0;
            document.getElementById('overdueTasks').textContent = stats.overdueTasks || 0;
        }
    }
    
    updateRecentTasks(tasks) {
        const container = document.getElementById('recentTasksList');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (!tasks || tasks.length === 0) {
            container.innerHTML = '<p class="text-muted text-center">لا توجد مهام حديثة</p>';
            return;
        }
        
        tasks.forEach(task => {
            const taskElement = this.createTaskElement(task);
            container.appendChild(taskElement);
        });
    }
    
    createTaskElement(task) {
        const div = document.createElement('div');
        div.className = `task-item task-priority-${task.priority} mb-3 p-3 border rounded`;
        
        const priorityText = {
            'high': 'عالي',
            'medium': 'متوسط',
            'low': 'منخفض'
        };
        
        const daysRemaining = task.days_remaining;
        let dueDateClass = '';
        let dueDateText = task.due_date;
        
        if (daysRemaining < 0) {
            dueDateClass = 'text-danger';
            dueDateText += ' (متأخر)';
        } else if (daysRemaining === 0) {
            dueDateClass = 'text-warning';
            dueDateText += ' (اليوم)';
        } else if (daysRemaining <= 3) {
            dueDateClass = 'text-warning';
        }
        
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <h6 class="mb-1 task-title">${this.escapeHtml(task.title)}</h6>
                    <small class="text-muted d-block">${this.escapeHtml(task.project_name)}</small>
                    <small class="${dueDateClass}">${dueDateText}</small>
                </div>
                <div class="text-end ms-3">
                    <span class="badge ${this.getStatusBadgeClass(task.status)} mb-1">
                        ${this.getStatusText(task.status)}
                    </span>
                    <br>
                    <small class="text-muted">${priorityText[task.priority]}</small>
                </div>
            </div>
        `;
        
        div.addEventListener('click', () => {
            window.location.href = `tasks.php?action=view&id=${task.id}`;
        });
        
        return div;
    }
    
    updateRecentActivity(activities) {
        const container = document.getElementById('recentActivity');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (!activities || activities.length === 0) {
            container.innerHTML = '<p class="text-muted text-center">لا يوجد نشاط حديث</p>';
            return;
        }
        
        activities.forEach(activity => {
            const activityElement = this.createActivityElement(activity);
            container.appendChild(activityElement);
        });
    }
    
    createActivityElement(activity) {
        const div = document.createElement('div');
        div.className = 'activity-item';
        
        const icon = this.getActivityIcon(activity.action);
        const time = this.formatTime(activity.created_at);
        
        div.innerHTML = `
            <div class="d-flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-${icon} text-primary"></i>
                </div>
                <div class="flex-grow-1 ms-3">
                    <small class="text-muted">${time}</small>
                    <p class="mb-1 small">${this.escapeHtml(activity.description)}</p>
                    <small class="text-muted">بواسطة: ${activity.username || 'نظام'}</small>
                </div>
            </div>
        `;
        
        return div;
    }
    
    getActivityIcon(action) {
        const icons = {
            'login': 'sign-in-alt',
            'project_create': 'project-diagram',
            'project_update': 'edit',
            'project_delete': 'trash',
            'task_create': 'tasks',
            'task_update': 'edit',
            'comment_add': 'comment'
        };
        return icons[action] || 'circle';
    }
    
    formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) {
            return 'الآن';
        } else if (diff < 3600000) {
            const minutes = Math.floor(diff / 60000);
            return `قبل ${minutes} دقيقة`;
        } else if (diff < 86400000) {
            const hours = Math.floor(diff / 3600000);
            return `قبل ${hours} ساعة`;
        } else {
            return date.toLocaleDateString('ar-SA');
        }
    }
    
    getStatusBadgeClass(status) {
        const statusClasses = {
            'pending': 'bg-secondary',
            'in_progress': 'bg-primary',
            'review': 'bg-warning',
            'completed': 'bg-success',
            'overdue': 'bg-danger'
        };
        return statusClasses[status] || 'bg-secondary';
    }
    
    getStatusText(status) {
        const statuses = {
            'pending': 'معلقة',
            'in_progress': 'قيد التنفيذ',
            'review': 'مراجعة',
            'completed': 'مكتملة',
            'overdue': 'متأخرة'
        };
        return statuses[status] || status;
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    showMessage(message, type) {
        // إزالة أي رسائل سابقة
        const existingAlerts = document.querySelectorAll('.alert-dashboard');
        existingAlerts.forEach(alert => alert.remove());
        
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dashboard alert-dismissible fade show position-fixed`;
        alert.style.cssText = 'top: 80px; left: 20px; z-index: 9999; max-width: 400px;';
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(alert);
        
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }
}

function refreshDashboard() {
    if (window.dashboard) {
        window.dashboard.loadDashboardData();
        window.dashboard.showMessage('تم تحديث البيانات بنجاح', 'success');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.dashboard = new Dashboard();
});