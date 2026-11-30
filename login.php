<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";

// Agar teacher already login hai
if (isset($_SESSION['teacher_account_id']) || isset($_SESSION['teacher_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

// Login form submit
if (isset($_POST['teacher_login']) || $_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validation
    if ($email === "" || $password === "") {
        $error = "Email and Password are required.";
    } else {

        /*
        |--------------------------------------------------------------------------
        | Check Teacher Account using Prepared Statement (Case-Insensitive)
        |--------------------------------------------------------------------------
        */
        $stmt = mysqli_prepare($conn, "
            SELECT
                ta.teacher_account_id,
                ta.faculty_id,
                ta.email,
                ta.password,
                ta.status,
                f.faculty_name,
                f.designation
            FROM teacher_accounts ta
            LEFT JOIN faculty f
                ON ta.faculty_id = f.faculty_id
            WHERE LOWER(TRIM(ta.email)) = LOWER(?)
            LIMIT 1
        ");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) === 1) {
                $teacher = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                // Check account status
                $status_val = strtolower(trim((string)$teacher['status']));
                $is_active = ($status_val === '1' || $status_val === 'active' || $status_val === '' || $status_val === 'true');

                if (!$is_active) {
                    $error = "Your faculty account is inactive. Please contact the administrator.";
                } else {
                    // Password Check (Supports Bcrypt & Transparent Migration from plain-text)
                    $password_valid = password_verify($password, $teacher['password']) || ($password === $teacher['password']);

                    if ($password_valid) {
                        session_regenerate_id(true);

                        /*
                        |--------------------------------------------------------------------------
                        | Create Teacher Session
                        |--------------------------------------------------------------------------
                        */
                        $_SESSION['teacher_account_id'] = $teacher['teacher_account_id'];
                        $_SESSION['teacher_id'] = (int)($teacher['faculty_id'] ?? 0);
                        $_SESSION['teacher_email'] = $teacher['email'];
                        $_SESSION['teacher_name'] = !empty($teacher['faculty_name']) ? $teacher['faculty_name'] : 'Faculty Member';
                        $_SESSION['teacher_designation'] = !empty($teacher['designation']) ? $teacher['designation'] : 'Instructor';

                        header("Location: dashboard.php");
                        exit();
                    } else {
                        $error = "Invalid email or password.";
                    }
                }
            } else {
                mysqli_stmt_close($stmt);
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Database error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login - Smart Academic Timetable</title>

    <!-- Theme Inline Script -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Core & Modular CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/teacher.css">
</head>

<body class="teacher-login-body">

    <!-- Top Floating Navigation -->
    <div class="w-100 d-flex justify-content-between align-items-center mb-3" style="max-width: 440px;">
        <a href="../index.php" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 shadow-sm">
            <i class="bi bi-arrow-left"></i> Portals
        </a>
        <button id="themeToggleBtn" class="btn btn-sm btn-outline-secondary theme-toggle-btn shadow-sm" type="button">
            🌙 Dark Mode
        </button>
    </div>

    <!-- Login Card -->
    <div class="teacher-login-card">

        <!-- Header -->
        <div class="teacher-login-header">
            <div class="teacher-login-avatar shadow-sm">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <h3 class="fw-bold mb-1">Faculty Portal</h3>
            <p class="mb-0 opacity-75 small">Smart Academic Timetable Management System</p>
        </div>

        <div class="p-4">
            <!-- Error Alert -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-circle-fill fs-5"></i>
                    <div class="small"><?php echo htmlspecialchars($error); ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="" id="teacherLoginForm" novalidate>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small">Teacher Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-body text-muted border-end-0">
                            <i class="bi bi-envelope-fill"></i>
                        </span>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control border-start-0 ps-0"
                            placeholder="teacher1@gmail.com"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required>
                    </div>
                    <small id="teacherEmailError" class="text-danger small"></small>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-body text-muted border-end-0">
                            <i class="bi bi-key-fill"></i>
                        </span>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control border-start-0 ps-0"
                            placeholder="Enter password"
                            required>
                    </div>
                    <small id="teacherPasswordError" class="text-danger small"></small>
                </div>

                <!-- Show Password -->
                <div class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" id="showPassword">
                    <label class="form-check-label small text-muted" for="showPassword">
                        Show Password
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="teacher_login" class="btn btn-success w-100 py-2 fw-semibold shadow-sm mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Faculty Portal
                </button>

            </form>
        </div>

        <div class="bg-body-secondary py-2 text-center text-muted border-top" style="font-size: 11.5px;">
            <i class="bi bi-lock-fill text-success me-1"></i> Authorized University Faculty Only
        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Core & Modular JS -->
    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/teacher.js"></script>

    <script>
        const teacherLoginForm = document.getElementById("teacherLoginForm");
        if (teacherLoginForm) {
            teacherLoginForm.addEventListener("submit", function(e) {
                const email = document.getElementById("email").value.trim();
                const password = document.getElementById("password").value.trim();
                const emailError = document.getElementById("teacherEmailError");
                const passwordError = document.getElementById("teacherPasswordError");

                emailError.innerHTML = "";
                passwordError.innerHTML = "";
                let valid = true;

                if (email === "") {
                    emailError.innerHTML = "Email is required.";
                    valid = false;
                } else if (!email.includes("@")) {
                    emailError.innerHTML = "Please enter a valid email.";
                    valid = false;
                }

                if (password === "") {
                    passwordError.innerHTML = "Password is required.";
                    valid = false;
                }

                if (!valid) {
                    e.preventDefault();
                }
            });
        }
    </script>
</body>
</html>
