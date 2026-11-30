<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();


// =====================================================
// ADMIN LOGIN CHECK
// =====================================================

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}


// =====================================================
// DATABASE CONNECTION
// =====================================================

require_once __DIR__ . "/../includes/config.php";


// =====================================================
// ADD SESSION
// =====================================================

if (isset($_POST['save_session'])) {

    $session_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['session_name'])
    );


    // Check duplicate session

    $check = mysqli_query(
        $conn,
        "SELECT * FROM session
         WHERE session_name='$session_name'"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Session Already Exists!');
                window.location='session.php';
              </script>";
    } else {

        $insert = mysqli_query(
            $conn,
            "INSERT INTO session (session_name)
             VALUES ('$session_name')"
        );


        if ($insert) {

            echo "<script>
                    alert('Session Added Successfully!');
                    window.location='session.php';
                  </script>";
        } else {

            echo "<script>
                    alert('Failed to Add Session!');
                    window.location='session.php';
                  </script>";
        }
    }

    exit();
}


// =====================================================
// UPDATE SESSION
// =====================================================

if (isset($_POST['update_session'])) {

    $session_id = (int) $_POST['session_id'];

    $session_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['session_name'])
    );


    // Check duplicate

    $check = mysqli_query(
        $conn,
        "SELECT * FROM session
         WHERE session_name='$session_name'
         AND session_id != $session_id"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Another Session with this name already exists!');
                window.location='session.php?edit=$session_id';
              </script>";
    } else {

        $update = mysqli_query(
            $conn,
            "UPDATE session
             SET session_name='$session_name'
             WHERE session_id=$session_id"
        );


        if ($update) {

            echo "<script>
                    alert('Session Updated Successfully!');
                    window.location='session.php';
                  </script>";
        } else {

            echo "<script>
                    alert('Failed to Update Session!');
                    window.location='session.php?edit=$session_id';
                  </script>";
        }
    }

    exit();
}


// =====================================================
// DELETE SESSION
// =====================================================

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];


    try {

        $delete = mysqli_query(
            $conn,
            "DELETE FROM session
             WHERE session_id=$id"
        );


        if ($delete) {

            echo "<script>
                    alert('Session Deleted Successfully!');
                    window.location='session.php';
                  </script>";

            exit();
        }
    } catch (mysqli_sql_exception $e) {

        echo "<script>
                alert('This Session cannot be deleted because it is already used in another table.');
                window.location='session.php';
              </script>";

        exit();
    }
}


// =====================================================
// GET EDIT SESSION DATA
// =====================================================

$edit_session_id = "";
$edit_session_name = "";


if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];


    $result = mysqli_query(
        $conn,
        "SELECT *
         FROM session
         WHERE session_id=$id"
    );


    if ($result && mysqli_num_rows($result) > 0) {

        $row = mysqli_fetch_assoc($result);


        $edit_session_id = $row['session_id'];

        $edit_session_name = $row['session_name'];
    }
}


// =====================================================
// HEADER / NAVBAR / SIDEBAR
// =====================================================

require_once __DIR__ . "/../includes/header.php";

require_once __DIR__ . "/../includes/admin_navbar.php";

require_once __DIR__ . "/../includes/admin_sidebar.php";

?>


<!-- =====================================================
     MAIN CONTENT
===================================================== -->

