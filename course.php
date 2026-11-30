<?php

session_start();

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";


// ======================================================
// ADD COURSE
// ======================================================

if (isset($_POST['save_course'])) {

    $course_name = mysqli_real_escape_string($conn, trim($_POST['course_name']));
    $course_code = mysqli_real_escape_string($conn, trim($_POST['course_code']));
    $credit_hours = (int) $_POST['credit_hours'];
    $course_type = mysqli_real_escape_string($conn, trim($_POST['course_type'] ?? 'Theory'));
    $required_room_type = mysqli_real_escape_string($conn, trim($_POST['required_room_type'] ?? 'Classroom'));

    // Check duplicate course code
    $check = mysqli_query(
        $conn,
        "SELECT course_id FROM course WHERE course_code = '$course_code'"
    );

    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Course Code already exists!');
                window.location='course.php';
              </script>";
        exit();
    }

    $insert = mysqli_query(
        $conn,
        "INSERT INTO course
        (course_name, course_code, credit_hours, course_type, required_room_type)
        VALUES
        ('$course_name', '$course_code', '$credit_hours', '$course_type', '$required_room_type')"
    );

    if ($insert) {

        echo "<script>
                alert('Course added successfully!');
                window.location='course.php';
              </script>";
        exit();
    } else {

        echo "<script>
                alert('Error while adding course!');
              </script>";
    }
}


// ======================================================
// DELETE COURSE
// ======================================================

if (isset($_GET['delete'])) {

    $course_id = (int) $_GET['delete'];

    $delete = mysqli_query(
        $conn,
        "DELETE FROM course WHERE course_id = $course_id"
    );

    if ($delete) {

        echo "<script>
                alert('Course deleted successfully!');
                window.location='course.php';
              </script>";
        exit();
    } else {

        echo "<script>
                alert('This course cannot be deleted because it is being used somewhere in the system.');
                window.location='course.php';
              </script>";
        exit();
    }
}


// ======================================================
// EDIT COURSE DATA
// ======================================================

$edit_course_id = "";
$edit_course_name = "";
$edit_course_code = "";
$edit_credit_hours = "";
$edit_course_type = "Theory";
$edit_required_room_type = "Classroom";

if (isset($_GET['edit'])) {

    $edit_id = (int) $_GET['edit'];

    $edit_query = mysqli_query(
        $conn,
        "SELECT * FROM course WHERE course_id = $edit_id"
    );

    if (mysqli_num_rows($edit_query) == 1) {

        $edit_row = mysqli_fetch_assoc($edit_query);

        $edit_course_id = $edit_row['course_id'];
        $edit_course_name = $edit_row['course_name'];
        $edit_course_code = $edit_row['course_code'];
        $edit_credit_hours = $edit_row['credit_hours'];
        $edit_course_type = $edit_row['course_type'] ?? 'Theory';
        $edit_required_room_type = $edit_row['required_room_type'] ?? 'Classroom';
    }
}


// ======================================================
// UPDATE COURSE
// ======================================================

if (isset($_POST['update_course'])) {

    $course_id = (int) $_POST['course_id'];

    $course_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['course_name'])
    );

    $course_code = mysqli_real_escape_string(
        $conn,
        trim($_POST['course_code'])
    );

    $credit_hours = (int) $_POST['credit_hours'];
    $course_type = mysqli_real_escape_string($conn, trim($_POST['course_type'] ?? 'Theory'));
    $required_room_type = mysqli_real_escape_string($conn, trim($_POST['required_room_type'] ?? 'Classroom'));


    // Check duplicate course code except current course
    $check = mysqli_query(
        $conn,
        "SELECT course_id
         FROM course
         WHERE course_code = '$course_code'
         AND course_id != $course_id"
    );


    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('Another course already uses this Course Code!');
                window.location='course.php?edit=$course_id';
              </script>";
        exit();
    }


    $update = mysqli_query(
        $conn,
        "UPDATE course SET
            course_name = '$course_name',
            course_code = '$course_code',
            credit_hours = '$credit_hours',
            course_type = '$course_type',
            required_room_type = '$required_room_type'
         WHERE course_id = $course_id"
    );


    if ($update) {

        echo "<script>
                alert('Course updated successfully!');
                window.location='course.php';
              </script>";
        exit();
    } else {

        echo "<script>
                alert('Error while updating course!');
              </script>";
    }
}

