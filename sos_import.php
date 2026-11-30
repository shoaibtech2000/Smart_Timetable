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

    $filename = "sos_import_template.csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Header Row
    fputcsv($output, ['program', 'semester', 'course', 'session']);

    // Sample Rows
    fputcsv($output, ['BSCS', '1', 'Object Oriented Programming', 'Spring 2027']);
    fputcsv($output, ['BSCS', '2', 'Database Systems', 'Spring 2027']);

    // Instructions
    fputcsv($output, ['', '', '', '']);
    fputcsv($output, ['IMPORTANT', '', '', '']);
    fputcsv($output, ['Use actual Program, Course and Session names from the system.', '', '', '']);
    fputcsv($output, ['Semester must be a number from 1 to 8.', '', '', '']);
    fputcsv($output, ['Do not change the column names.', '', '', '']);
    fputcsv($output, ['Delete the example rows before importing real SOS records.', '', '', '']);

    fclose($output);
    exit();
}


// ======================================================
// CSV IMPORT
// ======================================================

if (isset($_POST['import_sos'])) {

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $message = "Please select a valid CSV file.";
        $message_type = "danger";
    } else {

        $file = $_FILES['csv_file'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($extension !== 'csv') {
            $message = "Only CSV files are allowed.";
            $message_type = "danger";
        } else {

            $handle = fopen($file_tmp, "r");

            if ($handle === false) {
                $message = "Unable to open CSV file.";
                $message_type = "danger";
            } else {

                $header = fgetcsv($handle);

                if ($header === false) {
                    $message = "CSV file is empty.";
                    $message_type = "danger";
                } else {

                    // Remove UTF-8 BOM if present
                    if (isset($header[0])) {
                        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
                    }

                    $expected_header = ['program', 'semester', 'course', 'session'];
                    $header = array_map(function ($value) {
                        return strtolower(trim($value));
                    }, $header);

                    if ($header !== $expected_header) {
                        $message = "Invalid CSV format. Please use the official SOS template.";
                        $message_type = "danger";
                    } else {

                        // Prepared Statements (Prepared ONCE outside the loop for performance)
                        $stmt_prog = mysqli_prepare($conn, "SELECT program_id FROM program WHERE program_name = ? LIMIT 1");
                        $stmt_course = mysqli_prepare($conn, "SELECT course_id FROM course WHERE course_name = ? LIMIT 1");
                        $stmt_session = mysqli_prepare($conn, "SELECT session_id FROM session WHERE session_name = ? LIMIT 1");
                        $stmt_dup = mysqli_prepare($conn, "SELECT sos_id FROM sos WHERE program_id = ? AND semester = ? AND course_id = ? AND session_id = ? LIMIT 1");
                        $stmt_insert = mysqli_prepare($conn, "INSERT INTO sos (program_id, semester, course_id, session_id) VALUES (?, ?, ?, ?)");

                        $row_number = 1;

                        mysqli_begin_transaction($conn);

                        while (($row = fgetcsv($handle)) !== false) {

                            $row_number++;

                            // Skip empty rows
                            if (count(array_filter($row, 'trim')) === 0) {
                                continue;
                            }

                            // Skip instruction rows
                            $first_value = trim($row[0] ?? '');
                            if (
                                strtoupper($first_value) === 'IMPORTANT' ||
                                stripos($first_value, 'Use actual Program') === 0 ||
                                stripos($first_value, 'Semester must be') === 0 ||
                                stripos($first_value, 'Do not change') === 0 ||
                                stripos($first_value, 'Delete the example') === 0
                            ) {
                                continue;
                            }

                            $row = array_pad($row, 4, '');

                            $program_name = trim($row[0]);
                            $semester_text = trim($row[1]);
                            $course_name = trim($row[2]);
                            $session_name = trim($row[3]);

                            // Row Validation
                            $row_errors = [];

                            if ($program_name === '') {
                                $row_errors[] = "Program is required.";
                            }

                            if ($semester_text === '') {
                                $row_errors[] = "Semester is required.";
                            } elseif (!ctype_digit($semester_text)) {
                                $row_errors[] = "Semester must be a number from 1 to 8.";
                            } else {
                                $semester = (int)$semester_text;
                                if ($semester < 1 || $semester > 8) {
                                    $row_errors[] = "Semester must be between 1 and 8.";
                                }
                            }

                            if ($course_name === '') {
                                $row_errors[] = "Course is required.";
                            }

                            if ($session_name === '') {
                                $row_errors[] = "Session is required.";
                            }

                            if (!empty($row_errors)) {
                                $error_count++;
                                $errors[] = ['row' => $row_number, 'messages' => $row_errors];
                                continue;
                            }

                            // 1. Check Program
                            mysqli_stmt_bind_param($stmt_prog, "s", $program_name);
                            mysqli_stmt_execute($stmt_prog);
                            $res_prog = mysqli_stmt_get_result($stmt_prog);

                            if (!$res_prog || mysqli_num_rows($res_prog) !== 1) {
                                $error_count++;
                                $errors[] = ['row' => $row_number, 'messages' => ["Program '$program_name' was not found."]];
                                continue;
                            }
                            $program_id = (int)mysqli_fetch_assoc($res_prog)['program_id'];

                            // 2. Check Course
                            mysqli_stmt_bind_param($stmt_course, "s", $course_name);
                            mysqli_stmt_execute($stmt_course);
                            $res_course = mysqli_stmt_get_result($stmt_course);

                            if (!$res_course || mysqli_num_rows($res_course) !== 1) {
                                $error_count++;
                                $errors[] = ['row' => $row_number, 'messages' => ["Course '$course_name' was not found."]];
                                continue;
                            }
                            $course_id = (int)mysqli_fetch_assoc($res_course)['course_id'];

                            // 3. Check Session
                            mysqli_stmt_bind_param($stmt_session, "s", $session_name);
                            mysqli_stmt_execute($stmt_session);
                            $res_session = mysqli_stmt_get_result($stmt_session);

                            if (!$res_session || mysqli_num_rows($res_session) !== 1) {
                                $error_count++;
                                $errors[] = ['row' => $row_number, 'messages' => ["Session '$session_name' was not found."]];
                                continue;
                            }
                            $session_id = (int)mysqli_fetch_assoc($res_session)['session_id'];

                            // 4. Check Duplicate SOS
                            mysqli_stmt_bind_param($stmt_dup, "iiii", $program_id, $semester, $course_id, $session_id);
                            mysqli_stmt_execute($stmt_dup);
                            $res_dup = mysqli_stmt_get_result($stmt_dup);

                            if ($res_dup && mysqli_num_rows($res_dup) > 0) {
                                $error_count++;
                                $errors[] = [
                                    'row' => $row_number,
                                    'messages' => ["This SOS record already exists for Program '$program_name', Semester $semester, Course '$course_name', and Session '$session_name'."]
                                ];
                                continue;
                            }

                            // 5. Insert Record
                            mysqli_stmt_bind_param($stmt_insert, "iiii", $program_id, $semester, $course_id, $session_id);

                            if (mysqli_stmt_execute($stmt_insert)) {
                                $success_count++;
                            } else {
                                $error_count++;
                                $errors[] = ['row' => $row_number, 'messages' => ["Database error: " . mysqli_error($conn)]];
                            }
                        }

                        mysqli_commit($conn);

                        // Close prepared statements
                        mysqli_stmt_close($stmt_prog);
                        mysqli_stmt_close($stmt_course);
                        mysqli_stmt_close($stmt_session);
                        mysqli_stmt_close($stmt_dup);
                        mysqli_stmt_close($stmt_insert);

                        fclose($handle);

                        // Import Notifications
                        if ($success_count > 0 && $error_count === 0) {
                            $message = "$success_count SOS record(s) imported successfully.";
                            $message_type = "success";
                        } elseif ($success_count > 0 && $error_count > 0) {
                            $message = "$success_count SOS record(s) imported successfully, $error_count row(s) skipped.";
                            $message_type = "warning";
                        } elseif ($success_count === 0 && $error_count > 0) {
                            $message = "No SOS records were imported. Please check the errors below.";
                            $message_type = "danger";
                        } else {
                            $message = "No SOS data found in the CSV file.";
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
    <title>Import SOS - AI Timetable</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

    <?php
    $sidebar_file = __DIR__ . "/../includes/sidebar.php";
    if (file_exists($sidebar_file)) {
        include $sidebar_file;
    }
    ?>

    <div class="main-content">

        <?php
        $navbar_file = __DIR__ . "/../includes/navbar.php";
        if (file_exists($navbar_file)) {
            include $navbar_file;
        }
        ?>

        <div class="container-fluid py-4">

            <!-- PAGE HEADER -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Import SOS</h2>
                    <p class="text-muted mb-0">Import multiple Scheme of Studies records quickly using a CSV file.</p>
                </div>
                <div>
                    <a href="sos.php" class="btn btn-secondary">← Back to SOS</a>
                </div>
            </div>

            <!-- ALERT MESSAGE -->
            <?php if ($message !== ""): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- STEP 1: DOWNLOAD TEMPLATE -->
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Step 1 — Download CSV Template</h5>
                    <p class="text-muted">
                        Download the official SOS template and fill in Program, Semester, Course and Session information.
                        Program, Course and Session must match names already available in the system.
                    </p>
                    <a href="sos_import.php?download_template=1" class="btn btn-success">
                        📥 Download SOS Template
                    </a>
                </div>
            </div>

            <!-- STEP 2: UPLOAD FILE -->
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Step 2 — Upload CSV File</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="csv_file" class="form-label fw-semibold">Select CSV File</label>
                            <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required>
                            <div class="form-text">Only .csv files are allowed.</div>
                        </div>
                        <button type="submit" name="import_sos" class="btn btn-primary">
                            📤 Import SOS
                        </button>
                    </form>
                </div>
            </div>

            <!-- IMPORTANT INSTRUCTIONS -->
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold">Important Instructions</h5>
                    <ul class="mb-0">
                        <li>Do not change the CSV column names.</li>
                        <li>Use actual Program names from the system, e.g. <strong>BSCS</strong>.</li>
                        <li>Semester must be a number from <strong>1 to 8</strong>.</li>
                        <li>Use actual Course names from the system.</li>
                        <li>Use actual Session names from the system, e.g. <strong>Spring 2027</strong>.</li>
                        <li>The same Program, Semester, Course and Session combination cannot be imported twice.</li>
                        <li>Invalid rows will be skipped instead of stopping the complete import.</li>
                    </ul>
                </div>
            </div>

            <!-- ERRORS DISPLAY -->
            <?php if (!empty($errors)): ?>
                <div class="card shadow-sm border-danger mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-danger mb-3">⚠ Import Errors</h5>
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

            <!-- IMPORT CSV EXAMPLE TABLE -->
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">CSV Format Example</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>program</th>
                                    <th>semester</th>
                                    <th>course</th>
                                    <th>session</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>BSCS</td>
                                    <td>1</td>
                                    <td>Object Oriented Programming</td>
                                    <td>Spring 2027</td>
                                </tr>
                                <tr>
                                    <td>BSCS</td>
                                    <td>2</td>
                                    <td>Database Systems</td>
                                    <td>Spring 2027</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div><!-- /.container-fluid -->
    </div><!-- /.main-content -->

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>