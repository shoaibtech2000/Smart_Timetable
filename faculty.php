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
// ADD FACULTY
// =====================================================

if (isset($_POST['save_faculty'])) {

    $faculty_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['faculty_name'])
    );

    $designation = mysqli_real_escape_string(
        $conn,
        trim($_POST['designation'])
    );


    // Check duplicate faculty

    $check = mysqli_query(
        $conn,
        "SELECT * FROM faculty
         WHERE faculty_name='$faculty_name'
         AND designation='$designation'"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Faculty Already Exists!');
                window.location='faculty.php';
              </script>";
    } else {

        $insert = mysqli_query(
            $conn,
            "INSERT INTO faculty
            (faculty_name, designation)
            VALUES
            ('$faculty_name', '$designation')"
        );


        if ($insert) {

            echo "<script>
                    alert('Faculty Added Successfully!');
                    window.location='faculty.php';
                  </script>";
        } else {

            echo "<script>
                    alert('Failed to Add Faculty!');
                    window.location='faculty.php';
                  </script>";
        }
    }

    exit();
}


// =====================================================
// UPDATE FACULTY
// =====================================================

if (isset($_POST['update_faculty'])) {

    $faculty_id = (int) $_POST['faculty_id'];

    $faculty_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['faculty_name'])
    );

    $designation = mysqli_real_escape_string(
        $conn,
        trim($_POST['designation'])
    );


    // Check duplicate

    $check = mysqli_query(
        $conn,
        "SELECT * FROM faculty
         WHERE faculty_name='$faculty_name'
         AND designation='$designation'
         AND faculty_id != $faculty_id"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Another Faculty with this information already exists!');
                window.location='faculty.php?edit=$faculty_id';
              </script>";
    } else {

        $update = mysqli_query(
            $conn,
            "UPDATE faculty
             SET faculty_name='$faculty_name',
                 designation='$designation'
             WHERE faculty_id=$faculty_id"
        );


        if ($update) {

            echo "<script>
                    alert('Faculty Updated Successfully!');
                    window.location='faculty.php';
                  </script>";
        } else {

            echo "<script>
                    alert('Failed to Update Faculty!');
                    window.location='faculty.php?edit=$faculty_id';
                  </script>";
        }
    }

    exit();
}


// =====================================================
// DELETE FACULTY
// =====================================================

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];


    try {

        $delete = mysqli_query(
            $conn,
            "DELETE FROM faculty
             WHERE faculty_id=$id"
        );


        if ($delete) {

            echo "<script>
                    alert('Faculty Deleted Successfully!');
                    window.location='faculty.php';
                  </script>";

            exit();
        }
    } catch (mysqli_sql_exception $e) {

        echo "<script>
                alert('This Faculty cannot be deleted because it is already used in another table.');
                window.location='faculty.php';
              </script>";

        exit();
    }
}


// =====================================================
// GET EDIT FACULTY DATA
// =====================================================

$edit_faculty_id = "";
$edit_faculty_name = "";
$edit_designation = "";


