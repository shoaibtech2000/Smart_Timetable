<?php
session_start();
if (!isset($_SESSION['admin_email']) && !isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once __DIR__ . "/../includes/config.php";

$message = "";
$error = "";

// Save / Update Teacher Availability
if (isset($_POST['save_availability'])) {
    $faculty_id = intval($_POST['faculty_id']);
    $selected_slots = isset($_POST['slots']) ? $_POST['slots'] : [];

    if ($faculty_id > 0) {
        // Purani availability reset karein
        $conn->query("DELETE FROM teacher_availability WHERE faculty_id = $faculty_id");

        // Nayi checked slots insert karein
        if (!empty($selected_slots)) {
            $stmt = $conn->prepare("INSERT INTO teacher_availability (faculty_id, slot_id, is_available) VALUES (?, ?, 1)");
            foreach ($selected_slots as $slot_id) {
                $s_id = intval($slot_id);
                $stmt->bind_param("ii", $faculty_id, $s_id);
                $stmt->execute();
            }
            $stmt->close();
        }
        $message = "Teacher availability successfully update ho gayi hai!";
    } else {
        $error = "Barah-e-karam teacher select karein.";
    }
}

// Data Fetching
$teachers = $conn->query("SELECT * FROM faculty ORDER BY faculty_name ASC")->fetch_all(MYSQLI_ASSOC);
$timeslots = $conn->query("SELECT * FROM timeslot ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), start_time")->fetch_all(MYSQLI_ASSOC);

$selected_faculty_id = isset($_GET['faculty_id']) ? intval($_GET['faculty_id']) : ($teachers[0]['faculty_id'] ?? 0);

// Selected Teacher ki current available slots fetch karein
$available_slots = [];
if ($selected_faculty_id > 0) {
    $res = $conn->query("SELECT slot_id FROM teacher_availability WHERE faculty_id = $selected_faculty_id");
    while ($r = $res->fetch_assoc()) {
        $available_slots[] = $r['slot_id'];
    }
}

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";
?>

<div class="container-fluid p-4">
    <h2 class="fw-bold mb-3">👨‍🏫 Teacher Availability Management</h2>

    <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row align-items-center">
                <div class="col-md-6">
                    <label class="form-label fw-semibold"> Please Select Teacher:</label>
                    <select name="faculty_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['faculty_id']; ?>" <?php echo ($selected_faculty_id == $t['faculty_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($t['faculty_name']); ?> (<?php echo htmlspecialchars($t['designation']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selected_faculty_id > 0): ?>
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Please Select Slots (Uncheck = Unavailable)</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="">
                <input type="hidden" name="faculty_id" value="<?php echo $selected_faculty_id; ?>">
                
                <div class="row g-3">
                    <?php foreach ($timeslots as $slot): ?>
                        <?php $checked = empty($available_slots) || in_array($slot['slot_id'], $available_slots) ? 'checked' : ''; ?>
                        <div class="col-md-3">
                            <div class="form-check border rounded p-2 ps-4">
                                <input class="form-check-input" type="checkbox" name="slots[]" value="<?php echo $slot['slot_id']; ?>" id="slot_<?php echo $slot['slot_id']; ?>" <?php echo $checked; ?>>
                                <label class="form-check-label" for="slot_<?php echo $slot['slot_id']; ?>">
                                    <strong><?php echo $slot['day']; ?></strong><br>
                                    <small class="text-muted"><?php echo date("g:i A", strtotime($slot['start_time'])) . " - " . date("g:i A", strtotime($slot['end_time'])); ?></small>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" name="save_availability" class="btn btn-success mt-4 px-4 btn-lg">
                    💾 Save Availability Settings
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>