<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (ob_get_level() === 0) {
    ob_start();
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../includes/config.php";


// ======================================================
// ADMIN LOGIN CHECK
// ======================================================

if (!isset($_SESSION['admin_email'])) {
    header("Location: admin_login.php");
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
        'student_name',
        'registration_no',
        'email',
        'password',
        'status',
        'program',
        'section',
        'session'
    ]);

    // Example rows
    fputcsv($output, [
        'Ali Raza',
        'BSCS-2026-001',
        'ali@example.com',
        '123456',
        'Active',
        'BSCS',
        'A',
        'Spring 2027'
    ]);

    fputcsv($output, [
        'Ahmed Khan',
        'BSCS-2026-002',
        'ahmed@example.com',
        '123456',
        'Active',
        'BSCS',
        'B',
        'Spring 2027'
    ]);

    // Blank row
    fputcsv($output, [
        '',
        '',
        '',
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
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Use actual Program, Section and Session names from the system.',
        '',
        '',
        '',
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
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Delete the example rows before importing real students.',
        '',
        '',
        '',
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
        $file_tmp = $file['tmp_name'];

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
                        'student_name',
                        'registration_no',
                        'email',
                        'password',
                        'status',
                        'program',
                        'section',
                        'session'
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
                                stripos($first_value, 'Use actual Program') === 0 ||
                                stripos($first_value, 'Status must be') === 0 ||
                                stripos($first_value, 'Do not change') === 0 ||
                                stripos($first_value, 'Delete the example') === 0
                            ) {
                                continue;
                            }

                            // Make sure there are 8 columns
                            $row = array_pad($row, 8, '');

                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $student_name = trim($row[0]);
                            $registration_no = trim($row[1]);
                            $email = trim($row[2]);
                            $password = trim($row[3]);
                            $status_text = trim($row[4]);
                            $program_name = trim($row[5]);
                            $section_name = trim($row[6]);
                            $session_name = trim($row[7]);

                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];

                            if ($student_name === '') {
                                $row_errors[] = "Student name is required.";
                            }

                            if ($registration_no === '') {
                                $row_errors[] = "Registration number is required.";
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

                            if ($program_name === '') {
                                $row_errors[] = "Program is required.";
                            }

                            if ($section_name === '') {
                                $row_errors[] = "Section is required.";
                            }

                            if ($session_name === '') {
                                $row_errors[] = "Session is required.";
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

                            $student_name_db =
                                mysqli_real_escape_string($conn, $student_name);

                            $registration_no_db =
                                mysqli_real_escape_string($conn, $registration_no);

                            $email_db =
                                mysqli_real_escape_string($conn, $email);

                            $password_db =
                                mysqli_real_escape_string($conn, $password);

                            $program_name_db =
                                mysqli_real_escape_string($conn, $program_name);

                            $section_name_db =
                                mysqli_real_escape_string($conn, $section_name);

                            $session_name_db =
                                mysqli_real_escape_string($conn, $session_name);


                            // ==================================================
                            // FIND PROGRAM ID
                            // ==================================================

                            $program_query = "
                                SELECT program_id
                                FROM program
                                WHERE program_name = '$program_name_db'
                                LIMIT 1
                            ";

                            $program_result = mysqli_query($conn, $program_query);

                            if (!$program_result || mysqli_num_rows($program_result) !== 1) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Program '$program_name' was not found."
                                    ]
                                ];

                                continue;
                            }

                            $program = mysqli_fetch_assoc($program_result);
                            $program_id = (int)$program['program_id'];


                            // ==================================================
                            // FIND SESSION ID
                            // ==================================================

                            $session_query = "
                                SELECT session_id
                                FROM session
                                WHERE session_name = '$session_name_db'
                                LIMIT 1
                            ";

                            $session_result = mysqli_query($conn, $session_query);

                            if (!$session_result || mysqli_num_rows($session_result) !== 1) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Session '$session_name' was not found."
                                    ]
                                ];

                                continue;
                            }

                            $session = mysqli_fetch_assoc($session_result);
                            $session_id = (int)$session['session_id'];


                            // ==================================================
                            // FIND SECTION ID
                            // ==================================================

                            if (!isset($section_table_columns)) {
                                $section_table_columns = [];
                                $sec_col_res = mysqli_query($conn, "SHOW COLUMNS FROM `section`");
                                if ($sec_col_res) {
                                    while ($sec_col_row = mysqli_fetch_assoc($sec_col_res)) {
                                        $section_table_columns[] = $sec_col_row['Field'];
                                    }
                                }
                            }

                            $has_section_program_id = in_array('program_id', $section_table_columns, true);

                            if ($has_section_program_id) {
                                $section_query = "
                                    SELECT section_id
                                    FROM section
                                    WHERE section_name = '$section_name_db'
                                    AND program_id = $program_id
                                    LIMIT 1
                                ";
                            } else {
                                $section_query = "
                                    SELECT section_id
                                    FROM section
                                    WHERE section_name = '$section_name_db'
                                    LIMIT 1
                                ";
                            }

                            try {
                                $section_result = mysqli_query($conn, $section_query);
                            } catch (mysqli_sql_exception $e) {
                                $section_query = "
                                    SELECT section_id
                                    FROM section
                                    WHERE section_name = '$section_name_db'
                                    LIMIT 1
                                ";
                                $section_result = mysqli_query($conn, $section_query);
                            }

                            if (!$section_result || mysqli_num_rows($section_result) !== 1) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Section '$section_name' for program '$program_name' was not found."
                                    ]
                                ];

                                continue;
                            }

                            $section = mysqli_fetch_assoc($section_result);
                            $section_id = (int)$section['section_id'];


                            // ==================================================
                            // CHECK DUPLICATE REGISTRATION NUMBER
                            // ==================================================

                            $registration_check = "
                                SELECT student_id
                                FROM students
                                WHERE registration_no = '$registration_no_db'
                                LIMIT 1
                            ";

                            $registration_result =
                                mysqli_query($conn, $registration_check);

                            if (
                                $registration_result &&
                                mysqli_num_rows($registration_result) > 0
                            ) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Registration number '$registration_no' already exists."
                                    ]
                                ];

                                continue;
                            }


                            // ==================================================
                            // CHECK DUPLICATE EMAIL
                            // ==================================================

                            $email_check = "
                                SELECT student_id
                                FROM students
                                WHERE email = '$email_db'
                                LIMIT 1
                            ";

                            $email_result =
                                mysqli_query($conn, $email_check);

                            if (
                                $email_result &&
                                mysqli_num_rows($email_result) > 0
                            ) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Email '$email' already exists."
                                    ]
                                ];

                                continue;
                            }


                            // ==================================================
                            // INSERT STUDENT (SCHEMA-SAFE)
                            // ==================================================

                            if (!isset($student_table_columns)) {
                                $student_table_columns = [];
                                $col_res = mysqli_query($conn, "SHOW COLUMNS FROM `students`");
                                if ($col_res) {
                                    while ($col_row = mysqli_fetch_assoc($col_res)) {
                                        $student_table_columns[] = $col_row['Field'];
                                    }
                                }
                            }

                            $password_value_raw = $password;
                            if (in_array('password_hash', $student_table_columns, true) && !in_array('password', $student_table_columns, true)) {
                                $password_value_raw = password_hash($password, PASSWORD_BCRYPT);
                            }
                            $password_safe_db = mysqli_real_escape_string($conn, $password_value_raw);

                            $candidate_fields = [
                                'student_name'    => "'" . $student_name_db . "'",
                                'registration_no' => "'" . $registration_no_db . "'",
                                'email'           => "'" . $email_db . "'",
                                'password'        => "'" . $password_safe_db . "'",
                                'password_hash'   => "'" . $password_safe_db . "'",
                                'status'          => (int)$status,
                                'program_id'      => (int)$program_id,
                                'section_id'      => (int)$section_id,
                                'session_id'      => (int)$session_id,
                            ];

                            $insert_cols = [];
                            $insert_vals = [];

                            foreach ($candidate_fields as $col_name => $sql_val) {
                                if (empty($student_table_columns) || in_array($col_name, $student_table_columns, true)) {
                                    $insert_cols[] = "`" . $col_name . "`";
                                    $insert_vals[] = $sql_val;
                                }
                            }

                            $insert_query = "
                                INSERT INTO `students`
                                (
                                    " . implode(",\n                                    ", $insert_cols) . "
                                )
                                VALUES
                                (
                                    " . implode(",\n                                    ", $insert_vals) . "
                                )
                            ";

                            $last_insert_error = '';
                            try {
                                $insert_result = mysqli_query($conn, $insert_query);
                            } catch (mysqli_sql_exception $e) {
                                $last_insert_error = $e->getMessage();
                                $insert_result = false;
                            }


                            if ($insert_result) {

                                $success_count++;
                            } else {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Database error: " . (!empty($last_insert_error) ? $last_insert_error : mysqli_error($conn))
                                    ]
                                ];
                            }
                        }


                        fclose($handle);


                        // ==================================================
                        // IMPORT SUMMARY
                        // ==================================================

                        if ($success_count > 0 && $error_count === 0) {

                            $message =
                                "$success_count student(s) imported successfully.";

                            $message_type = "success";
                        } elseif ($success_count > 0 && $error_count > 0) {

                            $message =
                                "$success_count student(s) imported successfully, "
                                . "$error_count row(s) skipped.";

                            $message_type = "warning";
                        } elseif ($success_count === 0 && $error_count > 0) {

                            $message =
                                "No students were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {

                            $message =
                                "No student data found in the CSV file.";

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

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Import Students - AI Timetable
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>


<body>

    <?php
    // ======================================================
    // SIDEBAR
    // ======================================================

    $sidebar_file = __DIR__ . "/../includes/sidebar.php";

    if (file_exists($sidebar_file)) {
        include $sidebar_file;
    }
    ?>


    <div class="main-content">

        <?php
        // ======================================================
        // NAVBAR
        // ======================================================

        $navbar_file = __DIR__ . "/../includes/navbar.php";

        if (file_exists($navbar_file)) {
            include $navbar_file;
        }
        ?>


        <div class="container-fluid py-4">

            <!-- ==================================================
         PAGE HEADER
    ================================================== -->

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>

                    <h2 class="fw-bold mb-1">
                        Import Students
                    </h2>

                    <p class="text-muted mb-0">
                        Import multiple students quickly using a CSV file.
                    </p>

                </div>


                <div>

                    <a
                        href="student.php"
                        class="btn btn-secondary">

                        ← Back to Students

                    </a>

                </div>

            </div>



            <!-- ==================================================
         MESSAGE
    ================================================== -->

            <?php if ($message !== ""): ?>

                <div class="alert alert-<?php echo $message_type; ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>



            <!-- ==================================================
         IMPORT CARD
    ================================================== -->

            <div class="card shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        Step 1 — Download CSV Template
                    </h5>

                    <p class="text-muted">

                        Download the official template and fill in student information.
                        Program, Section and Session must match names already available
                        in the system.

                    </p>


                    <a
                        href="student_import.php?download_template=1"
                        class="btn btn-success">

                        📥 Download Student Template

                    </a>

                </div>

            </div>



            <!-- ==================================================
         UPLOAD CARD
    ================================================== -->

            <div class="card shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        Step 2 — Upload CSV File
                    </h5>


                    <form
                        method="POST"
                        enctype="multipart/form-data">


                        <div class="mb-3">

                            <label
                                for="csv_file"
                                class="form-label fw-semibold">

                                Select CSV File

                            </label>


                            <input
                                type="file"
                                name="csv_file"
                                id="csv_file"
                                class="form-control"
                                accept=".csv"
                                required>


                            <div class="form-text">

                                Only .csv files are allowed.

                            </div>

                        </div>


                        <button
                            type="submit"
                            name="import_students"
                            class="btn btn-primary">

                            📤 Import Students

                        </button>

                    </form>

                </div>

            </div>



            <!-- ==================================================
         IMPORTANT INFORMATION
    ================================================== -->

            <div class="card shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold">
                        Important Instructions
                    </h5>


                    <ul class="mb-0">

                        <li>
                            Do not change the CSV column names.
                        </li>

                        <li>
                            Use actual Program names from the system, e.g. BSCS.
                        </li>

                        <li>
                            Use actual Section names for that program, e.g. A or B.
                        </li>

                        <li>
                            Use actual Session names from the system, e.g. Spring 2027.
                        </li>

                        <li>
                            Status must be <strong>Active</strong> or
                            <strong>Inactive</strong>.
                        </li>

                        <li>
                            Registration number must be unique.
                        </li>

                        <li>
                            Email must be unique.
                        </li>

                        <li>
                            Invalid rows will be skipped instead of stopping the complete import.
                        </li>

                    </ul>

                </div>

            </div>



            <!-- ==================================================
         ERRORS
    ================================================== -->

            <?php if (!empty($errors)): ?>

                <div class="card shadow-sm border-danger mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold text-danger mb-3">

                            ⚠ Import Errors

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
         IMPORT EXAMPLE
    ================================================== -->

            <div class="card shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        CSV Format Example
                    </h5>


                    <div class="table-responsive">

                        <table class="table table-bordered table-striped">

                            <thead class="table-dark">

                                <tr>

                                    <th>student_name</th>
                                    <th>registration_no</th>
                                    <th>email</th>
                                    <th>password</th>
                                    <th>status</th>
                                    <th>program</th>
                                    <th>section</th>
                                    <th>session</th>

                                </tr>

                            </thead>


                            <tbody>

                                <tr>

                                    <td>Ali Raza</td>
                                    <td>BSCS-2026-001</td>
                                    <td>ali@example.com</td>
                                    <td>123456</td>
                                    <td>Active</td>
                                    <td>BSCS</td>
                                    <td>A</td>
                                    <td>Spring 2027</td>

                                </tr>


                                <tr>

                                    <td>Ahmed Khan</td>
                                    <td>BSCS-2026-002</td>
                                    <td>ahmed@example.com</td>
                                    <td>123456</td>
                                    <td>Active</td>
                                    <td>BSCS</td>
                                    <td>B</td>
                                    <td>Spring 2027</td>

                                </tr>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

    <script src="/Smart_Timetable/assets/js/script.js"></script>

</body>

</html>