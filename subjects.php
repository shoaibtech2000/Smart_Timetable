<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";


/*
|--------------------------------------------------------------------------
| Student Login Check
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['student_id'])) {

    header("Location: login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| Logged-in Student Information
|--------------------------------------------------------------------------
*/

$student_id = (int)$_SESSION['student_id'];

$program_id = (int)($_SESSION['program_id'] ?? 0);
$session_id = (int)($_SESSION['session_id'] ?? 0);
$section_id = (int)($_SESSION['section_id'] ?? 0);
$student_name = $_SESSION['student_name'] ?? 'Student';

// Always sync latest student program, session & section from database
$stu_info_q = $conn->prepare("SELECT student_name, program_id, session_id, section_id FROM students WHERE student_id = ? LIMIT 1");
if ($stu_info_q) {
    $stu_info_q->bind_param("i", $student_id);
    $stu_info_q->execute();
    $stu_info_r = $stu_info_q->get_result()->fetch_assoc();
    $stu_info_q->close();
    if ($stu_info_r) {
        $student_name = $stu_info_r['student_name'];
        $program_id = (int)$stu_info_r['program_id'];
        $session_id = (int)$stu_info_r['session_id'];
        $section_id = (int)$stu_info_r['section_id'];
    }
}


/*
|--------------------------------------------------------------------------
| Get Student's Program and Session
|--------------------------------------------------------------------------
*/

$program_name = "Not Available";

$session_name = "Not Available";


/*
|--------------------------------------------------------------------------
| Get Program Name
|--------------------------------------------------------------------------
*/

$program_query = "

    SELECT program_name

    FROM program

    WHERE program_id = ?

    LIMIT 1

";


$program_stmt = mysqli_prepare(
    $conn,
    $program_query
);


if (!$program_stmt) {

    die("Program query preparation failed: "
        . mysqli_error($conn));
}


mysqli_stmt_bind_param(
    $program_stmt,
    "i",
    $program_id
);


mysqli_stmt_execute($program_stmt);


$program_result = mysqli_stmt_get_result(
    $program_stmt
);


if ($program_result && mysqli_num_rows($program_result) > 0) {

    $program_row = mysqli_fetch_assoc(
        $program_result
    );

    $program_name = $program_row['program_name'];
}


mysqli_stmt_close($program_stmt);


/*
|--------------------------------------------------------------------------
| Get Session Name
|--------------------------------------------------------------------------
*/

$session_query = "

    SELECT session_name

    FROM session

    WHERE session_id = ?

    LIMIT 1

";


$session_stmt = mysqli_prepare(
    $conn,
    $session_query
);


if (!$session_stmt) {

    die("Session query preparation failed: "
        . mysqli_error($conn));
}


mysqli_stmt_bind_param(
    $session_stmt,
    "i",
    $session_id
);


mysqli_stmt_execute($session_stmt);


$session_result = mysqli_stmt_get_result(
    $session_stmt
);


if ($session_result && mysqli_num_rows($session_result) > 0) {

    $session_row = mysqli_fetch_assoc(
        $session_result
    );

    $session_name = $session_row['session_name'];
}


mysqli_stmt_close($session_stmt);


/*
|--------------------------------------------------------------------------
| Get Student Subjects
|--------------------------------------------------------------------------
|
| SOS relationship:
|
| program_id
| session_id
| semester
| course_id
|
| Course relationship:
|
| course_id
| course_name
| course_code
| credit_hours
|
|--------------------------------------------------------------------------
*/

$subjects = [];


/*
|--------------------------------------------------------------------------
| Detect Current Semester
|--------------------------------------------------------------------------
| 1. Max completed semester + 1 from results
| 2. Fallback: active semester from timetable for student's section
| 3. Fallback: 1
*/
$current_semester = null;

// Method 1: max passed/failed semester + 1 from results
$res_q = $conn->prepare("SELECT MAX(semester) AS max_sem FROM results WHERE student_id = ?");
if ($res_q) {
    $res_q->bind_param("i", $student_id);
    $res_q->execute();
    $res_r = $res_q->get_result()->fetch_assoc();
    $res_q->close();
    if ($res_r && $res_r['max_sem'] !== null) {
        $current_semester = (int)$res_r['max_sem'] + 1;
    }
}

