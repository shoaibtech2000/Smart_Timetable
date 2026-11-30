<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . "/../includes/config.php";


/*
|--------------------------------------------------------------------------
| Teacher Login Check
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['teacher_account_id'])) {
    header("Location: login.php");
    exit();
}


$teacher_account_id = (int) $_SESSION['teacher_account_id'];


/*
|--------------------------------------------------------------------------
| Get Teacher Profile
|--------------------------------------------------------------------------
*/

$query = "
    SELECT
        ta.teacher_account_id,
        ta.faculty_id,
        ta.email,
        ta.status,
        f.faculty_name,
        f.designation
    FROM teacher_accounts ta
    INNER JOIN faculty f
        ON ta.faculty_id = f.faculty_id
    WHERE ta.teacher_account_id = $teacher_account_id
    LIMIT 1
";


$result = mysqli_query($conn, $query);


if (!$result) {
    die("Database Error: " . mysqli_error($conn));
}


if (mysqli_num_rows($result) !== 1) {

    session_destroy();

    header("Location: login.php");

    exit();
}


$teacher = mysqli_fetch_assoc($result);

$pwd_msg = "";
$pwd_err = "";

if (isset($_POST['change_password'])) {
    $current_pass = trim($_POST['current_password'] ?? '');
    $new_pass = trim($_POST['new_password'] ?? '');
    $confirm_pass = trim($_POST['confirm_password'] ?? '');

    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $pwd_err = "All password fields are required.";
    } elseif ($new_pass !== $confirm_pass) {
        $pwd_err = "New password and Confirm password do not match.";
    } elseif (strlen($new_pass) < 6) {
        $pwd_err = "New password must be at least 6 characters long.";
    } else {
        $chk_q = $conn->prepare("SELECT password FROM teacher_accounts WHERE teacher_account_id = ?");
        $chk_q->bind_param("i", $teacher_account_id);
        $chk_q->execute();
        $res = $chk_q->get_result();
        $db_pass = ($res && $row = $res->fetch_assoc()) ? $row['password'] : '';
        $chk_q->close();

        if (password_verify($current_pass, $db_pass) || $current_pass === $db_pass) {
            $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
            $up = $conn->prepare("UPDATE teacher_accounts SET password = ? WHERE teacher_account_id = ?");
            $up->bind_param("si", $hashed, $teacher_account_id);
            if ($up->execute()) {
                $pwd_msg = "Password updated successfully!";
            } else {
                $pwd_err = "Failed to update password.";
            }
            $up->close();
        } else {
            $pwd_err = "Current password is incorrect.";
        }
    }
}


/*
|--------------------------------------------------------------------------
| Teacher Data
|--------------------------------------------------------------------------
*/

$teacher_name = $teacher['faculty_name'];

$designation = !empty($teacher['designation'])
    ? $teacher['designation']
    : "Not Available";

$email = $teacher['email'];

$faculty_id = $teacher['faculty_id'];

$account_id = $teacher['teacher_account_id'];

$status = ((int)$teacher['status'] === 1)
    ? "Active"
    : "Inactive";

