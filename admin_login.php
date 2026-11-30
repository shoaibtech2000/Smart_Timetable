<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";


// ======================================================
// Agar Admin Already Login Hai
// ======================================================

if (isset($_SESSION['admin_email'])) {
    header("Location: dashboard.php");
    exit();
}


$error = "";


// ======================================================
// Admin Login
// ======================================================

if (isset($_POST['admin_login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');


    // ==================================================
    // Validation
    // ==================================================

    if ($email === "" || $password === "") {

        $error = "Email and Password are required.";
    } else {

        // Escape input
        $email = mysqli_real_escape_string($conn, $email);
        $password = mysqli_real_escape_string($conn, $password);


        // ==================================================
        // Get Admin Account (Prepared Statement)
        // ==================================================

        $stmt = mysqli_prepare($conn, "
            SELECT
                admin_id,
                full_name,
                email,
                password
            FROM admin
            WHERE email = ?
            LIMIT 1
        ");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);


        // ==================================================
        // Check Account
        // ==================================================

        if ($result && mysqli_num_rows($result) === 1) {

            $admin = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            // ==================================================
            // Password Check (Supports Bcrypt & Transparent Migration)
            // ==================================================

            $password_valid = password_verify($password, $admin['password']) || ($password === $admin['password']);

            if ($password_valid) {

                // Transparently migrate plain-text to Bcrypt hash
                if ($password === $admin['password']) {
                    $new_hash = password_hash($password, PASSWORD_BCRYPT);
                    $up_stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE admin_id = ?");
                    if ($up_stmt) {
                        mysqli_stmt_bind_param($up_stmt, "si", $new_hash, $admin['admin_id']);
                        mysqli_stmt_execute($up_stmt);
                        mysqli_stmt_close($up_stmt);
                    }
                }

                session_regenerate_id(true);

                // ==================================================
                // Create Admin Session
                // ==================================================

                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_email'] = $admin['email'];

                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            if ($stmt) {
                mysqli_stmt_close($stmt);
            }
            $error = "Invalid email or password.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Smart Academic Timetable</title>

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
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="admin-login-body">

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
    <div class="admin-login-card">

        <!-- Header -->
        <div class="admin-login-header">
            <div class="admin-login-avatar shadow-sm">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h3 class="fw-bold mb-1">Admin Portal</h3>
            <p class="mb-0 opacity-75 small">Smart Academic Timetable Management System</p>
        </div>

        <div class="p-4">
            <!-- Error Alert -->
            <?php if ($error !== ""): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-circle-fill fs-5"></i>
                    <div class="small"><?php echo htmlspecialchars($error); ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="" id="adminLoginForm" novalidate>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small">Administrator Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-body text-muted border-end-0">
                            <i class="bi bi-envelope-fill"></i>
                        </span>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control border-start-0 ps-0"
                            placeholder="admin@gmail.com"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required>
                    </div>
                    <small id="adminEmailError" class="text-danger small"></small>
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
                    <small id="adminPasswordError" class="text-danger small"></small>
                </div>

                <!-- Show Password -->
                <div class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" id="showPassword">
                    <label class="form-check-label small text-muted" for="showPassword">
                        Show Password
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="admin_login" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Admin Panel
                </button>

                <!-- Create Admin Link -->
                <div class="text-center pt-2 border-top">
                    <span class="text-muted small">Need an account?</span>
                    <a href="register_admin.php" class="small fw-semibold text-decoration-none ms-1">
                        Register Admin
                    </a>
                </div>

            </form>
        </div>

        <div class="bg-body-secondary py-2 text-center text-muted border-top" style="font-size: 11.5px;">
            <i class="bi bi-lock-fill text-success me-1"></i> Secure 256-bit Encrypted Session
        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Core & Modular JS -->
    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/admin.js"></script>

    <script>
        const adminLoginForm = document.getElementById("adminLoginForm");
        if (adminLoginForm) {
            adminLoginForm.addEventListener("submit", function(e) {
                const email = document.getElementById("email").value.trim();
                const password = document.getElementById("password").value.trim();
                const emailError = document.getElementById("adminEmailError");
                const passwordError = document.getElementById("adminPasswordError");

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