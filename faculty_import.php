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
$duplicate_count = 0;

$errors = [];


// ======================================================
// DOWNLOAD CSV TEMPLATE
// ======================================================

if (isset($_GET['download_template'])) {

    $filename = "faculty_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="' . $filename . '"'
    );

    $output = fopen('php://output', 'w');


    // ==================================================
    // HEADER ROW
    // ==================================================

    fputcsv($output, [
        'faculty_name',
        'designation'
    ]);


    // ==================================================
    // EXAMPLE ROWS
    // ==================================================

    fputcsv($output, [
        'Ali',
        'Professor'
    ]);

    fputcsv($output, [
        'Usman',
        'Lecturer'
    ]);

    fputcsv($output, [
        'Ahmed',
        'Assistant Professor'
    ]);


    // ==================================================
    // BLANK ROW
    // ==================================================

    fputcsv($output, [
        '',
        ''
    ]);


    // ==================================================
    // INSTRUCTIONS
    // ==================================================

    fputcsv($output, [
        'IMPORTANT',
        ''
    ]);

    fputcsv($output, [
        'Use actual faculty names and designations.',
        ''
    ]);

    fputcsv($output, [
        'Do not change the column names.',
        ''
    ]);

    fputcsv($output, [
        'Delete the example rows before importing real faculty.',
        ''
    ]);


    fclose($output);

    exit();
}


// ======================================================
// CSV IMPORT
// ======================================================

if (isset($_POST['import_faculty'])) {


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


        $file = $_FILES['csv_file'];

        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];


        // ==================================================
        // CHECK FILE EXTENSION
        // ==================================================

        $extension = strtolower(
            pathinfo($file_name, PATHINFO_EXTENSION)
        );


        if ($extension !== 'csv') {

            $message = "Only CSV files are allowed.";
            $message_type = "danger";
        } else {


            // ==================================================
            // OPEN CSV
            // ==================================================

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


                    // ==================================================
                    // REMOVE BOM
                    // ==================================================

                    $header[0] = preg_replace(
                        '/^\xEF\xBB\xBF/',
                        '',
                        $header[0]
                    );


                    // ==================================================
                    // EXPECTED HEADER
                    // ==================================================

                    $expected_header = [
                        'faculty_name',
                        'designation'
                    ];


                    // ==================================================
                    // NORMALIZE HEADER
                    // ==================================================

                    $header = array_map(function ($value) {

                        return strtolower(
                            trim($value)
                        );
                    }, $header);


                    // ==================================================
                    // CHECK HEADER
                    // ==================================================

                    if ($header !== $expected_header) {

                        $message =
                            "Invalid CSV format. Please use the official Faculty template.";

                        $message_type = "danger";
                    } else {


                        // ==================================================
                        // READ EACH ROW
                        // ==================================================

                        $row_number = 1;


                        while (($row = fgetcsv($handle)) !== false) {

                            $row_number++;


                            // ==================================================
                            // SKIP EMPTY ROWS
                            // ==================================================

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

                            $first_value = trim(
                                $row[0] ?? ''
                            );


                            if (
                                strtoupper($first_value) === 'IMPORTANT' ||
                                stripos(
                                    $first_value,
                                    'Use actual faculty names'
                                ) === 0 ||
                                stripos(
                                    $first_value,
                                    'Do not change the column names'
                                ) === 0 ||
                                stripos(
                                    $first_value,
                                    'Delete the example rows'
                                ) === 0
                            ) {

                                continue;
                            }


                            // ==================================================
                            // MAKE SURE THERE ARE 2 COLUMNS
                            // ==================================================

                            $row = array_pad(
                                $row,
                                2,
                                ''
                            );


                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $faculty_name = trim(
                                $row[0]
                            );

                            $designation = trim(
                                $row[1]
                            );


                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];


                            // Faculty Name

                            if ($faculty_name === '') {

                                $row_errors[] =
                                    "Faculty name is required.";
                            }


                            // Designation

                            if ($designation === '') {

                                $row_errors[] =
                                    "Designation is required.";
                            }


                            // ==================================================
                            // FACULTY NAME LENGTH
                            // ==================================================

                            if (
                                $faculty_name !== '' &&
                                mb_strlen($faculty_name) > 100
                            ) {

                                $row_errors[] =
                                    "Faculty name must not exceed 100 characters.";
                            }


                            // ==================================================
                            // DESIGNATION LENGTH
                            // ==================================================

                            if (
                                $designation !== '' &&
                                mb_strlen($designation) > 100
                            ) {

                                $row_errors[] =
                                    "Designation must not exceed 100 characters.";
                            }


                            // ==================================================
                            // STOP ROW IF VALIDATION FAILED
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

                            $faculty_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $faculty_name
                                );


                            $designation_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $designation
                                );


                            // ==================================================
                            // CHECK DUPLICATE FACULTY
                            // ==================================================

                            /*
                             * Faculty name + designation combination
                             * is considered a duplicate.
                             */

                            $duplicate_query = "

                                SELECT faculty_id

                                FROM faculty

                                WHERE faculty_name = '$faculty_name_db'

                                AND designation = '$designation_db'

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

                                        "Faculty '$faculty_name' with designation '$designation' already exists."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // INSERT FACULTY
                            // ==================================================

                            $insert_query = "

                                INSERT INTO faculty
                                (
                                    faculty_name,
                                    designation
                                )

                                VALUES
                                (
                                    '$faculty_name_db',
                                    '$designation_db'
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

                                        "Database error: " .
                                            mysqli_error($conn)

                                    ]

                                ];
                            }
                        }


                        // ==================================================
                        // CLOSE CSV
                        // ==================================================

                        fclose($handle);


                        // ==================================================
                        // IMPORT SUMMARY
                        // ==================================================

                        if (
                            $success_count > 0 &&
                            $error_count === 0
                        ) {

                            $message =
                                "$success_count faculty member(s) imported successfully.";

                            $message_type = "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "$success_count faculty member(s) imported successfully, "
                                . "$error_count row(s) skipped.";

                            $message_type = "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "No faculty members were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {

                            $message =
                                "No faculty data found in the CSV file.";

                            $message_type = "warning";
                        }
                    }
                }


                // ==================================================
                // SAFETY CLOSE
                // ==================================================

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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Import Faculty - AI Timetable
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>


