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

    $filename = "teacher_allocation_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');


    // ==================================================
    // HEADER ROW
    // ==================================================

    fputcsv($output, [

        'faculty',
        'program',
        'semester',
        'course',
        'session'

    ]);


    // ==================================================
    // EXAMPLE ROWS
    // ==================================================

    fputcsv($output, [

        'Ali',
        'BSCS',
        '1',
        'Object Oriented Programming',
        'Fall 2026'

    ]);


    fputcsv($output, [

        'Usman',
        'BSCS',
        '2',
        'Database Systems',
        'Fall 2026'

    ]);


    // ==================================================
    // BLANK ROW
    // ==================================================

    fputcsv($output, [

        '',
        '',
        '',
        '',
        ''

    ]);


    // ==================================================
    // INSTRUCTIONS
    // ==================================================

    fputcsv($output, [

        'IMPORTANT',
        '',
        '',
        '',
        ''

    ]);


    fputcsv($output, [

        'Use actual Faculty, Program, Course and Session names from the system.',
        '',
        '',
        '',
        ''

    ]);


    fputcsv($output, [

        'Semester must be a number from 1 to 8.',
        '',
        '',
        '',
        ''

    ]);


    fputcsv($output, [

        'Faculty, Program, Course and Session must already exist in the system.',
        '',
        '',
        '',
        ''

    ]);


    fputcsv($output, [

        'The selected Program, Semester, Course and Session must have an SOS record.',
        '',
        '',
        '',
        ''

    ]);


    fputcsv($output, [

        'The same Faculty and SOS allocation cannot be imported twice.',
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

        'Delete the example rows before importing real allocations.',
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

if (isset($_POST['import_teacher_allocations'])) {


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
            pathinfo($file_name, PATHINFO_EXTENSION)
        );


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


                    // ==================================================
                    // REMOVE BOM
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

                        'faculty',
                        'program',
                        'semester',
                        'course',
                        'session'

                    ];


                    // ==================================================
                    // NORMALIZE HEADER
                    // ==================================================

                    $header = array_map(
                        function ($value) {

                            return strtolower(trim($value));
                        },
                        $header
                    );


                    // ==================================================
                    // CHECK HEADER
                    // ==================================================

                    if ($header !== $expected_header) {


                        $message =
                            "Invalid CSV format. Please use the official Teacher Allocation template.";

                        $message_type = "danger";
                    } else {


                        // ==================================================
                        // READ EACH ROW
                        // ==================================================

                        $row_number = 1;


                        while (($row = fgetcsv($handle)) !== false) {


                            $row_number++;


                            // ==================================================
                            // SKIP COMPLETELY EMPTY ROW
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

                            $first_value = trim($row[0] ?? '');


                            if (

                                strtoupper($first_value) === 'IMPORTANT' ||

                                stripos(
                                    $first_value,
                                    'Use actual Faculty'
                                ) === 0 ||

                                stripos(
                                    $first_value,
                                    'Semester must be'
                                ) === 0 ||

                                stripos(
                                    $first_value,
                                    'Faculty, Program, Course'
                                ) === 0 ||

                                stripos(
                                    $first_value,
                                    'The selected Program'
                                ) === 0 ||

                                stripos(
                                    $first_value,
                                    'The same Faculty'
                                ) === 0 ||

                                stripos(
                                    $first_value,
                                    'Do not change'
                                ) === 0 ||

                                stripos(
                                    $first_value,
                                    'Delete the example'
                                ) === 0

                            ) {

                                continue;
                            }


                            // ==================================================
                            // MAKE SURE THERE ARE 5 COLUMNS
                            // ==================================================

                            $row = array_pad($row, 5, '');


                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $faculty_name = trim($row[0]);

                            $program_name = trim($row[1]);

                            $semester_text = trim($row[2]);

                            $course_name = trim($row[3]);

                            $session_name = trim($row[4]);


                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];


                            if ($faculty_name === '') {

                                $row_errors[] =
                                    "Faculty is required.";
                            }


                            if ($program_name === '') {

                                $row_errors[] =
                                    "Program is required.";
                            }


                            if ($semester_text === '') {

                                $row_errors[] =
                                    "Semester is required.";
                            }


                            if ($course_name === '') {

                                $row_errors[] =
                                    "Course is required.";
                            }


                            if ($session_name === '') {

                                $row_errors[] =
                                    "Session is required.";
                            }


                            // ==================================================
                            // SEMESTER VALIDATION
                            // ==================================================

                            $semester = 0;


                            if ($semester_text !== '') {


                                if (
                                    !ctype_digit($semester_text)
                                ) {

                                    $row_errors[] =
                                        "Semester must be a number from 1 to 8.";
                                } else {


                                    $semester = (int)$semester_text;


                                    if (
                                        $semester < 1 ||
                                        $semester > 8
                                    ) {

                                        $row_errors[] =
                                            "Semester must be between 1 and 8.";
                                    }
                                }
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

                            $faculty_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $faculty_name
                                );


                            $program_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $program_name
                                );


                            $course_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $course_name
                                );


                            $session_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $session_name
                                );


                            // ==================================================
                            // FIND FACULTY ID
                            // ==================================================

                            $faculty_query = "

                                SELECT faculty_id

                                FROM faculty

                                WHERE faculty_name =
                                '$faculty_name_db'

                                LIMIT 1

                            ";


                            $faculty_result =
                                mysqli_query(
                                    $conn,
                                    $faculty_query
                                );


                            if (
                                !$faculty_result ||
                                mysqli_num_rows($faculty_result) !== 1
                            ) {


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Faculty '$faculty_name' was not found. Please use the exact Faculty name from the system."

                                    ]

                                ];


                                continue;
                            }


                            $faculty =
                                mysqli_fetch_assoc(
                                    $faculty_result
                                );


                            $faculty_id =
                                (int)$faculty['faculty_id'];


                            // ==================================================
                            // FIND PROGRAM ID
                            // ==================================================

                            $program_query = "

                                SELECT program_id

                                FROM program

                                WHERE program_name =
                                '$program_name_db'

                                LIMIT 1

                            ";


                            $program_result =
                                mysqli_query(
                                    $conn,
                                    $program_query
                                );


                            if (
                                !$program_result ||
                                mysqli_num_rows($program_result) !== 1
                            ) {


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Program '$program_name' was not found. Please use the exact Program name from the system."

                                    ]

                                ];


                                continue;
                            }


                            $program =
                                mysqli_fetch_assoc(
                                    $program_result
                                );


                            $program_id =
                                (int)$program['program_id'];


                            // ==================================================
                            // FIND COURSE ID
                            // ==================================================

                            $course_query = "

                                SELECT course_id

                                FROM course

                                WHERE course_name =
                                '$course_name_db'

                                LIMIT 1

                            ";


                            $course_result =
                                mysqli_query(
                                    $conn,
                                    $course_query
                                );


                            if (
                                !$course_result ||
                                mysqli_num_rows($course_result) !== 1
                            ) {


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Course '$course_name' was not found. Please use the exact Course name from the system."

                                    ]

                                ];


                                continue;
                            }


                            $course =
                                mysqli_fetch_assoc(
                                    $course_result
                                );


                            $course_id =
                                (int)$course['course_id'];


                            // ==================================================
                            // FIND SESSION ID
                            // ==================================================

                            $session_query = "

                                SELECT session_id

                                FROM session

                                WHERE session_name =
                                '$session_name_db'

                                LIMIT 1

                            ";


                            $session_result =
                                mysqli_query(
                                    $conn,
                                    $session_query
                                );


                            if (
                                !$session_result ||
                                mysqli_num_rows($session_result) !== 1
                            ) {


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Session '$session_name' was not found. Please use the exact Session name from the system."

                                    ]

                                ];


                                continue;
                            }


                            $session =
                                mysqli_fetch_assoc(
                                    $session_result
                                );


                            $session_id =
                                (int)$session['session_id'];


                            // ==================================================
                            // FIND SOS
                            // ==================================================
                            /*
                             * SOS is identified using:
                             *
                             * Program
                             * Semester
                             * Course
                             * Session
                             */

                            $sos_query = "

                                SELECT sos_id

                                FROM sos

                                WHERE program_id = $program_id

                                AND semester = $semester

                                AND course_id = $course_id

                                AND session_id = $session_id

                                LIMIT 1

                            ";


                            $sos_result =
                                mysqli_query(
                                    $conn,
                                    $sos_query
                                );


                            if (
                                !$sos_result ||
                                mysqli_num_rows($sos_result) !== 1
                            ) {


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "SOS record was not found for Program '$program_name', Semester '$semester', Course '$course_name' and Session '$session_name'.",

                                        "Suggestion: First create this combination in SOS Management, then import the Teacher Allocation."

                                    ]

                                ];


                                continue;
                            }


                            $sos =
                                mysqli_fetch_assoc(
                                    $sos_result
                                );


                            $sos_id =
                                (int)$sos['sos_id'];


                            // ==================================================
                            // CHECK DUPLICATE ALLOCATION
                            // ==================================================

                            $allocation_check = "

                                SELECT allocation_id

                                FROM teacher_course_allocation

                                WHERE faculty_id = $faculty_id

                                AND sos_id = $sos_id

                                LIMIT 1

                            ";


                            $allocation_result =
                                mysqli_query(
                                    $conn,
                                    $allocation_check
                                );


                            if (
                                $allocation_result &&
                                mysqli_num_rows($allocation_result) > 0
                            ) {


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Teacher '$faculty_name' is already allocated to '$course_name' for Program '$program_name', Semester '$semester', Session '$session_name'.",

                                        "Suggestion: Remove the duplicate row from the CSV file."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // INSERT ALLOCATION
                            // ==================================================

                            $insert_query = "

                                INSERT INTO teacher_course_allocation

                                (

                                    faculty_id,

                                    sos_id

                                )

                                VALUES

                                (

                                    $faculty_id,

                                    $sos_id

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


                        fclose($handle);


                        // ==================================================
                        // IMPORT SUMMARY
                        // ==================================================

                        if (
                            $success_count > 0 &&
                            $error_count === 0
                        ) {


                            $message =
                                "$success_count teacher allocation(s) imported successfully.";

                            $message_type = "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {


                            $message =
                                "$success_count teacher allocation(s) imported successfully, "
                                . "$error_count row(s) skipped.";

                            $message_type = "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {


                            $message =
                                "No teacher allocations were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {


                            $message =
                                "No teacher allocation data found in the CSV file.";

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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Import Teacher Allocation - AI Timetable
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

                        Import Teacher Allocations

                    </h2>


                    <p class="text-muted mb-0">

                        Import multiple teacher-course allocations quickly using a CSV file.

                    </p>

                </div>


                <div>

                    <a
                        href="teacher_allocation.php"
                        class="btn btn-secondary">

                        ← Back to Teacher Allocation

                    </a>

                </div>


            </div>


            <!-- ==================================================
                 MESSAGE
            ================================================== -->

            <?php if ($message !== ""): ?>

                <div
                    class="alert alert-<?php echo $message_type; ?>">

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

                        Download the official template and fill in Teacher Allocation information.

                        Faculty, Program, Course and Session must match names already available

                        in the system.

                    </p>


                    <a
                        href="teacher_allocation_import.php?download_template=1"
                        class="btn btn-success">

                        📥 Download Teacher Allocation Template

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
                            name="import_teacher_allocations"
                            class="btn btn-primary">

                            📤 Import Teacher Allocations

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

                            Use the exact Faculty name available in the system.

                        </li>


                        <li>

                            Use the exact Program name available in the system.

                        </li>


                        <li>

                            Semester must be a number from 1 to 8.

                        </li>


                        <li>

                            Use the exact Course name available in the system.

                        </li>


                        <li>

                            Use the exact Session name available in the system.

                        </li>


                        <li>

                            Program + Semester + Course + Session must already exist in SOS.

                        </li>


                        <li>

                            The same Faculty cannot be allocated to the same SOS twice.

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
                                    <?php echo (int)$error['row']; ?>:

                                </strong>


                                <ul class="mb-0">


                                    <?php foreach ($error['messages'] as $error_message): ?>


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

                                    <th>faculty</th>

                                    <th>program</th>

                                    <th>semester</th>

                                    <th>course</th>

                                    <th>session</th>

                                </tr>


                            </thead>


                            <tbody>


                                <tr>

                                    <td>Ali</td>

                                    <td>BSCS</td>

                                    <td>1</td>

                                    <td>Object Oriented Programming</td>

                                    <td>Fall 2026</td>

                                </tr>


                                <tr>

                                    <td>Usman</td>

                                    <td>BSCS</td>

                                    <td>2</td>

                                    <td>Database Systems</td>

                                    <td>Fall 2026</td>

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
        src="/Smart_Timetable/assets/js/script.js">
    </script>


</body>

</html>