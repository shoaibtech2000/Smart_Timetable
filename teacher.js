/* =========================================================
   TEACHER PORTAL SPECIFIC JAVASCRIPT
   Smart Academic Timetable Management System
   File: assets/js/teacher.js
========================================================= */

// Print Timetable Helper Function
function printTimetable() {
    const printableArea = document.getElementById('printableArea');
    if (!printableArea) {
        window.print();
        return;
    }

    const printContents = printableArea.innerHTML;
    const printWindow = window.open('', '_blank', 'height=800,width=1000');

    printWindow.document.write('<!DOCTYPE html><html><head><title>Teacher Schedule - Timetable System</title>');
    printWindow.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">');
    printWindow.document.write('<style>');
    printWindow.document.write('body { font-family: "Segoe UI", Arial, sans-serif; padding: 25px; background: #fff; color: #111; }');
    printWindow.document.write('.card { border: 1px solid #ddd; margin-bottom: 20px; border-radius: 8px; }');
    printWindow.document.write('.card-header { background: #f8fafc; font-weight: bold; padding: 12px 16px; border-bottom: 1px solid #ddd; }');
    printWindow.document.write('table { width: 100% !important; border-collapse: collapse !important; font-size: 12px; }');
    printWindow.document.write('th, td { border: 1px solid #cbd5e1 !important; padding: 8px !important; }');
    printWindow.document.write('th { background: #0f172a !important; color: #ffffff !important; }');
    printWindow.document.write('@page { size: landscape; margin: 10mm; }');
    printWindow.document.write('</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write('<h3 class="mb-3">Teacher Weekly Schedule</h3>');
    printWindow.document.write(printContents);
    printWindow.document.write('</body></html>');

    printWindow.document.close();
    printWindow.focus();

    setTimeout(function() {
        printWindow.print();
        printWindow.close();
    }, 600);
}

document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Sidebar Toggle for Teacher
    const mobileToggle = document.getElementById('mobileSidebarToggle');
    const teacherSidebar = document.getElementById('teacherSidebar');

    if (mobileToggle && teacherSidebar) {
        mobileToggle.onclick = function(e) {
            e.preventDefault();
            teacherSidebar.classList.toggle('show');
        };
    }

    // Close teacher sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 992 && teacherSidebar && teacherSidebar.classList.contains('show')) {
            if (!teacherSidebar.contains(e.target) && mobileToggle && !mobileToggle.contains(e.target)) {
                teacherSidebar.classList.remove('show');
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

