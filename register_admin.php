<?php
// PHP Errors display karne ke liye (Development Mode)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Database Configuration
require_once __DIR__ . "/../includes/config.php";

$notification = null;

// Database Connection Establish karna
try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("<div style='color:red; font-family:sans-serif; padding:20px;'><b>Database Connection Failed:</b> " . $e->getMessage() . "</div>");
}

// Form Submission Handle karna
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $pass = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_pass = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (!empty($full_name) && !empty($email) && !empty($pass) && !empty($confirm_pass)) {
        if ($pass !== $confirm_pass) {
            $notification = [
                'type' => 'error',
                'title' => 'Password Mismatch',
                'message' => 'Passwords do not match! Please re-enter.'
            ];
        } else {
            try {
                $hashed_password = password_hash($pass, PASSWORD_BCRYPT);
                $sql = "INSERT INTO admin (full_name, email, password) VALUES (:full_name, :email, :password)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':password' => $hashed_password
                ]);

                $notification = [
                    'type' => 'success',
                    'title' => 'Registration Successful',
                    'message' => 'Admin account created successfully!'
                ];
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate email error[cite: 1]
                    $notification = [
                        'type' => 'error',
                        'title' => 'Duplicate Email',
                        'message' => 'This email is already registered!'
                    ];
                } else {
                    $notification = [
                        'type' => 'error',
                        'title' => 'Database Error',
                        'message' => $e->getMessage()
                    ];
                }
            }
        }
    } else {
        $notification = [
            'type' => 'error',
            'title' => 'Required Fields Missing',
            'message' => 'Please fill all required fields.'
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign Up</title>
    <!-- FontAwesome Eye Icons ke liye -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .card {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 400px;
        }

        .card h2 {
            margin-bottom: 6px;
            color: #1128e5;
            text-align: center;
        }

        .card p.subtitle {
            color: #1128e5;
            font-size: 14px;
            text-align: center;
            margin-bottom: 24px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #334155;
            font-size: 14px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .form-group input {
            width: 100%;
            padding: 10px 14px;
            padding-right: 40px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            cursor: pointer;
            color: #64748b;
            font-size: 15px;
        }

        .toggle-password:hover {
            color: #1e293b;
        }

        button.btn-submit {
            width: 100%;
            padding: 12px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 6px;
        }

        button.btn-submit:hover {
            background: #1d4ed8;
        }

        /* Toast Notifications Styling */
        #toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }

        .toast {
            display: flex;
            align-items: flex-start;
            min-width: 300px;
            background: #fff;
            padding: 16px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border-left: 5px solid #2563eb;
            animation: slideIn 0.3s ease forwards;
        }

        .toast.success {
            border-left-color: #10b981;
        }

        .toast.error {
            border-left-color: #ef4444;
        }

        .toast .icon {
            font-size: 20px;
            margin-right: 12px;
            margin-top: 2px;
        }

        .toast.success .icon {
            color: #10b981;
        }

        .toast.error .icon {
            color: #ef4444;
        }

        .toast-content {
            flex-grow: 1;
        }

        .toast-content h4 {
            margin: 0;
            font-size: 15px;
            color: #1e293b;
        }

        .toast-content p {
            margin: 4px 0 0 0;
            font-size: 13px;
            color: #64748b;
        }

        .toast-close {
            cursor: pointer;
            color: #94a3b8;
            margin-left: 10px;
            font-size: 14px;
        }

        .toast-close:hover {
            color: #475569;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .login-link {
            text-align: center;
            margin-top: 18px;
            font-size: 14px;
            color: #64748b;
        }

        .login-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <!-- Notification Box Container -->
    <div id="toast-container">
        <?php if ($notification): ?>
            <div class="toast <?php echo $notification['type']; ?>" id="toastBox">
                <i class="icon fa-solid <?php echo $notification['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i>
                <div class="toast-content">
                    <h4><?php echo htmlspecialchars($notification['title']); ?></h4>
                    <p><?php echo htmlspecialchars($notification['message']); ?></p>
                </div>
                <i class="fa-solid fa-xmark toast-close" onclick="closeToast()"></i>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Admin Registration</h2>
        <p class="subtitle">Create a new admin account</p>

        <form action="" method="POST" onsubmit="return validateForm()">
            <div class="form-group">
                <label>Full Name</label>
                <div class="input-wrapper">
                    <input type="text" name="full_name" required placeholder="Enter full name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <input type="email" name="email" required placeholder="admin@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                    <i class="fa-solid fa-eye toggle-password" onclick="togglePass('password', this)"></i>
                </div>
            </div>

            <div class="form-group">
                <label>Re-enter Password</label>
                <div class="input-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                    <i class="fa-solid fa-eye toggle-password" onclick="togglePass('confirm_password', this)"></i>
                </div>
            </div>

            <button type="submit" class="btn-submit">Register Admin</button>

            <div class="login-link">
                Already have an account? <a href="admin_login.php">Login here</a>
            </div>

        </form>
    </div>

    <script>
        // Show / Hide Password Toggle
        function togglePass(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }

        // Client-side Password Match Check
        function validateForm() {
            const pass = document.getElementById('password').value;
            const confirmPass = document.getElementById('confirm_password').value;

            if (pass !== confirmPass) {
                showToast('error', 'Password Mismatch', 'Passwords do not match!');
                return false;
            }
            return true;
        }

        // Close Notification Toast
        function closeToast() {
            const toast = document.getElementById('toastBox');
            if (toast) {
                toast.style.display = 'none';
            }
        }

        // Auto-dismiss notification after 5 seconds
        setTimeout(() => {
            closeToast();
        }, 5000);

        // Dynamic Toast Trigger
        function showToast(type, title, message) {
            const container = document.getElementById('toast-container');
            const iconClass = type === 'success' ? 'fa-circle-check' : 'fa-circle-xmark';

            container.innerHTML = `
            <div class="toast ${type}" id="toastBox">
                <i class="icon fa-solid ${iconClass}"></i>
                <div class="toast-content">
                    <h4>${title}</h4>
                    <p>${message}</p>
                </div>
                <i class="fa-solid fa-xmark toast-close" onclick="closeToast()"></i>
            </div>
        `;
            setTimeout(() => closeToast(), 5000);
        }
    </script>

</body>

</html>