?>


<!-- ======================================================
     PAGE HEADING
====================================================== -->


<div class="container-fluid">


    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>
            Course Management
        </h2>


        <!-- CSV IMPORT -->

        <!-- Right Side Buttons Container -->

        <div
            class="d-flex flex-column align-items-end gap-2">
            <a
                href="course_import.php"
                class="btn btn-success">

                📥 Import Course CSV

            </a>


            <button
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addCourseModal">

                + Add New Course

            </button>
        </div>

    </div>


    <!-- ======================================================
     COURSE LIST
====================================================== -->

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">
                Course List
            </h5>

        </div>


        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>

                            <th>ID</th>

                            <th>Course Name</th>

                            <th>Course Code</th>

                            <th>Credit Hours</th>

                            <th>Course Type</th>

                            <th>Required Room</th>

                            <th width="180">Action</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php

                        $select = mysqli_query(
                            $conn,
                            "SELECT *
                         FROM course
                         ORDER BY course_id DESC"
                        );


                        if (mysqli_num_rows($select) > 0) {

                            while ($row = mysqli_fetch_assoc($select)) {

                        ?>

                                <tr>

                                    <td>
                                        <?php echo $row['course_id']; ?>
                                    </td>


                                    <td>
                                        <?php echo htmlspecialchars($row['course_name']); ?>
                                    </td>


                                    <td>
                                        <?php echo htmlspecialchars($row['course_code']); ?>
                                    </td>


                                    <td>
                                        <?php echo $row['credit_hours']; ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?php echo htmlspecialchars($row['course_type'] ?? 'Theory'); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo htmlspecialchars($row['required_room_type'] ?? 'Classroom'); ?>
                                        </span>
                                    </td>


                                    <td>

                                        <a
                                            href="course.php?edit=<?php echo $row['course_id']; ?>"
                                            class="btn btn-warning btn-sm">

                                            Edit

                                        </a>


                                        <a
                                            href="course.php?delete=<?php echo $row['course_id']; ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this course?');">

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
                                    colspan="5"
                                    class="text-center">

                                    No Courses Found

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




<!-- ======================================================
     ADD COURSE MODAL
====================================================== -->

<div
    class="modal fade"
    id="addCourseModal"
    tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">


            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title">

                    Add New Course

                </h5>


                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal">

                </button>

            </div>


            <form
                action=""
                method="POST">


                <div class="modal-body">


                    <!-- Course Name -->

                    <div class="mb-3">

                        <label class="form-label">

                            Course Name

                        </label>


                        <input
                            type="text"
                            name="course_name"
                            class="form-control"
                            placeholder="Enter Course Name"
                            required>

                    </div>


                    <!-- Course Code -->

                    <div class="mb-3">

                        <label class="form-label">

                            Course Code

                        </label>


                        <input
                            type="text"
                            name="course_code"
                            class="form-control"
                            placeholder="Example: CS301"
                            required>

                    </div>


                    <!-- Credit Hours -->

                    <div class="mb-3">

                        <label class="form-label">

                            Credit Hours

                        </label>


                        <input
                            type="number"
                            name="credit_hours"
                            class="form-control"
                            min="1"
                            max="6"
                            placeholder="Example: 3"
                            required>

                    </div>


                    <!-- Course Type -->

                    <div class="mb-3">

                        <label class="form-label">

                            Course Type

                        </label>

                        <select name="course_type" class="form-select" required>
                            <option value="Theory" selected>Theory</option>
                            <option value="Practical">Practical</option>
                            <option value="Lab">Lab</option>
                        </select>

                    </div>


                    <!-- Required Room Type -->

                    <div class="mb-3">

                        <label class="form-label">

                            Required Room Type

                        </label>

                        <select name="required_room_type" class="form-select" required>
                            <option value="Classroom" selected>Classroom</option>
                            <option value="Computer Lab">Computer Lab</option>
                            <option value="Laboratory">Laboratory</option>
                            <option value="Seminar Hall">Seminar Hall</option>
                        </select>

                    </div>


                </div>


                <div class="modal-footer">


                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Close

                    </button>


                    <button
                        type="submit"
                        name="save_course"
                        class="btn btn-primary">

                        Save Course

                    </button>


                </div>


            </form>

        </div>

    </div>

</div>



<!-- ======================================================
     EDIT COURSE MODAL
====================================================== -->

<?php if ($edit_course_id != "") { ?>

    <div
        class="modal fade"
        id="editCourseModal"
        tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">


                <div class="modal-header bg-warning">

                    <h5 class="modal-title">

                        Edit Course

                    </h5>


                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">

                    </button>

                </div>


                <form
                    action=""
                    method="POST">


                    <input
                        type="hidden"
                        name="course_id"
                        value="<?php echo $edit_course_id; ?>">


                    <div class="modal-body">


                        <!-- Course Name -->

                        <div class="mb-3">

                            <label class="form-label">

                                Course Name

                            </label>


                            <input
                                type="text"
                                name="course_name"
                                class="form-control"
                                value="<?php echo htmlspecialchars($edit_course_name); ?>"
                                required>

                        </div>


                        <!-- Course Code -->

                        <div class="mb-3">

                            <label class="form-label">

                                Course Code

                            </label>


                            <input
                                type="text"
                                name="course_code"
                                class="form-control"
                                value="<?php echo htmlspecialchars($edit_course_code); ?>"
                                required>

                        </div>


                        <!-- Credit Hours -->

                        <div class="mb-3">

                            <label class="form-label">

                                Credit Hours

                            </label>


                            <input
                                type="number"
                                name="credit_hours"
                                class="form-control"
                                min="1"
                                max="6"
                                value="<?php echo $edit_credit_hours; ?>"
                                required>

                        </div>


                        <!-- Course Type -->

                        <div class="mb-3">

                            <label class="form-label">

                                Course Type

                            </label>

                            <select name="course_type" class="form-select" required>
                                <option value="Theory" <?php echo ($edit_course_type === 'Theory') ? 'selected' : ''; ?>>Theory</option>
                                <option value="Practical" <?php echo ($edit_course_type === 'Practical') ? 'selected' : ''; ?>>Practical</option>
                                <option value="Lab" <?php echo ($edit_course_type === 'Lab') ? 'selected' : ''; ?>>Lab</option>
                            </select>

                        </div>


                        <!-- Required Room Type -->

                        <div class="mb-3">

                            <label class="form-label">

                                Required Room Type

                            </label>

                            <select name="required_room_type" class="form-select" required>
                                <option value="Classroom" <?php echo ($edit_required_room_type === 'Classroom') ? 'selected' : ''; ?>>Classroom</option>
                                <option value="Computer Lab" <?php echo ($edit_required_room_type === 'Computer Lab') ? 'selected' : ''; ?>>Computer Lab</option>
                                <option value="Laboratory" <?php echo ($edit_required_room_type === 'Laboratory') ? 'selected' : ''; ?>>Laboratory</option>
                                <option value="Seminar Hall" <?php echo ($edit_required_room_type === 'Seminar Hall') ? 'selected' : ''; ?>>Seminar Hall</option>
                            </select>

                        </div>


                    </div>


                    <div class="modal-footer">


                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Close

                        </button>


                        <button
                            type="submit"
                            name="update_course"
                            class="btn btn-warning">

                            Update Course

                        </button>


                    </div>


                </form>

            </div>

        </div>

    </div>


    <!-- ======================================================
     OPEN EDIT MODAL
====================================================== -->

    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function() {

                var editModal =
                    new bootstrap.Modal(
                        document.getElementById("editCourseModal")
                    );

                editModal.show();

            }
        );
    </script>

<?php } ?>


<?php

require_once __DIR__ . "/../includes/footer.php";

?>