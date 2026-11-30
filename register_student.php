<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN CHECK
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/../includes/config.php";

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| SAVE / UPDATE STUDENT ACCOUNT IN student_accounts TABLE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_student_account'])) {
    $student_id = filter_input(INPUT_POST, 'selected_student_id', FILTER_VALIDATE_INT);
    $email = trim($_POST['email'] ?? '');
    $plain_password = $_POST['password'] ?? '';
    $status = isset($_POST['status']) ? 1 : 0;

    if (!$student_id || $student_id <= 0) {
        $error = "Please select a valid student.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($plain_password === '') {
        $error = "Please enter a password.";
    } else {
        // Confirm that the selected student exists.
        $student_check = $conn->prepare("SELECT student_id FROM students WHERE student_id = ? LIMIT 1");
        if (!$student_check) {
            $error = "Database error: " . $conn->error;
        } else {
            $student_check->bind_param("i", $student_id);
            $student_check->execute();
            $student_result = $student_check->get_result();

            if ($student_result->num_rows === 0) {
                $error = "Selected student was not found.";
            } else {
                // Email must not belong to another student's account.
                $email_check = $conn->prepare(
                    "SELECT student_id FROM student_accounts WHERE email = ? AND student_id <> ? LIMIT 1"
                );

                if (!$email_check) {
                    $error = "Database error: " . $conn->error;
                } else {
                    $email_check->bind_param("si", $email, $student_id);
                    $email_check->execute();
                    $email_result = $email_check->get_result();

                    if ($email_result->num_rows > 0) {
                        $error = "This email is already assigned to another student account.";
                    } else {
                        // Store exact password as entered without auto-hashing
                        $stored_password = $plain_password;

                        // If this student already has an account, update it; otherwise insert a new one.
                        $account_check = $conn->prepare(
                            "SELECT student_account_id FROM student_accounts WHERE student_id = ? LIMIT 1"
                        );

                        if (!$account_check) {
                            $error = "Database error: " . $conn->error;
                        } else {
                            $account_check->bind_param("i", $student_id);
                            $account_check->execute();
                            $account_result = $account_check->get_result();

                            if ($account_result->num_rows > 0) {
                                $account_row = $account_result->fetch_assoc();
                                $account_id = (int)$account_row['student_account_id'];

                                $save_stmt = $conn->prepare(
                                    "UPDATE student_accounts
                                     SET email = ?, password = ?, status = ?
                                     WHERE student_account_id = ?"
                                );

                                if ($save_stmt) {
                                    $save_stmt->bind_param("ssii", $email, $stored_password, $status, $account_id);
                                    if ($save_stmt->execute()) {
                                        $message = "Student account updated successfully in student_accounts.";
                                    } else {
                                        $error = "Unable to update student account: " . $save_stmt->error;
                                    }
                                    $save_stmt->close();
                                } else {
                                    $error = "Database error: " . $conn->error;
                                }
                            } else {
                                $save_stmt = $conn->prepare(
                                    "INSERT INTO student_accounts (student_id, email, password, status)
                                     VALUES (?, ?, ?, ?)"
                                );

                                if ($save_stmt) {
                                    $save_stmt->bind_param("issi", $student_id, $email, $stored_password, $status);
                                    if ($save_stmt->execute()) {
                                        $message = "Student account saved successfully in student_accounts.";
                                    } else {
                                        $error = "Unable to save student account: " . $save_stmt->error;
                                    }
                                    $save_stmt->close();
                                } else {
                                    $error = "Database error: " . $conn->error;
                                }
                            }
                            $account_check->close();
                        }
                    }
                    $email_check->close();
                }
            }
            $student_check->close();
        }
    }
}

/*
|--------------------------------------------------------------------------
| DELETE STUDENT ACCOUNT FROM student_accounts TABLE
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
    $account_student_id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);

    if ($account_student_id && $account_student_id > 0) {
        $delete_stmt = $conn->prepare("DELETE FROM student_accounts WHERE student_id = ?");
        if ($delete_stmt) {
            $delete_stmt->bind_param("i", $account_student_id);
            if ($delete_stmt->execute()) {
                if ($delete_stmt->affected_rows > 0) {
                    $message = "Student account deleted successfully.";
                } else {
                    $error = "No account was found for this student.";
                }
            } else {
                $error = "Unable to delete student account: " . $delete_stmt->error;
            }
            $delete_stmt->close();
        } else {
            $error = "Database error: " . $conn->error;
        }
    } else {
        $error = "Invalid student ID.";
    }
}

/*
|--------------------------------------------------------------------------
| FETCH STUDENTS FOR DROPDOWN
|--------------------------------------------------------------------------
*/
$all_students_query = "
    SELECT student_id, student_name, registration_no
    FROM students
    ORDER BY student_name ASC
