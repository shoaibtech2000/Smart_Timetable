<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";


// ======================================================
// ADMIN LOGIN CHECK
// ======================================================

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}

// ======================================================
// VARIABLES
// ======================================================

$message = "";
$message_type = "";

$success_count = 0;
$error_count = 0;

$errors = [];


// ======================================================
// DOWNLOAD CSV TEMPLATE
// ======================================================

if (isset($_GET['download_template'])) {

    $filename = "student_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Header row
    fputcsv($output, [
        'registration_no',
        'student_name',
        'email',
        'password',
        'status'
    ]);

    // Example rows
    fputcsv($output, [
        'BSCSW-2.5Y-021R24P-11',
        'Muhammad Shoaib',
        'shoaib@example.com',
        '123456',
        'Active'
    ]);

    fputcsv($output, [
        'BSCSW-2.5Y-021R24P-12',
        'Ali Raza',
        'ali.raza@example.com',
        '123456',
        'Active'
    ]);

    // Blank row
    fputcsv($output, [
        '',
        '',
        '',
        '',
        ''
    ]);

    // Instructions
    fputcsv($output, [
        'IMPORTANT',
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Use actual Registration No. or Student Name already registered in the system.',
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Status must be Active or Inactive.',
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Do not change the column names.',
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Delete example rows before importing real data.',
        '',
        '',
        '',
        ''
    ]);

    fclose($output);
    exit();
}


// ======================================================
// CSV IMPORT
// ======================================================

