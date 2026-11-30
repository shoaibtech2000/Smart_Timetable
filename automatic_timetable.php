<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['admin_email']) && !isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../includes/config.php";


// ==========================================================
// HELPER FUNCTIONS
// ==========================================================

function redirectGenerator()
{
    header("Location: automatic_timetable.php");
    exit();
}

function timeToMinutes($time)
{
    $parts = explode(':', $time);
    if (count($parts) < 2) return 0;
    return ((int)$parts[0] * 60) + (int)$parts[1];
}

function normalizeText($text)
{
    return strtolower(trim(preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', (string)$text))));
}

function roomTypeMatches($roomType, $requiredType)
{
    $roomType = normalizeText($roomType);
    $requiredType = normalizeText($requiredType);

    if ($requiredType === '') return true;
    if ($roomType === $requiredType) return true;

    if (strpos($requiredType, 'computer') !== false && strpos($roomType, 'computer') !== false) return true;
    if (strpos($requiredType, 'lab') !== false && strpos($roomType, 'lab') !== false) return true;
    if (strpos($requiredType, 'class') !== false && strpos($roomType, 'class') !== false) return true;
    if (strpos($requiredType, 'hall') !== false && strpos($roomType, 'hall') !== false) return true;
    if (strpos($requiredType, 'auditorium') !== false && strpos($roomType, 'auditorium') !== false) return true;

    return false;
}

function tableExists($conn, $tableName)
{
    $safeTable = mysqli_real_escape_string($conn, $tableName);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$safeTable}'");
    return ($result && mysqli_num_rows($result) > 0);
}

function getTableColumns($conn, $tableName)
{
    $columns = [];
    if (!tableExists($conn, $tableName)) return $columns;
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$tableName}`");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
    }
    return $columns;
}

function isAvailable($conn, $tableName, $idColumn, $id, $slotId)
{
    if (!tableExists($conn, $tableName)) return true;

    $columns = getTableColumns($conn, $tableName);
    if (
        !in_array($idColumn, $columns, true) ||
        !in_array('slot_id', $columns, true) ||
        !in_array('is_available', $columns, true)
    ) {
        return true;
    }

    // Check if any preferences are configured for this entity (teacher or room)
    $chk_stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM `{$tableName}` WHERE `{$idColumn}` = ?");
    if (!$chk_stmt) return true;
    mysqli_stmt_bind_param($chk_stmt, "i", $id);
    mysqli_stmt_execute($chk_stmt);
    $chk_res = mysqli_stmt_get_result($chk_stmt);
    $total_rules = (int)(mysqli_fetch_row($chk_res)[0] ?? 0);
    mysqli_stmt_close($chk_stmt);

    // If no availability rules exist, default to available for all slots
    if ($total_rules === 0) {
        return true;
    }

    // If rules exist, slot must be explicitly marked as available (is_available = 1)
    $sql = "SELECT is_available FROM `{$tableName}` WHERE `{$idColumn}` = ? AND `slot_id` = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return true;

    mysqli_stmt_bind_param($stmt, "ii", $id, $slotId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $available = false;
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if ((int)$row['is_available'] === 1) {
            $available = true;
        }
    }
    mysqli_stmt_close($stmt);
    return $available;
}

function isTeacherAvailable($conn, $facultyId, $slotId)
{
    return isAvailable($conn, 'teacher_availability', 'faculty_id', $facultyId, $slotId);
}

function isRoomAvailable($conn, $roomId, $slotId)
{
    return isAvailable($conn, 'room_availability', 'room_id', $roomId, $slotId);
}

function loadTimetableSettings($conn)
{
    $defaults = [
        'max_classes_per_teacher_per_day' => 4,
        'max_classes_per_section_per_day' => 5,
        'avoid_same_course_same_day'      => 1,
        'balance_courses_across_week'     => 1,
        'respect_teacher_availability'    => 1,
        'respect_room_availability'       => 1,
        'check_room_capacity'             => 1,
        'check_room_type'                 => 1,
        'prevent_teacher_conflict'        => 1,
        'prevent_room_conflict'           => 1,
        'prevent_section_conflict'        => 1,
    ];

    if (!tableExists($conn, 'timetable_settings')) {
        return $defaults;
    }

    $res = mysqli_query($conn, "SELECT setting_name, setting_value FROM timetable_settings");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $name = (string)$row['setting_name'];
            if (array_key_exists($name, $defaults)) {
                $defaults[$name] = (int)$row['setting_value'];
            }
        }
    }
    return $defaults;
}

function loadAvailabilityMap($conn, $tableName, $idColumn)
{
    $map = [];
    if (!tableExists($conn, $tableName)) {
        return $map;
    }

    $columns = getTableColumns($conn, $tableName);
    if (
        !in_array($idColumn, $columns, true) ||
        !in_array('slot_id', $columns, true) ||
        !in_array('is_available', $columns, true)
    ) {
        return $map;
    }

    $res = mysqli_query($conn, "SELECT `{$idColumn}` AS entity_id, `slot_id`, `is_available` FROM `{$tableName}`");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $eid = (int)$row['entity_id'];
            $sid = (int)$row['slot_id'];
            if (!isset($map[$eid])) {
                $map[$eid] = ['has_rules' => true, 'slots' => []];
            }
            if ((int)$row['is_available'] === 1) {
                $map[$eid]['slots'][$sid] = true;
            }
        }
    }
    return $map;
}

function isEntityAvailableFromMap($map, $entityId, $slotId, $respectSetting = 1)
{
    if ((int)$respectSetting !== 1) {
        return true;
    }
    if (!isset($map[$entityId]) || empty($map[$entityId]['has_rules'])) {
        return true;
    }
    return isset($map[$entityId]['slots'][$slotId]);
}

function slotsConflict($slotA, $slotB)
{
    if ((int)$slotA['slot_id'] === (int)$slotB['slot_id']) {
        return true;
    }
    if (normalizeText($slotA['day']) !== normalizeText($slotB['day'])) {
        return false;
    }
    $aStart = $slotA['start_min'];
    $aEnd = $slotA['end_min'];
    $bStart = $slotB['start_min'];
    $bEnd = $slotB['end_min'];
    if ($aEnd <= $aStart || $bEnd <= $bStart) {
        return false;
    }
    return ($aStart < $bEnd && $aEnd > $bStart);
}

function calculateRoomScore($room, $studentCapacity, $requiredRoomType)
{
    $capacity = (int)$room['capacity'];
    $score = 0;
    $difference = $capacity - $studentCapacity;
    $score += max(0, 1000 - $difference);

    if ($requiredRoomType !== '' && roomTypeMatches($room['room_type'], $requiredRoomType)) {
        $score += 500;
    } elseif ($requiredRoomType === '' && roomTypeMatches($room['room_type'], 'Classroom')) {
        // Prefer general classrooms for theory/unspecified courses so labs stay free for lab courses
        $score += 100;
    }
    return $score;
}

function calculatePeriods($creditHours)
{
    return max(1, (int)$creditHours);
}

// Function to log timetable generation events into tt_log table for history
function logTimetableGeneration($conn, $session_id, $section_id, $session_name, $section_name, $program_name, $status, $total_generated, $message, $details, $admin_id)
{
    // Auto-create tt_log table if it doesn't already exist
    $create_sql = "CREATE TABLE IF NOT EXISTS `tt_log` (
        `log_id` int(11) NOT NULL AUTO_INCREMENT,
        `session_id` int(11) DEFAULT NULL,
        `section_id` int(11) DEFAULT NULL,
        `session_name` varchar(100) DEFAULT NULL,
        `section_name` varchar(100) DEFAULT NULL,
        `program_name` varchar(100) DEFAULT NULL,
        `status` varchar(20) NOT NULL,
        `total_generated` int(11) NOT NULL DEFAULT 0,
        `message` text NOT NULL,
        `details` longtext DEFAULT NULL,
        `admin_id` int(11) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`log_id`),
        KEY `idx_section` (`section_id`),
        KEY `idx_session` (`session_id`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    mysqli_query($conn, $create_sql);

    $details_str = is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : (string)$details;

    $stmt = mysqli_prepare($conn, "INSERT INTO `tt_log` 
        (`session_id`, `section_id`, `session_name`, `section_name`, `program_name`, `status`, `total_generated`, `message`, `details`, `admin_id`) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iissssissi", 
            $session_id, $section_id, $session_name, $section_name, $program_name, 
            $status, $total_generated, $message, $details_str, $admin_id);
        mysqli_stmt_execute($stmt);
        $inserted_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        return $inserted_id;
    }
    return null;
}


// ==========================================================
// EXPORT / DOWNLOAD SPECIFIC TT_LOG FILE
// ==========================================================

if (isset($_GET['action']) && $_GET['action'] === 'download_log' && isset($_GET['log_id'])) {
    $log_id = (int)$_GET['log_id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM tt_log WHERE log_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $log_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $log = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($log) {
            $secLabel = !empty($log['section_name']) ? $log['section_name'] : 'Section';
            $filename = "TT_Log_" . preg_replace('/[^A-Za-z0-9_-]/', '_', $secLabel) . "_" . date("Ymd_His", strtotime($log['created_at'])) . ".txt";

            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');

            echo "======================================================================\n";
            echo "       SMART ACADEMIC TIMETABLE - GENERATION REPORT / LOG             \n";
            echo "======================================================================\n\n";
            echo "Log ID:            #" . $log['log_id'] . "\n";
            echo "Date & Time:       " . $log['created_at'] . "\n";
            echo "Status:            " . strtoupper($log['status']) . "\n";
            echo "Academic Program:  " . ($log['program_name'] ?: 'N/A') . "\n";
            echo "Section:           " . ($log['section_name'] ?: 'N/A') . "\n";
            echo "Academic Session:  " . ($log['session_name'] ?: 'N/A') . "\n";
            echo "Entries Generated: " . $log['total_generated'] . "\n";
            echo "Summary Message:   " . $log['message'] . "\n\n";
            echo "----------------------------------------------------------------------\n";
            echo "DETAILS / ERROR BREAKDOWN:\n";
            echo "----------------------------------------------------------------------\n";

            $details = json_decode($log['details'], true);
            if (is_array($details)) {
                $idx = 1;
                foreach ($details as $d) {
                    if (is_array($d)) {
                        echo $idx . ". Course Code: " . ($d['course_code'] ?? 'N/A') . "\n";
                        if (!empty($d['course_name'])) {
                            echo "   Course Title: " . $d['course_name'] . "\n";
                        }
                        echo "   Reason/Issue: " . ($d['reason'] ?? 'Not fully scheduled') . "\n\n";
                    } else {
                        echo $idx . ". " . $d . "\n";
                    }
                    $idx++;
                }
            } else {
                echo ($log['details'] ?: 'No additional details recorded.') . "\n";
            }

            echo "\n======================================================================\n";
            echo "Report generated automatically by Smart Timetable Management System\n";
            exit();
        }
    }
}


// ==========================================================
// DELETE OR CLEAR LOGS
// ==========================================================

if (isset($_POST['delete_log']) && isset($_POST['log_id'])) {
    $log_id = (int)$_POST['log_id'];
    $del_stmt = mysqli_prepare($conn, "DELETE FROM tt_log WHERE log_id = ?");
    if ($del_stmt) {
        mysqli_stmt_bind_param($del_stmt, "i", $log_id);
        mysqli_stmt_execute($del_stmt);
        mysqli_stmt_close($del_stmt);
        $_SESSION['tt_log_info'] = "Log entry #$log_id was deleted successfully.";
    }
    header("Location: automatic_timetable.php#tt_history");
    exit();
}

if (isset($_POST['clear_all_logs'])) {
    mysqli_query($conn, "TRUNCATE TABLE tt_log");
    $_SESSION['tt_log_info'] = "All timetable generation history logs have been cleared.";
    header("Location: automatic_timetable.php#tt_history");
    exit();
}


// ==========================================================
// GENERATE TIMETABLE
// ==========================================================

if (isset($_POST['generate_timetable'])) {

    $session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : 0;
    $section_id = isset($_POST['section_id']) ? (int)$_POST['section_id'] : 0;
    $requested_program_id = isset($_POST['program_id']) ? (int)$_POST['program_id'] : 0;
    $admin_id = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;

    if ($session_id <= 0 || $section_id <= 0) {
        $_SESSION['tt_error'] = "Please select Session and Section.";
        redirectGenerator();
    }

    $session_name = '';
    $sess_stmt = mysqli_prepare($conn, "SELECT session_name FROM session WHERE session_id = ?");
    if ($sess_stmt) {
        mysqli_stmt_bind_param($sess_stmt, "i", $session_id);
        mysqli_stmt_execute($sess_stmt);
        $sess_res = mysqli_stmt_get_result($sess_stmt);
        if ($s_row = mysqli_fetch_assoc($sess_res)) {
            $session_name = $s_row['session_name'];
        }
        mysqli_stmt_close($sess_stmt);
    }

    if ($requested_program_id > 0) {
        $section_stmt = mysqli_prepare($conn, "
            SELECT
                sec.section_id,
                sec.section_name,
                st.program_id,
                st.session_id,
                COUNT(st.student_id) AS student_capacity,
                p.program_name
            FROM section sec
            INNER JOIN students st ON st.section_id = sec.section_id
            LEFT JOIN program p ON p.program_id = st.program_id
            WHERE sec.section_id = ? AND st.session_id = ? AND st.program_id = ? AND st.status = 1
            GROUP BY sec.section_id, sec.section_name, st.program_id, st.session_id, p.program_name
            LIMIT 1
        ");
        mysqli_stmt_bind_param($section_stmt, "iii", $section_id, $session_id, $requested_program_id);
    } else {
        $section_stmt = mysqli_prepare($conn, "
            SELECT
                sec.section_id,
                sec.section_name,
                st.program_id,
                st.session_id,
                COUNT(st.student_id) AS student_capacity,
                p.program_name,
                EXISTS (
                    SELECT 1 FROM sos s
                    WHERE s.session_id = st.session_id AND s.program_id = st.program_id
                ) AS has_sos
            FROM section sec
            INNER JOIN students st ON st.section_id = sec.section_id
            LEFT JOIN program p ON p.program_id = st.program_id
            WHERE sec.section_id = ? AND st.session_id = ? AND st.status = 1
            GROUP BY sec.section_id, sec.section_name, st.program_id, st.session_id, p.program_name
            ORDER BY has_sos DESC, student_capacity DESC, st.program_id ASC
            LIMIT 1
        ");
        mysqli_stmt_bind_param($section_stmt, "ii", $section_id, $session_id);
    }

    mysqli_stmt_execute($section_stmt);
    $section_result = mysqli_stmt_get_result($section_stmt);
    $section = mysqli_fetch_assoc($section_result);
    mysqli_stmt_close($section_stmt);

    if (!$section) {
        $err_msg = "Selected section was not found.";
        logTimetableGeneration($conn, $session_id, $section_id, $session_name, '', '', 'Failed', 0, $err_msg, null, $admin_id);
        $_SESSION['tt_error'] = $err_msg;
        redirectGenerator();
    }

    if ((int)$section['session_id'] !== $session_id) {
        $err_msg = "Selected Session does not match the selected Section.";
        logTimetableGeneration($conn, $session_id, $section_id, $session_name, $section['section_name'], $section['program_name'], 'Failed', 0, $err_msg, null, $admin_id);
        $_SESSION['tt_error'] = $err_msg;
        redirectGenerator();
    }

    $program_id = (int)$section['program_id'];
    $section_name = $section['section_name'];
    $program_name = $section['program_name'] ?? '';
    $student_capacity = (int)$section['student_capacity'];

    mysqli_begin_transaction($conn);

    try {
        $settings = loadTimetableSettings($conn);
        $teacher_avail_map = loadAvailabilityMap($conn, 'teacher_availability', 'faculty_id');
        $room_avail_map = loadAvailabilityMap($conn, 'room_availability', 'room_id');

        $sos_sql = "
            SELECT DISTINCT s.sos_id, s.program_id, s.semester, s.course_id, s.session_id, c.course_name, c.course_code, c.credit_hours, c.course_type, c.required_room_type
            FROM sos s
            INNER JOIN course c ON c.course_id = s.course_id
            LEFT JOIN section_sos ss ON ss.sos_id = s.sos_id AND ss.section_id = ?
            WHERE s.session_id = ? AND s.program_id = ? AND (ss.section_id IS NOT NULL OR s.section_id = ? OR s.section_id IS NULL)
            ORDER BY s.semester ASC, s.sos_id ASC
        ";

        $sos_stmt = mysqli_prepare($conn, $sos_sql);
        mysqli_stmt_bind_param($sos_stmt, "iiii", $section_id, $session_id, $program_id, $section_id);
        mysqli_stmt_execute($sos_stmt);
        $sos_result = mysqli_stmt_get_result($sos_stmt);

        $courses = [];
        while ($row = mysqli_fetch_assoc($sos_result)) {
            $courses[] = $row;
        }
        mysqli_stmt_close($sos_stmt);

        if (empty($courses)) {
            throw new Exception("No SOS/Course records are assigned to this Section.");
        }

        $allocation_sql = "
            SELECT tca.allocation_id, tca.faculty_id, tca.sos_id, tca.section_id, f.faculty_name
            FROM teacher_course_allocation tca
            INNER JOIN faculty f ON f.faculty_id = tca.faculty_id
            WHERE tca.sos_id IN (
                SELECT DISTINCT s.sos_id FROM sos s
                LEFT JOIN section_sos ss ON ss.sos_id = s.sos_id AND ss.section_id = ?
                WHERE s.session_id = ? AND s.program_id = ? AND (ss.section_id IS NOT NULL OR s.section_id = ? OR s.section_id IS NULL)
            )
            AND (tca.section_id = ? OR tca.section_id IS NULL)
            ORDER BY tca.sos_id ASC, CASE WHEN tca.section_id = ? THEN 0 ELSE 1 END, tca.allocation_id ASC
        ";

        $allocation_stmt = mysqli_prepare($conn, $allocation_sql);
        mysqli_stmt_bind_param($allocation_stmt, "iiiiii", $section_id, $session_id, $program_id, $section_id, $section_id, $section_id);
        mysqli_stmt_execute($allocation_stmt);
        $allocation_result = mysqli_stmt_get_result($allocation_stmt);

        $teacher_by_sos = [];
        while ($allocation = mysqli_fetch_assoc($allocation_result)) {
            $allocation_sos_id = (int)$allocation['sos_id'];
            if (!isset($teacher_by_sos[$allocation_sos_id])) {
                $teacher_by_sos[$allocation_sos_id] = [
                    'faculty_id' => (int)$allocation['faculty_id'],
                    'faculty_name' => $allocation['faculty_name']
                ];
            }
        }
        mysqli_stmt_close($allocation_stmt);

        // Also detect SOS records that have allocations ONLY for other sections so we can report clearly
        $other_sec_allocated_sos = [];
        $other_alloc_stmt = mysqli_prepare($conn, "
            SELECT DISTINCT tca.sos_id
            FROM teacher_course_allocation tca
            INNER JOIN sos s ON s.sos_id = tca.sos_id
            WHERE s.session_id = ? AND s.program_id = ? AND tca.section_id IS NOT NULL AND tca.section_id != ?
        ");
        if ($other_alloc_stmt) {
            mysqli_stmt_bind_param($other_alloc_stmt, "iii", $session_id, $program_id, $section_id);
            mysqli_stmt_execute($other_alloc_stmt);
            $other_alloc_res = mysqli_stmt_get_result($other_alloc_stmt);
            while ($oa = mysqli_fetch_assoc($other_alloc_res)) {
                $other_sec_allocated_sos[(int)$oa['sos_id']] = true;
            }
            mysqli_stmt_close($other_alloc_stmt);
        }

        $slot_result = mysqli_query($conn, "SELECT slot_id, day, start_time, end_time FROM timeslot ORDER BY CASE day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END, start_time ASC");
        if (!$slot_result) throw new Exception("Unable to load Time Slots: " . mysqli_error($conn));

        $slots = [];
        $slots_by_id = [];
        $distinct_days = [];
        while ($row = mysqli_fetch_assoc($slot_result)) {
            $row['slot_id'] = (int)$row['slot_id'];
            $row['start_min'] = timeToMinutes($row['start_time']);
            $row['end_min'] = timeToMinutes($row['end_time']);
            $slots[] = $row;
            $slots_by_id[$row['slot_id']] = $row;
            $distinct_days[$row['day']] = true;
        }
        if (empty($slots)) throw new Exception("No Time Slots found. Please add Time Slots first.");

        $room_result = mysqli_query($conn, "SELECT room_id, room_name, room_type, capacity FROM room ORDER BY capacity ASC, room_id ASC");
        if (!$room_result) throw new Exception("Unable to load Rooms: " . mysqli_error($conn));

        $rooms = [];
        while ($row = mysqli_fetch_assoc($room_result)) {
            $row['room_id'] = (int)$row['room_id'];
            $row['capacity'] = (int)$row['capacity'];
            $rooms[] = $row;
        }
        if (empty($rooms)) throw new Exception("No Rooms found. Please add Rooms first.");

        // Load existing timetable entries ONLY for the SAME academic session (other sections)
        $global_faculty_slots = [];
        $global_room_slots = [];
        $global_teacher_day_counts = [];

        $global_stmt = mysqli_prepare($conn, "
            SELECT t.section_id, t.faculty_id, t.room_id, t.slot_id, t.day
            FROM timetable t
            INNER JOIN sos s ON s.sos_id = t.sos_id
            WHERE s.session_id = ? AND t.section_id != ?
        ");
        if ($global_stmt) {
            mysqli_stmt_bind_param($global_stmt, "ii", $session_id, $section_id);
            mysqli_stmt_execute($global_stmt);
            $global_existing = mysqli_stmt_get_result($global_stmt);
            while ($g = mysqli_fetch_assoc($global_existing)) {
                $gSlotId = (int)$g['slot_id'];
                $gFacultyId = (int)$g['faculty_id'];
                $gRoomId = (int)$g['room_id'];
                $gDay = $slots_by_id[$gSlotId]['day'] ?? $g['day'];

                if ($gFacultyId > 0 && isset($slots_by_id[$gSlotId])) {
                    $global_faculty_slots[$gFacultyId][] = $slots_by_id[$gSlotId];
                    $global_teacher_day_counts[$gFacultyId][$gDay] = ($global_teacher_day_counts[$gFacultyId][$gDay] ?? 0) + 1;
                }
                if ($gRoomId > 0 && isset($slots_by_id[$gSlotId])) {
                    $global_room_slots[$gRoomId][] = $slots_by_id[$gSlotId];
                }
            }
            mysqli_stmt_close($global_stmt);
        }

        // Delete existing timetable ONLY for this section AND this session (preserves other sessions)
        $delete_stmt = mysqli_prepare($conn, "
            DELETE t FROM timetable t
            INNER JOIN sos s ON s.sos_id = t.sos_id
            WHERE t.section_id = ? AND s.session_id = ?
        ");
        mysqli_stmt_bind_param($delete_stmt, "ii", $section_id, $session_id);
        if (!mysqli_stmt_execute($delete_stmt)) throw new Exception("Unable to remove old timetable.");
        mysqli_stmt_close($delete_stmt);

        $failed_courses = [];
        $schedulable_courses = [];

        $check_capacity = (int)$settings['check_room_capacity'] === 1;
        $check_room_type = (int)$settings['check_room_type'] === 1;
        $respect_teacher_avail = (int)$settings['respect_teacher_availability'] === 1;
        $respect_room_avail = (int)$settings['respect_room_availability'] === 1;
        $prevent_teacher_conflict = (int)$settings['prevent_teacher_conflict'] === 1;
        $prevent_room_conflict = (int)$settings['prevent_room_conflict'] === 1;
        $prevent_section_conflict = (int)$settings['prevent_section_conflict'] === 1;
        $avoid_same_course_same_day = (int)$settings['avoid_same_course_same_day'] === 1;
        $balance_across_week = (int)$settings['balance_courses_across_week'] === 1;
        $max_teacher_per_day = (int)$settings['max_classes_per_teacher_per_day'];
        $max_section_per_day = (int)$settings['max_classes_per_section_per_day'];

        // Precompute feasible slots and rooms per course
        foreach ($courses as $course) {
            $sos_id = (int)$course['sos_id'];
            $course_code = $course['course_code'];
            $course_name_str = $course['course_name'] ?? '';
            $required_room_type = trim((string)$course['required_room_type']);
            $periods_needed = calculatePeriods((int)$course['credit_hours']);

            if (!isset($teacher_by_sos[$sos_id])) {
                $reason = isset($other_sec_allocated_sos[$sos_id])
                    ? "No teacher allocation found for Section {$section_name} (this SOS is currently allocated to another section only)."
                    : 'No teacher allocation found for this course.';
                $failed_courses[] = [
                    'course_code' => $course_code,
                    'course_name' => $course_name_str,
                    'reason' => $reason
                ];
                continue;
            }

            $faculty_id = (int)$teacher_by_sos[$sos_id]['faculty_id'];
            $feasible_slot_count = 0;
            $feasible_days = [];

            foreach ($slots as $slot) {
                $slot_id = $slot['slot_id'];
                $day = $slot['day'];

                if (!isEntityAvailableFromMap($teacher_avail_map, $faculty_id, $slot_id, $respect_teacher_avail)) {
                    continue;
                }

                if ($prevent_teacher_conflict && !empty($global_faculty_slots[$faculty_id])) {
                    $hasConflict = false;
                    foreach ($global_faculty_slots[$faculty_id] as $busySlot) {
                        if (slotsConflict($slot, $busySlot)) {
                            $hasConflict = true;
                            break;
                        }
                    }
                    if ($hasConflict) continue;
                }

                if ($max_teacher_per_day > 0 && ($global_teacher_day_counts[$faculty_id][$day] ?? 0) >= $max_teacher_per_day) {
                    continue;
                }

                $hasRoom = false;
                foreach ($rooms as $room) {
                    if ($check_capacity && $student_capacity > 0 && $room['capacity'] < $student_capacity) continue;
                    if ($check_room_type && $required_room_type !== '' && !roomTypeMatches($room['room_type'], $required_room_type)) continue;
                    if (!isEntityAvailableFromMap($room_avail_map, $room['room_id'], $slot_id, $respect_room_avail)) continue;

                    if ($prevent_room_conflict && !empty($global_room_slots[$room['room_id']])) {
                        $roomBusy = false;
                        foreach ($global_room_slots[$room['room_id']] as $busyRoomSlot) {
                            if (slotsConflict($slot, $busyRoomSlot)) {
                                $roomBusy = true;
                                break;
                            }
                        }
                        if ($roomBusy) continue;
                    }
                    $hasRoom = true;
                    break;
                }

                if ($hasRoom) {
                    $feasible_slot_count++;
                    $feasible_days[$day] = true;
                }
            }

            if ($feasible_slot_count < $periods_needed) {
                $failed_courses[] = [
                    'course_code' => $course_code,
                    'course_name' => $course_name_str,
                    'reason' => "Insufficient feasible slots ({$feasible_slot_count} available for {$periods_needed} required periods). Check teacher availability, room capacity, or existing conflicts."
                ];
                continue;
            }

            $course['faculty_id'] = $faculty_id;
            $course['periods_needed'] = $periods_needed;
            $course['feasible_slot_count'] = $feasible_slot_count;
            $course['feasible_day_count'] = count($feasible_days);
            $schedulable_courses[] = $course;
        }

        // Order courses: Most constrained first (MRV), then specific room type, then credit hours DESC
        usort($schedulable_courses, function ($a, $b) {
            if ($a['feasible_slot_count'] !== $b['feasible_slot_count']) {
                return $a['feasible_slot_count'] - $b['feasible_slot_count'];
            }
            $aSpec = (trim((string)$a['required_room_type']) !== '') ? 1 : 0;
            $bSpec = (trim((string)$b['required_room_type']) !== '') ? 1 : 0;
            if ($aSpec !== $bSpec) {
                return $bSpec - $aSpec;
            }
            return $b['periods_needed'] - $a['periods_needed'];
        });

        // Build solver state for atomic course placement with bounded backtracking
        $state = [
            'section_slots' => [],
            'faculty_slots' => $global_faculty_slots,
            'room_slots' => $global_room_slots,
            'teacher_day_counts' => $global_teacher_day_counts,
            'section_day_counts' => [],
        ];

        $getBestRoomForSlot = function ($slot, $requiredRoomType, &$st) use (
            $rooms, $student_capacity, $check_capacity, $check_room_type,
            $room_avail_map, $respect_room_avail, $prevent_room_conflict
        ) {
            $bestRoom = null;
            $bestScore = -PHP_INT_MAX;
            $slotId = $slot['slot_id'];

            foreach ($rooms as $room) {
                if ($check_capacity && $student_capacity > 0 && $room['capacity'] < $student_capacity) continue;
                if ($check_room_type && $requiredRoomType !== '' && !roomTypeMatches($room['room_type'], $requiredRoomType)) continue;
                if (!isEntityAvailableFromMap($room_avail_map, $room['room_id'], $slotId, $respect_room_avail)) continue;

                if ($prevent_room_conflict && !empty($st['room_slots'][$room['room_id']])) {
                    $busy = false;
                    foreach ($st['room_slots'][$room['room_id']] as $rSlot) {
                        if (slotsConflict($slot, $rSlot)) {
                            $busy = true;
                            break;
                        }
                    }
                    if ($busy) continue;
                }

                $score = calculateRoomScore($room, $student_capacity, $check_room_type ? $requiredRoomType : '');
                if ($bestRoom === null || $score > $bestScore) {
                    $bestRoom = $room;
                    $bestScore = $score;
                }
            }
            return $bestRoom ? [$bestRoom, $bestScore] : null;
        };

        $getCandidateSlotsForPeriod = function ($course, $courseDaysUsed, $allowSameDay, &$st) use (
            $slots, $teacher_avail_map, $respect_teacher_avail,
            $prevent_section_conflict, $prevent_teacher_conflict,
            $max_teacher_per_day, $max_section_per_day, $balance_across_week,
            $getBestRoomForSlot
        ) {
            $facultyId = (int)$course['faculty_id'];
            $requiredRoomType = trim((string)$course['required_room_type']);
            $candidates = [];

            foreach ($slots as $slot) {
                $slotId = $slot['slot_id'];
                $day = $slot['day'];
                $sameDayCount = $courseDaysUsed[$day] ?? 0;

                if (!$allowSameDay && $sameDayCount > 0) continue;

                if ($prevent_section_conflict && !empty($st['section_slots'])) {
                    $secBusy = false;
                    foreach ($st['section_slots'] as $sSlot) {
                        if (slotsConflict($slot, $sSlot)) {
                            $secBusy = true;
                            break;
                        }
                    }
                    if ($secBusy) continue;
                }

                if ($max_section_per_day > 0 && ($st['section_day_counts'][$day] ?? 0) >= $max_section_per_day) {
                    continue;
                }

                if (!isEntityAvailableFromMap($teacher_avail_map, $facultyId, $slotId, $respect_teacher_avail)) {
                    continue;
                }

                if ($prevent_teacher_conflict && !empty($st['faculty_slots'][$facultyId])) {
                    $facBusy = false;
                    foreach ($st['faculty_slots'][$facultyId] as $fSlot) {
                        if (slotsConflict($slot, $fSlot)) {
                            $facBusy = true;
                            break;
                        }
                    }
                    if ($facBusy) continue;
                }

                if ($max_teacher_per_day > 0 && ($st['teacher_day_counts'][$facultyId][$day] ?? 0) >= $max_teacher_per_day) {
                    continue;
                }

                $roomMatch = $getBestRoomForSlot($slot, $requiredRoomType, $st);
                if ($roomMatch === null) continue;
                [$bestRoom, $roomScore] = $roomMatch;

                // Score slot quality:
                // 1) Strongly avoid repeating same course on same day if allowed as fallback
                // 2) Balance classes evenly across days of the week
                // 3) Minimize idle gaps between classes on the same day for the section
                // 4) Slightly prefer earlier start times when day is empty
                $score = 0;
                $score -= ($sameDayCount * 50000);

                $secDayLoad = $st['section_day_counts'][$day] ?? 0;
                if ($balance_across_week) {
                    $score -= ($secDayLoad * 2000);
                }

                if ($secDayLoad > 0) {
                    $minGap = PHP_INT_MAX;
                    foreach ($st['section_slots'] as $existingSlot) {
                        if ($existingSlot['day'] === $day) {
                            $gap = 0;
                            if ($slot['start_min'] >= $existingSlot['end_min']) {
                                $gap = $slot['start_min'] - $existingSlot['end_min'];
                            } elseif ($existingSlot['start_min'] >= $slot['end_min']) {
                                $gap = $existingSlot['start_min'] - $slot['end_min'];
                            }
                            if ($gap < $minGap) $minGap = $gap;
                        }
                    }
                    if ($minGap < PHP_INT_MAX) {
                        $score -= ($minGap * 5);
                    }
                } else {
                    $score -= (int)($slot['start_min'] / 10);
                }

                $score += (int)($roomScore / 10);

                $candidates[] = [
                    'slot' => $slot,
                    'room' => $bestRoom,
                    'score' => $score
                ];
            }

            usort($candidates, function ($a, $b) {
                return $b['score'] - $a['score'];
            });

            return $candidates;
        };

        $applyPlacement = function (&$st, $facultyId, $slot, $room) {
            $day = $slot['day'];
            $st['section_slots'][] = $slot;
            $st['faculty_slots'][$facultyId][] = $slot;
            $st['room_slots'][$room['room_id']][] = $slot;
            $st['teacher_day_counts'][$facultyId][$day] = ($st['teacher_day_counts'][$facultyId][$day] ?? 0) + 1;
            $st['section_day_counts'][$day] = ($st['section_day_counts'][$day] ?? 0) + 1;
        };

        $undoPlacement = function (&$st, $facultyId, $slot, $room) {
            $day = $slot['day'];
            array_pop($st['section_slots']);
            array_pop($st['faculty_slots'][$facultyId]);
            array_pop($st['room_slots'][$room['room_id']]);
            $st['teacher_day_counts'][$facultyId][$day]--;
            $st['section_day_counts'][$day]--;
        };

        // Flatten period tasks for backtracking (and support multi-period atomic course commit)
        $period_tasks = [];
        foreach ($schedulable_courses as $cIdx => $c) {
            for ($p = 0; $p < $c['periods_needed']; $p++) {
                $period_tasks[] = [
                    'course_idx' => $cIdx,
                    'period_num' => $p,
                    'allow_same_day' => (!$avoid_same_course_same_day || $p >= count($distinct_days))
                ];
            }
        }

        $totalTasks = count($period_tasks);
        $currentEntries = [];
        $courseDaysUsed = [];
        $bestEntries = [];
        $bestCompleteCourses = -1;
        $steps = 0;
        $maxSteps = 4000;
        $solvedAll = false;

        $countCompleteCourses = function ($entries) use ($schedulable_courses) {
            $counts = [];
            foreach ($entries as $e) {
                $counts[$e['course_idx']] = ($counts[$e['course_idx']] ?? 0) + 1;
            }
            $complete = 0;
            foreach ($schedulable_courses as $cIdx => $c) {
                if (($counts[$cIdx] ?? 0) >= $c['periods_needed']) {
                    $complete++;
                }
            }
            return $complete;
        };

        $solve = null;
        $solve = function ($taskIdx) use (
            &$solve, &$state, &$currentEntries, &$courseDaysUsed,
            &$bestEntries, &$bestCompleteCourses, &$steps, &$solvedAll,
            $maxSteps, $totalTasks, $period_tasks, $schedulable_courses,
            $avoid_same_course_same_day, $getCandidateSlotsForPeriod,
            $applyPlacement, $undoPlacement, $countCompleteCourses
        ) {
            if ($solvedAll || $steps >= $maxSteps) {
                return;
            }
            $steps++;

            if ($taskIdx >= $totalTasks) {
                $bestEntries = $currentEntries;
                $bestCompleteCourses = count($schedulable_courses);
                $solvedAll = true;
                return;
            }

            $task = $period_tasks[$taskIdx];
            $cIdx = $task['course_idx'];
            $course = $schedulable_courses[$cIdx];
            $facultyId = (int)$course['faculty_id'];

            if (!isset($courseDaysUsed[$cIdx])) {
                $courseDaysUsed[$cIdx] = [];
            }

            $candidates = $getCandidateSlotsForPeriod($course, $courseDaysUsed[$cIdx], $task['allow_same_day'], $state);

            // If no distinct-day candidates exist and same-day wasn't allowed yet, allow same-day as fallback
            if (empty($candidates) && !$task['allow_same_day']) {
                $candidates = $getCandidateSlotsForPeriod($course, $courseDaysUsed[$cIdx], true, $state);
            }

            // Try top candidate branches (cap branching factor to keep search fast)
            $branchLimit = ($totalTasks > 18) ? 4 : 6;
            $tried = 0;

            foreach ($candidates as $cand) {
                if ($tried >= $branchLimit || $solvedAll || $steps >= $maxSteps) {
                    break;
                }
                $tried++;

                $slot = $cand['slot'];
                $room = $cand['room'];
                $day = $slot['day'];

                $applyPlacement($state, $facultyId, $slot, $room);
                $courseDaysUsed[$cIdx][$day] = ($courseDaysUsed[$cIdx][$day] ?? 0) + 1;
                $currentEntries[] = [
                    'course_idx' => $cIdx,
                    'course' => $course,
                    'slot' => $slot,
                    'room' => $room
                ];

                $completeNow = $countCompleteCourses($currentEntries);
                if ($completeNow > $bestCompleteCourses || ($completeNow === $bestCompleteCourses && count($currentEntries) > count($bestEntries))) {
                    $bestCompleteCourses = $completeNow;
                    $bestEntries = $currentEntries;
                }

                $solve($taskIdx + 1);

                array_pop($currentEntries);
                $courseDaysUsed[$cIdx][$day]--;
                $undoPlacement($state, $facultyId, $slot, $room);
            }
        };

        if ($totalTasks > 0) {
            $solve(0);
        }

        // If full backtracking didn't place all courses, keep only complete courses from bestEntries
        // and greedily try any remaining unscheduled courses atomically
        $finalEntries = [];
        $entriesByCourse = [];
        foreach ($bestEntries as $entry) {
            $entriesByCourse[$entry['course_idx']][] = $entry;
        }

        // Reset state to commit only complete courses first
        $commitState = [
            'section_slots' => [],
            'faculty_slots' => $global_faculty_slots,
            'room_slots' => $global_room_slots,
            'teacher_day_counts' => $global_teacher_day_counts,
            'section_day_counts' => [],
        ];
        $committedCourseIdxs = [];

        foreach ($schedulable_courses as $cIdx => $course) {
            $cEntries = $entriesByCourse[$cIdx] ?? [];
            if (count($cEntries) === $course['periods_needed']) {
                foreach ($cEntries as $entry) {
                    $applyPlacement($commitState, (int)$course['faculty_id'], $entry['slot'], $entry['room']);
                    $finalEntries[] = $entry;
                }
                $committedCourseIdxs[$cIdx] = true;
            }
        }

        // Try greedy atomic scheduling for any courses not yet completely committed
        foreach ($schedulable_courses as $cIdx => $course) {
            if (isset($committedCourseIdxs[$cIdx])) {
                continue;
            }

            $facultyId = (int)$course['faculty_id'];
            $periodsNeeded = $course['periods_needed'];
            $tempEntries = [];
            $tempDays = [];

            for ($p = 0; $p < $periodsNeeded; $p++) {
                $allowSame = (!$avoid_same_course_same_day || $p >= count($distinct_days));
                $cands = $getCandidateSlotsForPeriod($course, $tempDays, $allowSame, $commitState);
                if (empty($cands) && !$allowSame) {
                    $cands = $getCandidateSlotsForPeriod($course, $tempDays, true, $commitState);
                }
                if (empty($cands)) {
                    break;
                }
                $chosen = $cands[0];
                $applyPlacement($commitState, $facultyId, $chosen['slot'], $chosen['room']);
                $day = $chosen['slot']['day'];
                $tempDays[$day] = ($tempDays[$day] ?? 0) + 1;
                $tempEntries[] = [
                    'course_idx' => $cIdx,
                    'course' => $course,
                    'slot' => $chosen['slot'],
                    'room' => $chosen['room']
                ];
            }

            if (count($tempEntries) === $periodsNeeded) {
                foreach ($tempEntries as $entry) {
                    $finalEntries[] = $entry;
                }
                $committedCourseIdxs[$cIdx] = true;
            } else {
                // Roll back partial placements in reverse order so they never block other courses
                for ($r = count($tempEntries) - 1; $r >= 0; $r--) {
                    $undoPlacement($commitState, $facultyId, $tempEntries[$r]['slot'], $tempEntries[$r]['room']);
                }
                $failed_courses[] = [
                    'course_code' => $course['course_code'],
                    'course_name' => $course['course_name'] ?? '',
                    'reason' => "Could not allocate all required periods (" . count($tempEntries) . "/{$periodsNeeded} assigned). Time slot, teacher availability, or room capacity clash."
                ];
            }
        }

        $insert_stmt = mysqli_prepare($conn, "INSERT INTO timetable (sos_id, section_id, course_id, faculty_id, room_id, slot_id, day, semester, section_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$insert_stmt) throw new Exception("Unable to prepare timetable insert statement: " . mysqli_error($conn));

        $generated = 0;
        foreach ($finalEntries as $entry) {
            $course = $entry['course'];
            $slot = $entry['slot'];
            $room = $entry['room'];

            $sos_id = (int)$course['sos_id'];
            $course_id = (int)$course['course_id'];
            $faculty_id = (int)$course['faculty_id'];
            $room_id = (int)$room['room_id'];
            $slot_id = (int)$slot['slot_id'];
            $day = $slot['day'];
            $semester = (int)$course['semester'];

            mysqli_stmt_bind_param($insert_stmt, "iiiiiisis", $sos_id, $section_id, $course_id, $faculty_id, $room_id, $slot_id, $day, $semester, $section_name);
            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception("Timetable insertion failed for " . $course['course_code'] . ": " . mysqli_stmt_error($insert_stmt));
            }
            $generated++;
        }

        mysqli_stmt_close($insert_stmt);

        if ($generated <= 0) {
            throw new Exception("No timetable entries could be generated. Please check section course allocations, teacher availabilities, and room capacities.");
        }

        mysqli_commit($conn);

        if (!empty($failed_courses)) {
            $failed_text = [];
            foreach ($failed_courses as $failed) {
                $failed_text[] = $failed['course_code'] . " - " . $failed['reason'];
            }
            $warn_msg = "Timetable generated with limitations. " . $generated . " entries created. Some courses could not be scheduled: " . implode(" | ", $failed_text);

            $log_id = logTimetableGeneration($conn, $session_id, $section_id, $session_name, $section_name, $program_name, 'Warning', $generated, $warn_msg, $failed_courses, $admin_id);

            $_SESSION['tt_warning'] = $warn_msg;
            $_SESSION['tt_warning_details'] = $failed_courses;
            $_SESSION['tt_warning_meta'] = [
                'session_name' => $session_name,
                'section_name' => $section_name,
                'program_name' => $program_name,
                'generated' => $generated,
                'date' => date('Y-m-d H:i:s')
            ];
            $_SESSION['tt_last_log_id'] = $log_id;
        } else {
            $succ_msg = "Timetable generated successfully! " . $generated . " timetable entries created without any conflicts.";

            $log_id = logTimetableGeneration($conn, $session_id, $section_id, $session_name, $section_name, $program_name, 'Success', $generated, $succ_msg, "All courses allocated successfully without conflicts.", $admin_id);

            $_SESSION['tt_success'] = $succ_msg;
            $_SESSION['tt_last_log_id'] = $log_id;
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err_msg = $e->getMessage();

        $log_id = logTimetableGeneration($conn, $session_id, $section_id, $session_name ?? '', $section_name ?? '', $program_name ?? '', 'Failed', 0, "Timetable generation failed: " . $err_msg, !empty($failed_courses) ? $failed_courses : $err_msg, $admin_id);

        $_SESSION['tt_error'] = "Timetable generation failed: " . $err_msg;
        $_SESSION['tt_error_details'] = !empty($failed_courses) ? $failed_courses : [];
        $_SESSION['tt_error_meta'] = [
            'session_name' => $session_name ?? '',
            'section_name' => $section_name ?? '',
            'program_name' => $program_name ?? '',
            'date' => date('Y-m-d H:i:s')
        ];
        $_SESSION['tt_last_log_id'] = $log_id;
    }

    redirectGenerator();
}


// ==========================================================
// LOAD ONLY SESSIONS & SECTIONS THAT HAVE VALID DATA
// ==========================================================

$session_query = "
    SELECT DISTINCT s.session_id, s.session_name
    FROM session s
    INNER JOIN students st ON s.session_id = st.session_id
    INNER JOIN sos sos ON sos.session_id = s.session_id
    INNER JOIN teacher_course_allocation tca ON tca.sos_id = sos.sos_id
    WHERE st.status = 1
    ORDER BY s.session_id DESC
";
$session_result = mysqli_query($conn, $session_query);

$section_query = "
    SELECT 
        sec.section_id, 
        sec.section_name, 
        st.session_id, 
        st.program_id, 
        COUNT(DISTINCT st.student_id) AS student_capacity, 
        p.program_name
    FROM section sec
    INNER JOIN students st ON st.section_id = sec.section_id
    LEFT JOIN program p ON p.program_id = st.program_id
    INNER JOIN sos s ON s.session_id = st.session_id AND s.program_id = st.program_id
    LEFT JOIN section_sos ss ON ss.sos_id = s.sos_id AND ss.section_id = sec.section_id
    INNER JOIN teacher_course_allocation tca ON tca.sos_id = s.sos_id AND (tca.section_id = sec.section_id OR tca.section_id IS NULL)
    WHERE st.status = 1 AND (ss.section_id IS NOT NULL OR s.section_id = sec.section_id OR s.section_id IS NULL)
    GROUP BY sec.section_id, sec.section_name, st.session_id, st.program_id, p.program_name
    ORDER BY p.program_name ASC, sec.section_name ASC
";
$section_result = mysqli_query($conn, $section_query);


// ==========================================================
// LOAD TIMETABLE GENERATION HISTORY (tt_log)
// ==========================================================

$history_query = "
    SELECT 
        l.*, 
        a.full_name AS admin_name
    FROM tt_log l
    LEFT JOIN admin a ON a.admin_id = l.admin_id
    ORDER BY l.log_id DESC
    LIMIT 30
";
$history_result = mysqli_query($conn, $history_query);


require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";

?>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">⚡ Automatic Timetable Generator</h2>
            <p class="text-muted mb-0">Generate optimized clash-free timetable using courses, teacher allocations, rooms, and time slots.</p>
        </div>
        <div>
            <a href="#tt_history" class="btn btn-outline-primary btn-sm">
                📜 View History Logs (tt_log)
            </a>
        </div>
    </div>

    <!-- SUCCESS ALERT -->
    <?php if (isset($_SESSION['tt_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <strong>Success!</strong> <?php echo htmlspecialchars($_SESSION['tt_success']); ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['tt_success']); ?>
        </div>
    <?php endif; ?>

    <!-- LOG ACTION INFO ALERT -->
    <?php if (isset($_SESSION['tt_log_info'])): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['tt_log_info']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['tt_log_info']); ?>
    <?php endif; ?>

    <!-- PERSISTENT WARNING ALERT (Does NOT auto-dismiss until user closes it) -->
    <?php if (isset($_SESSION['tt_warning'])): ?>
        <?php 
            $warn_msg = $_SESSION['tt_warning'];
            $warn_details = $_SESSION['tt_warning_details'] ?? [];
            $warn_meta = $_SESSION['tt_warning_meta'] ?? [];
            $warn_log_id = $_SESSION['tt_last_log_id'] ?? null;
            unset($_SESSION['tt_warning'], $_SESSION['tt_warning_details'], $_SESSION['tt_warning_meta'], $_SESSION['tt_last_log_id']);
        ?>
        <div id="ttWarningAlert" class="alert alert-warning alert-dismissible fade show alert-persistent shadow-sm border border-warning" data-persistent="true" role="alert">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-4">⚠️</span>
                    <h5 class="mb-0 fw-bold text-dark">Timetable Generated With Warnings / Limitations</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" title="Close when done"></button>
            </div>
            
            <p class="mb-2 fs-6"><?php echo htmlspecialchars($warn_msg); ?></p>
            
            <?php if (!empty($warn_meta)): ?>
                <div class="small text-muted mb-3 bg-white p-2 rounded border border-warning-subtle">
                    <strong>Section:</strong> <?php echo htmlspecialchars(($warn_meta['program_name'] ?? '') . ' - ' . ($warn_meta['section_name'] ?? '')); ?> &nbsp;|&nbsp;
                    <strong>Session:</strong> <?php echo htmlspecialchars($warn_meta['session_name'] ?? ''); ?> &nbsp;|&nbsp;
                    <strong>Generated Entries:</strong> <span class="badge bg-success"><?php echo (int)($warn_meta['generated'] ?? 0); ?></span> &nbsp;|&nbsp;
                    <strong>Timestamp:</strong> <?php echo htmlspecialchars($warn_meta['date'] ?? date('Y-m-d H:i:s')); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($warn_details) && is_array($warn_details)): ?>
                <div class="table-responsive bg-white rounded border mb-3">
                    <table class="table table-sm table-bordered mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45px;">#</th>
                                <th style="width: 150px;">Course Code</th>
                                <th>Course Title</th>
                                <th>Issue / Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($warn_details as $idx => $failed): ?>
                                <tr>
                                    <td><?php echo $idx + 1; ?></td>
                                    <td><strong class="text-danger"><?php echo htmlspecialchars($failed['course_code'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($failed['course_name'] ?? 'N/A'); ?></td>
                                    <td class="text-danger-emphasis"><?php echo htmlspecialchars($failed['reason'] ?? 'Not fully scheduled'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 pt-2 border-top border-warning-subtle align-items-center">
                <button type="button" class="btn btn-outline-dark btn-sm fw-semibold" onclick="printAlertReport('ttWarningAlert', 'Timetable Generation Warning Report')">
                    🖨️ Print Warning Message
                </button>
                <button type="button" class="btn btn-dark btn-sm fw-semibold" onclick="downloadWarningText()">
                    📥 Download Warning Report (.txt)
                </button>
                <?php if ($warn_log_id): ?>
                    <a href="automatic_timetable.php?action=download_log&log_id=<?php echo (int)$warn_log_id; ?>" class="btn btn-outline-secondary btn-sm">
                        💾 Direct Download File
                    </a>
                <?php endif; ?>
                <a href="#tt_history" class="btn btn-link btn-sm text-decoration-none ms-auto text-dark fw-semibold">
                    View in History Logs &darr;
                </a>
            </div>
        </div>

        <script>
            function downloadWarningText() {
                const reportContent = `======================================================================
       SMART ACADEMIC TIMETABLE - GENERATION WARNING REPORT           
======================================================================

Date & Time:       <?php echo date('Y-m-d H:i:s'); ?>
Status:            WARNING
Academic Program:  <?php echo addslashes($warn_meta['program_name'] ?? 'N/A'); ?>
Section:           <?php echo addslashes($warn_meta['section_name'] ?? 'N/A'); ?>
Academic Session:  <?php echo addslashes($warn_meta['session_name'] ?? 'N/A'); ?>
Entries Generated: <?php echo (int)($warn_meta['generated'] ?? 0); ?>

Summary Message:
<?php echo addslashes($warn_msg); ?>

----------------------------------------------------------------------
FAILED / UNALLOCATED COURSES BREAKDOWN:
----------------------------------------------------------------------
<?php 
if (!empty($warn_details) && is_array($warn_details)) {
    foreach ($warn_details as $i => $item) {
        echo ($i + 1) . ". Course Code: " . addslashes($item['course_code'] ?? 'N/A') . "\n";
        if (!empty($item['course_name'])) echo "   Course Title: " . addslashes($item['course_name']) . "\n";
        echo "   Reason/Issue: " . addslashes($item['reason'] ?? 'Not scheduled') . "\n\n";
    }
} else {
    echo "No specific course details available.\n";
}
?>
======================================================================
Report generated automatically by Smart Timetable Management System
`;
                downloadTextFile("TT_Warning_<?php echo preg_replace('/[^A-Za-z0-9_-]/', '_', $warn_meta['section_name'] ?? 'Section'); ?>_<?php echo date('Ymd_His'); ?>.txt", reportContent);
            }
        </script>
    <?php endif; ?>

    <!-- PERSISTENT ERROR ALERT (Does NOT auto-dismiss until user closes it) -->
    <?php if (isset($_SESSION['tt_error'])): ?>
        <?php 
            $err_msg = $_SESSION['tt_error'];
            $err_details = $_SESSION['tt_error_details'] ?? [];
            $err_meta = $_SESSION['tt_error_meta'] ?? [];
            $err_log_id = $_SESSION['tt_last_log_id'] ?? null;
            unset($_SESSION['tt_error'], $_SESSION['tt_error_details'], $_SESSION['tt_error_meta'], $_SESSION['tt_last_log_id']);
        ?>
        <div id="ttErrorAlert" class="alert alert-danger alert-dismissible fade show alert-persistent shadow-sm border border-danger" data-persistent="true" role="alert">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-4">❌</span>
                    <h5 class="mb-0 fw-bold text-dark">Timetable Generation Error</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" title="Close when done"></button>
            </div>
            
            <p class="mb-2 fs-6"><?php echo htmlspecialchars($err_msg); ?></p>
            
            <?php if (!empty($err_meta)): ?>
                <div class="small text-muted mb-3 bg-white p-2 rounded border border-danger-subtle">
                    <?php if (!empty($err_meta['section_name'])): ?>
                        <strong>Section:</strong> <?php echo htmlspecialchars(($err_meta['program_name'] ?? '') . ' - ' . ($err_meta['section_name'] ?? '')); ?> &nbsp;|&nbsp;
                    <?php endif; ?>
                    <?php if (!empty($err_meta['session_name'])): ?>
                        <strong>Session:</strong> <?php echo htmlspecialchars($err_meta['session_name'] ?? ''); ?> &nbsp;|&nbsp;
                    <?php endif; ?>
                    <strong>Timestamp:</strong> <?php echo htmlspecialchars($err_meta['date'] ?? date('Y-m-d H:i:s')); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($err_details) && is_array($err_details)): ?>
                <div class="table-responsive bg-white rounded border mb-3">
                    <table class="table table-sm table-bordered mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45px;">#</th>
                                <th style="width: 150px;">Course Code</th>
                                <th>Course Title</th>
                                <th>Issue / Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($err_details as $idx => $failed): ?>
                                <tr>
                                    <td><?php echo $idx + 1; ?></td>
                                    <td><strong class="text-danger"><?php echo htmlspecialchars($failed['course_code'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($failed['course_name'] ?? 'N/A'); ?></td>
                                    <td class="text-danger-emphasis"><?php echo htmlspecialchars($failed['reason'] ?? 'Not fully scheduled'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 pt-2 border-top border-danger-subtle align-items-center">
                <button type="button" class="btn btn-outline-dark btn-sm fw-semibold" onclick="printAlertReport('ttErrorAlert', 'Timetable Generation Error Report')">
                    🖨️ Print Error Message
                </button>
                <button type="button" class="btn btn-dark btn-sm fw-semibold" onclick="downloadErrorText()">
                    📥 Download Error Report (.txt)
                </button>
                <?php if ($err_log_id): ?>
                    <a href="automatic_timetable.php?action=download_log&log_id=<?php echo (int)$err_log_id; ?>" class="btn btn-outline-secondary btn-sm">
                        💾 Direct Download File
                    </a>
                <?php endif; ?>
                <a href="#tt_history" class="btn btn-link btn-sm text-decoration-none ms-auto text-dark fw-semibold">
                    View in History Logs &darr;
                </a>
            </div>
        </div>

        <script>
            function downloadErrorText() {
                const reportContent = `======================================================================
       SMART ACADEMIC TIMETABLE - GENERATION ERROR REPORT             
======================================================================

Date & Time:       <?php echo date('Y-m-d H:i:s'); ?>
Status:            FAILED
Academic Program:  <?php echo addslashes($err_meta['program_name'] ?? 'N/A'); ?>
Section:           <?php echo addslashes($err_meta['section_name'] ?? 'N/A'); ?>
Academic Session:  <?php echo addslashes($err_meta['session_name'] ?? 'N/A'); ?>

Error Message:
<?php echo addslashes($err_msg); ?>

----------------------------------------------------------------------
DETAILS:
----------------------------------------------------------------------
<?php 
if (!empty($err_details) && is_array($err_details)) {
    foreach ($err_details as $i => $item) {
        echo ($i + 1) . ". Course Code: " . addslashes($item['course_code'] ?? 'N/A') . "\n";
        if (!empty($item['course_name'])) echo "   Course Title: " . addslashes($item['course_name']) . "\n";
        echo "   Reason/Issue: " . addslashes($item['reason'] ?? 'Error') . "\n\n";
    }
} else {
    echo "No further course breakdown.\n";
}
?>
======================================================================
Report generated automatically by Smart Timetable Management System
`;
                downloadTextFile("TT_Error_<?php echo preg_replace('/[^A-Za-z0-9_-]/', '_', $err_meta['section_name'] ?? 'Section'); ?>_<?php echo date('Ymd_His'); ?>.txt", reportContent);
            }
        </script>
    <?php endif; ?>

    <!-- GENERATOR FORM CARD -->
    <div class="card shadow-sm border-0 col-md-12 mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Generate Timetable</h5>
        </div>

        <div class="card-body p-4">
            <form method="POST" action="automatic_timetable.php" onsubmit="return confirm('Generate timetable for this section? Existing entries for this section in the selected session will be replaced.');">
                <input type="hidden" name="program_id" id="program_id" value="">

                <div class="mb-3">
                    <label for="session_id" class="form-label fw-semibold">Select Session (Active Students Only):</label>
                    <select name="session_id" id="session_id" class="form-select" required>
                        <option value="">-- Select Academic Session --</option>
                        <?php if ($session_result && mysqli_num_rows($session_result) > 0): ?>
                            <?php while ($session = mysqli_fetch_assoc($session_result)): ?>
                                <option value="<?php echo (int)$session['session_id']; ?>">
                                    <?php echo htmlspecialchars($session['session_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="section_id" class="form-label fw-semibold">Select Section (Active Students Only):</label>
                    <select name="section_id" id="section_id" class="form-select" required>
                        <option value="">-- Select Section --</option>
                        <?php if ($section_result && mysqli_num_rows($section_result) > 0): ?>
                            <?php while ($sec = mysqli_fetch_assoc($section_result)): ?>
                                <option value="<?php echo (int)$sec['section_id']; ?>" data-session="<?php echo (int)$sec['session_id']; ?>" data-program="<?php echo (int)$sec['program_id']; ?>">
                                    <?php echo htmlspecialchars($sec['program_name'] . " - Section " . $sec['section_name'] . " (" . $sec['student_capacity'] . " Students)"); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <button type="submit" name="generate_timetable" class="btn btn-success px-4 btn-lg">
                    ⚙ Run & Generate Timetable
                </button>

                <a href="timetable.php" class="btn btn-outline-secondary px-4 btn-lg ms-2">
                    View Timetable
                </a>
            </form>
        </div>
    </div>

    <?php
    $history_rows = [];
    if ($history_result && mysqli_num_rows($history_result) > 0) {
        while ($row = mysqli_fetch_assoc($history_result)) {
            $history_rows[] = $row;
        }
    }
    ?>

    <!-- GENERATION HISTORY & LOGS TABLE (tt_log) -->
    <div id="tt_history" class="card shadow-sm border-0 col-md-12">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">📜 Timetable Generation History & Error Logs (<code class="text-warning">tt_log</code>)</h5>
            <?php if (!empty($history_rows)): ?>
                <form method="POST" action="automatic_timetable.php" onsubmit="return confirm('Are you sure you want to clear ALL generation logs history?');" class="m-0">
                    <button type="submit" name="clear_all_logs" class="btn btn-outline-danger btn-sm">
                        🗑️ Clear All Logs
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card-body p-0">
            <?php if (!empty($history_rows)): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 60px;">ID</th>
                                <th>Date & Time</th>
                                <th>Section & Program</th>
                                <th>Session</th>
                                <th>Status</th>
                                <th>Generated</th>
                                <th>Summary Message</th>
                                <th style="width: 220px;" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history_rows as $log): ?>
                                <?php 
                                    $displayStatus = $log['status'];
                                    if ($displayStatus === '0' || $displayStatus === '') {
                                        if ((int)$log['total_generated'] === 0) {
                                            $displayStatus = 'Failed';
                                        } elseif (stripos((string)$log['message'], 'limitations') !== false) {
                                            $displayStatus = 'Warning';
                                        } else {
                                            $displayStatus = 'Success';
                                        }
                                    }

                                    $statusClass = 'bg-secondary';
                                    if ($displayStatus === 'Success') $statusClass = 'bg-success';
                                    elseif ($displayStatus === 'Warning') $statusClass = 'bg-warning text-dark';
                                    elseif ($displayStatus === 'Failed') $statusClass = 'bg-danger';
                                ?>
                                <tr>
                                    <td><strong>#<?php echo (int)$log['log_id']; ?></strong></td>
                                    <td>
                                        <small class="text-muted d-block"><?php echo date('d-M-Y', strtotime($log['created_at'])); ?></small>
                                        <small class="fw-semibold"><?php echo date('h:i:s A', strtotime($log['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($log['section_name'] ?: 'N/A'); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['program_name'] ?: ''); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['session_name'] ?: 'N/A'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $statusClass; ?> px-2 py-1">
                                            <?php echo htmlspecialchars($displayStatus); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo (int)$log['total_generated']; ?> entries
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 280px;" title="<?php echo htmlspecialchars($log['message']); ?>">
                                            <?php echo htmlspecialchars($log['message']); ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#logModal<?php echo (int)$log['log_id']; ?>" title="View Details">
                                                🔍 Details
                                            </button>
                                            <a href="automatic_timetable.php?action=download_log&log_id=<?php echo (int)$log['log_id']; ?>" class="btn btn-outline-dark btn-sm" title="Download Report">
                                                📥
                                            </a>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printModalContent('logModalBody<?php echo (int)$log['log_id']; ?>', 'Log #<?php echo (int)$log['log_id']; ?> Generation Report')" title="Print">
                                                🖨️
                                            </button>
                                            <form method="POST" action="automatic_timetable.php" onsubmit="return confirm('Delete this log entry?');" class="d-inline m-0">
                                                <input type="hidden" name="log_id" value="<?php echo (int)$log['log_id']; ?>">
                                                <button type="submit" name="delete_log" class="btn btn-outline-danger btn-sm" title="Delete Log">
                                                    🗑️
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-4 text-center text-muted">
                    <p class="mb-0">No timetable generation history logs recorded yet. Once a timetable is generated, its status and history will appear here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- LOG DETAIL MODALS (Rendered outside table/tbody to keep DOM structure valid) -->
    <?php foreach ($history_rows as $log): ?>
        <?php
            $displayStatus = $log['status'];
            if ($displayStatus === '0' || $displayStatus === '') {
                if ((int)$log['total_generated'] === 0) {
                    $displayStatus = 'Failed';
                } elseif (stripos((string)$log['message'], 'limitations') !== false) {
                    $displayStatus = 'Warning';
                } else {
                    $displayStatus = 'Success';
                }
            }

            $statusClass = 'bg-secondary';
            if ($displayStatus === 'Success') $statusClass = 'bg-success';
            elseif ($displayStatus === 'Warning') $statusClass = 'bg-warning text-dark';
            elseif ($displayStatus === 'Failed') $statusClass = 'bg-danger';

            $detailsArr = json_decode((string)$log['details'], true);
            $hasStructuredDetails = is_array($detailsArr);
        ?>
        <div class="modal fade" id="logModal<?php echo (int)$log['log_id']; ?>" tabindex="-1" aria-labelledby="logModalLabel<?php echo (int)$log['log_id']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title" id="logModalLabel<?php echo (int)$log['log_id']; ?>">
                            Log #<?php echo (int)$log['log_id']; ?> - <?php echo htmlspecialchars($log['section_name'] ?: 'Section'); ?>
                            <span class="badge <?php echo $statusClass; ?> ms-2"><?php echo htmlspecialchars($displayStatus); ?></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="logModalBody<?php echo (int)$log['log_id']; ?>">
                        <div class="row g-2 mb-3 pb-2 border-bottom">
                            <div class="col-md-6">
                                <strong>Academic Program:</strong> <?php echo htmlspecialchars($log['program_name'] ?: 'N/A'); ?><br>
                                <strong>Section:</strong> <?php echo htmlspecialchars($log['section_name'] ?: 'N/A'); ?><br>
                                <strong>Session:</strong> <?php echo htmlspecialchars($log['session_name'] ?: 'N/A'); ?>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <strong>Date & Time:</strong> <?php echo htmlspecialchars($log['created_at']); ?><br>
                                <strong>Generated Entries:</strong> <span class="badge bg-success"><?php echo (int)$log['total_generated']; ?></span><br>
                                <?php if (!empty($log['admin_name'])): ?>
                                    <strong>Generated By:</strong> <?php echo htmlspecialchars($log['admin_name']); ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6 class="fw-bold">Summary Message:</h6>
                            <div class="p-2 bg-light rounded border">
                                <?php echo htmlspecialchars($log['message']); ?>
                            </div>
                        </div>

                        <h6 class="fw-bold">Breakdown & Details:</h6>
                        <?php if ($hasStructuredDetails): ?>
                            <div class="table-responsive border rounded">
                                <table class="table table-sm table-striped mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 40px;">#</th>
                                            <th>Course Code</th>
                                            <th>Course Name</th>
                                            <th>Reason / Detail</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($detailsArr as $k => $item): ?>
                                            <tr>
                                                <td><?php echo $k + 1; ?></td>
                                                <?php if (is_array($item)): ?>
                                                    <td><strong><?php echo htmlspecialchars($item['course_code'] ?? 'N/A'); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($item['course_name'] ?? 'N/A'); ?></td>
                                                    <td class="text-danger-emphasis"><?php echo htmlspecialchars($item['reason'] ?? 'Not scheduled'); ?></td>
                                                <?php else: ?>
                                                    <td><strong>-</strong></td>
                                                    <td>-</td>
                                                    <td class="text-danger-emphasis"><?php echo htmlspecialchars((string)$item); ?></td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <pre class="bg-light p-3 rounded border" style="white-space: pre-wrap; font-size: 13px;"><?php echo htmlspecialchars($log['details'] ?: 'No further breakdown recorded.'); ?></pre>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printModalContent('logModalBody<?php echo (int)$log['log_id']; ?>', 'Log #<?php echo (int)$log['log_id']; ?> Report')">
                            🖨️ Print Report
                        </button>
                        <a href="automatic_timetable.php?action=download_log&log_id=<?php echo (int)$log['log_id']; ?>" class="btn btn-dark btn-sm">
                            📥 Download (.txt)
                        </a>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

</div>

<!-- JAVASCRIPT FOR DYNAMIC FILTERING, PERSISTENT REPORT PRINTING & DOWNLOADING -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const sessionSelect = document.getElementById("session_id");
        const sectionSelect = document.getElementById("section_id");
        const programInput = document.getElementById("program_id");

        if (!sessionSelect || !sectionSelect) return;

        function syncProgramId() {
            if (!programInput) return;
            const selectedOption = sectionSelect.options[sectionSelect.selectedIndex];
            programInput.value = (selectedOption && selectedOption.dataset.program) ? selectedOption.dataset.program : "";
        }

        function filterSections() {
            const selectedSession = sessionSelect.value;
            const options = sectionSelect.querySelectorAll("option[data-session]");

            options.forEach(function(option) {
                if (selectedSession === "" || option.dataset.session === selectedSession) {
                    option.hidden = false;
                } else {
                    option.hidden = true;
                }
            });
            sectionSelect.value = "";
            syncProgramId();
        }

        sessionSelect.addEventListener("change", filterSections);
        sectionSelect.addEventListener("change", syncProgramId);
        filterSections();
    });

    // Helper to download text file from memory
    function downloadTextFile(filename, text) {
        const element = document.createElement('a');
        element.setAttribute('href', 'data:text/plain;charset=utf-8,' + encodeURIComponent(text));
        element.setAttribute('download', filename);
        element.style.display = 'none';
        document.body.appendChild(element);
        element.click();
        document.body.removeChild(element);
    }

    // Helper to print report nicely
    function printAlertReport(elementId, title) {
        const el = document.getElementById(elementId);
        if (!el) return;

        const clone = el.cloneNode(true);
        clone.querySelectorAll('button, a, .btn-close, .no-print').forEach(node => node.remove());

        const printWindow = window.open('', '_blank', 'width=850,height=650');
        if (!printWindow) {
            window.print();
            return;
        }

        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>${title}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body { padding: 30px; font-family: Arial, sans-serif; color: #222; }
                    .report-header { border-bottom: 2px solid #222; margin-bottom: 20px; padding-bottom: 10px; }
                    .report-footer { margin-top: 30px; border-top: 1px solid #ccc; padding-top: 10px; font-size: 12px; color: #555; }
                    table th { background-color: #f8f9fa !important; }
                </style>
            </head>
            <body>
                <div class="report-header">
                    <h3 class="fw-bold mb-1">Smart Academic Timetable Management System</h3>
                    <h5 class="text-secondary mb-1">${title}</h5>
                    <small class="text-muted">Printed on: ${new Date().toLocaleString()}</small>
                </div>
                <div>${clone.innerHTML}</div>
                <div class="report-footer text-center">
                    Official Timetable Generation Report - Smart Academic Timetable System
                </div>
                <script>
                    window.onload = function() {
                        window.focus();
                        window.print();
                    };
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }

    // Helper to print modal content
    function printModalContent(modalBodyId, title) {
        const el = document.getElementById(modalBodyId);
        if (!el) return;

        const clone = el.cloneNode(true);
        const printWindow = window.open('', '_blank', 'width=850,height=650');
        if (!printWindow) {
            window.print();
            return;
        }

        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>${title}</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body { padding: 30px; font-family: Arial, sans-serif; color: #222; }
                    .report-header { border-bottom: 2px solid #222; margin-bottom: 20px; padding-bottom: 10px; }
                    .report-footer { margin-top: 30px; border-top: 1px solid #ccc; padding-top: 10px; font-size: 12px; color: #555; }
                    table th { background-color: #f8f9fa !important; }
                </style>
            </head>
            <body>
                <div class="report-header">
                    <h3 class="fw-bold mb-1">Smart Academic Timetable Management System</h3>
                    <h5 class="text-secondary mb-1">${title}</h5>
                    <small class="text-muted">Printed on: ${new Date().toLocaleString()}</small>
                </div>
                <div>${clone.innerHTML}</div>
                <div class="report-footer text-center">
                    Official Timetable Generation Report - Smart Academic Timetable System
                </div>
                <script>
                    window.onload = function() {
                        window.focus();
                        window.print();
                    };
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
