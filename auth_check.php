<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkAdminAuth() {
    if (!isset($_SESSION['admin_email']) && !isset($_SESSION['admin_id'])) {
        header("Location: ../admin/admin_login.php");
        exit();
    }
}

function checkTeacherAuth() {
    if (!isset($_SESSION['teacher_account_id']) && !isset($_SESSION['teacher_id'])) {
        header("Location: ../teacher/login.php");
        exit();
    }
}

function checkStudentAuth() {
    if (!isset($_SESSION['student_id'])) {
        header("Location: ../student/login.php");
        exit();
    }
}

function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>