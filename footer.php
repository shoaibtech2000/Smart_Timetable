<?php
$assets_dir = (file_exists(__DIR__ . '/../assets/js/script.js')) ? '../' : './';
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
<!-- =====================================================
     FOOTER
====================================================== -->

<footer class="footer">
    Copyright © <?php echo date("Y"); ?> 
    Smart Academic Timetable Management System
</footer>


<!-- =====================================================
     BOOTSTRAP JS
====================================================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- =====================================================
     CUSTOM PROJECT CORE JS
====================================================== -->
<script src="<?php echo $assets_dir; ?>assets/js/script.js"></script>

<!-- =====================================================
     MODULAR ROLE SPECIFIC JS
====================================================== -->
<?php if ($portal_role === 'admin'): ?>
    <script src="<?php echo $assets_dir; ?>assets/js/admin.js"></script>
<?php elseif ($portal_role === 'teacher'): ?>
    <script src="<?php echo $assets_dir; ?>assets/js/teacher.js"></script>
<?php elseif ($portal_role === 'student'): ?>
    <script src="<?php echo $assets_dir; ?>assets/js/student.js"></script>
<?php endif; ?>