";
$all_students = mysqli_query($conn, $all_students_query);
if (!$all_students) {
    $error = $error ?: "Unable to load students: " . mysqli_error($conn);
}

/*
|--------------------------------------------------------------------------
| FETCH STUDENTS AND THEIR ACCOUNTS
|--------------------------------------------------------------------------
*/
$students_list_query = "
    SELECT
        st.student_id,
        st.student_name,
        st.registration_no,
        sa.email AS account_email,
        sa.password AS account_password,
        sa.status AS account_status,
        p.program_name,
        sec.section_name,
        ses.session_name
    FROM students st
    LEFT JOIN student_accounts sa ON sa.student_id = st.student_id
    LEFT JOIN program p ON st.program_id = p.program_id
    LEFT JOIN section sec ON st.section_id = sec.section_id
    LEFT JOIN session ses ON st.session_id = ses.session_id
    ORDER BY st.student_id DESC
";
$students_list = mysqli_query($conn, $students_list_query);
if (!$students_list) {
    $error = $error ?: "Unable to load student accounts: " . mysqli_error($conn);
}

/*
|--------------------------------------------------------------------------
| PAGE INCLUDES (after processing so redirects/messages work correctly)
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Register New Student Account</h2>
            <p class="text-muted mb-0">Select a student and set the login email and password.</p>
        </div>

         <!-- CSV IMPORT -->

        <div class="mt-3 mt-md-0">

            <a
                href="register_student_import.php"
                class="btn btn-success">

                📥 Import Student Accounts CSV

            </a>

        </div>


        
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0">Select Student &amp; Set Account</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="selected_student_id" class="form-label">Select Student Name</label>
                        <select name="selected_student_id" id="selected_student_id" class="form-select" required>
                            <option value="">-- Choose Student --</option>
                            <?php if ($all_students && mysqli_num_rows($all_students) > 0): ?>
                                <?php while ($student = mysqli_fetch_assoc($all_students)): ?>
                                    <option value="<?php echo (int)$student['student_id']; ?>">
                                        <?php
                                        echo htmlspecialchars(
                                            ($student['student_name'] ?? 'Unnamed Student') .
                                            ' (' . ($student['registration_no'] ?? 'No Registration No.') . ')',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control"
                               placeholder="student@example.com" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="text" name="password" id="password" class="form-control"
                               placeholder="Enter password" minlength="6" required autocomplete="off">
                        <small class="text-muted">Password will remain visible as typed.</small>
                    </div>

                    <div class="col-md-12 mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="status" id="status" checked>
                            <label class="form-check-label fw-semibold" for="status">Active Account</label>
                        </div>
                    </div>
                </div>

                <button type="submit" name="save_student_account" class="btn btn-primary">
                    <i class="fas fa-user-check me-1"></i> Register Account
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Students List &amp; Accounts</h5>
            <div class="input-group input-group-sm" style="max-width: 300px;">
                <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
                <input type="text" id="searchStudentAccount" class="form-control table-search-input" data-table="studentAccountsTable" placeholder="Search Student Name / Reg No...">
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="studentAccountsTable" class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Name</th>
                            <th>Registration No.</th>
                            <th>Email</th>
                            <th>Password</th>
                            <th>Program</th>
                            <th>Section</th>
                            <th>Session</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $count = 1; ?>
                    <?php if ($students_list && mysqli_num_rows($students_list) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($students_list)): ?>
                            <tr>
                                <td><?php echo $count++; ?></td>
                                <td><strong><?php echo htmlspecialchars($row['student_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['registration_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['account_email'] ?? 'Not Set', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo isset($row['account_password']) && $row['account_password'] !== '' ? htmlspecialchars($row['account_password'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">Not Set</span>'; ?></td>
                                <td><?php echo htmlspecialchars($row['program_name'] ?? 'Not Set', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['section_name'] ?? 'Not Set', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['session_name'] ?? 'Not Set', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php if (isset($row['account_status']) && (int)$row['account_status'] === 1): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php elseif (isset($row['account_status'])): ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">No Account</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($row['account_email'])): ?>
                                        <a href="register_student.php?delete=<?php echo (int)$row['student_id']; ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Kya aap is student ka account delete karna chahte hain?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">No account</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">No student records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>