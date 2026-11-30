<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();


// ======================================================
// ADMIN LOGIN CHECK
// ======================================================

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}


// ======================================================
// DATABASE
// ======================================================

require_once __DIR__ . "/../includes/config.php";


// ======================================================
// VARIABLES
// ======================================================

$message = "";
$message_type = "";

$success_count = 0;
$error_count = 0;
$duplicate_count = 0;

$errors = [];


// ======================================================
// DOWNLOAD COURSE CSV TEMPLATE
// ======================================================

if (isset($_GET['download_template'])) {

    $filename = "course_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="' . $filename . '"'
    );

    $output = fopen('php://output', 'w');


    // ==================================================
    // CSV HEADER
    // ==================================================

    fputcsv($output, [
        'course_name',
        'course_code',
        'credit_hours'
    ]);


    // ==================================================
    // SAMPLE DATA
    // ==================================================

    fputcsv($output, [
        'Artificial Intelligence',
        'CS301',
        '3'
    ]);

    fputcsv($output, [
        'Software Engineering',
        'CS302',
        '3'
    ]);

    fputcsv($output, [
        'Web Engineering',
        'CS303',
        '3'
    ]);


    // Blank row
    fputcsv($output, [
        '',
        '',
        ''
    ]);


    fclose($output);

    exit();
}


// ======================================================
// COURSE CSV IMPORT
// ======================================================