// Method 2 fallback: check timetable for student's section
if ($current_semester === null && $section_id > 0) {
    $sem_q = $conn->prepare("SELECT MIN(semester) AS cur_sem FROM timetable WHERE section_id = ? LIMIT 1");
    if ($sem_q) {
        $sem_q->bind_param("i", $section_id);
        $sem_q->execute();
        $sem_r = $sem_q->get_result()->fetch_assoc();
        $sem_q->close();
        if ($sem_r && $sem_r['cur_sem'] !== null) {
            $current_semester = (int)$sem_r['cur_sem'];
        }
    }
}

if ($current_semester === null) {
    $current_semester = 1;
}


$subjects_query = "

    SELECT
        sos.sos_id,
        sos.semester,

        c.course_id,
        c.course_code,
        c.course_name,
        c.credit_hours

    FROM sos AS sos

    INNER JOIN course AS c
        ON sos.course_id = c.course_id

    WHERE sos.program_id = ?
    AND sos.session_id = ?
    AND sos.semester = ?

    AND c.course_id NOT IN (
        SELECT r2.course_id FROM results r2
        WHERE r2.student_id = ?
        AND (LOWER(r2.status) = 'passed' OR LOWER(r2.status) = 'failed')
    )

    ORDER BY
        c.course_code ASC

";


$subjects_stmt = mysqli_prepare(
    $conn,
    $subjects_query
);


if (!$subjects_stmt) {

    die("Subjects query preparation failed: "
        . mysqli_error($conn));
}


mysqli_stmt_bind_param(
    $subjects_stmt,
    "iiii",
    $program_id,
    $session_id,
    $current_semester,
    $student_id
);


mysqli_stmt_execute(
    $subjects_stmt
);


$subjects_result = mysqli_stmt_get_result(
    $subjects_stmt
);


if ($subjects_result) {

    while (
        $row = mysqli_fetch_assoc(
            $subjects_result
        )
    ) {

        $subjects[] = $row;
    }
}


mysqli_stmt_close($subjects_stmt);

// Fallback 1: If SOS returned empty, fetch current semester courses from timetable for student's section
if (count($subjects) === 0 && $section_id > 0) {
    $tt_sub_q = "
        SELECT DISTINCT
            0 AS sos_id,
            t.semester,
            c.course_id,
            c.course_code,
            c.course_name,
            c.credit_hours
        FROM timetable t
        INNER JOIN course c ON t.course_id = c.course_id
        WHERE t.section_id = ?
          AND t.semester = ?
          AND c.course_id NOT IN (
              SELECT r2.course_id FROM results r2
              WHERE r2.student_id = ?
                AND (LOWER(r2.status) = 'passed' OR LOWER(r2.status) = 'failed')
          )
        ORDER BY c.course_code ASC
    ";
    $tt_sub_stmt = mysqli_prepare($conn, $tt_sub_q);
    if ($tt_sub_stmt) {
        mysqli_stmt_bind_param($tt_sub_stmt, "iii", $section_id, $current_semester, $student_id);
        mysqli_stmt_execute($tt_sub_stmt);
        $tt_sub_res = mysqli_stmt_get_result($tt_sub_stmt);
        if ($tt_sub_res) {
            while ($row = mysqli_fetch_assoc($tt_sub_res)) {
                $subjects[] = $row;
            }
        }
        mysqli_stmt_close($tt_sub_stmt);
    }
}

