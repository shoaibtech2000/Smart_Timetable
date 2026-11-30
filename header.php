<?php
$assets_dir = (file_exists(__DIR__ . '/../assets/css/style.css')) ? '../' : './';
$script_uri = $_SERVER['PHP_SELF'] ?? '';
$portal_role = '';
if (strpos($script_uri, '/admin/') !== false) {
    $portal_role = 'admin';
} elseif (strpos($script_uri, '/teacher/') !== false) {
    $portal_role = 'teacher';
} elseif (strpos($script_uri, '/student/') !== false) {
    $portal_role = 'student';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Smart Academic Timetable Management System</title>

    <!-- Theme Inline Script (Page load hone se pehle check karega flicker prevent karne ke liye) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Main Project Base CSS -->
    <link rel="stylesheet" href="<?php echo $assets_dir; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $assets_dir; ?>assets/css/timetable.css">

    <!-- Modular Role Specific CSS -->
    <?php if ($portal_role === 'admin'): ?>
        <link rel="stylesheet" href="<?php echo $assets_dir; ?>assets/css/admin.css">
    <?php elseif ($portal_role === 'teacher'): ?>
        <link rel="stylesheet" href="<?php echo $assets_dir; ?>assets/css/teacher.css">
    <?php elseif ($portal_role === 'student'): ?>
        <link rel="stylesheet" href="<?php echo $assets_dir; ?>assets/css/student.css">
    <?php endif; ?>
</head>
