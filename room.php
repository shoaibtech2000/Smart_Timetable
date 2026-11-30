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


// ===============================
// ADD ROOM
// ===============================

if (isset($_POST['save_room'])) {

    $room_name = mysqli_real_escape_string($conn, $_POST['room_name']);
    $room_type = mysqli_real_escape_string($conn, $_POST['room_type']);
    $capacity  = (int) $_POST['capacity'];

    if ($capacity <= 0) {

        echo "<script>
                alert('Capacity must be greater than 0.');
                window.location='room.php';
              </script>";
        exit();
    }

    $check = mysqli_query(
        $conn,
        "SELECT room_id FROM room 
         WHERE room_name='$room_name' 
         LIMIT 1"
    );

    if (mysqli_num_rows($check) > 0) {

        echo "<script>
                alert('This room already exists.');
                window.location='room.php';
              </script>";
        exit();
    }

    $insert = mysqli_query(
        $conn,
        "INSERT INTO room (room_name, room_type, capacity)
         VALUES ('$room_name', '$room_type', '$capacity')"
    );

    if ($insert) {

        echo "<script>
                alert('Room added successfully.');
                window.location='room.php';
              </script>";
        exit();
    } else {

        echo "<script>
                alert('Error while adding room.');
              </script>";
    }
}


// ===============================
// DELETE ROOM
// ===============================

if (isset($_GET['delete'])) {

    $room_id = (int) $_GET['delete'];

    try {

        $delete = mysqli_query(
            $conn,
            "DELETE FROM room WHERE room_id=$room_id"
        );

        if ($delete) {

            echo "<script>
                    alert('Room deleted successfully.');
                    window.location='room.php';
                  </script>";
            exit();
        }
    } catch (mysqli_sql_exception $e) {

        echo "<script>
                alert('This room cannot be deleted because it is being used by another record.');
                window.location='room.php';
              </script>";
        exit();
    }
}


// ===============================
// EDIT ROOM
// ===============================

$edit_room_id = "";
$edit_room_name = "";
$edit_room_type = "";
$edit_capacity = "";

if (isset($_GET['edit'])) {

    $edit_id = (int) $_GET['edit'];

    $edit_query = mysqli_query(
        $conn,
        "SELECT * FROM room WHERE room_id=$edit_id"
    );

    if (mysqli_num_rows($edit_query) == 1) {

        $edit_row = mysqli_fetch_assoc($edit_query);

        $edit_room_id   = $edit_row['room_id'];
        $edit_room_name = $edit_row['room_name'];
        $edit_room_type = $edit_row['room_type'];
        $edit_capacity  = $edit_row['capacity'];
    }
}


// ===============================
// UPDATE ROOM
// ===============================

if (isset($_POST['update_room'])) {

    $room_id   = (int) $_POST['room_id'];
    $room_name = mysqli_real_escape_string($conn, $_POST['room_name']);
    $room_type = mysqli_real_escape_string($conn, $_POST['room_type']);
    $capacity  = (int) $_POST['capacity'];

    if ($capacity <= 0) {

        echo "<script>
                alert('Capacity must be greater than 0.');
                window.location='room.php?edit=$room_id';
              </script>";
        exit();
    }

    $update = mysqli_query(
        $conn,
        "UPDATE room
         SET
            room_name='$room_name',
            room_type='$room_type',
            capacity='$capacity'
         WHERE room_id=$room_id"
    );

    if ($update) {

        echo "<script>
                alert('Room updated successfully.');
                window.location='room.php';
              </script>";
        exit();
    } else {

        echo "<script>
                alert('Error while updating room.');
                window.location='room.php';
              </script>";
        exit();
    }
}

?>

<!-- ===============================
     PAGE HEADER
================================ -->

<div class="container-fluid">


    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>Room Management</h2>


        <!-- CSV IMPORT -->

        <!-- Right Side Buttons Container -->

        <div
            class="d-flex flex-column align-items-end gap-2">
            <a
                href="room_import.php"
                class="btn btn-success">

                📥 Import Room CSV

            </a>

            <button
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#addRoomModal">

                + Add New Room

            </button>
        </div>

    </div>


    <!-- ===============================
     ROOM LIST
