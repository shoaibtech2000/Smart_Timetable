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

    $filename = "timeslot_import_template.csv";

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

        'day',
        'start_time',
        'end_time'

    ]);


    // ==================================================
    // EXAMPLE ROWS
    // ==================================================

    fputcsv($output, [

        'Monday',
        '08:30',
        '10:00'

    ]);

    fputcsv($output, [

        'Monday',
        '10:00',
        '11:30'

    ]);

    fputcsv($output, [

        'Tuesday',
        '08:30',
        '10:00'

    ]);

    fputcsv($output, [

        'Wednesday',
        '11:30',
        '13:00'

    ]);


    // ==================================================
    // BLANK ROW
    // ==================================================

    fputcsv($output, [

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
        ''

    ]);

    fputcsv($output, [

        'Use valid days such as Monday, Tuesday, Wednesday, Thursday, Friday or Saturday.',
        '',
        ''

    ]);

    fputcsv($output, [

        'Use 24-hour time format such as 08:30, 10:00 or 13:30.',
        '',
        ''

    ]);

    fputcsv($output, [

        'Start time must be earlier than end time.',
        '',
        ''

    ]);

    fputcsv($output, [

        'Do not change the column names.',
        '',
        ''

    ]);

    fputcsv($output, [

        'The same Day + Start Time + End Time combination cannot be imported twice.',
        '',
        ''

    ]);

    fputcsv($output, [

        'Overlapping time slots on the same day are not allowed.',
        '',
        ''

    ]);

    fputcsv($output, [

        'Delete the example rows before importing real time slots.',
        '',
        ''

    ]);


    fclose($output);

    exit();
}


// ======================================================
// CSV IMPORT
// ======================================================