if (isset($_POST['import_course'])) {


    // ==================================================
    // CHECK FILE
    // ==================================================

    if (
        !isset($_FILES['csv_file']) ||
        $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK
    ) {

        $message = "Please select a valid CSV file.";
        $message_type = "danger";
    } else {


        $file_name = $_FILES['csv_file']['name'];
        $file_tmp = $_FILES['csv_file']['tmp_name'];
        $file_size = $_FILES['csv_file']['size'];


        // ==================================================
        // FILE EXTENSION
        // ==================================================

        $extension = strtolower(
            pathinfo($file_name, PATHINFO_EXTENSION)
        );


        if ($extension !== 'csv') {

            $message = "Only CSV files are allowed.";
            $message_type = "danger";
        }


        // ==================================================
        // FILE SIZE
        // ==================================================

        elseif ($file_size > 5 * 1024 * 1024) {

            $message =
                "CSV file size must not exceed 5 MB.";

            $message_type = "danger";
        } else {


            // ==================================================
            // OPEN CSV
            // ==================================================

            $handle = fopen($file_tmp, "r");


            if ($handle === false) {

                $message =
                    "Unable to open the uploaded CSV file.";

                $message_type = "danger";
            } else {


                // ==================================================
                // READ HEADER
                // ==================================================

                $header = fgetcsv($handle);


                if ($header === false) {

                    $message =
                        "The CSV file is empty.";

                    $message_type = "danger";

                    fclose($handle);
                } else {


                    // ==================================================
                    // REMOVE UTF-8 BOM
                    // ==================================================

                    if (isset($header[0])) {

                        $header[0] = preg_replace(
                            '/^\xEF\xBB\xBF/',
                            '',
                            $header[0]
                        );
                    }


                    // ==================================================
                    // NORMALIZE HEADER
                    // ==================================================

                    $header = array_map(
                        function ($value) {

                            return strtolower(
                                trim($value)
                            );
                        },
                        $header
                    );


                    // ==================================================
                    // EXPECTED HEADER
                    // ==================================================

                    $expected_header = [
                        'course_name',
                        'course_code',
                        'credit_hours'
                    ];


                    // ==================================================
                    // VALIDATE HEADER
                    // ==================================================

                    if ($header !== $expected_header) {

                        $message =
                            "Invalid CSV columns. Please download and use the official Course CSV template.";

                        $message_type = "danger";

                        fclose($handle);
                    } else {


                        // ==================================================
                        // TRACK DUPLICATES INSIDE CURRENT CSV
                        // ==================================================

                        $csv_course_codes = [];


                        // ==================================================
                        // ROW NUMBER
                        // ==================================================

                        $row_number = 1;


                        // ==================================================
                        // READ EVERY ROW
                        // ==================================================

                        while (
                            ($row = fgetcsv($handle))
                            !== false
                        ) {

                            $row_number++;


                            // ==================================================
                            // SKIP COMPLETELY EMPTY ROWS
                            // ==================================================

                            $is_empty = true;


                            foreach ($row as $value) {

                                if (trim($value) !== '') {

                                    $is_empty = false;
                                    break;
                                }
                            }


                            if ($is_empty) {
                                continue;
                            }


                            // ==================================================
                            // CHECK COLUMN COUNT
                            // ==================================================

                            if (count($row) !== 3) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Invalid number of columns.",

                                        "Suggestion: Use the official Course CSV template and keep exactly 3 columns."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $course_name = trim($row[0]);
                            $course_code = trim($row[1]);
                            $credit_hours_raw = trim($row[2]);


                            // ==================================================
                            // ROW ERRORS
                            // ==================================================

                            $row_errors = [];


                            // ==================================================
                            // COURSE NAME
                            // ==================================================

                            if ($course_name === '') {

                                $row_errors[] =
                                    "Course name is required.";
                            } elseif (
                                mb_strlen($course_name) > 150
                            ) {

                                $row_errors[] =
                                    "Course name must not exceed 150 characters.";
                            }


                            // ==================================================
                            // COURSE CODE
                            // ==================================================

                            if ($course_code === '') {

                                $row_errors[] =
                                    "Course code is required.";
                            } else {


                                if (
                                    mb_strlen($course_code) < 2
                                ) {

                                    $row_errors[] =
                                        "Course code must contain at least 2 characters.";
                                }


                                if (
                                    mb_strlen($course_code) > 50
                                ) {

                                    $row_errors[] =
                                        "Course code must not exceed 50 characters.";
                                }


                                // Allow letters, numbers,
                                // underscore and hyphen

                                if (
                                    !preg_match(
                                        '/^[A-Za-z0-9_-]+$/',
                                        $course_code
                                    )
                                ) {

                                    $row_errors[] =
                                        "Course code contains invalid characters.";

                                    $row_errors[] =
                                        "Suggestion: Use letters, numbers, hyphen (-) or underscore (_), for example CS301.";
                                }
                            }


                            // ==================================================
                            // CREDIT HOURS
                            // ==================================================

                            if ($credit_hours_raw === '') {

                                $row_errors[] =
                                    "Credit hours are required.";
                            } elseif (
                                !ctype_digit($credit_hours_raw)
                            ) {

                                $row_errors[] =
                                    "Credit hours must be a whole number.";

                                $row_errors[] =
                                    "Suggestion: Enter a value between 1 and 6.";
                            } else {


                                $credit_hours =
                                    (int)$credit_hours_raw;


                                if (
                                    $credit_hours < 1 ||
                                    $credit_hours > 6
                                ) {

                                    $row_errors[] =
                                        "Credit hours must be between 1 and 6.";

                                    $row_errors[] =
                                        "Suggestion: Use 1, 2, 3, 4, 5 or 6.";
                                }
                            }


                            // ==================================================
                            // STOP IF BASIC VALIDATION FAILED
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
                            // NORMALIZE COURSE CODE
                            // ==================================================

                            $course_code_key =
                                strtoupper($course_code);


                            // ==================================================
                            // DUPLICATE INSIDE CURRENT CSV
                            // ==================================================

                            if (
                                isset(
                                    $csv_course_codes[$course_code_key]
                                )
                            ) {

                                $duplicate_count++;
                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Course code '$course_code' is duplicated in this CSV file.",

                                        "Suggestion: Every course must have a unique Course Code."

                                    ]

                                ];


                                continue;
                            }


                            $csv_course_codes[$course_code_key] = true;


                            // ==================================================
                            // ESCAPE VALUES
                            // ==================================================

                            $course_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $course_name
                                );


                            $course_code_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $course_code
                                );


                            $credit_hours =
                                (int)$credit_hours_raw;


                            // ==================================================
                            // CHECK DATABASE DUPLICATE
                            // ==================================================

                            $duplicate_query = "

                                SELECT course_id

                                FROM course

                                WHERE LOWER(course_code)
                                      = LOWER('$course_code_db')

                                LIMIT 1

                            ";


                            $duplicate_result =
                                mysqli_query(
                                    $conn,
                                    $duplicate_query
                                );


                            if (
                                $duplicate_result &&
                                mysqli_num_rows(
                                    $duplicate_result
                                ) > 0
                            ) {

                                $duplicate_count++;
                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Course Code '$course_code' already exists in the system.",

                                        "Suggestion: Use a different unique Course Code."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // INSERT COURSE
                            // ==================================================

                            $insert_query = "

                                INSERT INTO course
                                (
                                    course_name,
                                    course_code,
                                    credit_hours
                                )

                                VALUES
                                (
                                    '$course_name_db',
                                    '$course_code_db',
                                    '$credit_hours'
                                )

                            ";


                            $insert_result =
                                mysqli_query(
                                    $conn,
                                    $insert_query
                                );


                            if ($insert_result) {

                                $success_count++;
                            } else {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Database error while importing this course.",

                                        "Suggestion: Check the course data and database structure."

                                    ]

                                ];
                            }
                        }


                        // ==================================================
                        // CLOSE CSV
                        // ==================================================

                        fclose($handle);


                        // ==================================================
                        // FINAL MESSAGE
                        // ==================================================

                        if (
                            $success_count > 0 &&
                            $error_count === 0
                        ) {

                            $message =
                                "$success_count course(s) imported successfully.";

                            $message_type = "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "$success_count course(s) imported successfully. "
                                . "$error_count row(s) were skipped.";

                            $message_type = "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "No courses were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {

                            $message =
                                "No course data was found in the CSV file.";

                            $message_type = "warning";
                        }
                    }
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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Course CSV Import - AI Timetable
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>


<body>


    <div class="container-fluid p-4">


        <!-- ==================================================
         PAGE HEADER
    ================================================== -->

        <div
            class="d-flex justify-content-between align-items-center mb-4">


            <div>

                <h2 class="fw-bold mb-1">

                    Course CSV Import

                </h2>


                <p class="text-muted mb-0">

                    Import multiple courses into the timetable system.

                </p>

            </div>


            <div>

                <a
                    href="course.php"
                    class="btn btn-secondary">

                    ← Back to Courses

                </a>

            </div>


        </div>



        <!-- ==================================================
         MESSAGE
    ================================================== -->

        <?php if ($message !== ""): ?>

            <div
                class="alert alert-<?php echo $message_type; ?>">

                <?php
                echo htmlspecialchars($message);
                ?>

            </div>

        <?php endif; ?>



        <!-- ==================================================
         STEP 1
    ================================================== -->

        <div class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    Step 1 — Download Course CSV Template

                </h5>


                <p class="text-muted">

                    Download the official template and enter
                    your course information.

                </p>


                <a
                    href="course_import.php?download_template=1"
                    class="btn btn-success">

                    📥 Download Course Template

                </a>


            </div>

        </div>



        <!-- ==================================================
         STEP 2
    ================================================== -->

        <div class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    Step 2 — Upload Course CSV File

                </h5>


                <form
                    method="POST"
                    enctype="multipart/form-data">


                    <div class="mb-3">


                        <label
                            for="csv_file"
                            class="form-label fw-semibold">

                            Select Course CSV File

                        </label>


                        <input
                            type="file"
                            name="csv_file"
                            id="csv_file"
                            class="form-control"
                            accept=".csv"
                            required>


                        <div class="form-text">

                            Only CSV files are allowed. Maximum
                            file size is 5 MB.

                        </div>


                    </div>


                    <button
                        type="submit"
                        name="import_course"
                        class="btn btn-primary">

                        📤 Import Courses

                    </button>


                </form>


            </div>

        </div>



        <!-- ==================================================
         IMPORTANT INSTRUCTIONS
    ================================================== -->

        <div class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    ⚠️ Important Instructions

                </h5>


                <ul class="mb-0">


                    <li class="mb-2">

                        Do not change the CSV column names.

                    </li>


                    <li class="mb-2">

                        Course Name is required.

                    </li>


                    <li class="mb-2">

                        Course Code is required and must be unique.

                    </li>


                    <li class="mb-2">

                        Credit Hours are required.

                    </li>


                    <li class="mb-2">

                        Credit Hours must be between
                        <strong>1 and 6</strong>.

                    </li>


                    <li class="mb-2">

                        Do not enter Course ID.

                    </li>


                    <li class="mb-2">

                        Course ID is generated automatically.

                    </li>


                    <li class="mb-2">

                        Duplicate Course Codes will be skipped.

                    </li>


                    <li>

                        Invalid rows will be skipped while
                        valid rows continue importing.

                    </li>


                </ul>


            </div>

        </div>



        <!-- ==================================================
         ERROR REPORT
    ================================================== -->

        <?php if (!empty($errors)): ?>


            <div
                class="card shadow-sm border-danger mb-4">


                <div class="card-body p-4">


                    <h5
                        class="fw-bold text-danger mb-3">

                        ❌ Import Errors & Suggestions

                    </h5>


                    <?php foreach ($errors as $error): ?>


                        <div
                            class="alert alert-danger">


                            <strong>

                                Row
                                <?php
                                echo (int)$error['row'];
                                ?>:

                            </strong>


                            <ul class="mb-0 mt-2">


                                <?php foreach (
                                    $error['messages']
                                    as $error_message
                                ): ?>


                                    <li>

                                        <?php
                                        echo htmlspecialchars(
                                            $error_message
                                        );
                                        ?>

                                    </li>


                                <?php endforeach; ?>


                            </ul>


                        </div>


                    <?php endforeach; ?>


                </div>


            </div>


        <?php endif; ?>



        <!-- ==================================================
         IMPORT SUMMARY
    ================================================== -->

        <?php if (
            $success_count > 0 ||
            $error_count > 0
        ): ?>


            <div class="card shadow-sm mb-4">


                <div class="card-body p-4">


                    <h5 class="fw-bold mb-4">

                        📊 Import Summary

                    </h5>


                    <div class="row text-center">


                        <!-- SUCCESS -->

                        <div class="col-md-4 mb-3">


                            <div
                                class="border border-success rounded p-3">


                                <h3 class="text-success">

                                    <?php
                                    echo $success_count;
                                    ?>

                                </h3>


                                <p class="mb-0">

                                    Successfully Imported

                                </p>


                            </div>


                        </div>



                        <!-- ERRORS -->

                        <div class="col-md-4 mb-3">


                            <div
                                class="border border-danger rounded p-3">


                                <h3 class="text-danger">

                                    <?php
                                    echo $error_count;
                                    ?>

                                </h3>


                                <p class="mb-0">

                                    Errors / Skipped

                                </p>


                            </div>


                        </div>



                        <!-- DUPLICATES -->

                        <div class="col-md-4 mb-3">


                            <div
                                class="border border-warning rounded p-3">


                                <h3 class="text-warning">

                                    <?php
                                    echo $duplicate_count;
                                    ?>

                                </h3>


                                <p class="mb-0">

                                    Duplicate Courses

                                </p>


                            </div>


                        </div>


                    </div>



                    <div class="mt-3">


                        <?php if ($success_count > 0): ?>

                            <a
                                href="course.php"
                                class="btn btn-primary">

                                📚 View Course List

                            </a>

                        <?php endif; ?>


                        <a
                            href="course_import.php"
                            class="btn btn-outline-secondary">

                            Import Another CSV

                        </a>


                    </div>


                </div>


            </div>


        <?php endif; ?>



        <!-- ==================================================
         CSV FORMAT
    ================================================== -->

        <div class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    📋 Course CSV Format

                </h5>


                <div class="table-responsive">


                    <table
                        class="table table-bordered table-hover">


                        <thead class="table-dark">


                            <tr>

                                <th>
                                    course_name
                                </th>

                                <th>
                                    course_code
                                </th>

                                <th>
                                    credit_hours
                                </th>

                            </tr>


                        </thead>


                        <tbody>


                            <tr>

                                <td>
                                    Artificial Intelligence
                                </td>

                                <td>
                                    CS301
                                </td>

                                <td>
                                    3
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Software Engineering
                                </td>

                                <td>
                                    CS302
                                </td>

                                <td>
                                    3
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Web Engineering
                                </td>

                                <td>
                                    CS303
                                </td>

                                <td>
                                    3
                                </td>

                            </tr>


                        </tbody>


                    </table>


                </div>


            </div>

        </div>



        <!-- ==================================================
         HOW IT WORKS
    ================================================== -->

        <div class="card shadow-sm">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-4">

                    🔄 How Course Import Works

                </h5>


                <div class="row text-center">


                    <div class="col-md-2">

                        <h4>1️⃣</h4>

                        <p>
                            Download Template
                        </p>

                    </div>


                    <div class="col-md-2">

                        <h4>2️⃣</h4>

                        <p>
                            Enter Course Data
                        </p>

                    </div>


                    <div class="col-md-2">

                        <h4>3️⃣</h4>

                        <p>
                            Upload CSV
                        </p>

                    </div>


                    <div class="col-md-2">

                        <h4>4️⃣</h4>

                        <p>
                            Validate Data
                        </p>

                    </div>


                    <div class="col-md-2">

                        <h4>5️⃣</h4>

                        <p>
                            Import Valid Rows
                        </p>

                    </div>


                    <div class="col-md-2">

                        <h4>6️⃣</h4>

                        <p>
                            Show Results
                        </p>

                    </div>


                </div>


            </div>


        </div>


    </div>


    <!-- Bootstrap JS -->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>


</body>

</html>