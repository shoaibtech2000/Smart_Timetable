<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";


// ---------------------------------------------------------
// Teacher Login Check
// ---------------------------------------------------------

if (!isset($_SESSION['teacher_account_id']) && !isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

// ---------------------------------------------------------
// Fetch Faculty ID and Profile Information Dynamically
// ---------------------------------------------------------

$teacher_id = 0;
$teacher_name = $_SESSION['teacher_name'] ?? 'Teacher';
$teacher_email = $_SESSION['teacher_email'] ?? '';
$teacher_designation = $_SESSION['teacher_designation'] ?? '';

if (isset($_SESSION['teacher_account_id']) && (int)$_SESSION['teacher_account_id'] > 0) {
    $teacher_account_id = (int)$_SESSION['teacher_account_id'];
    $stmt_fac = $conn->prepare("SELECT ta.faculty_id, ta.email, f.faculty_name, f.designation 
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
    $stmt_fac = $conn->prepare("SELECT f.faculty_id, ta.email, f.faculty_name, f.designation 
                                FROM faculty f 
                                LEFT JOIN teacher_accounts ta ON ta.faculty_id = f.faculty_id 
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
    $teacher_email = $fac_res['email'] ?? $teacher_email;
    $teacher_designation = $fac_res['designation'];
}


// ---------------------------------------------------------
// Count Assigned Courses
// ---------------------------------------------------------

$course_count = 0;

$course_query = "
    SELECT COUNT(DISTINCT sos.course_id) AS total_courses
    FROM teacher_course_allocation tca
    INNER JOIN sos
        ON tca.sos_id = sos.sos_id
    WHERE tca.faculty_id = $teacher_id
";

$course_result = mysqli_query($conn, $course_query);

if ($course_result) {
    $course_data = mysqli_fetch_assoc($course_result);
    $course_count = (int)($course_data['total_courses'] ?? 0);
}


// ---------------------------------------------------------
// Count Timetable Classes
// ---------------------------------------------------------

$class_count = 0;

$class_query = "
    SELECT COUNT(*) AS total_classes
    FROM timetable
    WHERE faculty_id = $teacher_id
";

$class_result = mysqli_query($conn, $class_query);

if ($class_result) {
    $class_data = mysqli_fetch_assoc($class_result);
    $class_count = (int)($class_data['total_classes'] ?? 0);
}


// ---------------------------------------------------------
// Count Teaching Sections
// ---------------------------------------------------------

$section_count = 0;

$section_query = "
    SELECT COUNT(DISTINCT section_id) AS total_sections
    FROM timetable
    WHERE faculty_id = $teacher_id
";

$section_result = mysqli_query($conn, $section_query);

if ($section_result) {
    $section_data = mysqli_fetch_assoc($section_result);
    $section_count = (int)($section_data['total_sections'] ?? 0);
}


// ---------------------------------------------------------
// Today's Classes
// ---------------------------------------------------------

$today = date('l');
$today_classes = [];

$today_query = "
    SELECT
        t.timetable_id,
        t.day,
        t.section_name,
        c.course_code,
        c.course_name,
        r.room_name,
        ts.start_time,
        ts.end_time
    FROM timetable t
    LEFT JOIN course c ON t.course_id = c.course_id
    LEFT JOIN room r ON t.room_id = r.room_id
    LEFT JOIN timeslot ts ON t.slot_id = ts.slot_id
    WHERE t.faculty_id = $teacher_id
      AND t.day = '$today'
    ORDER BY ts.start_time ASC
";

$today_result = mysqli_query($conn, $today_query);

if ($today_result) {
    while ($row = mysqli_fetch_assoc($today_result)) {
        $today_classes[] = $row;
    }
}


// ---------------------------------------------------------
// Weekly Complete Schedule Matrix
// ---------------------------------------------------------

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$timeslots = $conn->query("SELECT * FROM timeslot ORDER BY start_time ASC")->fetch_all(MYSQLI_ASSOC);

$weekly_schedule = [];
if ($teacher_id > 0) {
    $weekly_query = "
        SELECT t.*, c.course_code, c.course_name, r.room_name, s.section_name 
        FROM timetable t
        LEFT JOIN course c ON t.course_id = c.course_id
        LEFT JOIN room r ON t.room_id = r.room_id
        LEFT JOIN section s ON t.section_id = s.section_id
        WHERE t.faculty_id = $teacher_id
    ";
    $w_res = mysqli_query($conn, $weekly_query);
    if ($w_res) {
        while ($r = mysqli_fetch_assoc($w_res)) {
            $weekly_schedule[$r['day']][$r['slot_id']] = $r;
        }
    }
}


// ---------------------------------------------------------
// Include Header
// ---------------------------------------------------------

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/teacher_navbar.php";
require_once __DIR__ . "/../includes/teacher_sidebar.php";

?>

<!-- =====================================================
     TEACHER DASHBOARD
===================================================== -->

<style>
/* Suppress print URL */
@media print {
    @page { margin: 0; }
    body { padding: 10mm 12mm !important; }
    .no-print { display: none !important; }
}
</style>

<div class="container-fluid px-3 px-md-4 py-4 bg-body">

    <!-- ── Page Header ───────────────────────────────── -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 no-print">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-speedometer2 text-primary me-2"></i>Teacher Dashboard
            </h4>
            <p class="text-muted mb-0 small">Welcome back, <strong><?php echo htmlspecialchars($teacher_name); ?></strong> — here's your academic overview.</p>
        </div>
        <button onclick="printTimetable()" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 shadow-sm no-print">
            <i class="bi bi-printer"></i> Print Schedule
        </button>
    </div>

    <!-- ── Stat Cards ─────────────────────────────────── -->
    <div class="row g-3 mb-4 no-print">
        <div class="col-sm-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-primary-subtle text-primary fs-3"><i class="bi bi-book-fill"></i></div>
                    <div>
                        <div class="fs-2 fw-bold"><?php echo $course_count; ?></div>
                        <div class="text-muted small">Assigned Courses</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-success-subtle text-success fs-3"><i class="bi bi-calendar-check-fill"></i></div>
                    <div>
                        <div class="fs-2 fw-bold"><?php echo $class_count; ?></div>
                        <div class="text-muted small">Scheduled Classes</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-warning-subtle text-warning fs-3"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="fs-2 fw-bold"><?php echo $section_count; ?></div>
                        <div class="text-muted small">Teaching Sections</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Quick Actions ──────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body d-flex flex-wrap gap-2">
            <a href="timetable.php" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-calendar-week"></i> My Timetable
            </a>
            <a href="courses.php" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-journal-bookmark-fill"></i> My Courses
            </a>
            <a href="profile.php" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                <i class="bi bi-person-circle"></i> My Profile
            </a>
        </div>
    </div>

    <!-- =====================================================
         Printable Content Area
    ===================================================== -->
    <div id="printableArea">

        <!-- Teacher Info Card (visible in print) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-primary text-white py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-badge-fill fs-5"></i>
                <h6 class="mb-0 fw-bold">Teacher Information</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <span class="text-muted small d-block">TEACHER NAME</span>
                        <strong><?php echo htmlspecialchars($teacher_name); ?></strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted small d-block">EMAIL ADDRESS</span>
                        <strong><?php echo htmlspecialchars($teacher_email); ?></strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted small d-block">DESIGNATION</span>
                        <strong><?php echo htmlspecialchars($teacher_designation ?: 'Not specified'); ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Classes -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-calendar-day text-success me-2"></i>Today's Classes
                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-2"><?php echo htmlspecialchars($today); ?></span>
                </h6>
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                    <?php echo count($today_classes); ?> class<?php echo count($today_classes) !== 1 ? 'es' : ''; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <?php if (count($today_classes) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Time Slot</th>
                                    <th>Course</th>
                                    <th>Section</th>
                                    <th>Room</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($today_classes as $class): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">
                                                <?php echo date('h:i A', strtotime($class['start_time'])); ?> –
                                                <?php echo date('h:i A', strtotime($class['end_time'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($class['course_code']); ?></strong>
                                            <div class="text-muted small"><?php echo htmlspecialchars($class['course_name']); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                <?php echo htmlspecialchars($class['section_name']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                <i class="bi bi-door-open me-1"></i><?php echo htmlspecialchars($class['room_name'] ?? 'N/A'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x fs-1 d-block mb-2 opacity-50"></i>
                        <h6>No Classes Scheduled Today</h6>
                        <p class="small mb-0">You have no lectures scheduled for <?php echo htmlspecialchars($today); ?>.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Full Weekly Timetable Grid -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>Weekly Assigned Timetable Grid
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th style="width:110px;">Day / Time</th>
                                <?php
                                $unique_slots = [];
                                $slot_by_day_time = [];
                                foreach ($timeslots as $t) {
                                    $time_key = $t['start_time'] . '-' . $t['end_time'];
                                    if (!isset($unique_slots[$time_key])) {
                                        $unique_slots[$time_key] = date("g:i A", strtotime($t['start_time'])) . " – " . date("g:i A", strtotime($t['end_time']));
                                        echo "<th>" . $unique_slots[$time_key] . "</th>";
                                    }
                                    // Key by TIMETABLE day (t.day), not timeslot.day
                                    $slot_by_day_time[$t['day']][$time_key] = $t['slot_id'];
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($days as $day): ?>
                                <tr>
                                    <td class="fw-bold bg-light" style="width:110px;"><?php echo $day; ?></td>
                                    <?php foreach ($unique_slots as $time_key => $time_label): ?>
                                        <?php
                                        // Try matching by slot_id first, then by timetable.day
                                        $slot_id = $slot_by_day_time[$day][$time_key] ?? null;
                                        $item = null;
                                        if ($slot_id && isset($weekly_schedule[$day][$slot_id])) {
                                            $item = $weekly_schedule[$day][$slot_id];
                                        }
                                        // Fallback: search by timetable.day if no slot match
                                        if (!$item && isset($weekly_schedule[$day])) {
                                            foreach ($weekly_schedule[$day] as $sid => $entry) {
                                                $ts_key = null;
                                                foreach ($timeslots as $ts) {
                                                    if ($ts['slot_id'] == $sid) {
                                                        $ts_key = $ts['start_time'] . '-' . $ts['end_time'];
                                                        break;
                                                    }
                                                }
                                                if ($ts_key === $time_key) { $item = $entry; break; }
                                            }
                                        }
                                        ?>
                                        <td style="min-width:140px; height:75px;">
                                            <?php if ($item): ?>
                                                <div class="p-1 border rounded text-start" style="background:#e8f5e9;">
                                                    <strong style="color:#2e7d32;display:block;"><?php echo htmlspecialchars($item['course_code'] ?? ''); ?></strong>
                                                    <small style="display:block;color:#000;font-weight:600;"><?php echo htmlspecialchars($item['course_name'] ?? ''); ?></small>
                                                    <small style="display:block;color:#1565c0;">
                                                        <i class="bi bi-people me-1"></i><?php echo htmlspecialchars($item['section_name'] ?? ''); ?>
                                                    </small>
                                                    <small style="display:block;color:#555;">
                                                        <i class="bi bi-door-open me-1"></i><?php echo htmlspecialchars($item['room_name'] ?? 'N/A'); ?>
                                                    </small>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted opacity-50">—</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div> <!-- /#printableArea -->

</div>

<!-- =====================================================
     PRINT FUNCTION (JavaScript Window Handler)
===================================================== -->
<script>
    function printTimetable() {
        var printContents = document.getElementById('printableArea').innerHTML;
        var printWindow = window.open('', '_blank', 'height=800,width=1000');

        printWindow.document.write('<html><head><title>Teacher Schedule Print</title>');

        // Inject Bootstrap CSS for proper formatting in print window
        printWindow.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');

        // Print Specific Styles
        printWindow.document.write('<style>');
        printWindow.document.write('body { font-family: Arial, sans-serif; padding: 20px; background: #fff; color: #000; }');
        printWindow.document.write('.dashboard-card { border: 1px solid #ddd; margin-bottom: 20px; padding: 15px; border-radius: 5px; }');
        printWindow.document.write('.card-header { background: #f8f9fa; border-bottom: 1px solid #ddd; padding: 10px; margin-bottom: 15px; font-weight: bold; }');
        printWindow.document.write('table { width: 100% !important; border-collapse: collapse !important; font-size: 12px; }');
        printWindow.document.write('th, td { border: 1px solid #222 !important; padding: 6px !important; }');
        printWindow.document.write('.table-dark { background-color: #333 !important; color: #fff !important; }');
        printWindow.document.write('@page { size: landscape; margin: 0; }');
        printWindow.document.write('</style>');

        printWindow.document.write('</head><body>');
        printWindow.document.write(printContents);
        printWindow.document.write('</body></html>');

        printWindow.document.close();
        printWindow.focus();

        // Small delay to allow CSS styles to load before print prompt
        setTimeout(function() {
            printWindow.print();
            printWindow.close();
        }, 500);
    }
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>