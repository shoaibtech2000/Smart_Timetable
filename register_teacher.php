<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../includes/config.php";


/*
|--------------------------------------------------------------------------
| COMMON ADMIN FILES
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";


$message = "";
$error = "";


/*
|--------------------------------------------------------------------------
| ADD TEACHER ACCOUNT
|--------------------------------------------------------------------------
*/

if (isset($_POST['save_teacher'])) {

    $faculty_id = intval($_POST['faculty_id'] ?? 0);
    $email      = trim($_POST['email'] ?? '');
    $password   = trim($_POST['password'] ?? '');
    $status     = isset($_POST['status']) ? 1 : 0;


    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    if ($faculty_id <= 0 || $email === "" || $password === "") {

        $error = "Please fill all required fields.";
    } else {

        $email    = mysqli_real_escape_string($conn, $email);
        $password = mysqli_real_escape_string($conn, $password);


        /*
        |--------------------------------------------------------------------------
        | Check Duplicate Email
        |--------------------------------------------------------------------------
        */

        $check_query = "
            SELECT teacher_account_id 
            FROM teacher_accounts 
            WHERE email = '$email' 
            LIMIT 1
        ";

        $check_result = mysqli_query($conn, $check_query);


        if ($check_result && mysqli_num_rows($check_result) > 0) {

            $error = "Teacher email already exists.";
        } else {


            /*
            |--------------------------------------------------------------------------
            | Insert Teacher Account
            |--------------------------------------------------------------------------
            */

            $plain_password = $password; // Store password as plain text
            $stmt_ins = mysqli_prepare($conn, "
                INSERT INTO teacher_accounts
                (faculty_id, email, password, status)
                VALUES (?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param($stmt_ins, "issi", $faculty_id, $email, $plain_password, $status);
            $insert_result = mysqli_stmt_execute($stmt_ins);

            if ($insert_result) {
                $message = "Teacher account registered successfully.";
            } else {
                $error = "Unable to register teacher account: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_ins);
        }
    }
}


/*
|--------------------------------------------------------------------------
| UPDATE TEACHER ACCOUNT
|--------------------------------------------------------------------------
*/

if (isset($_POST['update_teacher'])) {

    $teacher_account_id = intval($_POST['teacher_account_id'] ?? 0);
    $faculty_id         = intval($_POST['faculty_id'] ?? 0);
    $email              = trim($_POST['email'] ?? '');
    $password           = trim($_POST['password'] ?? '');
    $status             = isset($_POST['status']) ? 1 : 0;


    if ($teacher_account_id <= 0 || $faculty_id <= 0 || $email === "" || $password === "") {

        $error = "Please fill all fields for update.";
    } else {

        $email    = mysqli_real_escape_string($conn, $email);
        $password = mysqli_real_escape_string($conn, $password);


        $plain_password = $password; // Store password as plain text
        $stmt_up = mysqli_prepare($conn, "
            UPDATE teacher_accounts
            SET
                faculty_id = ?,
                email = ?,
                password = ?,
                status = ?
            WHERE teacher_account_id = ?
        ");
        mysqli_stmt_bind_param($stmt_up, "issii", $faculty_id, $email, $plain_password, $status, $teacher_account_id);
        $update_result = mysqli_stmt_execute($stmt_up);

        if ($update_result) {
            $message = "Teacher account updated successfully.";
        } else {
            $error = "Unable to update teacher account: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt_up);
    }
}


/*
|--------------------------------------------------------------------------
| DELETE TEACHER ACCOUNT
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $teacher_account_id = intval($_GET['delete']);


    if ($teacher_account_id > 0) {

        $delete_query = "
            DELETE FROM teacher_accounts
            WHERE teacher_account_id = $teacher_account_id
        ";


        $delete_result = mysqli_query($conn, $delete_query);


        if ($delete_result) {

            $message = "Teacher account deleted successfully.";
        } else {

            $error = "Unable to delete teacher account: " . mysqli_error($conn);
        }
    }
}


/*
|--------------------------------------------------------------------------
| FETCH FACULTY (FOR DROPDOWN LIST)
|--------------------------------------------------------------------------
*/

$faculty_query = "
    SELECT
        faculty_id,
        faculty_name
    FROM faculty
    ORDER BY faculty_name ASC
";

$faculty_list = mysqli_query($conn, $faculty_query);


/*
|--------------------------------------------------------------------------
| FETCH TEACHER ACCOUNTS (WITH FACULTY NAME JOIN)
|--------------------------------------------------------------------------
*/

$teachers_query = "
    SELECT
        ta.teacher_account_id,
        ta.faculty_id,
        ta.email,
        ta.password,
        ta.status,
        f.faculty_name
    FROM teacher_accounts ta
    INNER JOIN faculty f
        ON ta.faculty_id = f.faculty_id
    ORDER BY ta.teacher_account_id DESC
";

$teachers = mysqli_query($conn, $teachers_query);

?>


<!--
========================================================================
TEACHER ACCOUNT MANAGEMENT CONTENT
========================================================================
-->

<div class="container-fluid px-3 px-md-4 py-4">


    <!--
    --------------------------------------------------------------------
    PAGE HEADER
    --------------------------------------------------------------------
    -->

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">
                Register New Teacher Account
            </h2>

            <p class="text-muted mb-0">
                Manage teacher login details and portal access permissions.
            </p>

        </div>


        <!-- CSV IMPORT -->

        <div class="mt-3 mt-md-0">

            <a
                href="register_teacher_import.php"
                class="btn btn-success">

                📥 Import Teacher Accounts CSV

            </a>

        </div>


        

    </div>



    <!--
    --------------------------------------------------------------------
    ALERTS
    --------------------------------------------------------------------
    -->

    <?php if ($message !== ""): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            <?php echo htmlspecialchars($message); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <?php echo htmlspecialchars($error); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>



    <!--
    ====================================================================
    REGISTER NEW TEACHER
    ====================================================================
    -->

    <div class="card shadow-sm mb-4">


        <!-- CARD HEADER -->

        <div class="card-header">

            <h5 class="mb-0">
                Register New Teacher
            </h5>

        </div>


        <!-- CARD BODY -->

        <div class="card-body">


            <form method="POST" action="">


                <div class="row">


                    <!--
                    ----------------------------------------------------
                    FACULTY NAME DROPDOWN
                    ----------------------------------------------------
                    -->

                    <div class="col-md-4 mb-3">

                        <label for="faculty_id" class="form-label">

                            Faculty Name

                        </label>

                        <select name="faculty_id" id="faculty_id" class="form-select" required>

                            <option value="">
                                Select Faculty
                            </option>

                            <?php
                            if ($faculty_list && mysqli_num_rows($faculty_list) > 0):
                                // Reset pointer for dropdown
                                mysqli_data_seek($faculty_list, 0);
                                while ($fac = mysqli_fetch_assoc($faculty_list)):
                            ?>

                                    <option value="<?php echo $fac['faculty_id']; ?>">

                                        <?php echo htmlspecialchars($fac['faculty_name']); ?>

                                    </option>

                            <?php
                                endwhile;
                            endif;
                            ?>

                        </select>

                    </div>



                    <!--
                    ----------------------------------------------------
                    EMAIL
                    ----------------------------------------------------
                    -->

                    <div class="col-md-4 mb-3">

                        <label for="email" class="form-label">

                            Email Address

                        </label>

                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control"
                            placeholder="teacher@example.com"
                            required>

                    </div>



                    <!--
                    ----------------------------------------------------
                    PASSWORD
                    ----------------------------------------------------
                    -->

                    <div class="col-md-4 mb-3">

                        <label for="password" class="form-label">

                            Password

                        </label>

                        <input
                            type="text"
                            name="password"
                            id="password"
                            class="form-control"
                            placeholder="Enter password"
                            required>

                    </div>


                    <!--
                    ----------------------------------------------------
                    STATUS
                    ----------------------------------------------------
                    -->

                    <div class="col-md-12 mb-3">

                        <div class="form-check form-switch">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="status"
                                id="status"
                                checked>

                            <label class="form-check-label fw-semibold" for="status">

                                Active Status

                            </label>

                        </div>

                    </div>


                </div>



                <!--
                --------------------------------------------------------
                ADD BUTTON
                --------------------------------------------------------
                -->

                <button type="submit" name="save_teacher" class="btn btn-primary">

                    <i class="fas fa-user-plus"></i>

                    Register Teacher

                </button>


            </form>

        </div>

    </div>



    <!--
    ====================================================================
    TEACHER LIST
    ====================================================================
    -->

    <div class="card shadow-sm">


        <!-- CARD HEADER -->

        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

            <h5 class="mb-0">
                <i class="bi bi-people-fill text-primary me-2"></i>Registered Teachers List
            </h5>
            <input type="text" id="searchTeacherList" class="form-control form-control-sm" placeholder="🔍 Search by Faculty Name..." style="max-width:280px;" oninput="filterTeacherTable()">

        </div>


        <!-- CARD BODY -->

        <div class="card-body p-0">


            <div class="table-responsive">


                <table class="table table-bordered table-hover align-middle mb-0" id="teacherAccountsTable">

                    <thead>

                        <tr>

                            <th>
                                #
                            </th>

                            <th>
                                Faculty Name
                            </th>

                            <th>
                                Email Address
                            </th>

                            <th>
                                Password
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php

                        $count = 1;

                        if ($teachers && mysqli_num_rows($teachers) > 0):

                            while ($teacher = mysqli_fetch_assoc($teachers)):

                        ?>


                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?php echo $count++; ?>

                                    </td>



                                    <!-- FACULTY NAME -->

                                    <td>

                                        <strong>
                                            <?php echo htmlspecialchars($teacher['faculty_name']); ?>
                                        </strong>

                                    </td>



                                    <!-- EMAIL -->

                                    <td>

                                        <?php echo htmlspecialchars($teacher['email']); ?>

                                    </td>



                                    <!-- PASSWORD -->

                                    <td>

                                        <code><?php echo htmlspecialchars($teacher['password']); ?></code>

                                    </td>



                                    <!-- STATUS -->

                                    <td>

                                        <?php if ($teacher['status'] == 1): ?>

                                            <span class="badge bg-success">Active</span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">Inactive</span>

                                        <?php endif; ?>

                                    </td>



                                    <!-- ACTION -->

                                    <td>

                                        <!-- EDIT BUTTON (MODAL) -->

                                        <button
                                            type="button"
                                            class="btn btn-warning btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editModal<?php echo $teacher['teacher_account_id']; ?>">

                                            <i class="fas fa-edit"></i> Edit

                                        </button>


                                        <!-- DELETE BUTTON -->

                                        <a
                                            href="register_teacher.php?delete=<?php echo $teacher['teacher_account_id']; ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="
                                                return confirm(
                                                    'Are you sure you want to delete this teacher account?'
                                                );
                                            ">

                                            <i class="fas fa-trash"></i> Delete

                                        </a>


                                        <!--
                                        ================================================
                                        EDIT MODAL FOR TEACHER
                                        ================================================
                                        -->

                                        <div class="modal fade" id="editModal<?php echo $teacher['teacher_account_id']; ?>" tabindex="-1" aria-hidden="true">

                                            <div class="modal-dialog modal-dialog-centered">

                                                <div class="modal-content">

                                                    <form method="POST" action="">

                                                        <div class="modal-header">

                                                            <h5 class="modal-title">

                                                                Edit Teacher Account

                                                            </h5>

                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

                                                        </div>

                                                        <div class="modal-body">

                                                            <input type="hidden" name="teacher_account_id" value="<?php echo $teacher['teacher_account_id']; ?>">

                                                            <!-- FACULTY SELECT -->

                                                            <div class="mb-3 text-start">

                                                                <label class="form-label">Faculty Name</label>

                                                                <select name="faculty_id" class="form-select" required>

                                                                    <option value="">Select Faculty</option>

                                                                    <?php
                                                                    if ($faculty_list && mysqli_num_rows($faculty_list) > 0):
                                                                        mysqli_data_seek($faculty_list, 0);
                                                                        while ($fac = mysqli_fetch_assoc($faculty_list)):
                                                                    ?>

                                                                            <option
                                                                                value="<?php echo $fac['faculty_id']; ?>"
                                                                                <?php echo ($fac['faculty_id'] == $teacher['faculty_id']) ? 'selected' : ''; ?>>

                                                                                <?php echo htmlspecialchars($fac['faculty_name']); ?>

                                                                            </option>

                                                                    <?php
                                                                        endwhile;
                                                                    endif;
                                                                    ?>

                                                                </select>

                                                            </div>

                                                            <!-- EMAIL -->

                                                            <div class="mb-3 text-start">

                                                                <label class="form-label">Email Address</label>

                                                                <input
                                                                    type="email"
                                                                    name="email"
                                                                    class="form-control"
                                                                    value="<?php echo htmlspecialchars($teacher['email']); ?>"
                                                                    required>

                                                            </div>

                                                            <!-- PASSWORD -->

                                                            <div class="mb-3 text-start">

                                                                <label class="form-label">Password</label>

                                                                <input
                                                                    type="text"
                                                                    name="password"
                                                                    class="form-control"
                                                                    value="<?php echo htmlspecialchars($teacher['password']); ?>"
                                                                    required>

                                                            </div>

                                                            <!-- STATUS -->

                                                            <div class="mb-3 text-start form-check form-switch">

                                                                <input
                                                                    class="form-check-input"
                                                                    type="checkbox"
                                                                    name="status"
                                                                    id="statusModal<?php echo $teacher['teacher_account_id']; ?>"
                                                                    <?php echo ($teacher['status'] == 1) ? 'checked' : ''; ?>>

                                                                <label class="form-check-label" for="statusModal<?php echo $teacher['teacher_account_id']; ?>">

                                                                    Active Account

                                                                </label>

                                                            </div>

                                                        </div>

                                                        <div class="modal-footer">

                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

                                                            <button type="submit" name="update_teacher" class="btn btn-primary">Save Changes</button>

                                                        </div>

                                                    </form>

                                                </div>

                                            </div>

                                        </div>

                                    </td>


                                </tr>


                            <?php

                            endwhile;

                        else:

                            ?>


                            <tr>

                                <td colspan="6" class="text-center text-muted py-4">

                                    No teacher accounts found.

                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>

                </table>

            </div>

            <!-- Teacher Table Pagination -->
            <div id="teacherPagination" class="d-flex justify-content-between align-items-center px-3 py-2 border-top flex-wrap gap-2" style="position:sticky;bottom:0;background:#fff;z-index:2;">
                <small class="text-muted" id="teacherPagInfo"></small>
                <nav><ul class="pagination pagination-sm mb-0" id="teacherPagNav"></ul></nav>
            </div>

        </div>

    </div>


</div>



<script>
// ================================================================
// Teacher List: Search + Pagination
// ================================================================
const TEACHER_PER_PAGE = 10;
let teacherCurrentPage = 1;
let teacherFilteredRows = [];

function filterTeacherTable() {
    const q = (document.getElementById('searchTeacherList').value || '').toLowerCase();
    const rows = Array.from(document.querySelectorAll('#teacherAccountsTable tbody tr'));
    teacherFilteredRows = rows.filter(row => {
        const name = (row.querySelector('td:nth-child(2)')?.textContent || '').toLowerCase();
        const email = (row.querySelector('td:nth-child(3)')?.textContent || '').toLowerCase();
        const match = name.includes(q) || email.includes(q);
        row.style.display = 'none';
        return match;
    });
    teacherCurrentPage = 1;
    renderTeacherPage();
}

function renderTeacherPage() {
    const total = teacherFilteredRows.length;
    const totalPages = Math.max(1, Math.ceil(total / TEACHER_PER_PAGE));
    if (teacherCurrentPage > totalPages) teacherCurrentPage = totalPages;
    const start = (teacherCurrentPage - 1) * TEACHER_PER_PAGE;
    const end = start + TEACHER_PER_PAGE;

    teacherFilteredRows.forEach((row, i) => {
        row.style.display = (i >= start && i < end) ? '' : 'none';
    });

    // Info text
    const infoEl = document.getElementById('teacherPagInfo');
    if (infoEl) infoEl.textContent = total > 0
        ? `Showing ${start + 1}–${Math.min(end, total)} of ${total} records`
        : 'No records found';

    // Pagination buttons
    const nav = document.getElementById('teacherPagNav');
    if (!nav) return;
    nav.innerHTML = '';
    if (totalPages <= 1) return;

    const makeBtn = (label, page, active, disabled) => {
        const li = document.createElement('li');
        li.className = 'page-item' + (active ? ' active' : '') + (disabled ? ' disabled' : '');
        const a = document.createElement('a');
        a.className = 'page-link';
        a.href = '#';
        a.innerHTML = label;
        a.addEventListener('click', e => { e.preventDefault(); if (!disabled) { teacherCurrentPage = page; renderTeacherPage(); } });
        li.appendChild(a);
        return li;
    };

    nav.appendChild(makeBtn('&laquo;', teacherCurrentPage - 1, false, teacherCurrentPage === 1));
    for (let p = 1; p <= totalPages; p++) {
        if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - teacherCurrentPage) > 1) {
            if (p === 3 || p === totalPages - 2) { const li = document.createElement('li'); li.className='page-item disabled'; li.innerHTML='<span class="page-link">…</span>'; nav.appendChild(li); }
            continue;
        }
        nav.appendChild(makeBtn(p, p, p === teacherCurrentPage, false));
    }
    nav.appendChild(makeBtn('&raquo;', teacherCurrentPage + 1, false, teacherCurrentPage === totalPages));
}

// Init on page load
document.addEventListener('DOMContentLoaded', () => {
    teacherFilteredRows = Array.from(document.querySelectorAll('#teacherAccountsTable tbody tr'));
    renderTeacherPage();
});
</script>



<?php

/*
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../includes/footer.php";

?>