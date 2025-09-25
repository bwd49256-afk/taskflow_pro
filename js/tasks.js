class TasksManager {
    constructor() {
        this.currentView = 'list';
        this.tasks = [];
        this.projects = [];
        this.users = [];
        this.filters = {
            search: '',
            project: '',
            status: '',
            priority: ''
        };
        this.init();
    }
    
    async init() {
        await this.loadProjects();
        await this.loadUsers();
        await this.loadTasks();
        this.setupEventListeners();
        this.setupDragAndDrop();
        this.setupModals();
    }
    
    async loadTasks() {
        try {
            const params = new URLSearchParams();
            
            if (this.filters.search) params.append('search', this.filters.search);
            if (this.filters.project) params.append('project_id', this.filters.project);
            if (this.filters.status) params.append('status', this.filters.status);
            if (this.filters.priority) params.append('priority', this.filters.priority);
            
            const response = await fetch(`api/tasks.php?action=getAll&${params}`);
            const data = await response.json();
            
            if (data.success) {
                this.tasks = data.data;
                this.renderTasks();
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error loading tasks:', error);
            this.showNotification('خطأ في تحميل المهام', 'error');
        }
    }
    
    async loadProjects() {
        try {
            const response = await fetch('api/projects.php?action=getAll');
            const data = await response.json();
            
            if (data.success) {
                this.projects = data.data;
                this.populateProjectFilters();
            }
        } catch (error) {
            console.error('Error loading projects:', error);
        }
    }
    
    async loadUsers() {
        try {
            const response = await fetch('api/users.php?action=getAll');
            const data = await response.json();
            
            if (data.success) {
                this.users = data.data;
                this.populateUserSelect();
            }
        } catch (error) {
            console.error('Error loading users:', error);
        }
    }
    
    populateProjectFilters() {
        const projectFilter = document.getElementById('projectFilter');
        const projectSelect = document.getElementById('projectSelect');
        
        if (projectFilter) {
            projectFilter.innerHTML = '<option value="">جميع المشاريع</option>';
            this.projects.forEach(project => {
                projectFilter.innerHTML += `<option value="${project.id}">${project.name}</option>`;
            });
        }
        
        if (projectSelect) {
            projectSelect.innerHTML = '<option value="">اختر المشروع</option>';
            this.projects.forEach(project => {
                projectSelect.innerHTML += `<option value="${project.id}">${project.name}</option>`;
            });
        }
    }
    
    populateUserSelect() {
        const usersSelect = document.getElementById('usersSelect');
        
        if (usersSelect) {
            usersSelect.innerHTML = '<option value="">اختر المستخدم</option>';
            this.users.forEach(user => {
                usersSelect.innerHTML += `<option value="${user.id}">${user.full_name || user.username}</option>`;
            });
        }
    }
    
    renderTasks() {
        this.renderListView();
        this.renderBoardView();
    }
    
    renderListView() {
        const container = document.getElementById('tasksListContainer');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (this.tasks.length === 0) {
            container.innerHTML = '<div class="text-center py-4 text-muted">لا توجد مهام</div>';
            return;
        }
        
        this.tasks.forEach(task => {
            const taskRow = this.createListTaskRow(task);
            container.appendChild(taskRow);
        });
    }
    
    createListTaskRow(task) {
        const row = document.createElement('div');
        row.className = 'task-row row align-items-center border-bottom py-2';
        
        const priorityClass = this.getPriorityClass(task.priority);
        const statusClass = this.getStatusClass(task.status);
        const isOverdue = task.days_remaining < 0 && task.status !== 'completed';
        
        row.innerHTML = `
            <div class="col-md-3">
                <div class="task-title fw-bold">${this.escapeHtml(task.title)}</div>
                <small class="text-muted">${this.escapeHtml(task.description?.substring(0, 50) || '')}...</small>
            </div>
            <div class="col-md-2">${this.escapeHtml(task.project_name)}</div>
            <div class="col-md-2">
                <span class="badge ${statusClass}">${this.getStatusText(task.status)}</span>
            </div>
            <div class="col-md-2">
                <span class="badge ${priorityClass}">${this.getPriorityText(task.priority)}</span>
            </div>
            <div class="col-md-2 ${isOverdue ? 'text-danger fw-bold' : ''}">
                ${task.due_date}
                ${isOverdue ? '<br><small class="text-danger">متأخر</small>' : ''}
            </div>
            <div class="col-md-1">
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary" onclick="tasksManager.editTask(${task.id})" title="تعديل">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-outline-danger" onclick="tasksManager.deleteTask(${task.id})" title="حذف">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        
        row.style.cursor = 'pointer';
        row.addEventListener('click', (e) => {
            if (!e.target.closest('button')) {
                this.viewTask(task.id);
            }
        });
        
        return row;
    }
    
    renderBoardView() {
        const statuses = ['pending', 'in_progress', 'review', 'completed'];
        
        statuses.forEach(status => {
            const container = document.getElementById(status + 'Tasks');
            if (!container) return;
            
            container.innerHTML = '';
            
            const filteredTasks = this.tasks.filter(task => task.status === status);
            
            if (filteredTasks.length === 0) {
                container.innerHTML = '<div class="text-center text-muted py-3">لا توجد مهام</div>';
                return;
            }
            
            filteredTasks.forEach(task => {
                const taskCard = this.createBoardTaskCard(task);
                container.appendChild(taskCard);
            });
        });
    }
    
    createBoardTaskCard(task) {
        const card = document.createElement('div');
        card.className = `task-card priority-${task.priority} mb-2`;
        card.draggable = true;
        card.dataset.taskId = task.id;
        
        const isOverdue = task.days_remaining < 0 && task.status !== 'completed';
        
        card.innerHTML = `
            <div class="task-actions">
                <button class="btn btn-sm btn-outline-primary" onclick="tasksManager.editTask(${task.id})" title="تعديل">
                    <i class="fas fa-edit"></i>
                </button>
            </div>
            <div class="task-title fw-bold">${this.escapeHtml(task.title)}</div>
            <div class="task-meta small">
                <div>${this.escapeHtml(task.project_name)}</div>
                <div class="${isOverdue ? 'text-danger fw-bold' : ''}">${task.due_date}</div>
                ${isOverdue ? '<div class="text-danger">متأخر</div>' : ''}
            </div>
        `;
        
        card.addEventListener('click', (e) => {
            if (!e.target.closest('button')) {
                this.viewTask(task.id);
            }
        });
        
        return card;
    }
    
    setupDragAndDrop() {
        const tasksLists = document.querySelectorAll('.tasks-list');
        
        tasksLists.forEach(list => {
            list.addEventListener('dragover', this.handleDragOver);
            list.addEventListener('drop', (e) => this.handleDrop(e, list));
        });
        
        document.addEventListener('dragstart', this.handleDragStart.bind(this));
    }
    
    handleDragStart(e) {
        if (e.target.classList.contains('task-card')) {
            e.dataTransfer.setData('text/plain', e.target.dataset.taskId);
            e.target.classList.add('dragging');
        }
    }
    
    handleDragOver(e) {
        e.preventDefault();
        e.currentTarget.classList.add('active');
    }
    
    async handleDrop(e, list) {
        e.preventDefault();
        e.currentTarget.classList.remove('active');
        
        const taskId = e.dataTransfer.getData('text/plain');
        const newStatus = list.dataset.status;
        
        await this.updateTaskStatus(taskId, newStatus);
    }
    
    async updateTaskStatus(taskId, newStatus) {
        try {
            const formData = new FormData();
            formData.append('action', 'updateStatus');
            formData.append('task_id', taskId);
            formData.append('status', newStatus);
            
            const response = await fetch('api/tasks.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                await this.loadTasks();
                this.showNotification('تم تحديث حالة المهمة بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error updating task status:', error);
            this.showNotification('خطأ في تحديث المهمة', 'error');
        }
    }
    
    setupEventListeners() {
        const searchInput = document.getElementById('taskSearch');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce(() => {
                this.filters.search = searchInput.value;
                this.loadTasks();
            }, 300));
        }
        
        const filterSelects = ['projectFilter', 'statusFilter', 'priorityFilter'];
        filterSelects.forEach(selectId => {
            const select = document.getElementById(selectId);
            if (select) {
                select.addEventListener('change', () => {
                    this.filters[selectId.replace('Filter', '')] = select.value;
                    this.loadTasks();
                });
            }
        });
    }
    
    setupModals() {
        const addTaskModal = document.getElementById('addTaskModal');
        if (addTaskModal) {
            addTaskModal.addEventListener('show.bs.modal', () => {
                this.populateProjectFilters();
                this.populateUserSelect();
            });
        }
    }
    
    async addTask() {
        const form = document.getElementById('addTaskForm');
        const formData = new FormData(form);
        formData.append('action', 'create');
        
        try {
            const response = await fetch('api/tasks.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('addTaskModal'));
                modal.hide();
                
                await this.loadTasks();
                this.showNotification('تم إضافة المهمة بنجاح', 'success');
                form.reset();
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error adding task:', error);
            this.showNotification('خطأ في إضافة المهمة', 'error');
        }
    }
    
    async editTask(taskId) {
        try {
            const response = await fetch(`api/tasks.php?action=getById&id=${taskId}`);
            const data = await response.json();
            
            if (data.success) {
                this.showTaskModal(data.data);
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error loading task:', error);
            this.showNotification('خطأ في تحميل بيانات المهمة', 'error');
        }
    }
    
    showTaskModal(task) {
        const modalHtml = `
            <div class="modal fade" id="editTaskModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">تعديل المهمة: ${this.escapeHtml(task.title)}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="editTaskForm">
                                <input type="hidden" name="id" value="${task.id}">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="form-label">عنوان المهمة</label>
                                            <input type="text" class="form-control" name="title" value="${this.escapeHtml(task.title)}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">الأولوية</label>
                                            <select class="form-select" name="priority" required>
                                                <option value="low" ${task.priority === 'low' ? 'selected' : ''}>منخفض</option>
                                                <option value="medium" ${task.priority === 'medium' ? 'selected' : ''}>متوسط</option>
                                                <option value="high" ${task.priority === 'high' ? 'selected' : ''}>عالي</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الوصف</label>
                                    <textarea class="form-control" name="description" rows="3">${this.escapeHtml(task.description || '')}</textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">الحالة</label>
                                            <select class="form-select" name="status" required>
                                                <option value="pending" ${task.status === 'pending' ? 'selected' : ''}>معلقة</option>
                                                <option value="in_progress" ${task.status === 'in_progress' ? 'selected' : ''}>قيد التنفيذ</option>
                                                <option value="review" ${task.status === 'review' ? 'selected' : ''}>مراجعة</option>
                                                <option value="completed" ${task.status === 'completed' ? 'selected' : ''}>مكتملة</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">الموعد النهائي</label>
                                            <input type="date" class="form-control" name="due_date" value="${task.due_date}" required>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                            <button type="button" class="btn btn-primary" onclick="tasksManager.updateTask()">حفظ التغييرات</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        const modal = new bootstrap.Modal(document.getElementById('editTaskModal'));
        modal.show();
        
        document.getElementById('editTaskModal').addEventListener('hidden.bs.modal', function() {
            this.remove();
        });
    }
    
    async updateTask() {
        const form = document.getElementById('editTaskForm');
        const formData = new FormData(form);
        formData.append('action', 'update');
        
        try {
            const response = await fetch('api/tasks.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('editTaskModal'));
                modal.hide();
                
                await this.loadTasks();
                this.showNotification('تم تحديث المهمة بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error updating task:', error);
            this.showNotification('خطأ في تحديث المهمة', 'error');
        }
    }
    
    async deleteTask(taskId) {
        if (!confirm('هل أنت متأكد من حذف هذه المهمة؟ لا يمكن التراجع عن هذا الإجراء.')) {
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', taskId);
            
            const response = await fetch('api/tasks.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                await this.loadTasks();
                this.showNotification('تم حذف المهمة بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting task:', error);
            this.showNotification('خطأ في حذف المهمة', 'error');
        }
    }
    
    viewTask(taskId) {
        window.location.href = `task-view.php?id=${taskId}`;
    }
    
    // الدوال المساعدة
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    getPriorityClass(priority) {
        const classes = {
            'high': 'bg-danger',
            'medium': 'bg-warning',
            'low': 'bg-success'
        };
        return classes[priority] || 'bg-secondary';
    }
    
    getStatusClass(status) {
        const classes = {
            'pending': 'bg-secondary',
            'in_progress': 'bg-primary',
            'review': 'bg-warning',
            'completed': 'bg-success',
            'overdue': 'bg-danger'
        };
        return classes[status] || 'bg-secondary';
    }
    
    getPriorityText(priority) {
        const texts = {
            'high': 'عالي',
            'medium': 'متوسط',
            'low': 'منخفض'
        };
        return texts[priority] || priority;
    }
    
    getStatusText(status) {
        const texts = {
            'pending': 'معلقة',
            'in_progress': 'قيد التنفيذ',
            'review': 'مراجعة',
            'completed': 'مكتملة',
            'overdue': 'متأخرة'
        };
        return texts[status] || status;
    }
    
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    showNotification(message, type) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        alert.style.cssText = 'top: 20px; left: 20px; z-index: 9999; max-width: 400px;';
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

// الدوال العامة
function toggleView(view) {
    if (!window.tasksManager) return;
    
    window.tasksManager.currentView = view;
    
    if (view === 'list') {
        document.getElementById('listView').classList.remove('d-none');
        document.getElementById('boardView').classList.add('d-none');
    } else {
        document.getElementById('listView').classList.add('d-none');
        document.getElementById('boardView').classList.remove('d-none');
    }
}

function searchTasks() {
    if (window.tasksManager) {
        const searchInput = document.getElementById('taskSearch');
        window.tasksManager.filters.search = searchInput.value;
        window.tasksManager.loadTasks();
    }
}

function filterTasks() {
    if (window.tasksManager) {
        window.tasksManager.loadTasks();
    }
}

function addTask() {
    if (window.tasksManager) {
        window.tasksManager.addTask();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.tasksManager = new TasksManager();
});