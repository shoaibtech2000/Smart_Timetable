<?php
// Active page ka naam nikalne ke liye
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- =========================
     ADMIN SIDEBAR
========================= -->

<div class="sidebar">

    <!-- MAIN MENU -->
    <div class="sidebar-section-title">
        MAIN MENU
    </div>

    <a href="dashboard.php" class="sidebar-link <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        📊 Dashboard
    </a>


    <!-- STEP 1: ACADEMIC SETUP -->
    <div class="sidebar-section-title">
        ACADEMIC SETUP
    </div>

    <a href="program.php" class="sidebar-link <?= ($current_page == 'program.php') ? 'active' : ''; ?>">
        🎓 Program Management
    </a>

    <a href="session.php" class="sidebar-link <?= ($current_page == 'session.php') ? 'active' : ''; ?>">
        📅 Session Management
    </a>

    <a href="section.php" class="sidebar-link <?= ($current_page == 'section.php') ? 'active' : ''; ?>">
        🏫 Section Management
    </a>

    <a href="course.php" class="sidebar-link <?= ($current_page == 'course.php') ? 'active' : ''; ?>">
        📚 Course Management
    </a>

    <a href="timeslot.php" class="sidebar-link <?= ($current_page == 'timeslot.php') ? 'active' : ''; ?>">
        ⏰ Time Slot Management
    </a>

    <a href="room.php" class="sidebar-link <?= ($current_page == 'room.php') ? 'active' : ''; ?>">
        🚪 Room Management
    </a>


    <!-- STEP 2: USERS & REGISTRATION -->
    <div class="sidebar-section-title">
        USERS & REGISTRATION
    </div>

    <a href="faculty.php" class="sidebar-link <?= ($current_page == 'faculty.php') ? 'active' : ''; ?>">
        👨‍🏫 Faculty Management
    </a>

    <a href="register_teacher.php" class="sidebar-link <?= ($current_page == 'register_teacher.php') ? 'active' : ''; ?>">
        ➕ Register New Teacher
    </a>

    <a href="student.php" class="sidebar-link <?= ($current_page == 'student.php') ? 'active' : ''; ?>">
        👨‍🎓 Student Management
    </a>

    <a href="register_student.php" class="sidebar-link <?= ($current_page == 'register_student.php') ? 'active' : ''; ?>">
        ➕ Register New Student
    </a>


    <!-- STEP 3: MAPPING & ALLOCATIONS -->
    <div class="sidebar-section-title">
        MAPPING & ALLOCATIONS
    </div>

    <a href="sos.php" class="sidebar-link <?= ($current_page == 'sos.php') ? 'active' : ''; ?>">
        📖 SOS Management
    </a>

    <a href="teacher_allocation.php" class="sidebar-link <?= ($current_page == 'teacher_allocation.php') ? 'active' : ''; ?>">
        👨‍🏫 Teacher Allocation
    </a>

    <a href="teacher_availability.php" class="sidebar-link <?= ($current_page == 'teacher_availability.php') ? 'active' : ''; ?>">
        ⏱️ Teacher Availability
    </a>

    <a href="room_availability.php" class="sidebar-link <?= ($current_page == 'room_availability.php') ? 'active' : ''; ?>">
        🔑 Room Availability
    </a>


    <!-- STEP 4: TIMETABLE ENGINE -->
    <div class="sidebar-section-title">
        TIMETABLE ENGINE
    </div>

    <a href="automatic_timetable.php" class="sidebar-link <?= ($current_page == 'automatic_timetable.php') ? 'active' : ''; ?>">
        ⚡ Automatic Generator
    </a>

    <a href="timetable.php" class="sidebar-link <?= ($current_page == 'timetable.php') ? 'active' : ''; ?>">
        📅 View Section Timetable
    </a>

    <a href="teacher_timetable.php" class="sidebar-link <?= ($current_page == 'teacher_timetable.php') ? 'active' : ''; ?>">
        👨‍🏫 Teacher Timetable
    </a>


    <!-- STEP 5: EXAMINATION -->
    <div class="sidebar-section-title">
        EXAMINATION
    </div>

    <a href="results.php" class="sidebar-link <?= ($current_page == 'results.php') ? 'active' : ''; ?>">
        📝 Results Management
    </a>

</div>