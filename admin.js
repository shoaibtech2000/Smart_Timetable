/* =========================================================
   ADMIN PORTAL SPECIFIC JAVASCRIPT
   Smart Academic Timetable Management System
   File: assets/js/admin.js
========================================================= */

document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Sidebar Toggle for Admin
    const mobileToggle = document.getElementById('mobileSidebarToggle');
    const adminSidebar = document.querySelector('.sidebar');

    if (mobileToggle && adminSidebar) {
        mobileToggle.onclick = function(e) {
            e.preventDefault();
            adminSidebar.classList.toggle('show');
        };
    }

    // Close admin sidebar on clicking outside in mobile view
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 992 && adminSidebar && adminSidebar.classList.contains('show')) {
            if (!adminSidebar.contains(e.target) && mobileToggle && !mobileToggle.contains(e.target)) {
                adminSidebar.classList.remove('show');
            }
        }
    });

    // 2. Delete Confirmation on destructive links
    document.querySelectorAll('a[href*="action=delete"], a[href*="delete="]').forEach(link => {
        link.addEventListener('click', function(e) {
            const confirmed = confirm('Are you sure you want to permanently delete this item? This action cannot be undone.');
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });

    // 3. Password Show/Hide Toggle Button
    const passwordInput = document.getElementById("password");
    const showPasswordCheckbox = document.getElementById("showPassword");
    if (passwordInput && showPasswordCheckbox) {
        showPasswordCheckbox.addEventListener("change", function() {
            passwordInput.type = this.checked ? "text" : "password";
        });
    }

    // 4. Auto-dismiss alerts after 5 seconds (skip persistent alerts)
    setTimeout(function() {
        document.querySelectorAll('.alert-dismissible:not(.alert-persistent):not([data-persistent="true"])').forEach(alert => {
            try {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) bsAlert.close();
            } catch (err) {
                alert.style.display = 'none';
            }
        });
    }, 5000);
});