<body>


    

    <div class="main-content">


        <?php

        // ======================================================
        // NAVBAR
        // ======================================================

        $navbar_file =
            __DIR__ . "/../includes/admin_navbar.php";


        if (file_exists($navbar_file)) {

            include $navbar_file;
        }

        ?>


        <div class="container-fluid py-4">


            <!-- ==================================================
                 PAGE HEADER
            ================================================== -->

            <div
                class="d-flex justify-content-between align-items-center mb-4">


                <div>

                    <h2 class="fw-bold mb-1">

                        Import Faculty

                    </h2>


                    <p class="text-muted mb-0">

                        Import multiple faculty members quickly
                        using a CSV file.

                    </p>

                </div>


                <div>

                    <a
                        href="faculty.php"
                        class="btn btn-secondary">

                        ← Back to Faculty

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

                        Step 1 — Download CSV Template

                    </h5>


                    <p class="text-muted">

                        Download the official Faculty CSV template
                        and fill in the faculty information.

                    </p>


                    <a
                        href="faculty_import.php?download_template=1"
                        class="btn btn-success">

                        📥 Download Faculty Template

                    </a>


                </div>

            </div>



            <!-- ==================================================
                 STEP 2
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
                            name="import_faculty"
                            class="btn btn-primary">

                            📤 Import Faculty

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

                            Faculty Name is required.

                        </li>


                        <li>

                            Designation is required.

                        </li>


                        <li>

                            Do not enter Faculty ID.

                        </li>


                        <li>

                            Faculty ID is generated automatically.

                        </li>


                        <li>

                            Duplicate faculty records will be skipped.

                        </li>


                        <li>

                            Invalid rows will be skipped instead
                            of stopping the complete import.

                        </li>


                    </ul>


                </div>

            </div>



            <!-- ==================================================
                 ERRORS
            ================================================== -->

            <?php if (!empty($errors)): ?>


                <div
                    class="card shadow-sm border-danger mb-4">


                    <div class="card-body p-4">


                        <h5
                            class="fw-bold text-danger mb-3">

                            ⚠ Import Errors

                        </h5>


                        <?php foreach ($errors as $error): ?>


                            <div
                                class="alert alert-danger py-2">


                                <strong>

                                    Row
                                    <?php
                                    echo (int)$error['row'];
                                    ?>:

                                </strong>


                                <ul class="mb-0">


                                    <?php
                                    foreach (
                                        $error['messages']
                                        as $error_message
                                    ):
                                    ?>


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


                        <h5 class="fw-bold mb-3">

                            📊 Import Summary

                        </h5>


                        <div class="row text-center">


                            <div class="col-md-4">


                                <div
                                    class="border rounded p-3">


                                    <h3
                                        class="text-success">

                                        <?php
                                        echo $success_count;
                                        ?>

                                    </h3>


                                    <p class="mb-0">

                                        Successfully Imported

                                    </p>


                                </div>


                            </div>



                            <div class="col-md-4">


                                <div
                                    class="border rounded p-3">


                                    <h3
                                        class="text-danger">

                                        <?php
                                        echo $error_count;
                                        ?>

                                    </h3>


                                    <p class="mb-0">

                                        Skipped / Errors

                                    </p>


                                </div>


                            </div>



                            <div class="col-md-4">


                                <div
                                    class="border rounded p-3">


                                    <h3
                                        class="text-warning">

                                        <?php
                                        echo $duplicate_count;
                                        ?>

                                    </h3>


                                    <p class="mb-0">

                                        Duplicate Records

                                    </p>


                                </div>


                            </div>


                        </div>


                        <?php if ($success_count > 0): ?>


                            <div class="mt-4">


                                <a
                                    href="faculty.php"
                                    class="btn btn-primary">

                                    👨‍🏫 View Faculty List

                                </a>


                                <a
                                    href="faculty_import.php"
                                    class="btn btn-outline-secondary">

                                    Import Another CSV

                                </a>


                            </div>


                        <?php endif; ?>


                    </div>


                </div>


            <?php endif; ?>



            <!-- ==================================================
                 CSV FORMAT EXAMPLE
            ================================================== -->

            <div class="card shadow-sm">


                <div class="card-body p-4">


                    <h5 class="fw-bold mb-3">

                        CSV Format Example

                    </h5>


                    <div class="table-responsive">


                        <table
                            class="table table-bordered table-striped">


                            <thead class="table-dark">


                                <tr>

                                    <th>
                                        faculty_name
                                    </th>

                                    <th>
                                        designation
                                    </th>

                                </tr>


                            </thead>


                            <tbody>


                                <tr>

                                    <td>
                                        Ali
                                    </td>

                                    <td>
                                        Professor
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        Usman
                                    </td>

                                    <td>
                                        Lecturer
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        Ahmed
                                    </td>

                                    <td>
                                        Assistant Professor
                                    </td>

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


    <script
        src="/AI_Timetable/assets/js/script.js">
    </script>


</body>

</html>