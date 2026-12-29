
<?php
session_start();
require_once "connection.php";

// CHECK LOGIN
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// SESSION TIMEOUT: 5 MINUTES
if (
    isset($_SESSION["last_activity"]) &&
    (time() - $_SESSION["last_activity"] > 300)
) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}

$_SESSION["last_activity"] = time();

$message = "";
$message_type = "success";

// ADD APPOINTMENT
if (isset($_POST["add_appointment"])) {

    $patient_id = (int)($_POST["patient_id"] ?? 0);
    $doctor_id = (int)($_POST["doctor_id"] ?? 0);

    $appointment_date = str_replace(
        "T",
        " ",
        trim($_POST["appointment_date"] ?? "")
    );

    $status = trim($_POST["status"] ?? "");
    $description = trim($_POST["description"] ?? "");

    $allowed_status = [
        "Pending",
        "Approved",
        "Completed",
        "Cancelled"
    ];

    if (
        $patient_id <= 0 ||
        $doctor_id <= 0 ||
        empty($appointment_date) ||
        !in_array($status, $allowed_status, true)
    ) {
        $message = "Please fill in all required fields correctly.";
        $message_type = "error";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO appointments
            (patient_id, doctor_id, appointment_date, status, description)
            VALUES (?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            die("Database error: " . $conn->error);
        }

        $stmt->bind_param(
            "iisss",
            $patient_id,
            $doctor_id,
            $appointment_date,
            $status,
            $description
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: appointments.php?added=1");
            exit();
        } else {
            $message = "Unable to save appointment: " . $stmt->error;
            $message_type = "error";
            $stmt->close();
        }
    }
}

// DELETE APPOINTMENT
if (isset($_POST["delete_appointment"])) {

    $id = (int)($_POST["delete_id"] ?? 0);

    if ($id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM appointments WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: appointments.php?deleted=1");
            exit();
        } else {
            $message = "Unable to delete appointment.";
            $message_type = "error";
            $stmt->close();
        }

    } else {
        $message = "Invalid appointment ID.";
        $message_type = "error";
    }
}

// SUCCESS MESSAGES
if (isset($_GET["added"])) {
    $message = "Appointment added successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Appointment deleted successfully!";
}

// GET PATIENTS
$patients = $conn->query(
    "SELECT id, first_name, last_name
     FROM patients
     ORDER BY first_name"
);

// GET DOCTORS
$doctors = $conn->query(
    "SELECT id, first_name, last_name
     FROM doctors
     ORDER BY first_name"
);

// SEARCH APPOINTMENTS
$search = trim($_GET["search"] ?? "");

$sql = "SELECT
            a.id,
            a.appointment_date,
            a.status,
            a.description,
            p.first_name AS patient_first,
            p.last_name AS patient_last,
            d.first_name AS doctor_first,
            d.last_name AS doctor_last

        FROM appointments a

        INNER JOIN patients p
            ON a.patient_id = p.id

        INNER JOIN doctors d
            ON a.doctor_id = d.id";

if ($search !== "") {

    $sql .= " WHERE
        CONCAT(p.first_name, ' ', p.last_name) LIKE ?
        OR p.first_name LIKE ?
        OR p.last_name LIKE ?

        OR CONCAT(d.first_name, ' ', d.last_name) LIKE ?
        OR d.first_name LIKE ?
        OR d.last_name LIKE ?

        OR a.status LIKE ?";

}

$sql .= " ORDER BY a.appointment_date DESC";

