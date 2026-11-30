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
| Get Teacher Timetable
|--------------------------------------------------------------------------
*/
$query = "
    SELECT
        t.timetable_id,
        t.day AS timetable_day,
        c.course_code,
        c.course_name,
        c.credit_hours,
        ts.day AS slot_day,
        ts.start_time,
        ts.end_time,
        r.room_name,
        sec.section_name
    FROM timetable t
    INNER JOIN course c ON t.course_id = c.course_id
    INNER JOIN timeslot ts ON t.slot_id = ts.slot_id
    INNER JOIN room r ON t.room_id = r.room_id
    INNER JOIN section sec ON t.section_id = sec.section_id
    WHERE t.faculty_id = $teacher_id
    ORDER BY
        FIELD(t.day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
        ts.start_time
";

$result = mysqli_query($conn, $query);
$total_classes = ($result) ? mysqli_num_rows($result) : 0;

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/teacher_navbar.php";
require_once __DIR__ . "/../includes/teacher_sidebar.php";
?>

<style>
@media print {
    @page { margin: 0; }
    body { padding: 12mm 10mm !important; }
    .no-print { display: none !important; }
}
</style>

<div class="container-fluid px-3 px-md-4 py-4 bg-body">

    <!-- Header Banner -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="bi bi-calendar-week text-success me-2"></i>My Teaching Schedule
            </h2>
            <p class="text-muted mb-0 small">View your scheduled lecture slots, assigned rooms, and sections.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
                <i class="bi bi-clock me-1"></i> <?php echo $total_classes; ?> Scheduled <?php echo ($total_classes == 1) ? "Class" : "Classes"; ?>
            </span>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm no-print d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-printer"></i> Print Schedule
            </button>
        </div>
    </div>

    <!-- Teacher Info Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-md-6 mb-2 mb-md-0">
                    <span class="text-muted small d-block">FACULTY INSTRUCTOR</span>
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

    <!-- Timetable Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-transparent border-bottom py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bi bi-table text-success me-2"></i>Weekly Class Allocation List
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Day</th>
                        <th>Time Slot</th>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th class="text-center">Section</th>
                        <th class="text-center">Room</th>
                        <th class="text-center">Credit Hours</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_classes > 0): ?>
                        <?php $counter = 1;
                        while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="text-muted small"><?php echo $counter++; ?></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                        <i class="bi bi-calendar3 me-1"></i><?php echo htmlspecialchars($row['timetable_day']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="font-monospace fw-semibold">
                                        <?php echo date("h:i A", strtotime($row['start_time'])); ?> - <?php echo date("h:i A", strtotime($row['end_time'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle font-monospace px-2 py-1">
                                        <?php echo htmlspecialchars($row['course_code']); ?>
                                    </span>
                                </td>
                                <td class="fw-semibold">
                                    <?php echo htmlspecialchars($row['course_name']); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info-subtle text-info border border-info-subtle">
                                        Section <?php echo htmlspecialchars($row['section_name']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                        <i class="bi bi-door-open me-1"></i><?php echo htmlspecialchars($row['room_name']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        <?php echo htmlspecialchars($row['credit_hours']); ?> Cr.
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <h6>No Scheduled Classes Found</h6>
                                <p class="small mb-0">Your weekly timetable will appear here as soon as the administrator generates and publishes the schedule.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>