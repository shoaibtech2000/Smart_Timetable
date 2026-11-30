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
?>

<div class="container-fluid px-3 px-md-4 py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">

        <div>
            <h2>Teacher Timetable</h2>

            <p class="text-muted">
                View timetable according to teacher.
            </p>
        </div>

        <button
            onclick="window.print()"
            class="btn btn-secondary">

            Print Timetable

        </button>

    </div>


    <!-- TEACHER FILTER -->

    <div class="card shadow-sm mb-4 no-print">

        <div class="card-header">

            <strong>
                Select Teacher
            </strong>

        </div>


        <div class="card-body">

            <form method="GET" action="teacher_timetable.php">

                <div class="row">

                    <div class="col-md-5">

                        <label class="form-label">
                            Teacher
                        </label>


                        <select
                            name="faculty_id"
                            class="form-control"
                            required>

                            <option value="">
                                -- Select Teacher --
                            </option>


                            <?php

                            // Sirf wohi teachers dropdown me ayein ge jin ka timetable database me mojood hai
                            $faculty_query = "
                                SELECT DISTINCT
                                    f.faculty_id,
                                    f.faculty_name,
                                    f.designation
                                FROM faculty f
                                INNER JOIN timetable t
                                    ON f.faculty_id = t.faculty_id
                                ORDER BY f.faculty_name
                            ";

                            $faculty_result = mysqli_query(
                                $conn,
                                $faculty_query
                            );


                            if ($faculty_result) {

                                while (
                                    $faculty =
                                    mysqli_fetch_assoc(
                                        $faculty_result
                                    )
                                ) {

                                    $selected = "";

                                    if (
                                        isset($_GET['faculty_id']) &&
                                        $_GET['faculty_id']
                                        ==
                                        $faculty['faculty_id']
                                    ) {

                                        $selected = "selected";
                                    }

                            ?>

                                    <option
                                        value="<?php
                                                echo $faculty['faculty_id'];
                                                ?>"
                                        <?php
                                        echo $selected;
                                        ?>>

                                        <?php
                                        echo htmlspecialchars(
                                            $faculty['faculty_name']
                                        );
                                        ?>

                                        <?php
                                        if (
                                            !empty($faculty['designation'])
                                        ) {
                                            echo " - " .
                                                htmlspecialchars(
                                                    $faculty['designation']
                                                );
                                        }
                                        ?>

                                    </option>

                            <?php

                                }
                            }

                            ?>

                        </select>

                    </div>


                    <div class="col-md-2 d-flex align-items-end">

                        <button
                            type="submit"
                            class="btn btn-primary w-100">

                            View Timetable

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <?php

    /* =========================================================
   SHOW TEACHER TIMETABLE
   ========================================================= */

    if (
        isset($_GET['faculty_id']) &&
        !empty($_GET['faculty_id'])
    ) {

        $faculty_id = intval(
            $_GET['faculty_id']
        );


        /* -----------------------------------------------------
       TEACHER INFORMATION
       ----------------------------------------------------- */

        $teacher_query = "
        SELECT
            faculty_id,
            faculty_name,
            designation
        FROM faculty
        WHERE faculty_id = $faculty_id
        LIMIT 1
    ";

        $teacher_result = mysqli_query(
            $conn,
            $teacher_query
        );

        $teacher = mysqli_fetch_assoc(
            $teacher_result
        );


        /* -----------------------------------------------------
       TEACHER TIMETABLE
       ----------------------------------------------------- */

        $timetable_query = "
        SELECT

            t.timetable_id,
            t.day,
            t.semester,
            t.section_name,

            c.course_code,
            c.course_name,

            ts.start_time,
            ts.end_time,

            r.room_name,

            p.program_name

        FROM timetable t

        LEFT JOIN course c
            ON t.course_id = c.course_id

        LEFT JOIN room r
            ON t.room_id = r.room_id

        LEFT JOIN timeslot ts
            ON t.slot_id = ts.slot_id

        LEFT JOIN sos s
            ON t.sos_id = s.sos_id

        LEFT JOIN program p
            ON s.program_id = p.program_id

        WHERE t.faculty_id = $faculty_id

        ORDER BY

            FIELD(
                t.day,
                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday',
                'Saturday',
                'Sunday'
            ),

            ts.start_time
    ";


        $timetable_result = mysqli_query(
            $conn,
            $timetable_query
        );

    ?>


        <div id="teacher-print-area">

            <!-- PRINT HEADING (Teacher Name & Designation) -->
            <div class="d-none d-print-block text-center border-bottom pb-3 mb-3">
                <h4 class="fw-bold mb-1">Smart Academic Timetable Management System</h4>
                <h5 class="fw-bold text-primary mb-1">
                    Teacher: <?php echo htmlspecialchars($teacher['faculty_name'] ?? ''); ?>
                </h5>
                <?php if (!empty($teacher['designation'])): ?>
                    <p class="text-muted mb-0">
                        Designation: <?php echo htmlspecialchars($teacher['designation']); ?>
                    </p>
                <?php endif; ?>
            </div>

        <!-- TEACHER INFORMATION -->

        <div class="card shadow-sm mb-4 no-print">

            <div class="card-body">

                <h4>
                    <?php

                    echo htmlspecialchars(
                        $teacher['faculty_name'] ?? ''
                    );

                    ?>
                </h4>


                <?php

                if (
                    !empty($teacher['designation'])
                ) {

                ?>

                    <p class="text-muted mb-0">

                        <?php

                        echo htmlspecialchars(
                            $teacher['designation']
                        );

                        ?>

                    </p>

                <?php

                }

                ?>

            </div>

        </div>


        <!-- TIMETABLE -->

        <div class="card shadow-sm mb-4">

            <div class="card-header">

                <strong>
                    Teacher Schedule
                </strong>

            </div>


            <div class="card-body">

                <?php

                if (
                    $timetable_result &&
                    mysqli_num_rows(
                        $timetable_result
                    ) > 0
                ) {

                ?>

                    <div class="table-responsive">

                        <table
                            class="table table-bordered table-striped table-hover">

                            <thead class="table-dark">

                                <tr>

                                    <th>#</th>

                                    <th>Day</th>

                                    <th>Time</th>

                                    <th>Course</th>

                                    <th>Room</th>

                                    <th>Program</th>

                                    <th>Section</th>

                                    <th>Semester</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php

                                $count = 1;

                                while (
                                    $row =
                                    mysqli_fetch_assoc(
                                        $timetable_result
                                    )
                                ) {

                                ?>

                                    <tr>

                                        <td>
                                            <?php
                                            echo $count++;
                                            ?>
                                        </td>


                                        <td>

                                            <strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    $row['day'] ?? ''
                                                );
                                                ?>

                                            </strong>

                                        </td>


                                        <td>

                                            <?php

                                            if (!empty($row['start_time'])) {
                                                echo date(
                                                    "h:i A",
                                                    strtotime(
                                                        $row['start_time']
                                                    )
                                                );
                                            }

                                            ?>

                                            -

                                            <?php

                                            if (!empty($row['end_time'])) {
                                                echo date(
                                                    "h:i A",
                                                    strtotime(
                                                        $row['end_time']
                                                    )
                                                );
                                            }

                                            ?>

                                        </td>


                                        <td>

                                            <strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    $row['course_code'] ?? ''
                                                );
                                                ?>

                                            </strong>

                                            <br>

                                            <small>

                                                <?php
                                                echo htmlspecialchars(
                                                    $row['course_name'] ?? ''
                                                );
                                                ?>

                                            </small>

                                        </td>


                                        <td>

                                            <span class="badge bg-secondary">
                                                <?php
                                                echo htmlspecialchars(
                                                    $row['room_name'] ?? 'N/A'
                                                );
                                                ?>
                                            </span>

                                        </td>


                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $row['program_name']
                                                    ??
                                                    '-'
                                            );
                                            ?>

                                        </td>


                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $row['section_name']
                                                    ??
                                                    '-'
                                            );
                                            ?>

                                        </td>


                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $row['semester']
                                                    ??
                                                    '-'
                                            );
                                            ?>

                                        </td>

                                    </tr>

                                <?php

                                }

                                ?>

                            </tbody>

                        </table>

                    </div>

                <?php

                } else {

                ?>

                    <div class="alert alert-warning mb-0">

                        <strong>
                            No timetable found.
                        </strong>

                        <br>

                        Is teacher ke liye abhi koi timetable entry
                        available nahi hai.

                    </div>

                <?php

                }

                ?>

            </div>

        </div>

        </div><!-- /#teacher-print-area -->

    <?php

    }

    ?>

</div>


<!-- PRINT CSS -->

<style>
    @media print {
        @page {
            size: A4 landscape;
            margin: 0;
        }

        body {
            padding: 12mm 10mm !important;
            margin: 0 !important;
            background: #ffffff !important;
        }

        body * {
            visibility: hidden;
        }

        #teacher-print-area,
        #teacher-print-area * {
            visibility: visible;
        }

        #teacher-print-area {
            position: absolute;
            left: 10mm;
            top: 10mm;
            width: calc(100% - 20mm);
        }

        #teacher-print-area .card {
            position: static !important;
            width: 100% !important;
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
            margin-bottom: 12px !important;
        }

        .no-print,
        button,
        a,
        select,
        form {
            display: none !important;
        }

    }
</style>


<?php

require_once __DIR__ . "/../includes/footer.php";

?>