if ($search !== "") {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Search database error: " . $conn->error);
    }

    $term = "%" . $search . "%";

    $stmt->bind_param(
        "sssssss",
        $term,
        $term,
        $term,
        $term,
        $term,
        $term,
        $term
    );

    $stmt->execute();
    $appointments = $stmt->get_result();

} else {

    $appointments = $conn->query($sql);

    if (!$appointments) {
        die("Database error: " . $conn->error);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Appointments | Yaaqshiid Hospital</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f6fb;
    color: #263449;
}

/* HEADER */

header {
    background: linear-gradient(135deg, #172554, #2563eb);
    color: white;
    padding: 25px 30px;
    text-align: center;
}

header h2 {
    font-size: 27px;
    margin-bottom: 8px;
}

/* NAVIGATION */

nav {
    background: white;
    padding: 17px 30px;
    box-shadow: 0 2px 8px #ddd;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

nav a {
    text-decoration: none;
    color: #1d4ed8;
    font-weight: bold;
}

nav a:hover {
    color: #172554;
}

/* MAIN CONTAINER */

.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 18px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    margin-bottom: 25px;
}

h3 {
    margin-bottom: 22px;
    color: #172554;
}

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

label {
    font-weight: bold;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #d4dce8;
    border-radius: 8px;
    margin-top: 8px;
    outline: none;
}

input:focus, select:focus, textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}

textarea {
    min-height: 90px;
    resize: vertical;
}

button {
    border: none;
    padding: 12px 22px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.2s;
}

.save-btn {
    background: #2563eb;
    color: white;
    margin-top: 20px;
}

.save-btn:hover {
    background: #1d4ed8;
}

/* MESSAGES */

.message {
    padding: 15px 18px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-weight: bold;
}

.success {
    background: #dcfce7;
    color: #166534;
    border-left: 5px solid #16a34a;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    border-left: 5px solid #dc2626;
}

/* SEARCH */

.search {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search input {
    margin: 0;
}

.search button {
    background: #2563eb;
    color: white;
}

.clear-btn {
    background: #e2e8f0;
    color: #334155;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 8px;
    display: inline-block;
}

/* TABLE */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}

th {
    background: #eff6ff;
    color: #172554;
}

tbody tr:hover {
    background: #f8fafc;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    background: #dbeafe;
    color: #1e40af;
    font-size: 12px;
    font-weight: bold;
}

/* DELETE BUTTON */

.delete-btn {
    background: #fee2e2;
    color: #dc2626;
    padding: 8px 13px;
}

.delete-btn:hover {
    background: #dc2626;
    color: white;
}

/* DELETE MODAL */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.65);
    justify-content: center;
    align-items: center;
    z-index: 999;
    padding: 15px;
}

.modal.show {
    display: flex;
}

.modal-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 30px;
    border-radius: 17px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    animation: popUp 0.3s ease;
}

