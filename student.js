/* =========================================================
   STUDENT PORTAL SPECIFIC JAVASCRIPT
   Smart Academic Timetable Management System
   File: assets/js/student.js
========================================================= */

document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Sidebar Toggle for Student
    const mobileToggle = document.getElementById('mobileSidebarToggle');
    const studentSidebar = document.getElementById('studentSidebar');

    if (mobileToggle && studentSidebar) {
        mobileToggle.onclick = function(e) {
            e.preventDefault();
            studentSidebar.classList.toggle('show');
        };
    }

    // Close student sidebar on clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 992 && studentSidebar && studentSidebar.classList.contains('show')) {
            if (!studentSidebar.contains(e.target) && mobileToggle && !mobileToggle.contains(e.target)) {
                studentSidebar.classList.remove('show');
            }
        }
    });

    // 2. Password Show/Hide Toggle Button
    const passwordInput = document.getElementById("password");
    const showPasswordCheckbox = document.getElementById("showPassword");
    if (passwordInput && showPasswordCheckbox) {
        showPasswordCheckbox.addEventListener("change", function() {
            passwordInput.type = this.checked ? "text" : "password";
        });
    }

    // 3. Auto dismiss alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert-dismissible').forEach(alert => {
            try {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) bsAlert.close();
            } catch (err) {
                alert.style.display = 'none';
            }
        });
    }, 5000);
});

