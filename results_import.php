<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";


// ======================================================
// ADMIN LOGIN CHECK
// ======================================================

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['admin_email'])) {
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

    $filename = "results_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Header row
    fputcsv($output, [
        'registration_no',
        'course_code',
        'semester',
        'marks',
        'grade',
        'status'
    ]);

    // Example rows
    fputcsv($output, [
        'BSCS-2026-001',
        'CS201',
        '3',
        '78.50',
        'B+',
        'Passed'
    ]);

    fputcsv($output, [
        'BSCS-2026-002',
        'CS202',
        '3',
        '35.00',
        'F',
        'Failed'
    ]);

    // Blank row
    fputcsv($output, [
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
        ''
    ]);

    fputcsv($output, [
        'Use actual Student Registration Numbers and Course Codes existing in the system.',
        '',
        '',
        '',
        '',
        ''
    ]);

    fputcsv($output, [
        'Status must be Passed or Failed.',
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
        ''
    ]);

    fputcsv($output, [
        'Delete the example rows before importing real results.',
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

if (isset($_POST['import_results'])) {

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
                        'registration_no',
                        'course_code',
                        'semester',
                        'marks',
                        'grade',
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

                        $message = "Invalid CSV format. Please use the official results template.";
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
                                stripos($first_value, 'Use actual Student') === 0 ||
                                stripos($first_value, 'Status must be') === 0 ||
                                stripos($first_value, 'Do not change') === 0 ||
                                stripos($first_value, 'Delete the example') === 0
                            ) {
                                continue;
                            }

                            // Make sure there are 6 columns
                            $row = array_pad($row, 6, '');

                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $registration_no = trim($row[0]);
                            $course_code     = trim($row[1]);
                            $semester        = (int) trim($row[2]);
                            $marks           = (float) trim($row[3]);
                            $grade           = strtoupper(trim($row[4]));
                            $status_text     = ucfirst(strtolower(trim($row[5])));

                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];

                            if ($registration_no === '') {
                                $row_errors[] = "Registration number is required.";
                            }

                            if ($course_code === '') {
                                $row_errors[] = "Course code is required.";
                            }

                            if ($semester <= 0) {
                                $row_errors[] = "Valid semester number is required.";
                            }

                            // Auto-calculate grade if left empty
                            if ($grade === '') {
                                if ($marks >= 85) $grade = 'A';
                                elseif ($marks >= 80) $grade = 'A-';
                                elseif ($marks >= 75) $grade = 'B+';
                                elseif ($marks >= 70) $grade = 'B';
                                elseif ($marks >= 65) $grade = 'C+';
                                elseif ($marks >= 60) $grade = 'C';
                                elseif ($marks >= 50) $grade = 'D';
                                else $grade = 'F';
                            }

                            // Auto-set status if left empty
                            if ($status_text === '') {
                                $status_text = ($marks >= 50) ? 'Passed' : 'Failed';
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
                            $course_code_db     = mysqli_real_escape_string($conn, $course_code);
                            $grade_db           = mysqli_real_escape_string($conn, $grade);
                            $status_db          = mysqli_real_escape_string($conn, $status_text);


                            // ==================================================
                            // FIND STUDENT ID
                            // ==================================================

                            $student_query = "
                                SELECT student_id
                                FROM students
                                WHERE registration_no = '$registration_no_db'
                                LIMIT 1
                            ";

                            $student_result = mysqli_query($conn, $student_query);

                            if (!$student_result || mysqli_num_rows($student_result) !== 1) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Student with Registration No. '$registration_no' was not found."
                                    ]
                                ];

                                continue;
                            }

                            $student = mysqli_fetch_assoc($student_result);
                            $student_id = (int)$student['student_id'];


                            // ==================================================
                            // FIND COURSE ID
                            // ==================================================

                            $course_query = "
                                SELECT course_id
                                FROM course
                                WHERE course_code = '$course_code_db'
                                LIMIT 1
                            ";

                            $course_result = mysqli_query($conn, $course_query);

                            if (!$course_result || mysqli_num_rows($course_result) !== 1) {

                                $error_count++;

                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => [
                                        "Course with Code '$course_code' was not found."
                                    ]
                                ];

                                continue;
                            }

                            $course = mysqli_fetch_assoc($course_result);
                            $course_id = (int)$course['course_id'];


                            // ==================================================
                            // CHECK IF RESULT ALREADY EXISTS (INSERT OR UPDATE)
                            // ==================================================

                            $check_result_query = "
                                SELECT result_id
                                FROM results
                                WHERE student_id = $student_id
                                AND course_id = $course_id
                                AND semester = $semester
                                LIMIT 1
                            ";

                            $check_res = mysqli_query($conn, $check_result_query);

                            if ($check_res && mysqli_num_rows($check_res) > 0) {

                                $existing_result = mysqli_fetch_assoc($check_res);
                                $result_id = (int)$existing_result['result_id'];

                                $save_query = "
                                    UPDATE results
                                    SET marks = $marks,
                                        grade = '$grade_db',
                                        status = '$status_db'
                                    WHERE result_id = $result_id
                                ";
                            } else {

                                $save_query = "
                                    INSERT INTO results
                                    (
                                        student_id,
                                        course_id,
                                        semester,
                                        marks,
                                        grade,
                                        status
                                    )
                                    VALUES
                                    (
                                        $student_id,
                                        $course_id,
                                        $semester,
                                        $marks,
                                        '$grade_db',
                                        '$status_db'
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

                            $message = "$success_count result(s) imported successfully.";
                            $message_type = "success";
                        } elseif ($success_count > 0 && $error_count > 0) {

                            $message = "$success_count result(s) imported successfully, $error_count row(s) skipped.";
                            $message_type = "warning";
                        } elseif ($success_count === 0 && $error_count > 0) {

                            $message = "No results were imported. Please check the errors below.";
                            $message_type = "danger";
                        } else {

                            $message = "No result data found in the CSV file.";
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
        Import Results - AI Timetable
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
                        Import Student Results
                    </h2>

                    <p class="text-muted mb-0">
                        Import multiple student examination results quickly using a CSV file.
                    </p>

                </div>

                <div>

                    <a
                        href="results.php"
                        class="btn btn-secondary">

                        ← Back to Results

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
                        Download the official template and fill in examination results.
                        Registration Numbers and Course Codes must match records already available in the system.
                    </p>

                    <a
                        href="results_import.php?download_template=1"
                        class="btn btn-success">

                        📥 Download Results Template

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
                            name="import_results"
                            class="btn btn-primary">

                            📤 Import Results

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
                            Use actual Student Registration Numbers existing in the database.
                        </li>

                        <li>
                            Use actual Course Codes existing in the system, e.g. CS201.
                        </li>

                        <li>
                            Status must be <strong>Passed</strong> or <strong>Failed</strong>.
                        </li>

                        <li>
                            If grade is left empty, it will be automatically calculated based on marks.
                        </li>

                        <li>
                            If a result already exists for a student in the same course & semester, it will be updated automatically.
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
                                    <th>registration_no</th>
                                    <th>course_code</th>
                                    <th>semester</th>
                                    <th>marks</th>
                                    <th>grade</th>
                                    <th>status</th>
                                </tr>

                            </thead>

                            <tbody>

                                <tr>
                                    <td>BSCS-2026-001</td>
                                    <td>CS201</td>
                                    <td>3</td>
                                    <td>78.50</td>
                                    <td>B+</td>
                                    <td>Passed</td>
                                </tr>

                                <tr>
                                    <td>BSCS-2026-002</td>
                                    <td>CS202</td>
                                    <td>3</td>
                                    <td>35.00</td>
                                    <td>F</td>
                                    <td>Failed</td>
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