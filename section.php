<?php

session_start();

/* =========================
   ADMIN LOGIN CHECK
========================= */

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../index.php");
    exit();
}

/* =========================
   DATABASE CONNECTION
========================= */

require_once __DIR__ . "/../includes/config.php";


/* =========================
   ADD SECTION
========================= */

if (isset($_POST['save_section'])) {

    $section_name = trim($_POST['section_name'] ?? '');

    if ($section_name === '') {

        $_SESSION['section_error'] = "Please enter a section name.";

        header("Location: section.php");
        exit();
    }

    // Check whether the section already exists
    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT section_id
         FROM section
         WHERE LOWER(TRIM(section_name)) = LOWER(TRIM(?))
         LIMIT 1"
    );

    if (!$check_stmt) {

        $_SESSION['section_error'] = "Unable to check section name.";

        header("Location: section.php");
        exit();
    }

    mysqli_stmt_bind_param(
        $check_stmt,
        "s",
        $section_name
    );

    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);

    if (mysqli_num_rows($check_result) > 0) {

        $_SESSION['section_error'] =
            "Section '" . $section_name .
            "' already exists. Duplicate sections are not allowed.";

        mysqli_stmt_close($check_stmt);

        header("Location: section.php");
        exit();
    }

    mysqli_stmt_close($check_stmt);


    // Insert section if it does not already exist
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO section (section_name)
         VALUES (?)"
    );

    if (!$stmt) {

        $_SESSION['section_error'] = "Unable to prepare section record.";

        header("Location: section.php");
        exit();
    }

    mysqli_stmt_bind_param(
        $stmt,
        "s",
        $section_name
    );

    if (mysqli_stmt_execute($stmt)) {

        $_SESSION['section_success'] =
            "Section added successfully.";
    } else {

        $_SESSION['section_error'] =
            "Unable to add section.";
    }

    mysqli_stmt_close($stmt);

    header("Location: section.php");
    exit();
}


/* =========================
   UPDATE SECTION
========================= */

if (isset($_POST['update_section'])) {

    $section_id = (int) ($_POST['section_id'] ?? 0);

    $section_name = trim($_POST['section_name'] ?? '');

    if ($section_id <= 0 || $section_name === '') {

        $_SESSION['section_error'] =
            "Please enter a valid section name.";

        header("Location: section.php");
        exit();
    }

    // Check duplicate name, excluding the current section
    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT section_id
         FROM section
         WHERE LOWER(TRIM(section_name)) = LOWER(TRIM(?))
           AND section_id != ?
         LIMIT 1"
    );

    if (!$check_stmt) {

        $_SESSION['section_error'] =
            "Unable to check duplicate section name.";

        header("Location: section.php");
        exit();
    }

    mysqli_stmt_bind_param(
        $check_stmt,
        "si",
        $section_name,
        $section_id
    );

    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);

    if (mysqli_num_rows($check_result) > 0) {

        $_SESSION['section_error'] =
            "Section '" . $section_name .
            "' already exists. Please use a different name.";

        mysqli_stmt_close($check_stmt);

        header("Location: section.php?edit=" . $section_id);
        exit();
    }

    mysqli_stmt_close($check_stmt);


    // Update section
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE section
         SET section_name = ?
         WHERE section_id = ?"
    );

    if (!$stmt) {

        $_SESSION['section_error'] = "Unable to prepare section update.";

        header("Location: section.php");
        exit();
    }

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $section_name,
        $section_id
    );

    if (mysqli_stmt_execute($stmt)) {

        $_SESSION['section_success'] =
            "Section updated successfully.";
    } else {

        $_SESSION['section_error'] =
            "Unable to update section.";
    }

    mysqli_stmt_close($stmt);

    header("Location: section.php");
    exit();
}


/* =========================
   DELETE SECTION
========================= */

if (isset($_GET['delete'])) {

    $section_id = (int) $_GET['delete'];

    if ($section_id <= 0) {

        $_SESSION['section_error'] = "Invalid section ID.";

        header("Location: section.php");
        exit();
    }

    try {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM section
             WHERE section_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $section_id
        );

        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {

            $_SESSION['section_success'] =
                "Section deleted successfully.";
        } else {

            $_SESSION['section_error'] =
                "Section not found.";
        }

        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {

        $_SESSION['section_error'] =
            "This section cannot be deleted because it is already used in another record.";
    }

    header("Location: section.php");
    exit();
}


/* =========================
   EDIT SECTION DATA
========================= */

$edit_section = null;

if (isset($_GET['edit'])) {

    $edit_id = (int) $_GET['edit'];

    if ($edit_id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT section_id, section_name
             FROM section
             WHERE section_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $edit_id
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        $edit_section = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);
    }
}


/* =========================
   PAGE HEADER
========================= */