if (isset($_POST['import_timeslots'])) {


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

                        'day',
                        'start_time',
                        'end_time'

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
                            "Invalid CSV format. Please use the official Time Slot template.";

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

                            $first_value = trim(
                                $row[0] ?? ''
                            );


                            if (

                                strtoupper($first_value) === 'IMPORTANT'

                                ||

                                stripos(
                                    $first_value,
                                    'Use valid days'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Use 24-hour time'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Start time must'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Do not change'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'The same Day'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Overlapping time slots'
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
                            // MAKE SURE THERE ARE 3 COLUMNS
                            // ==================================================

                            $row = array_pad(
                                $row,
                                3,
                                ''
                            );


                            // ==================================================
                            // GET VALUES
                            // ==================================================

                            $day = trim(
                                $row[0]
                            );

                            $start_time = trim(
                                $row[1]
                            );

                            $end_time = trim(
                                $row[2]
                            );


                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];


                            if ($day === '') {

                                $row_errors[] =
                                    "Day is required.";
                            }


                            if ($start_time === '') {

                                $row_errors[] =
                                    "Start time is required.";
                            }


                            if ($end_time === '') {

                                $row_errors[] =
                                    "End time is required.";
                            }


                            // ==================================================
                            // VALIDATE DAY
                            // ==================================================

                            $valid_days = [

                                'monday',
                                'tuesday',
                                'wednesday',
                                'thursday',
                                'friday',
                                'saturday'

                            ];


                            $day_lower = strtolower(
                                $day
                            );


                            if ($day !== '') {

                                if (
                                    !in_array(
                                        $day_lower,
                                        $valid_days,
                                        true
                                    )
                                ) {

                                    $row_errors[] =
                                        "Invalid day '$day'.";

                                    $row_errors[] =
                                        "Suggestion: Use Monday, Tuesday, Wednesday, Thursday, Friday or Saturday.";
                                }
                            }


                            // ==================================================
                            // NORMALIZE DAY
                            // ==================================================

                            if (
                                in_array(
                                    $day_lower,
                                    $valid_days,
                                    true
                                )
                            ) {

                                $day = ucfirst(
                                    $day_lower
                                );
                            }


                            // ==================================================
                            // VALIDATE TIME FORMAT
                            // ==================================================

                            $time_pattern =
                                '/^(?:[01]\d|2[0-3]):[0-5]\d$/';


                            if ($start_time !== '') {

                                if (
                                    !preg_match(
                                        $time_pattern,
                                        $start_time
                                    )
                                ) {

                                    $row_errors[] =
                                        "Invalid start time '$start_time'.";

                                    $row_errors[] =
                                        "Suggestion: Use 24-hour format such as 08:30, 10:00 or 13:30.";
                                }
                            }


                            if ($end_time !== '') {

                                if (
                                    !preg_match(
                                        $time_pattern,
                                        $end_time
                                    )
                                ) {

                                    $row_errors[] =
                                        "Invalid end time '$end_time'.";

                                    $row_errors[] =
                                        "Suggestion: Use 24-hour format such as 08:30, 10:00 or 13:30.";
                                }
                            }


                            // ==================================================
                            // CHECK START < END
                            // ==================================================

                            if (

                                preg_match(
                                    $time_pattern,
                                    $start_time
                                )

                                &&

                                preg_match(
                                    $time_pattern,
                                    $end_time
                                )

                            ) {

                                if (
                                    strtotime($start_time)
                                    >=
                                    strtotime($end_time)
                                ) {

                                    $row_errors[] =
                                        "Start time must be earlier than end time.";

                                    $row_errors[] =
                                        "Suggestion: For example, use 08:30 as Start Time and 10:00 as End Time.";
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

                            $day_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $day
                                );

                            $start_time_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $start_time
                                );

                            $end_time_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $end_time
                                );


                            // ==================================================
                            // CHECK EXACT DUPLICATE
                            // ==================================================

                            $duplicate_query = "

                                SELECT
                                    slot_id

                                FROM
                                    timeslot

                                WHERE
                                    day = '$day_db'

                                AND
                                    start_time = '$start_time_db'

                                AND
                                    end_time = '$end_time_db'

                                LIMIT 1

                            ";


                            $duplicate_result =
                                mysqli_query(
                                    $conn,
                                    $duplicate_query
                                );


                            if (!$duplicate_result) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Unable to check existing time slots.",

                                        "Database error: " .
                                            mysqli_error($conn)

                                    ]

                                ];


                                continue;
                            }


                            if (
                                mysqli_num_rows(
                                    $duplicate_result
                                ) > 0
                            ) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Time slot '$day $start_time - $end_time' already exists.",

                                        "Suggestion: Use a different time range."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // CHECK OVERLAPPING TIME SLOT
                            //
                            // Existing:
                            // existing_start < new_end
                            // AND
                            // existing_end > new_start
                            //
                            // This prevents overlapping slots on same day.
                            // ==================================================

                            $overlap_query = "

                                SELECT
                                    slot_id,
                                    start_time,
                                    end_time

                                FROM
                                    timeslot

                                WHERE
                                    day = '$day_db'

                                AND
                                    start_time < '$end_time_db'

                                AND
                                    end_time > '$start_time_db'

                                LIMIT 1

                            ";


                            $overlap_result =
                                mysqli_query(
                                    $conn,
                                    $overlap_query
                                );


                            if (!$overlap_result) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Unable to check overlapping time slots.",

                                        "Database error: " .
                                            mysqli_error($conn)

                                    ]

                                ];


                                continue;
                            }


                            if (
                                mysqli_num_rows(
                                    $overlap_result
                                ) > 0
                            ) {

                                $overlap_slot =
                                    mysqli_fetch_assoc(
                                        $overlap_result
                                    );


                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "This time slot overlaps with an existing slot on $day.",

                                        "Existing slot: " .
                                            $overlap_slot['start_time'] .
                                            " - " .
                                            $overlap_slot['end_time'],

                                        "Suggestion: Choose a time range that does not overlap with the existing slot."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // INSERT TIME SLOT
                            // ==================================================

                            $insert_query = "

                                INSERT INTO timeslot

                                (

                                    day,
                                    start_time,
                                    end_time

                                )

                                VALUES

                                (

                                    '$day_db',
                                    '$start_time_db',
                                    '$end_time_db'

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
                                "$success_count time slot(s) imported successfully.";

                            $message_type = "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "$success_count time slot(s) imported successfully, "
                                .
                                "$error_count row(s) skipped.";

                            $message_type = "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "No time slots were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {

                            $message =
                                "No time slot data found in the CSV file.";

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
        Import Time Slots - AI Timetable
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

                        Import Time Slots

                    </h2>


                    <p class="text-muted mb-0">

                        Import multiple time slots quickly using a CSV file.

                    </p>

                </div>


                <div>

                    <a
                        href="timeslot.php"
                        class="btn btn-secondary">

                        ← Back to Time Slots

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

            <div
                class="card shadow-sm mb-4">

                <div class="card-body p-4">


                    <h5 class="fw-bold mb-3">

                        Step 1 — Download CSV Template

                    </h5>


                    <p class="text-muted">

                        Download the official template and enter
                        Day, Start Time and End Time.

                    </p>


                    <a
                        href="timeslot_import.php?download_template=1"
                        class="btn btn-success">

                        📥 Download Time Slot Template

                    </a>


                </div>

            </div>


            <!-- ==================================================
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
                            name="import_timeslots"
                            class="btn btn-primary">

                            📤 Import Time Slots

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

                            Use valid days such as
                            <strong>Monday</strong>,
                            <strong>Tuesday</strong>,
                            <strong>Wednesday</strong>,
                            <strong>Thursday</strong>,
                            <strong>Friday</strong> or
                            <strong>Saturday</strong>.

                        </li>


                        <li>

                            Use 24-hour time format such as
                            <strong>08:30</strong>,
                            <strong>10:00</strong> or
                            <strong>13:30</strong>.

                        </li>


                        <li>

                            Start time must be earlier than end time.

                        </li>


                        <li>

                            The same Day + Start Time + End Time
                            combination cannot be imported twice.

                        </li>


                        <li>

                            Time slots on the same day cannot overlap.

                        </li>


                        <li>

                            Invalid rows will be skipped instead
                            of stopping the complete import.

                        </li>


                        <li>

                            Delete the example rows before importing
                            real time slots.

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
                 CSV FORMAT EXAMPLE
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
                                        day
                                    </th>

                                    <th>
                                        start_time
                                    </th>

                                    <th>
                                        end_time
                                    </th>

                                </tr>


                            </thead>


                            <tbody>


                                <tr>

                                    <td>
                                        Monday
                                    </td>

                                    <td>
                                        08:30
                                    </td>

                                    <td>
                                        10:00
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        Monday
                                    </td>

                                    <td>
                                        10:00
                                    </td>

                                    <td>
                                        11:30
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        Tuesday
                                    </td>

                                    <td>
                                        08:30
                                    </td>

                                    <td>
                                        10:00
                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        Wednesday
                                    </td>

                                    <td>
                                        11:30
                                    </td>

                                    <td>
                                        13:00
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
         BOOTSTRAP JS
    ====================================================== -->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>


    <!-- ======================================================
         PROJECT JS
    ====================================================== -->

    <script
        src="/Smart_Timetable/assets/js/script.js">
    </script>


</body>

</html>