class SettingsManager {
    constructor() {
        this.currentUser = null;
        this.init();
    }
    
    async init() {
        await this.loadCurrentUser();
        this.setupEventListeners();
        this.setupTabs();
    }
    
    async loadCurrentUser() {
        try {
            const response = await fetch('api/auth.php?action=check');
            const data = await response.json();
            
            if (data.success && data.user) {
                this.currentUser = data.user;
                this.populateProfileForm();
            }
        } catch (error) {
            console.error('Error loading user data:', error);
        }
    }
    
    populateProfileForm() {
        if (!this.currentUser) return;
        
        const form = document.getElementById('profileForm');
        if (!form) return;
        
        const fields = ['username', 'email', 'full_name', 'phone', 'job_title', 'bio'];
        fields.forEach(field => {
            const input = form.querySelector(`[name="${field}"]`);
            if (input && this.currentUser[field]) {
                input.value = this.currentUser[field];
            }
        });
    }
    
    setupEventListeners() {
        const profileForm = document.getElementById('profileForm');
        if (profileForm) {
            profileForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.updateProfile();
            });
        }
        
        const securityForm = document.getElementById('securityForm');
        if (securityForm) {
            securityForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.changePassword();
            });
        }
        
        const notificationsForm = document.getElementById('notificationsForm');
        if (notificationsForm) {
            notificationsForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.saveNotificationSettings();
            });
        }
    }
    
    setupTabs() {
        const triggerTabList = [].slice.call(document.querySelectorAll('#settingsTabs button'));
        triggerTabList.forEach(triggerEl => {
            const tabTrigger = new bootstrap.Tab(triggerEl);
            
            triggerEl.addEventListener('click', event => {
                event.preventDefault();
                tabTrigger.show();
            });
        });
    }
    
    async updateProfile() {
        const form = document.getElementById('profileForm');
        const formData = new FormData(form);
        formData.append('action', 'update_profile');
        
        try {
            const response = await fetch('api/users.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('تم تحديث الملف الشخصي بنجاح', 'success');
                await this.loadCurrentUser();
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error updating profile:', error);
            this.showNotification('خطأ في تحديث الملف الشخصي', 'error');
        }
    }
    
    async changePassword() {
        const form = document.getElementById('securityForm');
        const formData = new FormData(form);
        formData.append('action', 'change_password');
        
        const newPassword = formData.get('new_password');
        const confirmPassword = formData.get('confirm_password');
        
        if (newPassword !== confirmPassword) {
            this.showNotification('كلمات المرور غير متطابقة', 'error');
            return;
        }
        
        if (newPassword.length < 6) {
            this.showNotification('كلمة المرور يجب أن تكون 6 أحرف على الأقل', 'error');
            return;
        }
        
        try {
            const response = await fetch('api/auth.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('تم تغيير كلمة المرور بنجاح', 'success');
                form.reset();
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error changing password:', error);
            this.showNotification('خطأ في تغيير كلمة المرور', 'error');
        }
    }
    
    async saveNotificationSettings() {
        const form = document.getElementById('notificationsForm');
        const formData = new FormData(form);
        formData.append('action', 'update_notifications');
        
        try {
            const response = await fetch('api/users.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('تم حفظ إعدادات الإشعارات بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error saving notification settings:', error);
            this.showNotification('خطأ في حفظ الإعدادات', 'error');
        }
    }
    
    async logoutOtherDevices() {
        if (!confirm('هل أنت متأكد من تسجيل الخروج من جميع الأجهزة الأخرى؟')) {
            return;
        }
        
        try {
            const response = await fetch('api/auth.php?action=logout_others', {
                method: 'POST'
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showNotification('تم تسجيل الخروج من جميع الأجهزة الأخرى بنجاح', 'success');
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Error logging out other devices:', error);
            this.showNotification('خطأ في تسجيل الخروج من الأجهزة الأخرى', 'error');
        }
    }
    
    showNotification(message, type) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const activeTab = document.querySelector('.tab-pane.active');
        if (activeTab) {
            activeTab.prepend(alert);
        } else {
            document.querySelector('.main-content').prepend(alert);
        }
        
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }
}

function logoutOtherDevices() {
    if (window.settingsManager) {
        window.settingsManager.logoutOtherDevices();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    window.settingsManager = new SettingsManager();
});