require_once __DIR__ . "/../includes/header.php";
require_once __DIR__ . "/../includes/admin_navbar.php";
require_once __DIR__ . "/../includes/admin_sidebar.php";

?>

<div class="container-fluid">

    <!-- PAGE TITLE AND BUTTONS -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>Section Management</h2>

        <div class="d-flex flex-column align-items-end gap-2">

            <a
                href="section_import.php"
                class="btn btn-success">

                📥 Import Section CSV

            </a>

            <button
                type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addSectionModal">

                + Add New Section

            </button>

        </div>

    </div>


    <!-- SUCCESS NOTIFICATION -->

    <?php if (isset($_SESSION['section_success'])) { ?>

        <div class="alert alert-success alert-dismissible fade show"
            role="alert">

            <?php
            echo htmlspecialchars($_SESSION['section_success']);
            unset($_SESSION['section_success']);
            ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
            </button>

        </div>

    <?php } ?>


    <!-- ERROR NOTIFICATION -->

    <?php if (isset($_SESSION['section_error'])) { ?>

        <div class="alert alert-danger alert-dismissible fade show"
            role="alert">

            <?php
            echo htmlspecialchars($_SESSION['section_error']);
            unset($_SESSION['section_error']);
            ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
            </button>

        </div>

    <?php } ?>


    <!-- SECTION LIST -->

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">Section List</h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>ID</th>
                            <th>Section</th>
                            <th width="180">Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        $select = mysqli_query(
                            $conn,
                            "SELECT section_id, section_name
                             FROM section
                             ORDER BY section_id DESC"
                        );

                        if ($select && mysqli_num_rows($select) > 0) {

                            while ($row = mysqli_fetch_assoc($select)) {

                        ?>

                                <tr>

                                    <td>
                                        <?php
                                        echo (int) $row['section_id'];
                                        ?>
                                    </td>

                                    <td>

                                        <span class="badge bg-primary">

                                            <?php
                                            echo htmlspecialchars(
                                                $row['section_name']
                                            );
                                            ?>

                                        </span>

                                    </td>

                                    <td>

                                        <a
                                            href="section.php?edit=<?php
                                                                    echo (int) $row['section_id'];
                                                                    ?>"
                                            class="btn btn-warning btn-sm">

                                            Edit

                                        </a>

                                        <a
                                            href="section.php?delete=<?php
                                                                        echo (int) $row['section_id'];
                                                                        ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this section?');">

                                            Delete

                                        </a>

                                    </td>

                                </tr>

                            <?php

                            }
                        } else {

                            ?>

                            <tr>

                                <td colspan="3"
                                    class="text-center text-muted">

                                    No Sections Found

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


    <!-- ADD SECTION MODAL -->

    <div
        class="modal fade"
        id="addSectionModal"
        tabindex="-1"
        aria-labelledby="addSectionModalLabel"
        aria-hidden="true">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header bg-primary text-white">

                    <h5
                        class="modal-title"
                        id="addSectionModalLabel">

                        Add New Section

                    </h5>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                    </button>

                </div>

                <form method="POST" action="section.php">

                    <div class="modal-body">

                        <div class="mb-3">

                            <label class="form-label">
                                Section Name
                            </label>

                            <input
                                type="text"
                                name="section_name"
                                class="form-control"
                                placeholder="Example: A"
                                maxlength="100"
                                required>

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
                            name="save_section"
                            class="btn btn-primary">

                            Save Section

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>


<?php if ($edit_section) { ?>

    <!-- EDIT SECTION MODAL -->

    <div
        class="modal fade show"
        id="editSectionModal"
        tabindex="-1"
        aria-labelledby="editSectionModalLabel"
        aria-modal="true"
        role="dialog"
        style="display: block; background: rgba(0,0,0,.5);">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header bg-warning">

                    <h5
                        class="modal-title"
                        id="editSectionModalLabel">

                        Edit Section

                    </h5>

                    <a
                        href="section.php"
                        class="btn-close"
                        aria-label="Close">
                    </a>

                </div>

                <form method="POST" action="section.php">

                    <input
                        type="hidden"
                        name="section_id"
                        value="<?php
                                echo (int) $edit_section['section_id'];
                                ?>">

                    <div class="modal-body">

                        <div class="mb-3">

                            <label class="form-label">
                                Section Name
                            </label>

                            <input
                                type="text"
                                name="section_name"
                                class="form-control"
                                maxlength="100"
                                value="<?php
                                        echo htmlspecialchars(
                                            $edit_section['section_name']
                                        );
                                        ?>"
                                required>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <a
                            href="section.php"
                            class="btn btn-secondary">

                            Cancel

                        </a>

                        <button
                            type="submit"
                            name="update_section"
                            class="btn btn-warning">

                            Update Section

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php } ?>


<?php

require_once __DIR__ . "/../includes/footer.php";

?>