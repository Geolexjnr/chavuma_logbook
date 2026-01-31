/**
 * Chavuma Teacher Log Book System
 * Custom JavaScript Functions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Update current time every second
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        
        const timeElements = document.querySelectorAll('#current-time, .current-time');
        timeElements.forEach(el => {
            if (el) el.textContent = timeString;
        });
    }
    
    // Update time immediately and every second
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Auto-refresh dashboard every 5 minutes (300000ms)
    if (window.location.pathname.includes('dashboard')) {
        setTimeout(() => {
            window.location.reload();
        }, 300000);
    }
    
    // Password strength checker
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            const password = this.value;
            const strengthIndicator = document.getElementById('password-strength');
            
            if (strengthIndicator) {
                let strength = 0;
                let message = '';
                let color = 'danger';
                
                // Length check
                if (password.length >= 6) strength++;
                if (password.length >= 8) strength++;
                
                // Character type checks
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                // Determine message and color
                switch(strength) {
                    case 0:
                    case 1:
                        message = 'Very Weak';
                        color = 'danger';
                        break;
                    case 2:
                        message = 'Weak';
                        color = 'warning';
                        break;
                    case 3:
                        message = 'Fair';
                        color = 'info';
                        break;
                    case 4:
                        message = 'Good';
                        color = 'primary';
                        break;
                    case 5:
                        message = 'Strong';
                        color = 'success';
                        break;
                }
                
                strengthIndicator.innerHTML = `
                    <div class="progress" style="height: 5px;">
                        <div class="progress-bar bg-${color}" style="width: ${strength * 20}%"></div>
                    </div>
                    <small class="text-${color}">${message}</small>
                `;
            }
        });
    });
    
    // Logout confirmation
    const logoutLinks = document.querySelectorAll('a[href*="logout"]');
    logoutLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to logout?')) {
                e.preventDefault();
            }
        });
    });
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                    
                    // Add error message if not exists
                    if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('invalid-feedback')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'invalid-feedback';
                        errorDiv.textContent = 'This field is required';
                        field.parentNode.appendChild(errorDiv);
                    }
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                
                // Scroll to first error
                const firstError = this.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
            }
        });
    });
    
    // Remove validation on input
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    });
    
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Print functionality for reports
    const printButtons = document.querySelectorAll('.btn-print');
    printButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            window.print();
        });
    });
    
    // Tooltip initialization
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Popover initialization
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Attendance status color coding
    function colorCodeAttendanceStatus() {
        const statusCells = document.querySelectorAll('td:contains("On Time"), td:contains("Late"), td:contains("Very Late")');
        statusCells.forEach(cell => {
            const status = cell.textContent.trim();
            cell.classList.remove('text-success', 'text-warning', 'text-danger');
            
            switch(status) {
                case 'On Time':
                    cell.classList.add('text-success');
                    break;
                case 'Late':
                    cell.classList.add('text-warning');
                    break;
                case 'Very Late':
                    cell.classList.add('text-danger');
                    break;
            }
        });
    }
    
    // Initialize color coding
    colorCodeAttendanceStatus();
    
    // Logout time restriction check
    function checkLogoutTime() {
        const logoutButtons = document.querySelectorAll('.btn-logout');
        const currentTime = new Date();
        const currentHours = currentTime.getHours();
        const currentMinutes = currentTime.getMinutes();
        
        // Logout allowed after 13:50 (1:50 PM)
        const logoutAllowed = (currentHours > 13) || (currentHours === 13 && currentMinutes >= 50);
        
        logoutButtons.forEach(btn => {
            if (!logoutAllowed) {
                btn.disabled = true;
                btn.title = 'Logout only allowed after 1:50 PM';
                btn.setAttribute('data-bs-toggle', 'tooltip');
                btn.setAttribute('data-bs-placement', 'top');
            }
        });
    }
    
    // Check logout time if on teacher dashboard
    if (window.location.pathname.includes('teacher_dashboard')) {
        checkLogoutTime();
    }
    
    // School hours display
    function displaySchoolHours() {
        const hourElements = document.querySelectorAll('.school-hours');
        hourElements.forEach(el => {
            if (el) {
                el.innerHTML = `
                    <strong>School Hours:</strong><br>
                    7:00 AM - 1:50 PM<br>
                    <small>Late after: 7:30 AM | Very late after: 8:00 AM</small>
                `;
            }
        });
    }
    
    displaySchoolHours();
    
    // Ministry header update
    function updateMinistryHeader() {
        const headerElements = document.querySelectorAll('.ministry-header-title');
        headerElements.forEach(el => {
            if (el) {
                el.innerHTML = `
                    <div class="ministry-title">Ministry of Education</div>
                    <div class="school-title">Chavuma Day Secondary School</div>
                `;
            }
        });
    }
    
    updateMinistryHeader();
});

// Global utility functions
window.ChavumaLogBook = {
    // Format time for display
    formatTime: function(dateString) {
        const date = new Date(dateString);
        return date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });
    },
    
    // Format date for display
    formatDate: function(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    },
    
    // Calculate hours between two times
    calculateHours: function(startTime, endTime) {
        const start = new Date(startTime);
        const end = new Date(endTime);
        const diffMs = end - start;
        const diffHours = diffMs / (1000 * 60 * 60);
        return diffHours.toFixed(2);
    },
    
    // Check if logout is allowed (after 1:50 PM)
    isLogoutAllowed: function() {
        const now = new Date();
        const currentHours = now.getHours();
        const currentMinutes = now.getMinutes();
        return (currentHours > 13) || (currentHours === 13 && currentMinutes >= 50);
    },
    
    // Get current school year
    getSchoolYear: function() {
        const now = new Date();
        const year = now.getFullYear();
        const month = now.getMonth(); // 0 = January
        
        // If month is before July, it's previous year - current year
        // If month is July or after, it's current year - next year
        if (month < 6) {
            return `${year - 1} - ${year}`;
        } else {
            return `${year} - ${year + 1}`;
        }
    },
    
    // Validate email format
    isValidEmail: function(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    // Validate phone number (Zambian format)
    isValidPhone: function(phone) {
        const re = /^(\+260|0)?(97|96|95|76|77)\d{7}$/;
        return re.test(phone.replace(/\s/g, ''));
    }
};

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl + L = Logout (if allowed)
    if (e.ctrlKey && e.key === 'l') {
        e.preventDefault();
        const logoutBtn = document.querySelector('a[href*="logout"]');
        if (logoutBtn && window.ChavumaLogBook.isLogoutAllowed()) {
            logoutBtn.click();
        }
    }
    
    // Ctrl + D = Dashboard
    if (e.ctrlKey && e.key === 'd') {
        e.preventDefault();
        const dashboardLink = document.querySelector('a[href*="dashboard"]');
        if (dashboardLink) {
            dashboardLink.click();
        }
    }
    
    // Ctrl + H = Help
    if (e.ctrlKey && e.key === 'h') {
        e.preventDefault();
        const helpModal = document.getElementById('helpModal');
        if (helpModal) {
            const modal = new bootstrap.Modal(helpModal);
            modal.show();
        }
    }
});