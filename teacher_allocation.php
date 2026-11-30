<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);


if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['admin_email'])) {

    header("Location: ../index.php");
    exit();
}


require_once __DIR__ . "/../includes/config.php";



// ADD ALLOCATION

if (isset($_POST['save_allocation'])) {


    $faculty_id = $_POST['faculty_id'];
    $sos_id = $_POST['sos_id'];



    $check = mysqli_query(
        $conn,

        "SELECT * FROM teacher_course_allocation
    WHERE faculty_id='$faculty_id'
    AND sos_id='$sos_id'"

    );



    if (mysqli_num_rows($check) > 0) {


        echo "<script>
        alert('Allocation Already Exists');
        </script>";
    } else {


        $insert = mysqli_query(
            $conn,


            "INSERT INTO teacher_course_allocation
        (faculty_id,sos_id)

        VALUES

        ('$faculty_id','$sos_id')"

        );



        if ($insert) {


            echo "<script>
            alert('Teacher Allocation Added Successfully');
            window.location='teacher_allocation.php';
            </script>";
        }
    }
}



// DELETE ALLOCATION


if (isset($_GET['delete'])) {


    $id = (int)$_GET['delete'];



    mysqli_query(
        $conn,

        "DELETE FROM teacher_course_allocation
    WHERE allocation_id='$id'"

    );



    echo "<script>
    alert('Allocation Deleted Successfully');
    window.location='teacher_allocation.php';
    </script>";

    exit();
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


    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">
                Teacher Course Allocation
            </h2>

        </div>


        <!-- CSV IMPORT -->

        <div class="mt-3 mt-md-0">

            <a
                href="teacher_allocation_import.php"
                class="btn btn-success">

                📥 Import Teacher Allocation CSV

            </a>

        </div>

    </div>



    <div class="card shadow mb-4">


        <div class="card-header bg-primary text-white">

            Add Teacher Allocation

        </div>



        <div class="card-body">


            <form method="POST">


                <div class="row">



                    <!-- Faculty -->


                    <div class="col-md-6 mb-3">


                        <label>
                            Select Teacher
                        </label>


                        <select name="faculty_id"
                            class="form-control"
                            required>


                            <option value="">
                                Select Faculty
                            </option>



                            <?php


                            $faculty = mysqli_query(
                                $conn,

                                "SELECT * FROM faculty"

                            );



                            while ($row = mysqli_fetch_assoc($faculty)) {


                            ?>


                                <option value="<?php echo $row['faculty_id']; ?>">

                                    <?php echo $row['faculty_name']; ?>

                                </option>


                            <?php } ?>


                        </select>


                    </div>





                    <!-- SOS -->


                    <div class="col-md-6 mb-3">


                        <label>
                            Select SOS
                        </label>


                        <select name="sos_id"
                            class="form-control"
                            required>


                            <option value="">
                                Select Course
                            </option>



                            <?php


                            $sos = mysqli_query(
                                $conn,


                                "SELECT

sos.sos_id,

program.program_name,

course.course_name,

sos.semester


FROM sos


JOIN program

ON sos.program_id = program.program_id



JOIN course

ON sos.course_id = course.course_id"



                            );



                            while ($row = mysqli_fetch_assoc($sos)) {


                            ?>


                                <option value="<?php echo $row['sos_id']; ?>">


                                    <?php

                                    echo
                                    $row['program_name']
                                        . " - Semester "
                                        . $row['semester']
                                        . " - "
                                        . $row['course_name'];

                                    ?>


                                </option>


                            <?php } ?>



                        </select>


                    </div>



                </div>



                <button type="submit"
                    name="save_allocation"
                    class="btn btn-primary">

                    Save Allocation

                </button>



            </form>


        </div>

    </div>






    <!-- Allocation List -->


    <div class="card shadow">


        <div class="card-header bg-dark text-white">

            Teacher Allocation List

        </div>



        <div class="card-body">


            <table class="table table-bordered table-hover">


                <tr>

                    <th>ID</th>
                    <th>Teacher</th>
                    <th>Program</th>
                    <th>Semester</th>
                    <th>Course</th>
                    <th>Session</th>
                    <th>Action</th>


                </tr>




                <?php


                $list = mysqli_query(
                    $conn,


                    "SELECT


teacher_course_allocation.*,

faculty.faculty_name,

program.program_name,

course.course_name,

sos.semester,

session.session_name



FROM teacher_course_allocation



JOIN faculty

ON teacher_course_allocation.faculty_id = faculty.faculty_id



JOIN sos

ON teacher_course_allocation.sos_id = sos.sos_id



JOIN program

ON sos.program_id = program.program_id



JOIN course

ON sos.course_id = course.course_id



JOIN session

ON sos.session_id = session.session_id



ORDER BY allocation_id DESC"


                );



                while ($row = mysqli_fetch_assoc($list)) {



                ?>


                    <tr>


                        <td>

                            <?php echo $row['allocation_id']; ?>

                        </td>



                        <td>

                            <?php echo $row['faculty_name']; ?>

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


                            <a href="teacher_allocation.php?delete=<?php echo $row['allocation_id']; ?>"

                                class="btn btn-danger btn-sm"

                                onclick="return confirm('Delete Allocation?')">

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