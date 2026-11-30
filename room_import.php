<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();


// =====================================================
// ADMIN LOGIN CHECK
// =====================================================

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}


// =====================================================
// DATABASE
// =====================================================

require_once __DIR__ . "/../includes/config.php";


// =====================================================
// VARIABLES
// =====================================================

$message = "";
$message_type = "";

$success_count = 0;
$error_count = 0;
$duplicate_count = 0;

$errors = [];


// =====================================================
// DOWNLOAD ROOM CSV TEMPLATE
// =====================================================

if (isset($_GET['download_template'])) {

    $filename = "room_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="' .
            $filename .
            '"'
    );

    $output = fopen('php://output', 'w');


    // =================================================
    // CSV HEADER
    // =================================================

    fputcsv($output, [
        'room_name',
        'room_type',
        'capacity'
    ]);


    // =================================================
    // SAMPLE DATA
    // =================================================

    fputcsv($output, [
        'Lab-1',
        'Laboratory',
        '30'
    ]);

    fputcsv($output, [
        'Lab-2',
        'Laboratory',
        '40'
    ]);

    fputcsv($output, [
        'Room-101',
        'Classroom',
        '50'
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


// =====================================================
// ROOM CSV IMPORT
// =====================================================

if (isset($_POST['import_rooms'])) {


    // =================================================
    // CHECK FILE
    // =================================================

    if (
        !isset($_FILES['csv_file']) ||
        $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK
    ) {

        $message =
            "Please select a valid CSV file.";

        $message_type = "danger";
    } else {


        $file_name =
            $_FILES['csv_file']['name'];

        $file_tmp =
            $_FILES['csv_file']['tmp_name'];

        $file_size =
            $_FILES['csv_file']['size'];


        // =================================================
        // FILE EXTENSION
        // =================================================

        $extension =
            strtolower(
                pathinfo(
                    $file_name,
                    PATHINFO_EXTENSION
                )
            );


        if ($extension !== 'csv') {

            $message =
                "Only CSV files are allowed.";

            $message_type = "danger";
        }


        // =================================================
        // FILE SIZE
        // =================================================

        elseif ($file_size > 5 * 1024 * 1024) {

            $message =
                "CSV file size must not exceed 5 MB.";

            $message_type = "danger";
        } else {


            // =================================================
            // OPEN CSV
            // =================================================

            $handle =
                fopen(
                    $file_tmp,
                    "r"
                );


            if ($handle === false) {

                $message =
                    "Unable to open the uploaded CSV file.";

                $message_type = "danger";
            } else {


                // =================================================
                // READ HEADER
                // =================================================

                $header =
                    fgetcsv($handle);


                if ($header === false) {

                    $message =
                        "The CSV file is empty.";

                    $message_type = "danger";

                    fclose($handle);
                } else {


                    // =================================================
                    // REMOVE UTF-8 BOM
                    // =================================================

                    if (isset($header[0])) {

                        $header[0] =
                            preg_replace(
                                '/^\xEF\xBB\xBF/',
                                '',
                                $header[0]
                            );
                    }


                    // =================================================
                    // NORMALIZE HEADER
                    // =================================================

                    $header =
                        array_map(
                            function ($value) {

                                return strtolower(
                                    trim($value)
                                );
                            },
                            $header
                        );


                    // =================================================
                    // EXPECTED HEADER
                    // =================================================

                    $expected_header = [

                        'room_name',
                        'room_type',
                        'capacity'

                    ];


                    // =================================================
                    // CHECK HEADER
                    // =================================================

                    if ($header !== $expected_header) {

                        $message =
                            "Invalid CSV columns. Please download and use the official Room CSV template.";

                        $message_type = "danger";

                        fclose($handle);
                    } else {


                        // =================================================
                        // TRACK DUPLICATES INSIDE CSV
                        // =================================================

                        $csv_room_names = [];


                        // =================================================
                        // ROW NUMBER
                        // =================================================

                        $row_number = 1;


                        // =================================================
                        // READ EACH ROW
                        // =================================================

                        while (
                            ($row = fgetcsv($handle))
                            !== false
                        ) {

                            $row_number++;


                            // =================================================
                            // SKIP EMPTY ROW
                            // =================================================

                            $all_empty = true;


                            foreach ($row as $value) {

                                if (
                                    trim($value) !== ''
                                ) {

                                    $all_empty = false;

                                    break;
                                }
                            }


                            if ($all_empty) {
                                continue;
                            }


                            // =================================================
                            // CHECK COLUMN COUNT
                            // =================================================

                            if (count($row) !== 3) {

                                $error_count++;


                                $errors[] = [

                                    'row' =>
                                    $row_number,

                                    'messages' => [

                                        "Invalid number of columns.",

                                        "Suggestion: Use the official Room CSV template and keep exactly 3 columns."

                                    ]

                                ];


                                continue;
                            }


                            // =================================================
                            // GET VALUES
                            // =================================================

                            $room_name =
                                trim($row[0]);

                            $room_type =
                                trim($row[1]);

                            $capacity_raw =
                                trim($row[2]);


                            // =================================================
                            // ROW ERRORS
                            // =================================================

                            $row_errors = [];


                            // =================================================
                            // ROOM NAME
                            // =================================================

                            if ($room_name === '') {

                                $row_errors[] =
                                    "Room name is required.";

                                $row_errors[] =
                                    "Suggestion: Enter a unique room name such as Room-101 or Lab-1.";
                            } elseif (
                                mb_strlen($room_name) > 100
                            ) {

                                $row_errors[] =
                                    "Room name must not exceed 100 characters.";
                            }


                            // =================================================
                            // ROOM TYPE
                            // =================================================

                            if ($room_type === '') {

                                $row_errors[] =
                                    "Room type is required.";

                                $row_errors[] =
                                    "Suggestion: Enter a type such as Classroom, Laboratory or Lab.";
                            } elseif (
                                mb_strlen($room_type) > 100
                            ) {

                                $row_errors[] =
                                    "Room type must not exceed 100 characters.";
                            }


                            // =================================================
                            // CAPACITY
                            // =================================================

                            if ($capacity_raw === '') {

                                $row_errors[] =
                                    "Room capacity is required.";

                                $row_errors[] =
                                    "Suggestion: Enter a positive whole number such as 30, 40 or 50.";
                            } elseif (
                                !ctype_digit($capacity_raw)
                            ) {

                                $row_errors[] =
                                    "Room capacity must be a whole number.";

                                $row_errors[] =
                                    "Suggestion: Enter a value such as 30, 40 or 50.";
                            } else {


                                $capacity =
                                    (int)$capacity_raw;


                                if ($capacity <= 0) {

                                    $row_errors[] =
                                        "Room capacity must be greater than 0.";

                                    $row_errors[] =
                                        "Suggestion: Enter a positive capacity such as 20, 30 or 50.";
                                }


                                /*
                                 * Safety limit.
                                 *
                                 * This prevents accidental values
                                 * such as 999999.
                                 */

                                if ($capacity > 10000) {

                                    $row_errors[] =
                                        "Room capacity is unusually large.";

                                    $row_errors[] =
                                        "Suggestion: Check the capacity value and enter the actual room capacity.";
                                }
                            }


                            // =================================================
                            // STOP IF BASIC VALIDATION FAILED
                            // =================================================

                            if (!empty($row_errors)) {

                                $error_count++;


                                $errors[] = [

                                    'row' =>
                                    $row_number,

                                    'messages' =>
                                    $row_errors

                                ];


                                continue;
                            }


                            // =================================================
                            // NORMALIZE ROOM NAME
                            // =================================================

                            $room_name_key =
                                strtolower(
                                    preg_replace(
                                        '/\s+/',
                                        ' ',
                                        $room_name
                                    )
                                );


                            // =================================================
                            // DUPLICATE INSIDE CURRENT CSV
                            // =================================================

                            if (
                                isset(
                                    $csv_room_names[$room_name_key]
                                )
                            ) {

                                $duplicate_count++;

                                $error_count++;


                                $errors[] = [

                                    'row' =>
                                    $row_number,

                                    'messages' => [

                                        "Room '$room_name' is duplicated in this CSV file.",

                                        "Suggestion: Every room should have a unique room name."

                                    ]

                                ];


                                continue;
                            }


                            $csv_room_names[$room_name_key] = true;


                            // =================================================
                            // ESCAPE VALUES
                            // =================================================

                            $room_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $room_name
                                );


                            $room_type_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $room_type
                                );


                            $capacity =
                                (int)$capacity_raw;


                            // =================================================
                            // CHECK DATABASE DUPLICATE
                            // =================================================

                            $duplicate_query = "

                                SELECT room_id

                                FROM room

                                WHERE LOWER(TRIM(room_name))
                                      = LOWER(TRIM('$room_name_db'))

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

                                    'row' =>
                                    $row_number,

                                    'messages' => [

                                        "Room '$room_name' already exists in the system.",

                                        "Suggestion: Use a different unique room name."

                                    ]

                                ];


                                continue;
                            }


                            // =================================================
                            // INSERT ROOM
                            // =================================================

                            $insert_query = "

                                INSERT INTO room
                                (
                                    room_name,
                                    room_type,
                                    capacity
                                )

                                VALUES
                                (
                                    '$room_name_db',
                                    '$room_type_db',
                                    '$capacity'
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

                                    'row' =>
                                    $row_number,

                                    'messages' => [

                                        "Database error while importing this room.",

                                        "Suggestion: Check the room data and database structure."

                                    ]

                                ];
                            }
                        }


                        // =================================================
                        // CLOSE CSV
                        // =================================================

                        fclose($handle);


                        // =================================================
                        // FINAL MESSAGE
                        // =================================================

                        if (
                            $success_count > 0 &&
                            $error_count === 0
                        ) {

                            $message =
                                "$success_count room(s) imported successfully.";

                            $message_type =
                                "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "$success_count room(s) imported successfully. "
                                . "$error_count row(s) were skipped.";

                            $message_type =
                                "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "No rooms were imported. Please check the errors below.";

                            $message_type =
                                "danger";
                        } else {

                            $message =
                                "No room data was found in the CSV file.";

                            $message_type =
                                "warning";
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
        Room CSV Import - AI Timetable
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>


<body>


    <div class="container-fluid p-4">


        <!-- =================================================
         PAGE HEADER
    ================================================== -->

        <div
            class="d-flex justify-content-between align-items-center mb-4">


            <div>

                <h2 class="fw-bold mb-1">

                    Room CSV Import

                </h2>


                <p class="text-muted mb-0">

                    Import multiple rooms into the timetable system.

                </p>

            </div>


            <div>

                <a
                    href="room.php"
                    class="btn btn-secondary">

                    ← Back to Rooms

                </a>

            </div>

        </div>



        <!-- =================================================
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



        <!-- =================================================
         STEP 1
    ================================================== -->

        <div
            class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    Step 1 — Download CSV Template

                </h5>


                <p class="text-muted">

                    Download the official Room CSV template
                    and enter your room information.

                </p>


                <a
                    href="room_import.php?download_template=1"
                    class="btn btn-success">

                    📥 Download Room Template

                </a>


            </div>

        </div>



        <!-- =================================================
         STEP 2
    ================================================== -->

        <div
            class="card shadow-sm mb-4">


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

                            Select Room CSV File

                        </label>


                        <input
                            type="file"
                            name="csv_file"
                            id="csv_file"
                            class="form-control"
                            accept=".csv"
                            required>


                        <div class="form-text">

                            Only CSV files are allowed.
                            Maximum file size is 5 MB.

                        </div>

                    </div>


                    <button
                        type="submit"
                        name="import_rooms"
                        class="btn btn-primary">

                        📤 Import Rooms

                    </button>


                </form>


            </div>

        </div>



        <!-- =================================================
         IMPORTANT INSTRUCTIONS
    ================================================== -->

        <div
            class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    ⚠️ Important Instructions

                </h5>


                <ul class="mb-0">


                    <li class="mb-2">

                        Do not change the CSV column names.

                    </li>


                    <li class="mb-2">

                        Room Name is required.

                    </li>


                    <li class="mb-2">

                        Room Type is required.

                    </li>


                    <li class="mb-2">

                        Capacity is required.

                    </li>


                    <li class="mb-2">

                        Capacity must be a positive whole number.

                    </li>


                    <li class="mb-2">

                        Do not enter Room ID.

                    </li>


                    <li class="mb-2">

                        Room ID is generated automatically.

                    </li>


                    <li class="mb-2">

                        Room names should be unique.

                    </li>


                    <li>

                        Invalid rows will be skipped while
                        valid rows continue importing.

                    </li>


                </ul>


            </div>

        </div>



        <!-- =================================================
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



        <!-- =================================================
         IMPORT SUMMARY
    ================================================== -->

        <?php if (
            $success_count > 0 ||
            $error_count > 0
        ): ?>


            <div
                class="card shadow-sm mb-4">


                <div class="card-body p-4">


                    <h5 class="fw-bold mb-4">

                        📊 Import Summary

                    </h5>


                    <div class="row text-center">


                        <!-- SUCCESS -->

                        <div
                            class="col-md-4 mb-3">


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

                        <div
                            class="col-md-4 mb-3">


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

                        <div
                            class="col-md-4 mb-3">


                            <div
                                class="border border-warning rounded p-3">


                                <h3 class="text-warning">

                                    <?php
                                    echo $duplicate_count;
                                    ?>

                                </h3>


                                <p class="mb-0">

                                    Duplicate Rooms

                                </p>


                            </div>

                        </div>


                    </div>


                    <div class="mt-3">


                        <?php if (
                            $success_count > 0
                        ): ?>


                            <a
                                href="room.php"
                                class="btn btn-primary">

                                🏫 View Room List

                            </a>


                        <?php endif; ?>


                        <a
                            href="room_import.php"
                            class="btn btn-outline-secondary">

                            Import Another CSV

                        </a>


                    </div>


                </div>

            </div>


        <?php endif; ?>



        <!-- =================================================
         CSV FORMAT EXAMPLE
    ================================================== -->

        <div
            class="card shadow-sm mb-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-3">

                    📋 Room CSV Format Example

                </h5>


                <div class="table-responsive">


                    <table
                        class="table table-bordered table-striped">


                        <thead class="table-dark">


                            <tr>

                                <th>
                                    room_name
                                </th>

                                <th>
                                    room_type
                                </th>

                                <th>
                                    capacity
                                </th>

                            </tr>


                        </thead>


                        <tbody>


                            <tr>

                                <td>
                                    Lab-1
                                </td>

                                <td>
                                    Laboratory
                                </td>

                                <td>
                                    30
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Lab-2
                                </td>

                                <td>
                                    Laboratory
                                </td>

                                <td>
                                    40
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Room-101
                                </td>

                                <td>
                                    Classroom
                                </td>

                                <td>
                                    50
                                </td>

                            </tr>


                        </tbody>


                    </table>


                </div>


            </div>

        </div>



        <!-- =================================================
         HOW IT WORKS
    ================================================== -->

        <div
            class="card shadow-sm">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-4">

                    🔄 How Room Import Works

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
                            Enter Room Data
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


    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>


</body>

</html>