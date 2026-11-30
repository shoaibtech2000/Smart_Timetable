<?php

session_start();

/*
|--------------------------------------------------------------------------
| If already logged in, redirect to respective dashboard
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['admin_email'])) {
    header("Location: admin/dashboard.php");
    exit();
}

if (isset($_SESSION['teacher_account_id'])) {
    header("Location: teacher/dashboard.php");
    exit();
}

if (isset($_SESSION['student_id'])) {
    header("Location: student/dashboard.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Academic Timetable Management System</title>

    <!-- Theme Inline Script -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <!-- Favicon Icon -->
    <link rel="icon" type="image/jpg" href="assets/images/logo.jpg">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Project Stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #eef4ff 0%, #f8f9fc 50%, #eef7f5 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
            margin: 0;
        }

        [data-bs-theme="dark"] body {
            background: linear-gradient(135deg, #070d18 0%, #0b1120 50%, #0a1324 100%) !important;
        }

        .portal-wrapper {
            width: 100%;
            max-width: 1020px;
        }

        .portal-card {
            background: var(--bg-card, #ffffff);
            border-radius: 20px;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color, #e2e8f0);
            overflow: hidden;
            position: relative;
        }

        .portal-header {
            text-align: center;
            padding: 35px 25px 15px;
            position: relative;
        }

        .theme-toggle-corner {
            position: absolute;
            top: 20px;
            right: 25px;
        }

        .portal-logo {
            width: 130px;
            height: auto;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .portal-logo img {
            width: 100%;
            height: auto;
            object-fit: contain;
        }

        .portal-title {
            font-size: 26px;
            font-weight: 800;
            color: var(--text-primary, #0f172a);
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .portal-subtitle {
            color: var(--text-muted, #64748b);
            font-size: 14px;
            margin: 0;
        }

        .roles-container {
            padding: 20px 30px 35px;
        }

        .role-card {
            height: 100%;
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 16px;
            padding: 25px 20px;
            text-align: center;
            background: var(--bg-card, #ffffff);
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .role-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.08);
            border-color: var(--primary-color, #2563eb);
        }

        .role-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .admin-icon {
            background: rgba(37, 99, 235, 0.12);
            color: #2563eb;
        }

        .teacher-icon {
            background: rgba(16, 185, 129, 0.12);
            color: #10b981;
        }

        .student-icon {
            background: rgba(245, 158, 11, 0.12);
            color: #f59e0b;
        }

        .role-title {
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text-primary, #0f172a);
        }

        .role-description {
            color: var(--text-muted, #64748b);
            font-size: 13.5px;
            min-height: 40px;
            margin-bottom: 20px;
            line-height: 1.45;
        }

        .role-button {
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 14.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .admin-button {
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            color: #ffffff;
        }

        .admin-button:hover {
            background: linear-gradient(135deg, #1e40af, #1d4ed8);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        }

        .teacher-button {
            background: linear-gradient(135deg, #059669, #10b981);
            color: #ffffff;
        }

        .teacher-button:hover {
            background: linear-gradient(135deg, #047857, #059669);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        }

        .student-button {
            background: linear-gradient(135deg, #d97706, #f59e0b);
            color: #ffffff;
        }

        .student-button:hover {
            background: linear-gradient(135deg, #b45309, #d97706);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
        }

        .portal-footer {
            text-align: center;
            padding: 16px 20px;
            border-top: 1px solid var(--border-color, #e2e8f0);
            color: var(--text-muted, #64748b);
            font-size: 13px;
            background: var(--bg-card-subtle, #f8fafc);
        }
    </style>

</head>

<body>

    <div class="portal-wrapper">

        <div class="portal-card">

            <!-- HEADER -->
            <div class="portal-header">

                <!-- Theme Toggle Button -->
                <div class="theme-toggle-corner">
                    <button id="themeToggleBtn" class="btn btn-sm btn-outline-secondary theme-toggle-btn" type="button">
                        🌙 Dark Mode
                    </button>
                </div>

                <div class="portal-logo">
                    <img src="images/logo.png?v=<?php echo time(); ?>" alt="Smart Academic Timetable Logo">
                </div>

                <h1 class="portal-title">
                    Smart Academic Timetable Management System
                </h1>

                <p class="portal-subtitle">
                    Automated Constraint-Based Academic Scheduling & Management Portal
                </p>

            </div>

            <!-- ROLE SELECTION -->
            <div class="roles-container">

                <div class="row g-4">

                    <!-- ADMIN -->
                    <div class="col-md-4">
                        <div class="role-card">
                            <div>
                                <div class="role-icon admin-icon">
                                    <i class="bi bi-shield-lock-fill"></i>
                                </div>
                                <h3 class="role-title">Administrator</h3>
                                <p class="role-description">
                                    Full control over programs, courses, faculty, rooms, timeslots, and automatic timetable engine.
                                </p>
                            </div>
                            <a href="admin/admin_login.php" class="role-button admin-button">
                                <i class="bi bi-box-arrow-in-right"></i> Login as Admin
                            </a>
                        </div>
                    </div>

                    <!-- TEACHER -->
                    <div class="col-md-4">
                        <div class="role-card">
                            <div>
                                <div class="role-icon teacher-icon">
                                    <i class="bi bi-person-workspace"></i>
                                </div>
                                <h3 class="role-title">Faculty / Teacher</h3>
                                <p class="role-description">
                                    Access personal weekly schedule, allocated courses, section details, and manage profile.
                                </p>
                            </div>
                            <a href="teacher/login.php" class="role-button teacher-button">
                                <i class="bi bi-box-arrow-in-right"></i> Login as Teacher
                            </a>
                        </div>
                    </div>

                    <!-- STUDENT -->
                    <div class="col-md-4">
                        <div class="role-card">
                            <div>
                                <div class="role-icon student-icon">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>
                                <h3 class="role-title">Student Portal</h3>
                                <p class="role-description">
                                    View section lecture schedule, registered subjects, semester examination results, and grades.
                                </p>
                            </div>
                            <a href="student/login.php" class="role-button student-button">
                                <i class="bi bi-box-arrow-in-right"></i> Login as Student
                            </a>
                        </div>
                    </div>

                </div>

            </div>

            <!-- FOOTER -->
            <div class="portal-footer">
                <i class="bi bi-shield-check text-success me-1"></i>
                Secure Academic Portal
                <span class="mx-2">•</span>
                Smart Academic Timetable Management System
                <span class="mx-2">•</span>
                BSCS Final Year Project
            </div>

        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom Theme & App JS -->
    <script src="assets/js/script.js"></script>

</body>

</html>