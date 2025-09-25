class ProjectsManager {
    constructor() {
        this.projects = [];
        this.currentPage = 1;
        this.filters = {
            search: '',
            status: ''
        };
        this.init();
    }
    
    async init() {
        await this.loadProjects();
        this.setupEventListeners();
        this.setupModals();
    }
    
    async loadProjects(page = 1) {
        try {
            this.currentPage = page;
            const params = new URLSearchParams({
                page: page,
                limit: 12
            });
            
            if (this.filters.search) params.append('search', this.filters.search);
            if (this.filters.status) params.append('status', this.filters.status);
            
            const response = await fetch(`api/projects.php?action=getAll&${params}`);
            const data = await response.json();
            
            if (data.success) {
                this.projects = data.data;
                this.renderProjects();
                this.renderPagination(data.pagination);
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error loading projects:', error);
            this.showNotification('خطأ في تحميل المشاريع', 'error');
        }
    }
    
    renderProjects() {
        const container = document.getElementById('projectsContainer');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (this.projects.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد مشاريع</h4>
                        <p class="text-muted">لم يتم العثور على أي مشاريع تطابق معايير البحث</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                            <i class="fas fa-plus"></i> إضافة مشروع جديد
                        </button>
                    </div>
                </div>
            `;
            return;
        }
        
        this.projects.forEach(project => {
            const projectCard = this.createProjectCard(project);
            container.appendChild(projectCard);
        });
    }
    
    createProjectCard(project) {
        const col = document.createElement('div');
        col.className = 'col-lg-4 col-md-6 mb-4';
        
        const progress = project.progress || 0;
        const daysRemaining = this.calculateDaysRemaining(project.end_date);
        const statusClass = this.getStatusClass(project.status);
        const priorityClass = this.getPriorityClass(project.priority);
        
        col.innerHTML = `
            <div class="card project-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">${this.escapeHtml(project.name)}</h6>
                    <span class="badge ${statusClass}">${this.getStatusText(project.status)}</span>
                </div>
                <div class="card-body">
                    <p class="card-text text-muted small">${this.escapeHtml(project.description?.substring(0, 100) || 'لا يوجد وصف')}...</p>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <small>التقدم</small>
                            <small>${progress}%</small>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar" role="progressbar" style="width: ${progress}%"></div>
                        </div>
                    </div>
                    
                    <div class="project-meta">
                        <div class="row small text-muted">
                            <div class="col-6">
                                <i class="fas fa-flag ${priorityClass}"></i>
                                ${this.getPriorityText(project.priority)}
                            </div>
                            <div class="col-6">
                                <i class="fas fa-tasks"></i>
                                ${project.tasks_count || 0} مهام
                            </div>
                            <div class="col-6">
                                <i class="fas fa-calendar"></i>
                                ${project.start_date}
                            </div>
                            <div class="col-6">
                                <i class="fas fa-hourglass-end ${daysRemaining < 0 ? 'text-danger' : ''}"></i>
                                ${daysRemaining >= 0 ? `${daysRemaining} يوم` : 'منتهي'}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="btn-group w-100">
                        <button class="btn btn-outline-primary btn-sm" onclick="projectsManager.viewProject(${project.id})">
                            <i class="fas fa-eye"></i> عرض
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" onclick="projectsManager.editProject(${project.id})">
                            <i class="fas fa-edit"></i> تعديل
                        </button>
                        <button class="btn btn-outline-danger btn-sm" onclick="projectsManager.deleteProject(${project.id})">
                            <i class="fas fa-trash"></i> حذف
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        return col;
    }
    
    renderPagination(pagination) {
        const container = document.getElementById('paginationContainer');
        if (!container || !pagination) return;
        
        const totalPages = pagination.totalPages;
        const currentPage = pagination.page;
        
        if (totalPages <= 1) {
            container.innerHTML = '';
            return;
        }
        
        let html = '<nav><ul class="pagination justify-content-center">';
        
        if (currentPage > 1) {
            html += `<li class="page-item">
                <a class="page-link" href="javascript:void(0)" onclick="projectsManager.loadProjects(${currentPage - 1})">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>`;
        }
        
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="projectsManager.loadProjects(${i})">${i}</a>
                </li>`;
            } else if (i === currentPage - 2 || i === currentPage + 2) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
        
        if (currentPage < totalPages) {
            html += `<li class="page-item">
                <a class="page-link" href="javascript:void(0)" onclick="projectsManager.loadProjects(${currentPage + 1})">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>`;
        }
        
        html += '</ul></nav>';
        container.innerHTML = html;
    }
    
    setupEventListeners() {
        const searchInput = document.getElementById('projectSearch');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce(() => {
                this.filters.search = searchInput.value;
                this.loadProjects(1);
            }, 300));
        }
        
        const statusFilter = document.getElementById('projectFilter');
        if (statusFilter) {
            statusFilter.addEventListener('change', () => {
                this.filters.status = statusFilter.value;
                this.loadProjects(1);
            });
        }
        
        const searchButton = document.getElementById('searchButton');
        if (searchButton) {
            searchButton.addEventListener('click', () => {
                this.filters.search = searchInput.value;
                this.loadProjects(1);
            });
        }
    }
    
    setupModals() {
        const addModal = document.getElementById('addProjectModal');
        if (addModal) {
            addModal.addEventListener('show.bs.modal', () => {
                const today = new Date().toISOString().split('T')[0];
                const nextMonth = new Date();
                nextMonth.setMonth(nextMonth.getMonth() + 1);
                const nextMonthStr = nextMonth.toISOString().split('T')[0];
                
                document.querySelector('#addProjectModal input[name="start_date"]').value = today;
                document.querySelector('#addProjectModal input[name="end_date"]').value = nextMonthStr;
            });
        }
    }
    
    async addProject() {
        const form = document.getElementById('addProjectForm');
        const formData = new FormData(form);
        formData.append('action', 'create');
        
        try {
            const response = await fetch('api/projects.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('addProjectModal'));
                modal.hide();
                
                await this.loadProjects(1);
                this.showNotification('تم إنشاء المشروع بنجاح', 'success');
                form.reset();
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error adding project:', error);
            this.showNotification('خطأ في إنشاء المشروع', 'error');
        }
    }
    
    async editProject(projectId) {
        try {
            const response = await fetch(`api/projects.php?action=getById&id=${projectId}`);
            const data = await response.json();
            
            if (data.success) {
                this.showEditModal(data.data);
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error loading project:', error);
            this.showNotification('خطأ في تحميل بيانات المشروع', 'error');
        }
    }
    
    showEditModal(project) {
        const modalHtml = `
            <div class="modal fade" id="editProjectModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">تعديل المشروع: ${this.escapeHtml(project.name)}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="editProjectForm">
                                <input type="hidden" name="id" value="${project.id}">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="form-label">اسم المشروع</label>
                                            <input type="text" class="form-control" name="name" value="${this.escapeHtml(project.name)}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">الحالة</label>
                                            <select class="form-select" name="status" required>
                                                <option value="planned" ${project.status === 'planned' ? 'selected' : ''}>مخطط</option>
                                                <option value="active" ${project.status === 'active' ? 'selected' : ''}>نشط</option>
                                                <option value="on_hold" ${project.status === 'on_hold' ? 'selected' : ''}>معلق</option>
                                                <option value="completed" ${project.status === 'completed' ? 'selected' : ''}>مكتمل</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الوصف</label>
                                    <textarea class="form-control" name="description" rows="3">${this.escapeHtml(project.description || '')}</textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">تاريخ البدء</label>
                                            <input type="date" class="form-control" name="start_date" value="${project.start_date}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">تاريخ الانتهاء</label>
                                            <input type="date" class="form-control" name="end_date" value="${project.end_date}" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">الأولوية</label>
                                            <select class="form-select" name="priority">
                                                <option value="low" ${project.priority === 'low' ? 'selected' : ''}>منخفض</option>
                                                <option value="medium" ${project.priority === 'medium' ? 'selected' : ''}>متوسط</option>
                                                <option value="high" ${project.priority === 'high' ? 'selected' : ''}>عالي</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">الميزانية</label>
                                            <input type="number" class="form-control" name="budget" value="${project.budget || ''}" step="0.01">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">التقدم %</label>
                                    <input type="range" class="form-range" name="progress" min="0" max="100" value="${project.progress || 0}">
                                    <div class="d-flex justify-content-between">
                                        <small>0%</small>
                                        <small id="progressValue">${project.progress || 0}%</small>
                                        <small>100%</small>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                            <button type="button" class="btn btn-primary" onclick="projectsManager.updateProject()">حفظ التغييرات</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        const modal = new bootstrap.Modal(document.getElementById('editProjectModal'));
        modal.show();
        
        const progressInput = document.querySelector('#editProjectForm input[name="progress"]');
        const progressValue = document.getElementById('progressValue');
        progressInput.addEventListener('input', function() {
            progressValue.textContent = this.value + '%';
        });
        
        document.getElementById('editProjectModal').addEventListener('hidden.bs.modal', function() {
            this.remove();
        });
    }
    
    async updateProject() {
        const form = document.getElementById('editProjectForm');
        const formData = new FormData(form);
        formData.append('action', 'update');
        
        try {
            const response = await fetch('api/projects.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('editProjectModal'));
                modal.hide();
                
                await this.loadProjects(this.currentPage);
                this.showNotification('تم تحديث المشروع بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error updating project:', error);
            this.showNotification('خطأ في تحديث المشروع', 'error');
        }
    }
    
    async deleteProject(projectId) {
        if (!confirm('هل أنت متأكد من حذف هذا المشروع؟ سيتم حذف جميع المهام المرتبطة به ولا يمكن التراجع عن هذا الإجراء.')) {
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', projectId);
            
            const response = await fetch('api/projects.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                await this.loadProjects(this.currentPage);
                this.showNotification('تم حذف المشروع بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting project:', error);
            this.showNotification('خطأ في حذف المشروع', 'error');
        }
    }
    
    viewProject(projectId) {
        window.location.href = `project-view.php?id=${projectId}`;
    }
    
    // الدوال المساعدة
    calculateDaysRemaining(endDate) {
        if (!endDate) return 0;
        const end = new Date(endDate);
        const today = new Date();
        const diffTime = end - today;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        return diffDays;
    }
    
    getStatusClass(status) {
        const classes = {
            'planned': 'bg-secondary',
            'active': 'bg-success',
            'on_hold': 'bg-warning',
            'completed': 'bg-primary',
            'cancelled': 'bg-danger'
        };
        return classes[status] || 'bg-secondary';
    }
    
    getPriorityClass(priority) {
        const classes = {
            'high': 'text-danger',
            'medium': 'text-warning',
            'low': 'text-success'
        };
        return classes[priority] || 'text-muted';
    }
    
    getStatusText(status) {
        const texts = {
            'planned': 'مخطط',
            'active': 'نشط',
            'on_hold': 'معلق',
            'completed': 'مكتمل',
            'cancelled': 'ملغي'
        };
        return texts[status] || status;
    }
    
    getPriorityText(priority) {
        const texts = {
            'high': 'عالي',
            'medium': 'متوسط',
            'low': 'منخفض'
        };
        return texts[priority] || priority;
    }
    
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
function searchProjects() {
    if (window.projectsManager) {
        const searchInput = document.getElementById('projectSearch');
        window.projectsManager.filters.search = searchInput.value;
        window.projectsManager.loadProjects(1);
    }
}

function filterProjects() {
    if (window.projectsManager) {
        const filterSelect = document.getElementById('projectFilter');
        window.projectsManager.filters.status = filterSelect.value;
        window.projectsManager.loadProjects(1);
    }
}

function addProject() {
    if (window.projectsManager) {
        window.projectsManager.addProject();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.projectsManager = new ProjectsManager();
});