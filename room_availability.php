<?php
session_start();
if (!isset($_SESSION['admin_email']) && !isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}
require_once __DIR__ . "/../includes/config.php";

$message = "";
$error = "";

// Save / Update Room Availability
if (isset($_POST['save_availability'])) {
    $room_id = intval($_POST['room_id']);
    $selected_slots = isset($_POST['slots']) ? $_POST['slots'] : [];

    if ($room_id > 0) {
        $conn->query("DELETE FROM room_availability WHERE room_id = $room_id");

        if (!empty($selected_slots)) {
            $stmt = $conn->prepare("INSERT INTO room_availability (room_id, slot_id, is_available) VALUES (?, ?, 1)");
            foreach ($selected_slots as $slot_id) {
                $s_id = intval($slot_id);
                $stmt->bind_param("ii", $room_id, $s_id);
                $stmt->execute();
            }
            $stmt->close();
        }
        $message = "Room availability successfully update ho gayi hai!";
    } else {
        $error = "Barah-e-karam room select karein.";
    }
}

$rooms = $conn->query("SELECT * FROM room ORDER BY room_name ASC")->fetch_all(MYSQLI_ASSOC);
$timeslots = $conn->query("SELECT * FROM timeslot ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), start_time")->fetch_all(MYSQLI_ASSOC);

$selected_room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : ($rooms[0]['room_id'] ?? 0);

$available_slots = [];
if ($selected_room_id > 0) {
    $res = $conn->query("SELECT slot_id FROM room_availability WHERE room_id = $selected_room_id");
    while ($r = $res->fetch_assoc()) {
        $available_slots[] = $r['slot_id'];
    }
}

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";
?>

<div class="container-fluid p-4">
    <h2 class="fw-bold mb-3">🏫 Room Availability Management</h2>

    <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row align-items-center">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Please Select Room :</label>
                    <select name="room_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?php echo $r['room_id']; ?>" <?php echo ($selected_room_id == $r['room_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($r['room_name']); ?> (<?php echo htmlspecialchars($r['room_type']); ?> - Cap: <?php echo $r['capacity']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selected_room_id > 0): ?>
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Slots Select Karein (Uncheck = Room Closed)</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="">
                <input type="hidden" name="room_id" value="<?php echo $selected_room_id; ?>">
                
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
                    💾 Save Room Availability
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>