if (isset($_POST['import_students'])) {

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {

        $message = "Please select a valid CSV file.";
        $message_type = "danger";
    } else {

        $file = $_FILES['csv_file'];

        $file_name = $file['name'];
        $file_tmp  = $file['tmp_name'];

        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // ==================================================
        // CHECK FILE EXTENSION
        // ==================================================

        if ($extension !== 'csv') {

            $message = "Only CSV files are allowed.";
            $message_type = "danger";
        } else {

            $handle = fopen($file_tmp, "r");

            if ($handle === false) {

                $message = "Unable to open CSV file.";
                $message_type = "danger";
            } else {

                // ==================================================
                // READ HEADER
                // ==================================================

                $header = fgetcsv($handle);

                if ($header === false) {

                    $message = "CSV file is empty.";
                    $message_type = "danger";
                } else {

                    // Remove BOM if present
                    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

                    $expected_header = [
                        'registration_no',
                        'student_name',
                        'email',
                        'password',
                        'status'
                    ];

                    // Normalize header
                    $header = array_map(function ($value) {
                        return strtolower(trim($value));
                    }, $header);

                    // ==================================================
                    // CHECK HEADER
                    // ==================================================

                    if ($header !== $expected_header) {

                        $message = "Invalid CSV format. Please use the official student template.";
                        $message_type = "danger";
                    } else {

                        // ==================================================
                        // READ EACH ROW
                        // ==================================================

                        $row_number = 1;

                        while (($row = fgetcsv($handle)) !== false) {

                            $row_number++;

                            // Skip completely empty rows
                            $all_empty = true;

                            foreach ($row as $value) {
                                if (trim($value) !== '') {
                                    $all_empty = false;
                                    break;
                                }
                            }

                            if ($all_empty) {
                                continue;
                            }

                            // ==================================================
                            // SKIP INSTRUCTION ROWS
                            // ==================================================

                            $first_value = trim($row[0] ?? '');

                            if (
                                strtoupper($first_value) === 'IMPORTANT' ||
                                stripos($first_value, 'Use actual Registration') === 0 ||
                                stripos($first_value, 'Status must be') === 0 ||
                                stripos($first_value, 'Do not change') === 0 ||
                                stripos($first_value, 'Delete example') === 0
                            ) {
                                continue;
                            }

                            // Make sure there are 5 columns
                            $row = array_pad($row, 5, '');

                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $registration_no = trim($row[0]);
                            $student_name    = trim($row[1]);
                            $email           = trim($row[2]);
                            $password        = trim($row[3]);
                            $status_text     = trim($row[4]);

                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];

                            if ($registration_no === '' && $student_name === '') {
                                $row_errors[] = "Either Registration No. or Student Name is required.";
                            }

                            if ($email === '') {
                                $row_errors[] = "Email is required.";
                            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $row_errors[] = "Invalid email address.";
                            }

                            if ($password === '') {
                                $row_errors[] = "Password is required.";
                            }

                            if ($status_text === '') {
                                $status_text = 'Active';
                            }

                            // ==================================================
                            // STATUS CONVERSION
                            // ==================================================

                            $status_lower = strtolower($status_text);

                            if ($status_lower === 'active') {
                                $status = 1;
                            } elseif ($status_lower === 'inactive') {
                                $status = 0;
                            } else {
                                $row_errors[] = "Status must be Active or Inactive.";
                                $status = 1;
                            }


                            // ==================================================
                            // STOP ROW IF BASIC VALIDATION FAILED
                            // ==================================================

                            if (!empty($row_errors)) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => $row_errors
                                ];

                                continue;
                            }


                            // ==================================================
                            // ESCAPE VALUES
                            // ==================================================

                            $registration_no_db = mysqli_real_escape_string($conn, $registration_no);
                            $student_name_db    = mysqli_real_escape_string($conn, $student_name);
                            $email_db           = mysqli_real_escape_string($conn, $email);
                            $password_db        = mysqli_real_escape_string($conn, $password);


                            // ==================================================
                            // FIND STUDENT ID
                            // ==================================================

                            if ($registration_no_db !== '') {
                                $student_query = "
                                    SELECT student_id
                                    FROM students
                                    WHERE registration_no = '$registration_no_db'
                                    LIMIT 1
                                ";
                            } else {
                                $student_query = "
                                    SELECT student_id
                                    FROM students
                                    WHERE student_name = '$student_name_db'
                                    LIMIT 1
                                ";
                            }

                            $student_result = mysqli_query($conn, $student_query);

                            if (!$student_result || mysqli_num_rows($student_result) !== 1) {
                                $error_count++;

                                $search_label = $registration_no_db !== '' ? "Registration No. '$registration_no'" : "Student Name '$student_name'";

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Student with $search_label was not found in database."
                                    ]
                                ];

                                continue;
                            }

                            $student_data = mysqli_fetch_assoc($student_result);
                            $student_id   = (int)$student_data['student_id'];


                            // ==================================================
                            // CHECK DUPLICATE EMAIL
                            // ==================================================

                            $email_check = "
                                SELECT student_account_id
                                FROM student_accounts
                                WHERE email = '$email_db' AND student_id <>$student_id
                                LIMIT 1
                            ";

                            $email_result = mysqli_query($conn, $email_check);

                            if ($email_result && mysqli_num_rows($email_result) > 0) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Student email '$email' is already assigned to another account."
                                    ]
                                ];

                                continue;
                            }


                            // ==================================================
                            // INSERT OR UPDATE STUDENT ACCOUNT
                            // ==================================================

                            $account_check = "
                                SELECT student_account_id
                                FROM student_accounts
                                WHERE student_id = $student_id
                                LIMIT 1
                            ";

                            $account_result = mysqli_query($conn, $account_check);

                            if ($account_result && mysqli_num_rows($account_result) > 0) {
                                // Update existing account
                                $account_data = mysqli_fetch_assoc($account_result);
                                $account_id   = (int)$account_data['student_account_id'];

                                $save_query = "
                                    UPDATE student_accounts
                                    SET email = '$email_db',
                                        password = '$password_db',
                                        status = $status
                                    WHERE student_account_id = $account_id
                                ";
                            } else {
                                // Insert new account
                                $save_query = "
                                    INSERT INTO student_accounts
                                    (
                                        student_id,
                                        email,
                                        password,
                                        status
                                    )
                                    VALUES
                                    (
                                        $student_id,
                                        '$email_db',
                                        '$password_db',$status
                                    )
                                ";
                            }

                            $save_result = mysqli_query($conn, $save_query);


                            if ($save_result) {

                                $success_count++;
                            } else {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Database error: " . mysqli_error($conn)
                                    ]
                                ];
                            }
                        }


                        fclose($handle);


                        // ==================================================
                        // IMPORT SUMMARY
                        // ==================================================

                        if ($success_count > 0 && $error_count === 0) {

                            $message = "$success_count student account(s) imported successfully.";
                            $message_type = "success";
                        } elseif ($success_count > 0 && $error_count > 0) {

                            $message = "$success_count student account(s) imported successfully,$error_count row(s) skipped.";
                            $message_type = "warning";
                        } elseif ($success_count === 0 && $error_count > 0) {

                            $message = "No student accounts were imported. Please check the errors below.";
                            $message_type = "danger";
                        } else {

                            $message = "No student data found in the CSV file.";
                            $message_type = "warning";
                        }
                    }
                }

                if (is_resource($handle)) {
                    fclose($handle);
                }
            }
        }
    }
}

