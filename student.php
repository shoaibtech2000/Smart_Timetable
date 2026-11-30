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
| ADD STUDENT
|--------------------------------------------------------------------------
*/

if (isset($_POST['save_student'])) {

    $student_name = trim($_POST['student_name'] ?? '');

    $registration_no = trim($_POST['registration_no'] ?? '');

    $program_id = intval($_POST['program_id'] ?? 0);

    $section_id = intval($_POST['section_id'] ?? 0);

    $session_id = intval($_POST['session_id'] ?? 0);


    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    if (
        $student_name === "" ||
        $registration_no === "" ||
        $program_id <= 0 ||
        $section_id <= 0 ||
        $session_id <= 0
    ) {

        $error = "Please fill all fields.";
    } else {

        $student_name = mysqli_real_escape_string(
            $conn,
            $student_name
        );

        $registration_no = mysqli_real_escape_string(
            $conn,
            $registration_no
        );


        /*
        |--------------------------------------------------------------------------
        | Check Duplicate Registration Number
        |--------------------------------------------------------------------------
        */

        $check_query = "
            SELECT student_id
            FROM students
            WHERE registration_no = '$registration_no'
            LIMIT 1
        ";

        $check_result = mysqli_query(
            $conn,
            $check_query
        );


        if ($check_result && mysqli_num_rows($check_result) > 0) {

            $error = "Registration number already exists.";
        } else {


            /*
            |--------------------------------------------------------------------------
            | Insert Student
            |--------------------------------------------------------------------------
            */

            $insert_query = "
                INSERT INTO students
                (
                    student_name,
                    registration_no,
                    program_id,
                    section_id,
                    session_id
                )
                VALUES
                (
                    '$student_name',
                    '$registration_no',
                    $program_id,
                    $section_id,
                    $session_id
                )
            ";


            $insert_result = mysqli_query(
                $conn,
                $insert_query
            );


            if ($insert_result) {

                $message = "Student added successfully.";
            } else {

                $error = "Unable to add student: " .
                    mysqli_error($conn);
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| DELETE STUDENT
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $student_id = intval($_GET['delete']);


    if ($student_id > 0) {

        $delete_query = "
            DELETE FROM students
            WHERE student_id = $student_id
        ";


        $delete_result = mysqli_query(
            $conn,
            $delete_query
        );


        if ($delete_result) {

            $message = "Student deleted successfully.";
        } else {

            $error = "Unable to delete student: " .
                mysqli_error($conn);
        }
    }
}


/*
|--------------------------------------------------------------------------
| FETCH PROGRAMS
|--------------------------------------------------------------------------
*/

$programs_query = "
    SELECT
        program_id,
        program_name
    FROM program
    ORDER BY program_name ASC
";


$programs = mysqli_query(
    $conn,
    $programs_query
);


/*
|--------------------------------------------------------------------------
| FETCH SECTIONS
|--------------------------------------------------------------------------
*/

// Check whether the section table contains program_id.
// Some database versions store sections without a program relationship.
$sectionColumns = [];
$columnResult = mysqli_query($conn, "SHOW COLUMNS FROM section");
if ($columnResult) {
    while ($column = mysqli_fetch_assoc($columnResult)) {
        $sectionColumns[] = $column['Field'];
    }
}
$sectionHasProgramId = in_array('program_id', $sectionColumns, true);

$sections_query = $sectionHasProgramId
    ? "SELECT section_id, section_name, program_id FROM section ORDER BY section_name ASC"
    : "SELECT section_id, section_name FROM section ORDER BY section_name ASC";

$sections = mysqli_query($conn, $sections_query);
if (!$sections) {
    $error = "Unable to load sections: " . mysqli_error($conn);
}


/*
|--------------------------------------------------------------------------
| FETCH SESSIONS
|--------------------------------------------------------------------------
*/

$sessions_query = "
    SELECT
        session_id,
        session_name
    FROM session
    ORDER BY session_id DESC
";


$sessions = mysqli_query(
    $conn,
    $sessions_query
);


/*
|--------------------------------------------------------------------------
| FETCH STUDENTS
|--------------------------------------------------------------------------
*/

$students_query = "

    SELECT

        st.student_id,

        st.student_name,

        st.registration_no,

        p.program_name,

        sec.section_name,

        ses.session_name

    FROM students st

    INNER JOIN program p
        ON st.program_id = p.program_id

    INNER JOIN section sec
        ON st.section_id = sec.section_id

    INNER JOIN session ses
        ON st.session_id = ses.session_id

    ORDER BY st.student_id DESC

";


$students = mysqli_query(
    $conn,
    $students_query
);

?>


<!--
========================================================================
STUDENT MANAGEMENT CONTENT
========================================================================
-->



<!--
    --------------------------------------------------------------------
    PAGE HEADER
    --------------------------------------------------------------------
    -->

<div class="container-fluid px-3 px-md-4 py-4">


    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">
                Student Management
            </h2>

        </div>


        <!-- CSV IMPORT -->

        <div class="mt-3 mt-md-0">

            <a
                href="student_import.php"
                class="btn btn-success">

                📥 Import Students CSV

            </a>

        </div>

    </div>



    <!--
    --------------------------------------------------------------------
    ALERTS
    --------------------------------------------------------------------
    -->

    <?php if ($message !== ""): ?>

        <div
            class="alert alert-success alert-dismissible fade show"
            role="alert">

            <?php
            echo htmlspecialchars($message);
            ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div
            class="alert alert-danger alert-dismissible fade show"
            role="alert">

            <?php
            echo htmlspecialchars($error);
            ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>



    <!--
    ====================================================================
    ADD STUDENT
    ====================================================================
    -->

    <div class="card shadow-sm mb-4">


        <!-- CARD HEADER -->

        <div class="card-header">

            <h5 class="mb-0">
                Add New Student
            </h5>

        </div>


        <!-- CARD BODY -->

        <div class="card-body">


            <form
                method="POST"
                action="">


                <div class="row">


                    <!--
                    ----------------------------------------------------
                    STUDENT NAME
                    ----------------------------------------------------
                    -->

                    <div class="col-md-6 mb-3">

                        <label
                            for="student_name"
                            class="form-label">

                            Student Name

                        </label>


                        <input
                            type="text"
                            name="student_name"
                            id="student_name"
                            class="form-control"
                            placeholder="Enter student name"
                            required>

                    </div>



                    <!--
                    ----------------------------------------------------
                    REGISTRATION NUMBER
                    ----------------------------------------------------
                    -->

                    <div class="col-md-6 mb-3">

                        <label
                            for="registration_no"
                            class="form-label">

                            Registration No.

                        </label>


                        <input
                            type="text"
                            name="registration_no"
                            id="registration_no"
                            class="form-control"
                            placeholder="e.g. BSCS-2026-001"
                            required>

                    </div>



                    <!--
                    ----------------------------------------------------
                    PROGRAM
                    ----------------------------------------------------
                    -->

                    <div class="col-md-4 mb-3">

                        <label
                            for="program_id"
                            class="form-label">

                            Program

                        </label>


                        <select
                            name="program_id"
                            id="program_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select Program
                            </option>


                            <?php

                            if (
                                $programs &&
                                mysqli_num_rows($programs) > 0
                            ):

                                while (
                                    $program =
                                    mysqli_fetch_assoc($programs)
                                ):

                            ?>

                                    <option
                                        value="<?php
                                                echo $program['program_id'];
                                                ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $program['program_name']
                                        );
                                        ?>

                                    </option>

                            <?php

                                endwhile;

                            endif;

                            ?>

                        </select>

                    </div>



                    <!--
                    ----------------------------------------------------
                    SECTION
                    ----------------------------------------------------
                    -->

                    <div class="col-md-4 mb-3">

                        <label
                            for="section_id"
                            class="form-label">

                            Section

                        </label>


                        <select
                            name="section_id"
                            id="section_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select Section
                            </option>


                            <?php

                            if (
                                $sections &&
                                mysqli_num_rows($sections) > 0
                            ):

                                while (
                                    $section =
                                    mysqli_fetch_assoc($sections)
                                ):

                            ?>

                                    <option
                                        value="<?php echo (int)$section['section_id']; ?>"
                                        <?php if ($sectionHasProgramId): ?>
                                        data-program="<?php echo (int)$section['program_id']; ?>"
                                        <?php endif; ?>>

                                        <?php
                                        echo htmlspecialchars(
                                            $section['section_name']
                                        );
                                        ?>

                                    </option>

                            <?php

                                endwhile;

                            endif;

                            ?>

                        </select>

                    </div>



                    <!--
                    ----------------------------------------------------
                    SESSION
                    ----------------------------------------------------
                    -->

                    <div class="col-md-4 mb-3">

                        <label
                            for="session_id"
                            class="form-label">

                            Session

                        </label>


                        <select
                            name="session_id"
                            id="session_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select Session
                            </option>


                            <?php

                            if (
                                $sessions &&
                                mysqli_num_rows($sessions) > 0
                            ):

                                while (
                                    $session =
                                    mysqli_fetch_assoc($sessions)
                                ):

                            ?>

                                    <option
                                        value="<?php
                                                echo $session['session_id'];
                                                ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $session['session_name']
                                        );
                                        ?>

                                    </option>

                            <?php

                                endwhile;

                            endif;

                            ?>

                        </select>

                    </div>

                </div>



                <!--
                --------------------------------------------------------
                ADD BUTTON
                --------------------------------------------------------
                -->

                <button
                    type="submit"
                    name="save_student"
                    class="btn btn-primary">

                    <i class="fas fa-user-plus"></i>

                    Add Student

                </button>


            </form>

        </div>

    </div>



    <!--
    ====================================================================
    STUDENT LIST
    ====================================================================
    -->

    <div class="card shadow-sm">


        <!-- CARD HEADER -->

        <div class="card-header">

            <h5 class="mb-0">
                Student List
            </h5>

        </div>


        <!-- CARD BODY -->

        <div class="card-body">


            <div class="table-responsive">


                <table
                    class="table table-bordered table-hover align-middle mb-0">

                    <thead>

                        <tr>

                            <th>
                                #
                            </th>

                            <th>
                                Student Name
                            </th>

                            <th>
                                Registration No.
                            </th>

                            <th>
                                Program
                            </th>

                            <th>
                                Section
                            </th>

                            <th>
                                Session
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php

                        $count = 1;


                        if (
                            $students &&
                            mysqli_num_rows($students) > 0
                        ):

                            while (
                                $student =
                                mysqli_fetch_assoc($students)
                            ):

                        ?>


                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?php
                                        echo $count++;
                                        ?>

                                    </td>



                                    <!-- NAME -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $student['student_name']
                                        );
                                        ?>

                                    </td>



                                    <!-- REGISTRATION -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $student['registration_no']
                                        );
                                        ?>

                                    </td>



                                    <!-- PROGRAM -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $student['program_name']
                                        );
                                        ?>

                                    </td>



                                    <!-- SECTION -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $student['section_name']
                                        );
                                        ?>

                                    </td>



                                    <!-- SESSION -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $student['session_name']
                                        );
                                        ?>

                                    </td>



                                    <!-- ACTION -->

                                    <td>

                                        <a
                                            href="student.php?delete=<?php
                                                                        echo $student['student_id'];
                                                                        ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="
                                            return confirm(
                                                'Are you sure you want to delete this student?'
                                            );
                                        ">

                                            <i
                                                class="fas fa-trash"></i>

                                            Delete

                                        </a>

                                    </td>


                                </tr>


                            <?php

                            endwhile;

                        else:

                            ?>


                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted py-4">

                                    No students found.

                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </div>

    </div>


</div>



<!--
========================================================================
PROGRAM → SECTION FILTER
========================================================================
-->

<script>
    document.addEventListener(
        "DOMContentLoaded",
        function() {

            const programSelect =
                document.getElementById("program_id");

            const sectionSelect =
                document.getElementById("section_id");


            if (!programSelect || !sectionSelect) {
                return;
            }


            // Filter sections only when the section table has program_id.
            // If it does not, show all sections instead of hiding every option.
            const sectionOptions = sectionSelect.querySelectorAll("option[data-program]");

            if (sectionOptions.length > 0) {
                programSelect.addEventListener("change", function() {
                    const selectedProgram = this.value;
                    sectionSelect.value = "";

                    sectionSelect.querySelectorAll("option").forEach(function(option) {
                        if (option.value === "") {
                            option.style.display = "";
                        } else if (option.dataset.program === selectedProgram) {
                            option.style.display = "";
                        } else {
                            option.style.display = "none";
                        }
                    });
                });
            }

        }
    );
</script>



<?php

/*
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../includes/footer.php";

?>