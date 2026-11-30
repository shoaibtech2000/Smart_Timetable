<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";

/*
|--------------------------------------------------------------------------
| Check Teacher Login
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['teacher_account_id']) && !isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| Fetch Faculty ID and Profile Information Dynamically
|--------------------------------------------------------------------------
*/
$teacher_id = 0;
$teacher_name = $_SESSION['teacher_name'] ?? 'Teacher';
$teacher_designation = $_SESSION['teacher_designation'] ?? 'Faculty';
$fac_res = null;

if (isset($_SESSION['teacher_account_id']) && (int)$_SESSION['teacher_account_id'] > 0) {
    $teacher_account_id = (int)$_SESSION['teacher_account_id'];
    $stmt_fac = $conn->prepare("SELECT ta.faculty_id, f.faculty_name, f.designation 
                                FROM teacher_accounts ta 
                                JOIN faculty f ON ta.faculty_id = f.faculty_id 
                                WHERE ta.teacher_account_id = ? 
                                LIMIT 1");
    if ($stmt_fac) {
        $stmt_fac->bind_param("i", $teacher_account_id);
        $stmt_fac->execute();
        $fac_res = $stmt_fac->get_result()->fetch_assoc();
        $stmt_fac->close();
    }
} else {
    $session_faculty_id = (int)($_SESSION['teacher_id'] ?? 0);
    $stmt_fac = $conn->prepare("SELECT f.faculty_id, f.faculty_name, f.designation 
                                FROM faculty f 
                                WHERE f.faculty_id = ? 
                                LIMIT 1");
    if ($stmt_fac) {
        $stmt_fac->bind_param("i", $session_faculty_id);
        $stmt_fac->execute();
        $fac_res = $stmt_fac->get_result()->fetch_assoc();
        $stmt_fac->close();
    }
}

if (!empty($fac_res)) {
    $teacher_id = (int)$fac_res['faculty_id'];
    $teacher_name = $fac_res['faculty_name'];
    $teacher_designation = $fac_res['designation'];
}

if ($teacher_id === 0 && isset($_SESSION['teacher_id'])) {
    $teacher_id = (int)$_SESSION['teacher_id'];
}

/*
|--------------------------------------------------------------------------
| Get Teacher Allocated Courses (One row per unique course)
|--------------------------------------------------------------------------
*/
$query = "
    SELECT
        c.course_id,
        c.course_code,
        c.course_name,
        c.credit_hours,
        GROUP_CONCAT(DISTINCT sos.semester ORDER BY sos.semester ASC SEPARATOR ', ') AS semesters,
        GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name ASC SEPARATOR ', ') AS programs,
        GROUP_CONCAT(DISTINCT s.session_name ORDER BY s.session_id DESC SEPARATOR ', ') AS sessions
    FROM teacher_course_allocation tca
    INNER JOIN sos ON tca.sos_id = sos.sos_id
    INNER JOIN course c ON sos.course_id = c.course_id
    INNER JOIN program p ON sos.program_id = p.program_id
    INNER JOIN session s ON sos.session_id = s.session_id
    WHERE tca.faculty_id = $teacher_id
    GROUP BY c.course_id, c.course_code, c.course_name, c.credit_hours
    ORDER BY MIN(sos.semester) ASC, c.course_code ASC
";

$result = mysqli_query($conn, $query);
$total_courses = ($result) ? mysqli_num_rows($result) : 0;

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/teacher_navbar.php";
require_once __DIR__ . "/../includes/teacher_sidebar.php";
?>

<div class="container-fluid px-3 px-md-4 py-4 bg-body">

    <!-- Header Banner -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="bi bi-book-half text-success me-2"></i>My Assigned Courses
            </h2>
            <p class="text-muted mb-0 small">Review the courses allocated to you for the current academic session.</p>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
            <i class="bi bi-journal-check me-1"></i> <?php echo $total_courses; ?> <?php echo ($total_courses == 1) ? "Course" : "Courses"; ?> Assigned
        </span>
    </div>

    <!-- Teacher Info Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-md-6 mb-2 mb-md-0">
                    <span class="text-muted small d-block">FACULTY MEMBER</span>
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-person-badge me-1"></i> <?php echo htmlspecialchars($teacher_name); ?>
                    </h5>
                </div>
                <div class="col-md-6">
                    <span class="text-muted small d-block">DESIGNATION</span>
                    <h6 class="fw-semibold mb-0">
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                            <?php echo htmlspecialchars($teacher_designation ?: 'Faculty Member'); ?>
                        </span>
                    </h6>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-transparent border-bottom py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-list-columns-reverse text-success me-2"></i>Allocated Curriculum List
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th class="text-center">Credit Hours</th>
                        <th class="text-center">Semester</th>
                        <th>Program</th>
                        <th>Session</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_courses > 0): ?>
                        <?php $counter = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="text-muted small"><?php echo $counter++; ?></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1">
                                        <?php echo htmlspecialchars($row['course_code']); ?>
                                    </span>
                                </td>
                                <td class="fw-semibold">
                                    <?php echo htmlspecialchars($row['course_name']); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        <?php echo htmlspecialchars($row['credit_hours']); ?> Cr.
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php foreach (explode(', ', (string)$row['semesters']) as $sem): ?>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle me-1">
                                            Semester <?php echo htmlspecialchars($sem); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php foreach (explode(', ', (string)$row['programs']) as $prog): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle me-1">
                                            <?php echo htmlspecialchars($prog); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php foreach (explode(', ', (string)$row['sessions']) as $sess): ?>
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle me-1">
                                            <?php echo htmlspecialchars($sess); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <h6>No Courses Assigned Yet</h6>
                                <p class="small mb-0">Please contact the department administrator if you believe your allocations are missing.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
