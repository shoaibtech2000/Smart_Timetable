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
// ADD NEW PROGRAM
// =====================================================

if (isset($_POST['save_program'])) {

    $program_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['program_name'])
    );

    $department_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['department_name'])
    );


    // Check empty fields
    if (empty($program_name) || empty($department_name)) {

        echo "<script>
                alert('Please fill in both Program Name and Department Name!');
                window.location='program.php';
              </script>";
        exit();
    }

    // Check or Insert Department dynamically
    $dept_check = mysqli_query(
        $conn,
        "SELECT department_id FROM department WHERE department_name = '$department_name'"
    );

    if (mysqli_num_rows($dept_check) > 0) {
        $dept_row = mysqli_fetch_assoc($dept_check);
        $department_id = $dept_row['department_id'];
    } else {
        $insert_dept = mysqli_query(
            $conn,
            "INSERT INTO department (department_name) VALUES ('$department_name')"
        );
        $department_id = mysqli_insert_id($conn);
    }


    // Check duplicate program
    $check = mysqli_query(
        $conn,
        "SELECT * FROM program
         WHERE program_name='$program_name'"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Program Already Exists!');
                window.location='program.php';
              </script>";
    } else {

        $insert = mysqli_query(
            $conn,
            "INSERT INTO program (program_name, Dept_id)
             VALUES ('$program_name', $department_id)"
        );


        if ($insert) {

            echo "<script>
                    alert('Program Added Successfully!');
                    window.location='program.php';
                  </script>";
        } else {

            echo "<script>
                    alert('Failed to Add Program!');
                    window.location='program.php';
                  </script>";
        }
    }

    exit();
}


// =====================================================
// UPDATE PROGRAM
// =====================================================

if (isset($_POST['update_program'])) {

    $program_id = (int) $_POST['program_id'];

    $program_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['program_name'])
    );

    $department_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['department_name'])
    );


    // Check empty fields
    if (empty($program_name) || empty($department_name)) {

        echo "<script>
                alert('Please fill in all fields!');
                window.location='program.php?edit=$program_id';
              </script>";
        exit();
    }

    // Check or Insert Department dynamically
    $dept_check = mysqli_query(
        $conn,
        "SELECT department_id FROM department WHERE department_name = '$department_name'"
    );

    if (mysqli_num_rows($dept_check) > 0) {
        $dept_row = mysqli_fetch_assoc($dept_check);
        $department_id = $dept_row['department_id'];
    } else {
        $insert_dept = mysqli_query(
            $conn,
            "INSERT INTO department (department_name) VALUES ('$department_name')"
        );
        $department_id = mysqli_insert_id($conn);
    }


    // Check duplicate program name
    $check = mysqli_query(
        $conn,
        "SELECT * FROM program
         WHERE program_name='$program_name'
         AND program_id != $program_id"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Another Program with this name already exists!');
                window.location='program.php?edit=$program_id';
              </script>";
    } else {

        $update = mysqli_query(
            $conn,
            "UPDATE program
             SET program_name='$program_name',
                 Dept_id=$department_id
             WHERE program_id=$program_id"
        );


        if ($update) {

            echo "<script>
                    alert('Program Updated Successfully!');
                    window.location='program.php';
                  </script>";
        } else {

            echo "<script>
                    alert('Failed to Update Program!');
                    window.location='program.php?edit=$program_id';
                  </script>";
        }
    }

    exit();
}


// =====================================================
// DELETE PROGRAM
// =====================================================

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    try {

        $delete = mysqli_query(
            $conn,
            "DELETE FROM program
             WHERE program_id=$id"
        );


        if ($delete) {

            echo "<script>
                    alert('Program Deleted Successfully!');
                    window.location='program.php';
                  </script>";

            exit();
        }
    } catch (mysqli_sql_exception $e) {

        echo "<script>
                alert('This Program cannot be deleted because it is already used in another table.');
                window.location='program.php';
              </script>";

        exit();
    }
}


// =====================================================
// GET EDIT PROGRAM DATA
// =====================================================

$edit_program_id = "";
$edit_program_name = "";
$edit_department_name = "";