// Common Admin Includes
require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";

?>

<div class="container-fluid px-3 px-md-4 py-4">

    <!-- ==================================================
         PAGE HEADER
    ================================================== -->

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                Import Student Accounts
            </h2>

            <p class="text-muted mb-0">
                Import multiple student accounts quickly using a CSV file.
            </p>

        </div>

        <div>

            <a href="register_student.php" class="btn btn-secondary">
                ← Back to Student List
            </a>

        </div>

    </div>


    <!-- ==================================================
         MESSAGE
    ================================================== -->

    <?php if ($message !== ""): ?>

        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">

            <?php echo htmlspecialchars($message); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <!-- ==================================================
         STEP 1: DOWNLOAD TEMPLATE
    ================================================== -->

    <div class="card shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Step 1 — Download CSV Template
            </h5>

            <p class="text-muted">
                Download the official template and fill in student account information.
                Registration No. or Student Name must match records already available in the system.
            </p>

            <a href="?download_template=1" class="btn btn-success">
                <i class="fas fa-file-download me-1"></i> Download Student Template
            </a>

        </div>

    </div>


    <!-- ==================================================
         STEP 2: UPLOAD CSV FILE
    ================================================== -->

    <div class="card shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Step 2 — Upload CSV File
            </h5>

            <form method="POST" enctype="multipart/form-data" action="">

                <div class="mb-3">

                    <label for="csv_file" class="form-label fw-semibold">
                        Select CSV File
                    </label>

                    <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required>

                    <div class="form-text">
                        Only .csv files are allowed.
                    </div>

                </div>

                <button type="submit" name="import_students" class="btn btn-primary">
                    <i class="fas fa-file-upload me-1"></i> Import Students
                </button>

            </form>

        </div>

    </div>


    <!-- ==================================================
         IMPORTANT INSTRUCTIONS
    ================================================== -->

    <div class="card shadow-sm mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold">
                Important Instructions
            </h5>

            <ul class="mb-0">

                <li>
                    Do not change the CSV column names (`registration_no`, `student_name`, `email`, `password`, `status`).
                </li>

                <li>
                    Use actual <strong>Registration No.</strong> or <strong>Student Name</strong> already present in the system database.
                </li>

                <li>
                    Status must be <strong>Active</strong> or <strong>Inactive</strong>.
                </li>

                <li>
                    Student Email must be unique. Duplicate emails assigned to other students will be skipped.
                </li>

                <li>
                    Invalid rows will be skipped automatically without stopping valid rows import.
                </li>

            </ul>

        </div>

    </div>


    <!-- ==================================================
         ERRORS LIST
    ================================================== -->

    <?php if (!empty($errors)): ?>

        <div class="card shadow-sm border-danger mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold text-danger mb-3">
                    <i class="fas fa-exclamation-triangle me-1"></i> Import Errors
                </h5>

                <?php foreach ($errors as $error): ?>

                    <div class="alert alert-danger py-2">

                        <strong>
                            Row <?php echo (int)$error['row']; ?>:
                        </strong>

                        <ul class="mb-0">

                            <?php foreach ($error['messages'] as $error_message): ?>

                                <li>
                                    <?php echo htmlspecialchars($error_message); ?>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endif; ?>


    <!-- ==================================================
         IMPORT CSV EXAMPLE FORMAT
    ================================================== -->

    <div class="card shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                CSV Format Example
            </h5>

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle mb-0">

                    <thead class="table-dark">

                        <tr>

                            <th>registration_no</th>
                            <th>student_name</th>
                            <th>email</th>
                            <th>password</th>
                            <th>status</th>

                        </tr>

                    </thead>

                    <tbody>

                        <tr>

                            <td>BSCSW-2.5Y-021R24P-11</td>
                            <td>Muhammad Shoaib</td>
                            <td>shoaib@example.com</td>
                            <td>123456</td>
                            <td>Active</td>

                        </tr>

                        <tr>

                            <td>BSCSW-2.5Y-021R24P-12</td>
                            <td>Ali Raza</td>
                            <td>ali.raza@example.com</td>
                            <td>123456</td>
                            <td>Active</td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php

require_once __DIR__ . "/../includes/footer.php";

?>