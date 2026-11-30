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




// ADD TIME SLOT

if (isset($_POST['save_slot'])) {


    $day = $_POST['day'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    if (strtotime($end_time) <= strtotime($start_time)) {
        echo "<script>
        alert('End Time must be greater than Start Time!');
        window.location='timeslot.php';
        </script>";
        exit();
    }



    $insert = mysqli_query(
        $conn,


        "INSERT INTO timeslot
    (day,start_time,end_time)

    VALUES

    ('$day','$start_time','$end_time')"


    );



    if ($insert) {


        echo "<script>

        alert('Time Slot Added Successfully');

        window.location='timeslot.php';

        </script>";
    }
}




// DELETE TIME SLOT

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    try {
        $delete = mysqli_query(
            $conn,
            "DELETE FROM timeslot WHERE slot_id='$id'"
        );

        if ($delete) {
            echo "<script>
            alert('Time Slot Deleted Successfully');
            window.location='timeslot.php';
            </script>";
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        // Checking for foreign key constraint violation (Error 1451)
        if ($e->getCode() == 1451) {
            echo "<script>
            alert('Cannot Delete: This time slot is currently assigned to lectures in the timetable. Please remove it from the timetable first.');
            window.location='timeslot.php';
            </script>";
            exit();
        } else {
            echo "<script>
            alert('Error deleting time slot: " . addslashes($e->getMessage()) . "');
            window.location='timeslot.php';
            </script>";
            exit();
        }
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


    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">
                Time Slot Management
            </h2>

        </div>


        <!-- CSV IMPORT -->

        <div class="mt-3 mt-md-0">

            <a
                href="timeslot_import.php"
                class="btn btn-success">

                📥 Import Time Slot CSV

            </a>

        </div>

    </div>





    <div class="card shadow mb-4">


        <div class="card-header bg-primary text-white">

            Add New Time Slot

        </div>



        <div class="card-body">


            <form method="POST">


                <div class="row">



                    <!-- DAY -->

                    <div class="col-md-4 mb-3">


                        <label>
                            Select Day
                        </label>


                        <select name="day"
                            class="form-control"
                            required>


                            <option value="">
                                Select Day
                            </option>


                            <option>Monday</option>

                            <option>Tuesday</option>

                            <option>Wednesday</option>

                            <option>Thursday</option>

                            <option>Friday</option>

                            <option>Saturday</option>

                            <option>Sunday</option>


                        </select>


                    </div>





                    <!-- START TIME -->

                    <div class="col-md-4 mb-3">


                        <label>
                            Start Time
                        </label>


                        <input type="time"
                            name="start_time"
                            class="form-control"
                            required>


                    </div>





                    <!-- END TIME -->


                    <div class="col-md-4 mb-3">


                        <label>
                            End Time
                        </label>


                        <input type="time"
                            name="end_time"
                            class="form-control"
                            required>


                    </div>



                </div>



                <button type="submit"
                    name="save_slot"
                    class="btn btn-primary">

                    Save Time Slot

                </button>


            </form>


        </div>

    </div>





    <!-- LIST -->

    <div class="card shadow">


        <div class="card-header bg-dark text-white">

            Time Slot List

        </div>



        <div class="card-body">


            <table class="table table-bordered table-hover">


                <tr>

                    <th>ID</th>

                    <th>Day</th>

                    <th>Start Time</th>

                    <th>End Time</th>

                    <th>Action</th>


                </tr>



                <?php


                $result = mysqli_query(
                    $conn,

                    "SELECT * FROM timeslot ORDER BY slot_id DESC"

                );



                while ($row = mysqli_fetch_assoc($result)) {



                ?>


                    <tr>


                        <td>

                            <?php echo $row['slot_id']; ?>

                        </td>



                        <td>

                            <?php echo $row['day']; ?>

                        </td>



                        <td>

                            <?php echo $row['start_time']; ?>

                        </td>



                        <td>

                            <?php echo $row['end_time']; ?>

                        </td>




                        <td>


                            <a href="timeslot.php?delete=<?php echo $row['slot_id']; ?>"

                                class="btn btn-danger btn-sm"

                                onclick="return confirm('Delete Time Slot?')">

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