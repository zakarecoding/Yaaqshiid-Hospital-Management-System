
<?php
session_start();
require_once "connection.php";

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Automatic session expiration: 5 minutes
if (
    isset($_SESSION["last_activity"]) &&
    (time() - $_SESSION["last_activity"] > 300)
) {
    $_SESSION = [];
    session_destroy();

    header("Location: login.php?expired=1");
    exit();
}

$_SESSION["last_activity"] = time();

// CSRF security token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
$error = "";

// Handle Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";

    } else {

        $action = $_POST["action"] ?? "";

        try {

            // ADD OR UPDATE PATIENT
            if ($action === "add" || $action === "update") {

                $first_name = trim($_POST["first_name"] ?? "");
                $last_name = trim($_POST["last_name"] ?? "");
                $sex = $_POST["sex"] ?? "";
                $date_of_birth = $_POST["date_of_birth"] ?? "";
                $phone = trim($_POST["phone"] ?? "");
                $address = trim($_POST["address"] ?? "");

                if (
                    $first_name === "" ||
                    $last_name === "" ||
                    $date_of_birth === "" ||
                    $phone === "" ||
                    $address === "" ||
                    !in_array($sex, ["Male", "Female"], true)
                ) {
                    throw new Exception("Please fill in all fields correctly.");
                }

                $date = DateTime::createFromFormat("!Y-m-d", $date_of_birth);

                if (!$date || $date->format("Y-m-d") !== $date_of_birth) {
                    throw new Exception("Please enter a valid date of birth.");
                }

                if ($date > new DateTime("today")) {
                    throw new Exception("Date of birth cannot be in the future.");
                }

                if ($action === "add") {

                    $sql = "INSERT INTO patients
                    (first_name, last_name, sex, date_of_birth, phone, address)
                    VALUES (?, ?, ?, ?, ?, ?)";

                    $stmt = mysqli_prepare($conn, $sql);

                    if (!$stmt) {
                        throw new Exception("Database error: " . mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssss",
                        $first_name,
                        $last_name,
                        $sex,
                        $date_of_birth,
                        $phone,
                        $address
                    );

                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    header("Location: patients.php?msg=added");
                    exit();

                } else {

                    $id = (int)($_POST["id"] ?? 0);

                    if ($id <= 0) {
                        throw new Exception("Invalid patient ID.");
                    }

                    $sql = "UPDATE patients SET
                    first_name = ?,
                    last_name = ?,
                    sex = ?,
                    date_of_birth = ?,
                    phone = ?,
                    address = ?
                    WHERE id = ?";

                    $stmt = mysqli_prepare($conn, $sql);

                    if (!$stmt) {
                        throw new Exception("Database error: " . mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssi",
                        $first_name,
                        $last_name,
                        $sex,
                        $date_of_birth,
                        $phone,
                        $address,
                        $id
                    );

                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    header("Location: patients.php?msg=updated");
                    exit();
                }
            }

            // DELETE PATIENT
            elseif ($action === "delete") {

                $id = (int)($_POST["id"] ?? 0);

                if ($id <= 0) {
                    throw new Exception("Invalid patient ID.");
                }

                // Check whether patient exists
                $checkPatient = mysqli_prepare(
                    $conn,
                    "SELECT id FROM patients WHERE id = ?"
                );

                mysqli_stmt_bind_param($checkPatient, "i", $id);
                mysqli_stmt_execute($checkPatient);

                $patientResult = mysqli_stmt_get_result($checkPatient);
                $patientExists = mysqli_fetch_assoc($patientResult);

                mysqli_stmt_close($checkPatient);

                if (!$patientExists) {
                    throw new Exception("Patient was not found.");
                }

                // Check related payments
                $checkPayments = mysqli_prepare(
                    $conn,
                    "SELECT COUNT(*) AS total
                     FROM payments
                     WHERE patient_id = ?"
                );

                if (!$checkPayments) {
                    throw new Exception("Unable to check patient payments.");
                }

                mysqli_stmt_bind_param($checkPayments, "i", $id);
                mysqli_stmt_execute($checkPayments);

                $paymentResult = mysqli_stmt_get_result($checkPayments);
                $paymentData = mysqli_fetch_assoc($paymentResult);

                mysqli_stmt_close($checkPayments);

                if ((int)$paymentData["total"] > 0) {
                    throw new Exception(
                        "This patient has payment records. You cannot delete this patient while payment records exist."
                    );
                }

                // Check related appointments
                $checkAppointments = mysqli_prepare(
                    $conn,
                    "SELECT COUNT(*) AS total
                     FROM appointments
                     WHERE patient_id = ?"
                );

                if (!$checkAppointments) {
                    throw new Exception("Unable to check patient appointments.");
                }

                mysqli_stmt_bind_param($checkAppointments, "i", $id);
                mysqli_stmt_execute($checkAppointments);

                $appointmentResult = mysqli_stmt_get_result($checkAppointments);
                $appointmentData = mysqli_fetch_assoc($appointmentResult);

                mysqli_stmt_close($checkAppointments);

                if ((int)$appointmentData["total"] > 0) {
                    throw new Exception(
                        "This patient has related appointments. Delete or manage those appointments first."
                    );
                }

                // Delete patient only when no related records exist
                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM patients WHERE id = ?"
                );

                if (!$stmt) {
                    throw new Exception("Database error: " . mysqli_error($conn));
                }

                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) === 0) {
                    mysqli_stmt_close($stmt);
                    throw new Exception("Patient was not deleted.");
                }

                mysqli_stmt_close($stmt);

                header("Location: patients.php?msg=deleted");
                exit();
            }

        } catch (Throwable $ex) {

            $error = $ex->getMessage();

            if ($ex instanceof mysqli_sql_exception) {
                $error = "Database error: " . $ex->getMessage();
            }
        }
    }
}