if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];


    $result = mysqli_query(
        $conn,
        "SELECT *
         FROM faculty
         WHERE faculty_id=$id"
    );


    if ($result && mysqli_num_rows($result) > 0) {

        $row = mysqli_fetch_assoc($result);


        $edit_faculty_id = $row['faculty_id'];

        $edit_faculty_name = $row['faculty_name'];

        $edit_designation = $row['designation'];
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

        <h2>Faculty Management</h2>

        <!-- CSV IMPORT -->

        <!-- Right Side Buttons Container -->

        <div
            class="d-flex flex-column align-items-end gap-2">
            <a
                href="faculty_import.php"
                class="btn btn-success">

                📥 Import Faculty CSV
                
            </a>

            <button
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addFacultyModal">

                + Add New Faculty

            </button>

        </div>

    </div>


    <!-- =================================================
         FACULTY LIST
    ================================================== -->

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">
                Faculty List
            </h5>

        </div>




        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>

                            <th>ID</th>

                            <th>Faculty Name</th>

                            <th>Designation</th>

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
                             FROM faculty
                             ORDER BY faculty_id DESC"
                        );


                        if (mysqli_num_rows($select) > 0) {

                            while ($row = mysqli_fetch_assoc($select)) {

                        ?>


                                <tr>


                                    <!-- ID -->

                                    <td>

                                        <?php
                                        echo $row['faculty_id'];
                                        ?>

                                    </td>



                                    <!-- FACULTY NAME -->

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $row['faculty_name']
                                        );

                                        ?>

                                    </td>



                                    <!-- DESIGNATION -->

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $row['designation']
                                        );

                                        ?>

                                    </td>



                                    <!-- ACTION -->

                                    <td>


                                        <!-- EDIT -->

                                        <a
                                            href="faculty.php?edit=<?php echo $row['faculty_id']; ?>"
                                            class="btn btn-warning btn-sm">

                                            Edit

                                        </a>



                                        <!-- DELETE -->

                                        <a
                                            href="faculty.php?delete=<?php echo $row['faculty_id']; ?>"
                                            class="btn btn-danger btn-sm"

                                            onclick="return confirm(
                                                'Are you sure you want to delete this faculty?'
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
                                    colspan="4"
                                    class="text-center">

                                    No Faculty Found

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
     ADD FACULTY MODAL
===================================================== -->

<div
    class="modal fade"
    id="addFacultyModal"
    tabindex="-1"
    aria-hidden="true">


    <div class="modal-dialog">


        <div class="modal-content">


            <!-- HEADER -->

            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title">

                    Add New Faculty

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


                    <!-- FACULTY NAME -->

                    <div class="mb-3">

                        <label class="form-label">

                            Faculty Name

                        </label>


                        <input
                            type="text"
                            name="faculty_name"
                            class="form-control"
                            placeholder="Enter Faculty Name"
                            required>

                    </div>



                    <!-- DESIGNATION -->

                    <div class="mb-3">

                        <label class="form-label">

                            Designation

                        </label>


                        <input
                            type="text"
                            name="designation"
                            class="form-control"
                            placeholder="e.g. Lecturer"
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
                        name="save_faculty"
                        class="btn btn-primary">

                        Save Faculty

                    </button>


                </div>


            </form>


        </div>

    </div>

</div>



<!-- =====================================================
     EDIT FACULTY MODAL
===================================================== -->

<?php if (isset($_GET['edit']) && $edit_faculty_id != "") { ?>


    <div
        class="modal fade"
        id="editFacultyModal"
        tabindex="-1"
        aria-hidden="true">


        <div class="modal-dialog">


            <div class="modal-content">


                <!-- HEADER -->

                <div class="modal-header bg-warning">

                    <h5 class="modal-title">

                        Edit Faculty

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
                        name="faculty_id"
                        value="<?php echo $edit_faculty_id; ?>">


                    <div class="modal-body">


                        <!-- FACULTY NAME -->

                        <div class="mb-3">

                            <label class="form-label">

                                Faculty Name

                            </label>


                            <input
                                type="text"
                                name="faculty_name"
                                class="form-control"
                                value="<?php echo htmlspecialchars(
                                            $edit_faculty_name
                                        ); ?>"
                                required>

                        </div>



                        <!-- DESIGNATION -->

                        <div class="mb-3">

                            <label class="form-label">

                                Designation

                            </label>


                            <input
                                type="text"
                                name="designation"
                                class="form-control"
                                value="<?php echo htmlspecialchars(
                                            $edit_designation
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
                            name="update_faculty"
                            class="btn btn-warning">

                            Update Faculty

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

<?php if (isset($_GET['edit']) && $edit_faculty_id != "") { ?>


    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function() {

                var editModal =
                    new bootstrap.Modal(
                        document.getElementById(
                            "editFacultyModal"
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