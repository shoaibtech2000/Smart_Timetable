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

    $filename = "section_import_template.csv";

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

        'section_name'

    ]);


    // ==================================================
    // EXAMPLE ROWS
    // ==================================================

    fputcsv($output, [

        'A'

    ]);

    fputcsv($output, [

        'B'

    ]);

    fputcsv($output, [

        'C'

    ]);


    // ==================================================
    // BLANK ROW
    // ==================================================

    fputcsv($output, [

        ''

    ]);


    // ==================================================
    // INSTRUCTIONS
    // ==================================================

    fputcsv($output, [

        'IMPORTANT'

    ]);

    fputcsv($output, [

        'Use a proper Section name, for example A, B, or Morning-A.'

    ]);

    fputcsv($output, [

        'Do not change the column name.'

    ]);

    fputcsv($output, [

        'Section name must be unique.'

    ]);

    fputcsv($output, [

        'Delete the example rows before importing real sections.'

    ]);


    fclose($output);

    exit();
}


// ======================================================
// CSV IMPORT
// ======================================================

if (isset($_POST['import_sections'])) {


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

                        'section_name'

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
                            "Invalid CSV format. Please use the official section template.";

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
                                    'Use a proper Section name'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Do not change'
                                ) === 0

                                ||

                                stripos(
                                    $first_value,
                                    'Section name must be unique'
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
                            // MAKE SURE THERE IS 1 COLUMN
                            // ==================================================

                            $row = array_pad(
                                $row,
                                1,
                                ''
                            );


                            // ==================================================
                            // GET SECTION NAME
                            // ==================================================

                            $section_name = trim(
                                $row[0]
                            );


                            // ==================================================
                            // BASIC VALIDATION
                            // ==================================================

                            $row_errors = [];


                            if ($section_name === '') {

                                $row_errors[] =
                                    "Section name is required.";
                            }


                            // ==================================================
                            // SECTION NAME LENGTH VALIDATION
                            // ==================================================

                            if ($section_name !== '' && strlen($section_name) > 100) {

                                $row_errors[] =
                                    "Section name is too long (maximum 100 characters allowed).";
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
                            // ESCAPE VALUE
                            // ==================================================

                            $section_name_db =
                                mysqli_real_escape_string(
                                    $conn,
                                    $section_name
                                );


                            // ==================================================
                            // CHECK DUPLICATE SECTION
                            // ==================================================

                            $section_check = "

                                SELECT
                                    section_id

                                FROM
                                    section

                                WHERE
                                    LOWER(TRIM(section_name)) = LOWER(TRIM('$section_name_db'))

                                LIMIT 1

                            ";


                            $section_result =
                                mysqli_query(
                                    $conn,
                                    $section_check
                                );


                            // ==================================================
                            // DATABASE QUERY ERROR
                            // ==================================================

                            if (!$section_result) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Unable to check section '$section_name'.",

                                        "Database error: " .
                                            mysqli_error($conn)

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // DUPLICATE SECTION
                            // ==================================================

                            if (
                                mysqli_num_rows(
                                    $section_result
                                ) > 0
                            ) {

                                $error_count++;


                                $errors[] = [

                                    'row' => $row_number,

                                    'messages' => [

                                        "Section '$section_name' already exists.",

                                        "Suggestion: Use a different section name or manage the existing section from Section Management."

                                    ]

                                ];


                                continue;
                            }


                            // ==================================================
                            // INSERT SECTION
                            // ==================================================

                            $insert_query = "

                                INSERT INTO section

                                (

                                    section_name

                                )

                                VALUES

                                (

                                    '$section_name_db'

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
                                "$success_count section(s) imported successfully.";

                            $message_type = "success";
                        } elseif (
                            $success_count > 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "$success_count section(s) imported successfully, "
                                .
                                "$error_count row(s) skipped.";

                            $message_type = "warning";
                        } elseif (
                            $success_count === 0 &&
                            $error_count > 0
                        ) {

                            $message =
                                "No sections were imported. Please check the errors below.";

                            $message_type = "danger";
                        } else {

                            $message =
                                "No section data found in the CSV file.";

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Sections - AI Timetable</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS (Project Header / Sidebar CSS) -->
    <?php
    $header_file = __DIR__ . "/../includes/header.php";
    if (file_exists($header_file)) {
        include $header_file;
    }
    ?>
</head>

<body>

    <?php
    // ======================================================
    // SIDEBAR & NAVBAR INCLUDES
    // ======================================================
    $sidebar_file = __DIR__ . "/../includes/admin_sidebar.php";
    if (!file_exists($sidebar_file)) {
        $sidebar_file = __DIR__ . "/../includes/sidebar.php";
    }

    if (file_exists($sidebar_file)) {
        include $sidebar_file;
    }

    $navbar_file = __DIR__ . "/../includes/admin_navbar.php";
    if (!file_exists($navbar_file)) {
        $navbar_file = __DIR__ . "/../includes/navbar.php";
    }

    if (file_exists($navbar_file)) {
        include $navbar_file;
    }
    ?>

    <div class="main-content">
        <div class="container-fluid py-4">

            <!-- PAGE HEADER -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Import Sections</h2>
                    <p class="text-muted mb-0">Import multiple sections quickly using a CSV file.</p>
                </div>
                <div>
                    <a href="section.php" class="btn btn-secondary">← Back to Sections</a>
                </div>
            </div>

            <!-- MESSAGE -->
            <?php if ($message !== ""): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- STEP 1: DOWNLOAD TEMPLATE -->
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Step 1 — Download CSV Template</h5>
                    <p class="text-muted">Download the official template and fill in section information.</p>
                    <a href="section_import.php?download_template=1" class="btn btn-success">
                        📥 Download Section Template
                    </a>
                </div>
            </div>

            <!-- STEP 2: UPLOAD CSV -->
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Step 2 — Upload CSV File</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="csv_file" class="form-label fw-semibold">Select CSV File</label>
                            <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required>
                            <div class="form-text">Only .csv files are allowed.</div>
                        </div>
                        <button type="submit" name="import_sections" class="btn btn-primary">
                            📤 Import Sections
                        </button>
                    </form>
                </div>
            </div>

            <!-- INSTRUCTIONS -->
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold">Important Instructions</h5>
                    <ul class="mb-0">
                        <li>Do not change the CSV column name.</li>
                        <li>Section name is required.</li>
                        <li>Use a proper section name (e.g. <strong>A</strong>, <strong>B</strong>, <strong>Morning-A</strong>).</li>
                        <li>Section name must be unique.</li>
                        <li>Invalid rows will be skipped instead of stopping the complete import.</li>
                        <li>Delete the example rows before importing real sections.</li>
                    </ul>
                </div>
            </div>

            <!-- ERRORS DISPLAY -->
            <?php if (!empty($errors)): ?>
                <div class="card shadow-sm border-danger mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-danger mb-3">⚠ Import Errors & Suggestions</h5>
                        <?php foreach ($errors as $error): ?>
                            <div class="alert alert-danger py-2">
                                <strong>Row <?php echo (int)$error['row']; ?>:</strong>
                                <ul class="mb-0">
                                    <?php foreach ($error['messages'] as $error_message): ?>
                                        <li><?php echo htmlspecialchars($error_message); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- FORMAT EXAMPLE -->
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">CSV Format Example</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-dark">
                                <tr>
                                    <th>section_name</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>A</td>
                                </tr>
                                <tr>
                                    <td>B</td>
                                </tr>
                                <tr>
                                    <td>C</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- BOOTSTRAP JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <?php
    $footer_file = __DIR__ . "/../includes/footer.php";
    if (file_exists($footer_file)) {
        include $footer_file;
    }
    ?>
</body>

</html>