if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];


    $result = mysqli_query(
        $conn,
        "SELECT program.*, department.department_name
         FROM program
         LEFT JOIN department ON program.Dept_id = department.department_id
         WHERE program_id=$id"
    );


    if ($result && mysqli_num_rows($result) > 0) {

        $row = mysqli_fetch_assoc($result);


        $edit_program_id = $row['program_id'];

        $edit_program_name = $row['program_name'];

        $edit_department_name = $row['department_name'];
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

        <h2> 
              Program Management
        </h2>

        <div
            class="d-flex flex-column align-items-end gap-2">
            <a
                href="program_import.php"
                class="btn btn-success">

                📥 Import Program CSV
                
            </a>

            <button
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addProgramModal">
                
                + Add New Program

            </button>

        </div>

    </div>



    <!-- =================================================
         PROGRAM LIST
    ================================================== -->

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">
                Program List
            </h5>

        </div>


        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>

                            <th>ID</th>

                            <th>Program Name</th>

                            <th>Department</th>

                            <th width="180">
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php

                        // Get programs with department name

                        $select = mysqli_query(
                            $conn,
                            "SELECT
                                program.program_id,
                                program.program_name,
                                program.Dept_id,
                                department.department_name

                             FROM program

                             LEFT JOIN department
                             ON program.Dept_id = department.department_id

                             ORDER BY program.program_id DESC"
                        );


                        if (mysqli_num_rows($select) > 0) {

                            while ($row = mysqli_fetch_assoc($select)) {

                        ?>


                                <tr>

                                    <td>
                                        <?php echo $row['program_id']; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['program_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['department_name']); ?>
                                    </td>

                                    <td>

                                        <a href="program.php?edit=<?php echo $row['program_id']; ?>" class="btn btn-warning btn-sm">
                                            Edit
                                        </a>

                                        <a href="program.php?delete=<?php echo $row['program_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this program?');">
                                            Delete
                                        </a>

                                    </td>

                                </tr>


                            <?php

                            }
                        } else {

                            ?>


                            <tr>

                                <td colspan="4" class="text-center">
                                    No Programs Found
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
     ADD PROGRAM MODAL
===================================================== -->

<div class="modal fade" id="addProgramModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title">
                    Add New Program
                </h5>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

            </div>

            <form action="" method="POST">

                <div class="modal-body">

                    <!-- PROGRAM NAME -->
                    <div class="mb-3">
                        <label class="form-label">Program Name</label>
                        <input type="text" name="program_name" class="form-control" placeholder="Enter Program Name" required>
                    </div>

                    <!-- DEPARTMENT NAME (TEXT INPUT) -->
                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="department_name" class="form-control" placeholder="Enter Department Name" required>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="save_program" class="btn btn-primary">Save Program</button>
                </div>

            </form>

        </div>

    </div>

</div>



<!-- =====================================================
     EDIT PROGRAM MODAL
===================================================== -->

<?php if (isset($_GET['edit']) && $edit_program_id != "") { ?>


    <div class="modal fade" id="editProgramModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header bg-warning">

                    <h5 class="modal-title">
                        Edit Program
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

                </div>

                <form action="" method="POST">

                    <input type="hidden" name="program_id" value="<?php echo $edit_program_id; ?>">

                    <div class="modal-body">

                        <!-- PROGRAM NAME -->
                        <div class="mb-3">
                            <label class="form-label">Program Name</label>
                            <input type="text" name="program_name" class="form-control" value="<?php echo htmlspecialchars($edit_program_name); ?>" required>
                        </div>

                        <!-- DEPARTMENT NAME (TEXT INPUT) -->
                        <div class="mb-3">
                            <label class="form-label">Department Name</label>
                            <input type="text" name="department_name" class="form-control" value="<?php echo htmlspecialchars($edit_department_name); ?>" placeholder="Enter Department Name" required>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_program" class="btn btn-warning">Update Program</button>
                    </div>

                </form>

            </div>

        </div>

    </div>


<?php } ?>



<!-- =====================================================
     AUTOMATICALLY OPEN EDIT MODAL
===================================================== -->

<?php if (isset($_GET['edit']) && $edit_program_id != "") { ?>


    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function() {

                var editModal =
                    new bootstrap.Modal(
                        document.getElementById(
                            "editProgramModal"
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