@keyframes popUp {
    from {
        opacity: 0;
        transform: scale(0.8);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.warning-icon {
    width: 75px;
    height: 75px;
    background: #fee2e2;
    color: #dc2626;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 35px;
    margin: 0 auto 18px;
}

.modal-box h2 {
    color: #172554;
    margin-bottom: 12px;
}

.modal-box p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 23px;
}

.modal-actions {
    display: flex;
    justify-content: center;
    gap: 12px;
}

.cancel-btn {
    background: #e2e8f0;
    color: #334155;
}

.confirm-btn {
    background: #dc2626;
    color: white;
}

.cancel-btn:hover {
    background: #cbd5e1;
}

.confirm-btn:hover {
    background: #b91c1c;
}

/* MOBILE */

@media(max-width: 650px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .search {
        flex-direction: column;
    }

    nav {
        justify-content: center;
    }

    header h2 {
        font-size: 22px;
    }

    .modal-actions {
        flex-wrap: wrap;
    }
}

</style>

</head>

<body>

<header>
    <h2>Yaaqshiid Hospital Management System</h2>
    <p>Appointment Management</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <?php if ($message !== ""): ?>

        <div class="message <?= htmlspecialchars($message_type) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <!-- ADD APPOINTMENT -->

    <div class="card">

        <h3>+ Add New Appointment</h3>

        <form method="POST" id="appointmentForm">

            <div class="form-grid">

                <div>
                    <label>Select Patient</label>

                    <select name="patient_id" required>

                        <option value="">Choose Patient</option>

                        <?php while ($p = $patients->fetch_assoc()): ?>

                            <option value="<?= (int)$p["id"] ?>">

                                <?= htmlspecialchars(
                                    $p["first_name"] . " " . $p["last_name"]
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div>
                    <label>Select Doctor</label>

                    <select name="doctor_id" required>

                        <option value="">Choose Doctor</option>

                        <?php while ($d = $doctors->fetch_assoc()): ?>

                            <option value="<?= (int)$d["id"] ?>">

                                <?= htmlspecialchars(
                                    $d["first_name"] . " " . $d["last_name"]
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div>
                    <label>Appointment Date & Time</label>

                    <input
                        type="datetime-local"
                        name="appointment_date"
                        id="appointment_date"
                        min="<?= date('Y-m-d\TH:i') ?>"
                        required
                    >
                </div>

                <div>
                    <label>Appointment Status</label>

                    <select name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>

                <div style="grid-column: 1 / -1">

                    <label>Appointment Details</label>

                    <textarea
                        name="description"
                        placeholder="Example: Patient needs a general medical checkup."
                    ></textarea>

                </div>

            </div>

            <button
                type="submit"
                name="add_appointment"
                class="save-btn"
            >
                Save Appointment
            </button>

        </form>

    </div>

    <!-- ALL APPOINTMENTS -->

    <div class="card">

        <h3>All Appointments</h3>

        <form method="GET" class="search">

            <input
                type="text"
                name="search"
                placeholder="Search patient, doctor or status..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit">Search</button>

            <?php if ($search !== ""): ?>

                <a href="appointments.php" class="clear-btn">
                    Clear Search
                </a>

            <?php endif; ?>

        </form>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($appointments && $appointments->num_rows > 0): ?>

                    <?php while ($row = $appointments->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= (int)$row["id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row["patient_first"] . " " . $row["patient_last"]
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row["doctor_first"] . " " . $row["doctor_last"]
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["appointment_date"]) ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= htmlspecialchars($row["status"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["description"] ?? "") ?>
                            </td>

                            <td>

                                <button
                                    type="button"
                                    class="delete-btn"
                                    onclick="openDeleteModal(<?= (int)$row['id'] ?>)"
                                >
                                    Delete
                                </button>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No appointments found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- DELETE CONFIRMATION MODAL -->

<div class="modal" id="deleteModal">

    <div class="modal-box">

        <div class="warning-icon">!</div>

        <h2>Are You Sure?</h2>

        <p>
            Do you really want to delete this appointment?
            This action cannot be undone.
        </p>

        <div class="modal-actions">

            <button
                type="button"
                class="cancel-btn"
                onclick="closeDeleteModal()"
            >
                Cancel
            </button>

            <form method="POST" id="deleteForm">

                <input
                    type="hidden"
                    name="delete_id"
                    id="delete_id"
                >

                <button
                    type="submit"
                    name="delete_appointment"
                    class="confirm-btn"
                >
                    Yes, Delete
                </button>

            </form>

        </div>

    </div>

</div>

<script>

// OPEN DELETE MODAL

function openDeleteModal(id) {

    document.getElementById("delete_id").value = id;

    document.getElementById("deleteModal").classList.add("show");
}

// CLOSE DELETE MODAL

function closeDeleteModal() {

    document.getElementById("deleteModal").classList.remove("show");
}

// CLOSE MODAL WHEN CLICKING OUTSIDE

document.getElementById("deleteModal").addEventListener("click", function(e) {

    if (e.target === this) {
        closeDeleteModal();
    }

});

// CHECK APPOINTMENT DATE

document.getElementById("appointmentForm").addEventListener("submit", function(e) {

    const dateInput = document.getElementById("appointment_date");

    if (!dateInput.value) {

        e.preventDefault();

        alert("Please select appointment date and time.");

        return;
    }

    if (new Date(dateInput.value) < new Date()) {

        e.preventDefault();

        alert("Appointment date cannot be in the past.");

        dateInput.focus();
    }

});

// AUTOMATICALLY HIDE MESSAGE

setTimeout(function() {

    const message = document.querySelector(".message");

    if (message) {

        message.style.transition = "opacity 0.5s";

        message.style.opacity = "0";

        setTimeout(function() {
            message.remove();
        }, 500);

    }

}, 4000);

</script>

</body>
</html>
