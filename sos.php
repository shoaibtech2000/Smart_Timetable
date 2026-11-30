<?php

session_start();

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}


require_once __DIR__ . "/../includes/config.php";


// ADD SOS

if (isset($_POST['save_sos'])) {


    $program_id = $_POST['program_id'];
    $semester = $_POST['semester'];
    $course_id = $_POST['course_id'];
    $session_id = $_POST['session_id'];


    $insert = mysqli_query(
        $conn,
        "INSERT INTO sos
    (program_id, semester, course_id, session_id)
    VALUES
    ('$program_id','$semester','$course_id','$session_id')"
    );


    if ($insert) {

        echo "<script>
        alert('SOS Added Successfully');
        window.location='sos.php';
        </script>";
    } else {

        echo "<script>
        alert('Failed To Add SOS');
        </script>";
    }
}



// DELETE SOS

if (isset($_GET['delete'])) {


    $id = (int)$_GET['delete'];


    try {

        mysqli_query(
            $conn,
            "DELETE FROM sos WHERE sos_id='$id'"
        );


        echo "<script>
        alert('SOS Deleted Successfully');
        window.location='sos.php';
        </script>";

        exit();
    } catch (mysqli_sql_exception $e) {


        echo "<script>
        alert('Cannot Delete! This SOS is already allocated to a teacher.');
        window.location='sos.php';
        </script>";

        exit();
    }
}


require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";

?>




<!--
    --------------------------------------------------------------------
    PAGE HEADER
    --------------------------------------------------------------------
    -->

 <div class="container-fluid px-3 px-md-4 py-4">


    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">
                SOS (Scheam of Study) Management
            </h2>

        </div>


        <!-- CSV IMPORT -->

        <div class="mt-3 mt-md-0">

            <a
                href="sos_import.php"
                class="btn btn-success">

                📥 Import SOS CSV

            </a>

        </div>

    </div>




    <div class="card shadow mb-4">


        <div class="card-header bg-primary text-white">

            Add SOS

        </div>



        <div class="card-body">


            <form method="POST">


                <div class="row">


                    <!-- Program -->

                    <div class="col-md-3 mb-3">

                        <label>Program</label>


                        <select name="program_id" class="form-control" required>


                            <option value="">
                                Select Program
                            </option>


                            <?php

                            $program = mysqli_query(
                                $conn,
                                "SELECT * FROM program"
                            );


                            while ($row = mysqli_fetch_assoc($program)) {


                            ?>

                                <option value="<?php echo $row['program_id']; ?>">

                                    <?php echo $row['program_name']; ?>

                                </option>


                            <?php } ?>


                        </select>

                    </div>





                    <!-- Semester -->

                    <div class="col-md-3 mb-3">


                        <label>Semester</label>


                        <select name="semester" class="form-control" required>


                            <option value="">
                                Select Semester
                            </option>


                            <?php

                            for ($i = 1; $i <= 8; $i++) {

                            ?>

                                <option value="<?php echo $i; ?>">

                                    Semester <?php echo $i; ?>

                                </option>


                            <?php } ?>


                        </select>


                    </div>





                    <!-- Course -->

                    <div class="col-md-3 mb-3">

                        <label>Course</label>


                        <select name="course_id" class="form-control" required>


                            <option>
                                Select Course
                            </option>


                            <?php


                            $course = mysqli_query(
                                $conn,
                                "SELECT * FROM course"
                            );


                            while ($row = mysqli_fetch_assoc($course)) {


                            ?>


                                <option value="<?php echo $row['course_id']; ?>">

                                    <?php echo $row['course_name']; ?>

                                </option>


                            <?php } ?>


                        </select>


                    </div>





                    <!-- Session -->

                    <div class="col-md-3 mb-3">


                        <label>Session</label>


                        <select name="session_id" class="form-control" required>


                            <option>
                                Select Session
                            </option>



                            <?php


                            $session = mysqli_query(
                                $conn,
                                "SELECT * FROM session"
                            );


                            while ($row = mysqli_fetch_assoc($session)) {


                            ?>


                                <option value="<?php echo $row['session_id']; ?>">

                                    <?php echo $row['session_name']; ?>

                                </option>


                            <?php } ?>


                        </select>


                    </div>



                </div>


                <button type="submit"
                    name="save_sos"
                    class="btn btn-primary">

                    Save SOS

                </button>


            </form>


        </div>


    </div>





    <!-- SOS TABLE -->


    <div class="card shadow">


        <div class="card-header bg-dark text-white">

            SOS List

        </div>


        <div class="card-body">


            <table class="table table-bordered">


                <tr>

                    <th>ID</th>
                    <th>Program</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Session</th>
                    <th>Action</th>

                </tr>



                <?php


                $query = mysqli_query(
                    $conn,


                    "SELECT 
sos.*,
program.program_name,
course.course_name,
session.session_name

FROM sos

JOIN program 
ON sos.program_id = program.program_id

JOIN course
ON sos.course_id = course.course_id

JOIN session
ON sos.session_id = session.session_id

ORDER BY sos_id DESC"

                );



                while ($row = mysqli_fetch_assoc($query)) {



                ?>


                    <tr>

                        <td>
                            <?php echo $row['sos_id']; ?>
                        </td>


                        <td>
                            <?php echo $row['program_name']; ?>
                        </td>


                        <td>
                            <?php echo $row['semester']; ?>
                        </td>


                        <td>
                            <?php echo $row['course_name']; ?>
                        </td>


                        <td>
                            <?php echo $row['session_name']; ?>
                        </td>



                        <td>


                            <a href="sos.php?delete=<?php echo $row['sos_id']; ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete SOS?')">

                                Delete

                            </a>


                        </td>


                    </tr>


                <?php } ?>


            </table>


        </div>


    </div>



</div>



<?php

require_once __DIR__ . "/../includes/footer.php";

?>