?>
<?php
require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/teacher_navbar.php";
require_once __DIR__ . "/../includes/teacher_sidebar.php";
?>
<div class="container-fluid px-3 px-md-4 py-4 bg-body">
    <div class="dashboard-container">


        <!-- Page Header -->

        <div
            class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2>

                    My Profile

                </h2>

                <p class="text-muted mb-0">

                    View your teacher account information

                </p>

            </div>


            <div>

                <span class="badge bg-primary px-3 py-2">

                    👨‍🏫 Teacher

                </span>

            </div>

        </div>



        <!-- =================================================
                 PROFILE
            ================================================== -->

        <div class="row g-4">


            <!-- =================================================
                     LEFT PROFILE CARD
                ================================================== -->

            <div class="col-lg-4">


                <div class="card shadow-sm border-0 h-100">


                    <div class="card-body text-center p-4">


                        <!-- Teacher Icon -->

                        <div
                            style="
                                    width:100px;
                                    height:100px;
                                    margin:0 auto 20px;
                                    border-radius:50%;
                                    background:#f1f3f5;
                                    display:flex;
                                    align-items:center;
                                    justify-content:center;
                                    font-size:48px;
                                ">

                            👨‍🏫

                        </div>


                        <!-- Teacher Name -->

                        <h4 class="fw-bold mb-1">

                            <?php

                            echo htmlspecialchars($teacher_name);

                            ?>

                        </h4>


                        <!-- Designation -->

                        <p class="text-muted mb-3">

                            <?php

                            echo htmlspecialchars($designation);

                            ?>

                        </p>


                        <!-- Account Status -->

                        <?php if ($status === "Active"): ?>

                            <span
                                class="badge bg-success px-3 py-2">

                                ● Active Account

                            </span>

                        <?php else: ?>

                            <span
                                class="badge bg-danger px-3 py-2">

                                ● Inactive Account

                            </span>

                        <?php endif; ?>


                    </div>

                </div>

            </div>



            <!-- =================================================
                     RIGHT INFORMATION CARD
                ================================================== -->

            <div class="col-lg-8">


                <div class="card shadow-sm border-0">


                    <div class="card-header bg-white py-3">

                        <h5 class="mb-0 fw-bold">

                            👤 Personal & Account Information

                        </h5>

                    </div>


                    <div class="card-body p-4">


                        <div class="row g-4">


                            <!-- Teacher Account ID -->

                            <div class="col-md-6">

                                <label class="text-muted small">

                                    Teacher Account ID

                                </label>

                                <div class="fw-semibold mt-1">

                                    #

                                    <?php

                                    echo htmlspecialchars($account_id);

                                    ?>

                                </div>

                            </div>



                            <!-- Faculty ID -->

                            <div class="col-md-6">

                                <label class="text-muted small">

                                    Faculty ID

                                </label>

                                <div class="fw-semibold mt-1">

                                    #

                                    <?php

                                    echo htmlspecialchars($faculty_id);

                                    ?>

                                </div>

                            </div>



                            <!-- Teacher Name -->

                            <div class="col-md-6">

                                <label class="text-muted small">

                                    Full Name

                                </label>

                                <div class="fw-semibold mt-1">

                                    <?php

                                    echo htmlspecialchars($teacher_name);

                                    ?>

                                </div>

                            </div>



                            <!-- Designation -->

                            <div class="col-md-6">

                                <label class="text-muted small">

                                    Designation

                                </label>

                                <div class="fw-semibold mt-1">

                                    <?php

                                    echo htmlspecialchars($designation);

                                    ?>

                                </div>

                            </div>



                            <!-- Email -->

                            <div class="col-md-12">

                                <label class="text-muted small">

                                    Email Address

                                </label>

                                <div class="fw-semibold mt-1">

                                    <?php

                                    echo htmlspecialchars($email);

                                    ?>

                                </div>

                            </div>



                            <!-- Account Status -->

                            <div class="col-md-6">

                                <label class="text-muted small">

                                    Account Status

                                </label>

                                <div class="mt-1">

                                    <?php if ($status === "Active"): ?>

                                        <span class="badge bg-success">

                                            Active

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-danger">

                                            Inactive

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>


                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- =================================================
                     CHANGE PASSWORD
                ================================================== -->
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0 fw-bold">🔒 Change Account Password</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($pwd_msg)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($pwd_msg); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pwd_err)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($pwd_err); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required placeholder="Current password">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Min 6 characters">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="6" placeholder="Re-enter password">
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary mt-3 px-4">
                        💾 Update Password
                    </button>
                </form>
            </div>
        </div>

        <!-- =================================================
                 INFORMATION NOTE
            ================================================== -->

        <div class="card shadow-sm border-0 mt-4">


            <div class="card-body p-4">


                <h5 class="fw-bold mb-2">

                    ℹ️ Profile Information

                </h5>


                <p class="text-muted mb-0">

                    This information is managed by the administrator.
                    If any information is incorrect, please contact
                    the system administrator.

                </p>


            </div>

        </div>


    </div>



</div>
<?php require_once __DIR__ . "/../includes/footer.php"; ?>