// Fallback 2: If still empty, check SOS by program_id and semester (ignoring session_id mismatch)
if (count($subjects) === 0 && $program_id > 0) {
    $sos_fb_q = "
        SELECT DISTINCT
            0 AS sos_id,
            sos.semester,
            c.course_id,
            c.course_code,
            c.course_name,
            c.credit_hours
        FROM sos AS sos
        INNER JOIN course AS c ON sos.course_id = c.course_id
        WHERE sos.program_id = ?
          AND sos.semester = ?
          AND c.course_id NOT IN (
              SELECT r2.course_id FROM results r2
              WHERE r2.student_id = ?
                AND (LOWER(r2.status) = 'passed' OR LOWER(r2.status) = 'failed')
          )
        ORDER BY c.course_code ASC
    ";
    $sos_fb_stmt = mysqli_prepare($conn, $sos_fb_q);
    if ($sos_fb_stmt) {
        mysqli_stmt_bind_param($sos_fb_stmt, "iii", $program_id, $current_semester, $student_id);
        mysqli_stmt_execute($sos_fb_stmt);
        $sos_fb_res = mysqli_stmt_get_result($sos_fb_stmt);
        if ($sos_fb_res) {
            while ($row = mysqli_fetch_assoc($sos_fb_res)) {
                $subjects[] = $row;
            }
        }
        mysqli_stmt_close($sos_fb_stmt);
    }
}


/*
|--------------------------------------------------------------------------
| Group Subjects By Semester
|--------------------------------------------------------------------------
*/

$semester_subjects = [];


foreach ($subjects as $subject) {

    $semester = $subject['semester'] ?? $current_semester;

    if (!isset($semester_subjects[$semester])) {

        $semester_subjects[$semester] = [];
    }

    $semester_subjects[$semester][] = $subject;
}


/*
|--------------------------------------------------------------------------
| Common Header
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../includes/header.php";

require_once __DIR__ . "/../includes/student_navbar.php";
require_once __DIR__ . "/../includes/student_sidebar.php";
?>

<div class="container-fluid px-3 px-md-4 py-4 bg-body">

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>My Current Subjects
            </h4>
            <p class="text-muted mb-0 small">Courses you are currently studying in Semester <?php echo (int)$current_semester; ?>.</p>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6">
            <i class="bi bi-mortarboard-fill me-1"></i> Current Semester: <?php echo (int)$current_semester; ?>
        </span>
    </div>

    <!-- Academic Info Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-primary-subtle text-primary fs-4"><i class="bi bi-mortarboard"></i></div>
                    <div>
                        <div class="text-muted small">Program</div>
                        <div class="fw-bold"><?php echo htmlspecialchars($program_name); ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-info-subtle text-info fs-4"><i class="bi bi-calendar3"></i></div>
                    <div>
                        <div class="text-muted small">Academic Session</div>
                        <div class="fw-bold"><?php echo htmlspecialchars($session_name); ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-warning-subtle text-warning fs-4"><i class="bi bi-layers-fill"></i></div>
                    <div>
                        <div class="text-muted small">Current Semester</div>
                        <div class="fw-bold">Semester <?php echo (int)$current_semester; ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-success-subtle text-success fs-4"><i class="bi bi-book-fill"></i></div>
                    <div>
                        <div class="text-muted small">Current Subjects</div>
                        <div class="fw-bold"><?php echo count($subjects); ?> Course<?php echo count($subjects) !== 1 ? "s" : ""; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Available Subjects Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
            <h6 class="mb-0 fw-bold">
                <i class="bi bi-list-check text-primary me-2"></i>Available Subjects (Semester <?php echo (int)$current_semester; ?>)
            </h6>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                Currently Enrolled
            </span>
        </div>
        <div class="card-body p-0">
            <?php if (count($semester_subjects) > 0): ?>
                <?php foreach ($semester_subjects as $semester => $semester_courses): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-body-tertiary">
                                <tr>
                                    <th style="width:60px;">#</th>
                                    <th>Course Code</th>
                                    <th>Course Title</th>
                                    <th class="text-center">Semester</th>
                                    <th class="text-center">Credit Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $subject_number = 1; ?>
                                <?php foreach ($semester_courses as $subject): ?>
                                    <tr>
                                        <td class="text-muted small"><?php echo $subject_number++; ?></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1">
                                                <?php echo htmlspecialchars($subject['course_code'] ?? ''); ?>
                                            </span>
                                        </td>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($subject['course_name'] ?? ''); ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Sem <?php echo (int)$semester; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                <?php echo htmlspecialchars($subject['credit_hours'] ?? ''); ?> Cr. Hrs
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-50"></i>
                    <h6 class="fw-bold">No Current Subjects Available</h6>
                    <p class="small mb-0">No active courses were found for Semester <?php echo (int)$current_semester; ?> (completed/failed subjects are excluded).</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>