<div class="container-fluid">


    <!-- PAGE TITLE -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>Session Management</h2>


        <div
            class="d-flex flex-column align-items-end gap-2">
            <a
                href="session_import.php"
                class="btn btn-success">

                📥 Import Session CSV

            </a>

            <button
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addSessionModal">

                + Add New Session

            </button>

        </div>

    </div>



    <!-- =================================================
         SESSION LIST
    ================================================== -->

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">
                Session List
            </h5>

        </div>


        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>

                            <th>ID</th>

                            <th>Session Name</th>

                            <th width="180">
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php

                        $select = mysqli_query(
                            $conn,
                            "SELECT *
                             FROM session
                             ORDER BY session_id DESC"
                        );


                        if (mysqli_num_rows($select) > 0) {

                            while ($row = mysqli_fetch_assoc($select)) {

                        ?>


                                <tr>


                                    <!-- ID -->

                                    <td>

                                        <?php
                                        echo $row['session_id'];
                                        ?>

                                    </td>



                                    <!-- SESSION NAME -->

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $row['session_name']
                                        );

                                        ?>

                                    </td>



                                    <!-- ACTION -->

                                    <td>


                                        <!-- EDIT -->

                                        <a
                                            href="session.php?edit=<?php echo $row['session_id']; ?>"
                                            class="btn btn-warning btn-sm">

                                            Edit

                                        </a>



                                        <!-- DELETE -->

                                        <a
                                            href="session.php?delete=<?php echo $row['session_id']; ?>"
                                            class="btn btn-danger btn-sm"

                                            onclick="return confirm(
                                                'Are you sure you want to delete this session?'
                                            );">

                                            Delete

                                        </a>


                                    </td>


                                </tr>


                            <?php

                            }
                        } else {

                            ?>


                            <tr>

                                <td
                                    colspan="3"
                                    class="text-center">

                                    No Sessions Found

                                </td>

                            </tr>


                        <?php

                        }

                        ?>


                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>



<!-- =====================================================
     ADD SESSION MODAL
===================================================== -->

<div
    class="modal fade"
    id="addSessionModal"
    tabindex="-1"
    aria-hidden="true">


    <div class="modal-dialog">


        <div class="modal-content">


            <!-- HEADER -->

            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title">

                    Add New Session

                </h5>


                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal">

                </button>

            </div>



            <!-- FORM -->

            <form
                action=""
                method="POST">


                <div class="modal-body">


                    <!-- SESSION NAME -->

                    <div class="mb-3">

                        <label class="form-label">

                            Session Name

                        </label>


                        <input
                            type="text"
                            name="session_name"
                            class="form-control"
                            placeholder="e.g. Fall 2026"
                            required>

                    </div>


                </div>



                <!-- FOOTER -->

                <div class="modal-footer">


                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Close

                    </button>


                    <button
                        type="submit"
                        name="save_session"
                        class="btn btn-primary">

                        Save Session

                    </button>


                </div>


            </form>


        </div>

    </div>

</div>



<!-- =====================================================
     EDIT SESSION MODAL
===================================================== -->

<?php if (isset($_GET['edit']) && $edit_session_id != "") { ?>


    <div
        class="modal fade"
        id="editSessionModal"
        tabindex="-1"
        aria-hidden="true">


        <div class="modal-dialog">


            <div class="modal-content">


                <!-- HEADER -->

                <div class="modal-header bg-warning">

                    <h5 class="modal-title">

                        Edit Session

                    </h5>


                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">

                    </button>

                </div>



                <!-- FORM -->

                <form
                    action=""
                    method="POST">


                    <input
                        type="hidden"
                        name="session_id"
                        value="<?php echo $edit_session_id; ?>">


                    <div class="modal-body">


                        <!-- SESSION NAME -->

                        <div class="mb-3">

                            <label class="form-label">

                                Session Name

                            </label>


                            <input
                                type="text"
                                name="session_name"
                                class="form-control"
                                value="<?php echo htmlspecialchars(
                                            $edit_session_name
                                        ); ?>"
                                required>

                        </div>


                    </div>



                    <!-- FOOTER -->

                    <div class="modal-footer">


                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Close

                        </button>


                        <button
                            type="submit"
                            name="update_session"
                            class="btn btn-warning">

                            Update Session

                        </button>


                    </div>


                </form>


            </div>

        </div>

    </div>


<?php } ?>



<!-- =====================================================
     AUTOMATIC EDIT MODAL
===================================================== -->

<?php if (isset($_GET['edit']) && $edit_session_id != "") { ?>


    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function() {

                var editModal =
                    new bootstrap.Modal(
                        document.getElementById(
                            "editSessionModal"
                        )
                    );

                editModal.show();

            }
        );
    </script>


<?php } ?>



<?php

// =====================================================
// FOOTER
// =====================================================

require_once __DIR__ . "/../includes/footer.php";

?>