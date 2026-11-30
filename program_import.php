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

$errors = [];


// ======================================================
// DOWNLOAD CSV TEMPLATE
// ======================================================

if (isset($_GET['download_template'])) {

    $filename = "program_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="' .
            $filename .
            '"'
    );

    $output = fopen('php://output', 'w');


    // ==================================================
    // HEADER ROW
    // ==================================================

    fputcsv($output, [

        'program_name',
        'department'

    ]);


    // ==================================================
    // EXAMPLE ROWS
    // ==================================================

    fputcsv($output, [

        'BSCS',
        'Computer Science'

    ]);

    fputcsv($output, [

        'BSAI',
        'Computer Science'

    ]);

    fputcsv($output, [

        'BBA',
        'Commerce'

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

        'Use actual Department names from the system.',
        ''

    ]);

    fputcsv($output, [

        'Do not change the column names.',
        ''

    ]);

    fputcsv($output, [

        'Program name must be unique.',
        ''

    ]);

    fputcsv($output, [

        'Delete the example rows before importing real programs.',
        ''

    ]);


    fclose($output);

    exit();
}


// ======================================================
// CSV IMPORT
// ======================================================

if (isset($_POST['import_programs'])) {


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

        $extension = strtolower(
            pathinfo(
                $file_name,
                PATHINFO_EXTENSION
            )
        );


        // ==================================================
        // CHECK FILE EXTENSION
        // ==================================================

        if ($extension !== 'csv') {

            $message = "Only CSV files are allowed.";
            $message_type = "danger";
        } else {


            // ==================================================
            // OPEN CSV FILE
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
                    // REMOVE BOM IF PRESENT
                    // ==================================================

                    if (isset($header[0])) {

                        $header[0] = preg_replace(
                            '/^\xEF\xBB\xBF/',
                            '',
                            $header[0]
                        );
                    }


                    // ==================================================
                    // EXPECTED HEADER
                    // ==================================================

                    $expected_header = [

                        'program_name',
                        'department'

                    ];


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
                    // CHECK HEADER
                    // ==================================================

                    if ($header !== $expected_header) {

                        $message =
                            "Invalid CSV format. Please use the official program template.";

                        $message_type = "danger";
                    } else {


                        // ==================================================
                        // READ EACH ROW
                        // ==================================================

                        $row_number = 1;


                        while (
                            ($row = fgetcsv($handle))
                            !== false
                        ) {

                            $row_number++;


                            // ==================================================
                            // SKIP COMPLETELY EMPTY ROWS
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

                                strtoupper($first_value) === 'IMPORTANT'

                                ||

                                stripos(
                                    $first_value,
                                    'Use actual Department'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Do not change'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Program name must be unique'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Delete the example'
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

                            $program_name = trim(
                                $row[0]
                            );

                            $department_name = trim(
                                $row[1]
                            );


                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];


                            // --------------------------------------------------
                            // PROGRAM NAME
                            // --------------------------------------------------

                            if ($program_name === '') {

                                $row_errors[] =
                                    "Program name is required.";
                            }


                            // --------------------------------------------------
                            // DEPARTMENT
                            // --------------------------------------------------

                            if ($department_name === '') {

                                $row_errors[] =
                                    "Department is required.";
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

                            $program_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $program_name
                                );


                            $department_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $department_name
                                );


                            // ==================================================
                            // FIND DEPARTMENT ID (FLEXIBLE MATCHING)
                            // ==================================================

                            $department_query = "

                                SELECT
                                    department_id

                                FROM
                                    department

                                WHERE
                                    TRIM(LOWER(department_name)) =
                                    TRIM(LOWER('$department_name_db'))

                                LIMIT 1

                            ";


                            $department_result =
                                mysqli_query(
                                    $conn,
                                    $department_query
                                );


                            // --------------------------------------------------
                            // DATABASE QUERY ERROR
                            // --------------------------------------------------

                            if (!$department_result) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Unable to check department '$department_name'.",

                                        "Database error: " .
                                            mysqli_error($conn)

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // GET OR AUTO-CREATE DEPARTMENT ID
                            // ==================================================

                            if (
                                mysqli_num_rows(
                                    $department_result
                                ) === 0
                            ) {

                                // Department not found in DB -> Create automatically!
                                $create_dept_query = "

                                    INSERT INTO department

                                    (

                                        department_name

                                    )

                                    VALUES

                                    (

                                        '$department_name_db'

                                    )

                                ";


                                $create_dept_result =
                                    mysqli_query(
                                        $conn,
                                        $create_dept_query
                                    );


                                if ($create_dept_result) {

                                    $department_id =
                                        (int)mysqli_insert_id($conn);
                                } else {

                                    $error_count++;


                                    $errors[] = [

                                        'row' => $row_number,

                                        'messages' => [

                                            "Could not auto-create department '$department_name'.",

                                            "Database error: " .
                                                mysqli_error($conn)

                                        ]

                                    ];


                                    continue;
                                }
                            } else {

                                // Department already exists
                                $department =
                                    mysqli_fetch_assoc(
                                        $department_result
                                    );


                                $department_id =
                                    (int)$department['department_id'];
                            }


                            // ==================================================
                            // CHECK DUPLICATE PROGRAM
                            // ==================================================

                            $program_check = "

                                SELECT
                                    program_id

                                FROM
                                    program

                                WHERE
                                    TRIM(LOWER(program_name)) =
                                    TRIM(LOWER('$program_name_db'))

                                LIMIT 1

                            ";


                            $program_result =
                                mysqli_query(
                                    $conn,
                                    $program_check
                                );


                            // --------------------------------------------------
                            // DUPLICATE PROGRAM
                            // --------------------------------------------------

                            if (
                                $program_result &&
                                mysqli_num_rows(
                                    $program_result
                                ) > 0
                            ) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Program '$program_name' already exists.",

                                        "Suggestion: Use a different program name or manage the existing program from Program Management."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // INSERT PROGRAM
                            // ==================================================

                            $insert_query = "

                                INSERT INTO program

                                (

                                    program_name,
                                    Dept_id

                                )

                                VALUES

                                (

                                    '$program_name_db',
                                    $department_id

                                )

                            ";


                            $insert_result =
                                mysqli_query(
                                    $conn,
                                    $insert_query
                                );


                            // ==================================================
                            // INSERT RESULT
                            // ==================================================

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
                                "$success_count program(s) imported successfully.";

                            $message_type = "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "$success_count program(s) imported successfully, "
                                .
                                "$error_count row(s) skipped.";

                            $message_type = "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "No programs were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {

                            $message =
                                "No program data found in the CSV file.";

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
        Import Programs - AI Timetable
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

    $sidebar_file =
        __DIR__ . "/../includes/sidebar.php";


    if (file_exists($sidebar_file)) {

        include $sidebar_file;
    }

    ?>


    <div class="main-content">


        <?php

        // ======================================================
        // NAVBAR
        // ======================================================

        $navbar_file =
            __DIR__ . "/../includes/navbar.php";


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

                        Import Programs

                    </h2>


                    <p class="text-muted mb-0">

                        Import multiple programs quickly using a CSV file.

                    </p>

                </div>


                <div>

                    <a
                        href="program.php"
                        class="btn btn-secondary">

                        ← Back to Programs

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
                 IMPORT CARD
            ================================================== -->

            <div
                class="card shadow-sm mb-4">

                <div class="card-body p-4">


                    <h5 class="fw-bold mb-3">

                        Step 1 — Download CSV Template

                    </h5>


                    <p class="text-muted">

                        Download the official template and fill in
                        program information. New departments will be automatically created in the system.

                    </p>


                    <a
                        href="program_import.php?download_template=1"
                        class="btn btn-success">

                        📥 Download Program Template

                    </a>


                </div>

            </div>


            <!-- ==================================================
                 UPLOAD CARD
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
                            name="import_programs"
                            class="btn btn-primary">

                            📤 Import Programs

                        </button>


                    </form>


                </div>

            </div>


            <!-- ==================================================
                 IMPORTANT INFORMATION
            ================================================== -->

            <div
                class="card shadow-sm mb-4">

                <div class="card-body p-4">


                    <h5 class="fw-bold">

                        Important Instructions

                    </h5>


                    <ul class="mb-0">


                        <li>

                            Do not change the CSV column names.

                        </li>


                        <li>

                            If a Department does not exist, it will be created automatically.

                        </li>


                        <li>

                            Program name is required.

                        </li>


                        <li>

                            Department is required.

                        </li>


                        <li>

                            Program name must be unique.

                        </li>


                        <li>

                            Invalid rows will be skipped instead
                            of stopping the complete import.

                        </li>


                        <li>

                            Delete the example rows before importing
                            real programs.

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

                            ⚠ Import Errors & Suggestions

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
                 IMPORT EXAMPLE
            ================================================== -->

            <div
                class="card shadow-sm">


                <div class="card-body p-4">


                    <h5 class="fw-bold mb-3">

                        CSV Format Example

                    </h5>


                    <div
                        class="table-responsive">


                        <table
                            class="table table-bordered table-striped">


                            <thead class="table-dark">


                                <tr>

                                    <th>
                                        program_name
                                    </th>

                                    <th>
                                        department
                                    </th>

                                </tr>


                            </thead>


                            <tbody>


                                <tr>

                                    <td>
                                        BSCS
                                    </td>

                                    <td>
                                        Computer Science
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        BSAI
                                    </td>

                                    <td>
                                        Commerce
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        BBA
                                    </td>

                                    <td>
                                        Commerce
                                    </td>

                                </tr>


                            </tbody>


                        </table>


                    </div>


                </div>

            </div>


        </div>

    </div>


    <!-- ======================================================
         BOOTSTRAP JAVASCRIPT
    ====================================================== -->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">

    </script>


</body>


</html>