// Success messages
if (isset($_GET["msg"])) {

    $messages = [
        "added" => "Patient registered successfully!",
        "updated" => "Patient updated successfully!",
        "deleted" => "Patient deleted successfully!"
    ];

    $message = $messages[$_GET["msg"]] ?? "";
}

// Search patients
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $sql = "SELECT * FROM patients
            WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR phone LIKE ?
            ORDER BY id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    $keyword = "%" . $search . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $keyword,
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

} else {

    $sql = "SELECT * FROM patients ORDER BY id DESC";
    $result = mysqli_query($conn, $sql);
}

// Edit patient
$edit_patient = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    if ($edit_id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM patients WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);

        $edit_result = mysqli_stmt_get_result($stmt);
        $edit_patient = mysqli_fetch_assoc($edit_result);

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Yaashiid Management System</title>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    color: #1e293b;
}

header {
    background: #0f2942;
    color: white;
    padding: 35px 20px;
    text-align: center;
}

header h2 {
    margin-bottom: 10px;
    font-size: 28px;
}

header p {
    font-size: 16px;
}

nav {
    background: white;
    padding: 16px 35px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

nav a {
    text-decoration: none;
    color: #334155;
    font-weight: bold;
    transition: 0.3s;
}

nav a:hover {
    color: #0d9488;
}

.container {
    max-width: 1250px;
    margin: 30px auto;
    padding: 0 20px;
}

.page-title {
    margin-bottom: 25px;
    text-align: center;
}

.page-title h2 {
    font-size: 28px;
    margin-bottom: 10px;
}

.page-title p {
    color: #64748b;
    font-size: 16px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.card h3 {
    margin-bottom: 20px;
    color: #0f2942;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 17px;
}

input, select {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
}

label {
    font-weight: bold;
    font-size: 14px;
}

.btn {
    display: inline-block;
    padding: 11px 18px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    font-weight: bold;
}

.btn-primary {
    background: #0d9488;
    color: white;
    margin-top: 20px;
}

.btn-edit {
    background: #2563eb;
    color: white;
}

.btn-delete {
    background: #dc2626;
    color: white;
}

.btn-cancel {
    background: #64748b;
    color: white;
    margin-top: 20px;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
    text-align: center;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
    text-align: center;
}

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-form input {
    margin: 0;
}

.search-form button {
    margin: 0;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

th {
    background: #f1f5f9;
    color: #334155;
}

.actions {
    display: flex;
    gap: 7px;
}

.actions form {
    display: inline;
}

footer {
    text-align: center;
    padding: 25px;
    color: #64748b;
}

@media(max-width: 650px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .search-form {
        flex-direction: column;
    }

    nav {
        justify-content: center;
        gap: 12px;
    }

    nav a {
        display: inline-block;
        margin: 5px;
    }
}
</style>
</head>

<body>

<header>
    <h2>Yaashiid Hospital Management System</h2>
    <p>Patients Management Panel</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="appointments.php">Appointments</a>
    <a href="payments.php">Payments</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <div class="page-title">
        <h2>Patients Management</h2>
        <p>Register, view, update and delete hospital patients.</p>
    </div>

    <?php if ($message): ?>
        <div class="message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card">

        <h3>
            <?= $edit_patient ? "Update Patient Information" : "Register New Patient" ?>
        </h3>

        <form method="POST" action="patients.php">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action"
                   value="<?= $edit_patient ? "update" : "add" ?>">

            <?php if ($edit_patient): ?>
                <input type="hidden" name="id"
                       value="<?= e($edit_patient["id"]) ?>">
            <?php endif; ?>

            <div class="form-grid">

                <div>
                    <label>First Name</label>
                    <input type="text" name="first_name"
                           value="<?= e($edit_patient["first_name"] ?? "") ?>"
                           placeholder="Enter first name" required>
                </div>

                <div>
                    <label>Last Name</label>
                    <input type="text" name="last_name"
                           value="<?= e($edit_patient["last_name"] ?? "") ?>"
                           placeholder="Enter last name" required>
                </div>

                <div>
                    <label>Sex</label>
                    <select name="sex" required>
                        <option value="">Select Sex</option>

                        <option value="Male"
                            <?= (($edit_patient["sex"] ?? "") === "Male") ? "selected" : "" ?>>
                            Male
                        </option>

                        <option value="Female"
                            <?= (($edit_patient["sex"] ?? "") === "Female") ? "selected" : "" ?>>
                            Female
                        </option>
                    </select>
                </div>

                <div>
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth"
                           max="<?= date("Y-m-d") ?>"
                           value="<?= e($edit_patient["date_of_birth"] ?? "") ?>"
                           required>
                </div>

                <div>
                    <label>Phone Number</label>
                    <input type="text" name="phone"
                           value="<?= e($edit_patient["phone"] ?? "") ?>"
                           placeholder="Enter phone number" required>
                </div>

                <div>
                    <label>Address</label>
                    <input type="text" name="address"
                           value="<?= e($edit_patient["address"] ?? "") ?>"
                           placeholder="Enter address" required>
                </div>

            </div>

            <button type="submit" class="btn btn-primary">
                <?= $edit_patient ? "Update Patient" : "Register Patient" ?>
            </button>

            <?php if ($edit_patient): ?>
                <a href="patients.php" class="btn btn-cancel">Cancel</a>
            <?php endif; ?>

        </form>
    </div>

    <div class="card">

        <h3>Registered Patients</h3>

        <form method="GET" class="search-form">

            <input type="text" name="search"
                   placeholder="Search by name or phone..."
                   value="<?= e($search) ?>">

            <button type="submit" class="btn btn-primary">Search</button>

            <a href="patients.php" class="btn btn-cancel">Reset</a>

        </form>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Sex</th>
                        <th>Date of Birth</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php while ($patient = mysqli_fetch_assoc($result)): ?>

                        <tr>
                            <td><?= e($patient["id"]) ?></td>
                            <td><?= e($patient["first_name"]) ?></td>
                            <td><?= e($patient["last_name"]) ?></td>
                            <td><?= e($patient["sex"]) ?></td>
                            <td><?= e($patient["date_of_birth"]) ?></td>
                            <td><?= e($patient["phone"]) ?></td>
                            <td><?= e($patient["address"]) ?></td>

                            <td>
                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="patients.php?edit=<?= e($patient["id"]) ?>">
                                        Edit
                                    </a>

                                    <form method="POST" class="delete-form">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="id"
                                               value="<?= e($patient["id"]) ?>">

                                        <button type="submit" class="btn btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">No patients found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

<footer>
    <p>&copy; <?= date("Y") ?> Yaashiid Management System. All Rights Reserved.</p>
</footer>

<script>
// Modern Delete Confirmation
document.querySelectorAll(".delete-form").forEach(form => {

    form.addEventListener("submit", function(event) {

        event.preventDefault();

        Swal.fire({
            title: "Are you sure?",
            text: "This patient will only be deleted if no payments or appointments are linked.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#dc2626",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, Delete!",
            cancelButtonText: "Cancel",
            background: "#ffffff"
        }).then((result) => {

            if (result.isConfirmed) {
                form.submit();
            }

        });

    });

});
</script>

</body>
</html>
