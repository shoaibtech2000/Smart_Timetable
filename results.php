<?php

session_start();

require_once __DIR__ . "/../includes/config.php";

/*
|--------------------------------------------------------------------------
| Student Authentication
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| Get Logged-in Student ID
|--------------------------------------------------------------------------
*/

$student_id = (int) $_SESSION['student_id'];


/*
|--------------------------------------------------------------------------
| Get Student Information
|--------------------------------------------------------------------------
*/

$student_sql = "
    SELECT
        s.student_name,
        s.registration_no,
        p.program_name,
        sec.section_name,
        sess.session_name
    FROM students s
    INNER JOIN program p
        ON s.program_id = p.program_id
    INNER JOIN section sec
        ON s.section_id = sec.section_id
    INNER JOIN session sess
        ON s.session_id = sess.session_id
    WHERE s.student_id = ?
    LIMIT 1
";

$student_stmt = mysqli_prepare($conn, $student_sql);

if (!$student_stmt) {
    die("Student query preparation failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($student_stmt, "i", $student_id);
mysqli_stmt_execute($student_stmt);

$student_result = mysqli_stmt_get_result($student_stmt);

$student = mysqli_fetch_assoc($student_result);

mysqli_stmt_close($student_stmt);


/*
|--------------------------------------------------------------------------
| If Student Not Found
|--------------------------------------------------------------------------
*/

if (!$student) {
    session_destroy();

    header("Location: login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| Get Student Results
|--------------------------------------------------------------------------
*/

$result_sql = "
    SELECT
        r.result_id,
        r.semester,
        r.marks,
        r.grade,
        r.status,
        c.course_code,
        c.course_name,
        c.credit_hours
    FROM results r
    INNER JOIN course c
        ON r.course_id = c.course_id
    WHERE r.student_id = ?
      AND LOWER(r.status) IN ('passed', 'failed')
    ORDER BY r.semester ASC, c.course_code ASC
";

$result_stmt = mysqli_prepare($conn, $result_sql);

if (!$result_stmt) {
    die("Results query preparation failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($result_stmt, "i", $student_id);
mysqli_stmt_execute($result_stmt);

$results_data = mysqli_stmt_get_result($result_stmt);


/*
|--------------------------------------------------------------------------
| Calculate Overall Statistics
|--------------------------------------------------------------------------
*/

$total_courses = 0;
$passed_courses = 0;
$failed_courses = 0;
$total_marks = 0;
$average_marks = 0;

$results = [];

while ($row = mysqli_fetch_assoc($results_data)) {

    $results[] = $row;

    $total_courses++;

    $total_marks += (float) $row['marks'];

    if (strtolower($row['status']) === 'passed') {
        $passed_courses++;
    }

    if (strtolower($row['status']) === 'failed') {
        $failed_courses++;
    }
}

if ($total_courses > 0) {
    $average_marks = $total_marks / $total_courses;
}

mysqli_stmt_close($result_stmt);


/*
|--------------------------------------------------------------------------
| Group Results By Semester
|--------------------------------------------------------------------------
*/

$semester_results = [];

foreach ($results as $row) {

    $semester = (int) $row['semester'];

    if (!isset($semester_results[$semester])) {
        $semester_results[$semester] = [];
    }

    $semester_results[$semester][] = $row;
}


/*
|--------------------------------------------------------------------------
| Include Student Layout
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/student_navbar.php";
require_once __DIR__ . "/../includes/student_sidebar.php";

?>

<!-- ============================================================
     MAIN CONTENT
============================================================ -->

<div class="container-fluid px-3 px-md-4 py-4 bg-body">

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-award-fill text-primary me-2"></i>My Examination Results
            </h4>
            <p class="text-muted mb-0 small">Semester-wise academic performance for completed subjects (Passed / Failed).</p>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
            <i class="bi bi-person-badge me-1"></i> <?php echo htmlspecialchars($student["registration_no"]); ?>
        </span>
    </div>

    <!-- Student Info Banner -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">STUDENT NAME</span>
                    <strong><?php echo htmlspecialchars($student["student_name"]); ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">PROGRAM</span>
                    <strong><?php echo htmlspecialchars($student["program_name"]); ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">SECTION</span>
                    <span class="badge bg-info-subtle text-info border border-info-subtle">Section <?php echo htmlspecialchars($student["section_name"]); ?></span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="text-muted small d-block">SESSION</span>
                    <strong><?php echo htmlspecialchars($student["session_name"]); ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-primary-subtle text-primary fs-4"><i class="bi bi-journal-text"></i></div>
                    <div>
                        <div class="fs-4 fw-bold"><?php echo (int)$total_courses; ?></div>
                        <div class="text-muted small">Total Graded</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-success-subtle text-success fs-4"><i class="bi bi-check-circle-fill"></i></div>
                    <div>
                        <div class="fs-4 fw-bold"><?php echo (int)$passed_courses; ?></div>
                        <div class="text-muted small">Passed</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-danger-subtle text-danger fs-4"><i class="bi bi-x-circle-fill"></i></div>
                    <div>
                        <div class="fs-4 fw-bold"><?php echo (int)$failed_courses; ?></div>
                        <div class="text-muted small">Failed</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-warning-subtle text-warning fs-4"><i class="bi bi-graph-up"></i></div>
                    <div>
                        <div class="fs-4 fw-bold"><?php echo number_format($average_marks, 1); ?>%</div>
                        <div class="text-muted small">Average Marks</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Semester-wise Results -->
    <?php if (count($semester_results) > 0): ?>
        <?php foreach ($semester_results as $semester => $sem_courses): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-layers-fill text-primary me-2"></i>Semester <?php echo (int)$semester; ?> Results
                    </h6>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                        <?php echo count($sem_courses); ?> Subject<?php echo count($sem_courses) !== 1 ? "s" : ""; ?>
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:55px;">#</th>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th class="text-center">Credits</th>
                                <th class="text-center">Marks</th>
                                <th class="text-center">Grade</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $n = 1; foreach ($sem_courses as $res): ?>
                                <tr>
                                    <td class="text-muted small"><?php echo $n++; ?></td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">
                                            <?php echo htmlspecialchars($res["course_code"]); ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($res["course_name"]); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($res["credit_hours"]); ?> Cr.</span>
                                    </td>
                                    <td class="text-center fw-bold"><?php echo number_format((float)$res["marks"], 2); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary text-white px-2"><?php echo htmlspecialchars($res["grade"] ?: "-"); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if (strtolower($res["status"]) === "passed"): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i>Passed
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                <i class="bi bi-x-circle me-1"></i>Failed
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-award fs-1 d-block mb-2 opacity-50"></i>
                <h6 class="fw-bold">No Graded Results Available</h6>
                <p class="small mb-0">Results for your completed semesters will appear here once published.</p>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