================================ -->

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">
                Room List
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>

                            <th>ID</th>

                            <th>Room Name</th>

                            <th>Room Type</th>

                            <th>Capacity</th>

                            <th width="180">Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        $select = mysqli_query(
                            $conn,
                            "SELECT * FROM room
                         ORDER BY room_id DESC"
                        );

                        if (mysqli_num_rows($select) > 0) {

                            while ($row = mysqli_fetch_assoc($select)) {

                        ?>

                                <tr>

                                    <td>
                                        <?php echo $row['room_id']; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['room_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['room_type']); ?>
                                    </td>

                                    <td>
                                        <?php echo $row['capacity']; ?>
                                    </td>

                                    <td>

                                        <a
                                            href="room.php?edit=<?php echo $row['room_id']; ?>"
                                            class="btn btn-warning btn-sm">

                                            Edit

                                        </a>

                                        <a
                                            href="room.php?delete=<?php echo $row['room_id']; ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this room?')">

                                            Delete

                                        </a>

                                    </td>

                                </tr>

                            <?php

                            }
                        } else {

                            ?>

                            <tr>

                                <td colspan="5" class="text-center">

                                    No Rooms Found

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


<!-- ===============================
     ADD ROOM MODAL
================================ -->

<div
    class="modal fade"
    id="addRoomModal"
    tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title">
                    Add New Room
                </h5>

                <button
                    type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <form action="" method="POST">

                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label">
                            Room Name
                        </label>

                        <input
                            type="text"
                            name="room_name"
                            class="form-control"
                            placeholder="Example: Room-101"
                            required>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Room Type
                        </label>

                        <select
                            name="room_type"
                            class="form-select"
                            required>

                            <option value="">
                                Select Room Type
                            </option>

                            <option value="Classroom">
                                Classroom
                            </option>

                            <option value="Computer Lab">
                                Computer Lab
                            </option>

                            <option value="Laboratory">
                                Laboratory
                            </option>

                            <option value="Seminar Hall">
                                Seminar Hall
                            </option>

                        </select>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Capacity
                        </label>

                        <input
                            type="number"
                            name="capacity"
                            class="form-control"
                            placeholder="Example: 50"
                            min="1"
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
                        name="save_room"
                        class="btn btn-primary">

                        Save Room

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- ===============================
     EDIT ROOM MODAL
================================ -->

<?php if ($edit_room_id != "") { ?>

    <div
        class="modal fade show"
        id="editRoomModal"
        tabindex="-1"
        style="display:block;"
        aria-modal="true"
        role="dialog">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header bg-warning">

                    <h5 class="modal-title">
                        Edit Room
                    </h5>

                    <a
                        href="room.php"
                        class="btn-close">
                    </a>

                </div>

                <form action="" method="POST">

                    <input
                        type="hidden"
                        name="room_id"
                        value="<?php echo $edit_room_id; ?>">


                    <div class="modal-body">

                        <div class="mb-3">

                            <label class="form-label">
                                Room Name
                            </label>

                            <input
                                type="text"
                                name="room_name"
                                class="form-control"
                                value="<?php echo htmlspecialchars($edit_room_name); ?>"
                                required>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Room Type
                            </label>

                            <select
                                name="room_type"
                                class="form-select"
                                required>

                                <option
                                    value="Classroom"
                                    <?php echo ($edit_room_type == "Classroom") ? "selected" : ""; ?>>

                                    Classroom

                                </option>

                                <option
                                    value="Computer Lab"
                                    <?php echo ($edit_room_type == "Computer Lab") ? "selected" : ""; ?>>

                                    Computer Lab

                                </option>

                                <option
                                    value="Laboratory"
                                    <?php echo ($edit_room_type == "Laboratory") ? "selected" : ""; ?>>

                                    Laboratory

                                </option>

                                <option
                                    value="Seminar Hall"
                                    <?php echo ($edit_room_type == "Seminar Hall") ? "selected" : ""; ?>>

                                    Seminar Hall

                                </option>

                            </select>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Capacity
                            </label>

                            <input
                                type="number"
                                name="capacity"
                                class="form-control"
                                value="<?php echo $edit_capacity; ?>"
                                min="1"
                                required>

                        </div>

                    </div>


                    <div class="modal-footer">

                        <a
                            href="room.php"
                            class="btn btn-secondary">

                            Close

                        </a>

                        <button
                            type="submit"
                            name="update_room"
                            class="btn btn-warning">

                            Update Room

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <div class="modal-backdrop fade show"></div>

<?php } ?>


<?php

require_once __DIR__ . "/../includes/footer.php";

?>