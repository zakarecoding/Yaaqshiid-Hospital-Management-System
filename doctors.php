
<?php
session_start();
require_once "connection.php";

// CHECK LOGIN
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// SESSION TIMEOUT - 5 MINUTES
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

// CSRF TOKEN
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$success = "";

// ADD DOCTOR
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_doctor"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errors[] = "Invalid request. Please try again.";
    } else {

        $first_name = trim($_POST["first_name"] ?? "");
        $last_name = trim($_POST["last_name"] ?? "");
        $gender = $_POST["gender"] ?? "";
        $specialization = trim($_POST["specialization"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $address = trim($_POST["address"] ?? "");

        if (
            $first_name === "" ||
            $last_name === "" ||
            $specialization === "" ||
            $phone === "" ||
            $email === "" ||
            $address === ""
        ) {
            $errors[] = "Please fill in all required fields.";
        }

        if (!in_array($gender, ["Male", "Female"], true)) {
            $errors[] = "Please select a valid gender.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        // CHECK DUPLICATE EMAIL OR PHONE
        if (empty($errors)) {

            $check = $conn->prepare(
                "SELECT id FROM doctors WHERE email = ? OR phone = ?"
            );

            $check->bind_param("ss", $email, $phone);
            $check->execute();

            $duplicate = $check->get_result();

            if ($duplicate->num_rows > 0) {
                $errors[] = "Email or phone already exists.";
            }

            $check->close();
        }

        // INSERT DOCTOR
        if (empty($errors)) {

            $stmt = $conn->prepare(
                "INSERT INTO doctors
                (first_name, last_name, gender, specialization, phone, email, address)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssssss",
                $first_name,
                $last_name,
                $gender,
                $specialization,
                $phone,
                $email,
                $address
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: doctors.php?added=1");
                exit();
            } else {
                $errors[] = "Unable to add doctor.";
                $stmt->close();
            }
        }
    }
}

// DELETE DOCTOR - POST ONLY
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_doctor"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errors[] = "Invalid request. Please try again.";
    } else {

        $id = filter_var(
            $_POST["delete_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if (!$id || $id <= 0) {
            $errors[] = "Invalid doctor ID.";
        } else {

            try {
                $stmt = $conn->prepare(
                    "DELETE FROM doctors WHERE id = ?"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    $stmt->close();
                    header("Location: doctors.php?deleted=1");
                    exit();
                } else {
                    $errors[] = "Doctor was not found.";
                }

                $stmt->close();

            } catch (mysqli_sql_exception $e) {
                $errors[] = "This doctor cannot be deleted because appointments or other records are linked to this doctor.";
            }
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET["added"])) {
    $success = "Doctor added successfully!";
}

if (isset($_GET["deleted"])) {
    $success = "Doctor deleted successfully!";
}

if (isset($_GET["updated"])) {
    $success = "Doctor updated successfully!";
}

// SEARCH DOCTORS
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $sql = "SELECT * FROM doctors
            WHERE CONCAT(first_name, ' ', last_name) LIKE ?
            OR first_name LIKE ?
            OR last_name LIKE ?
            OR specialization LIKE ?
            OR phone LIKE ?
            ORDER BY id DESC";

    $stmt = $conn->prepare($sql);

    $keyword = "%$search%";

    $stmt->bind_param(
        "sssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

    $stmt->execute();
    $doctors = $stmt->get_result();
    $stmt->close();

} else {

    $doctors = $conn->query(
        "SELECT * FROM doctors ORDER BY id DESC"
    );
}

$total_doctors = $doctors->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Doctors Management | Hospital Management System</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f7fc;
    color: #263449;
    padding: 30px;
}

.container {
    max-width: 1250px;
    margin: auto;
}

/* HEADER */
.header {
    background: linear-gradient(120deg, #173b70, #2563eb);
    padding: 25px;
    border-radius: 12px;
    color: white;
    margin-bottom: 25px;
    text-align: center;
}

.header h2 {
    margin-bottom: 10px;
}

.header p {
    margin-bottom: 5px;
}

/* BACK BUTTON */
.back-wrapper {
    text-align: left;
    margin-top: 15px;
}

.back {
    display: inline-block;
    color: white;
    text-decoration: none;
    background: rgba(255,255,255,0.15);
    padding: 10px 15px;
    border-radius: 6px;
}

.back:hover {
    background: rgba(255,255,255,0.25);
}

/* CARDS */
.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.card h2 {
    color: #173b70;
    margin-bottom: 20px;
}

/* FORM */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-group {
    margin-bottom: 10px;
}

.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5e0;
    border-radius: 6px;
    outline: none;
}

input:focus, select:focus {
    border-color: #2563eb;
}

/* BUTTONS */
button {
    border: none;
    padding: 12px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
    color: white;
}

.add-btn {
    width: 100%;
    margin-top: 15px;
    background: #2563eb;
}

.add-btn:hover {
    background: #173b70;
}

/* SEARCH */
.search-box {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-box input {
    flex: 1;
}

.search-btn {
    background: #2563eb;
}

.reset-btn {
    display: inline-block;
    background: #64748b;
    color: white;
    padding: 12px 16px;
    text-decoration: none;
    border-radius: 6px;
}

/* TABLE */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
}

th {
    background: #f4f7fc;
    color: #173b70;
}

/* EDIT AND DELETE */
.action-buttons {
    display: flex;
    align-items: center;
    gap: 10px;
    white-space: nowrap;
}

.edit {
    display: inline-block;
    background: #16a34a;
    text-decoration: none;
    color: white;
    padding: 9px 14px;
    border-radius: 5px;
}

.edit:hover {
    background: #15803d;
}

.delete {
    display: inline-block;
    background: #dc3545;
    color: white;
    padding: 9px 14px;
    border-radius: 5px;
}

.delete:hover {
    background: #b91c1c;
}

/* MESSAGES */
.success {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
}

/* DELETE MODAL */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.70);
    backdrop-filter: blur(5px);
    justify-content: center;
    align-items: center;
    z-index: 9999;
    padding: 15px;
}

.modal-box {
    background: white;
    width: 90%;
    max-width: 420px;
    padding: 35px 25px;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    animation: modalShow 0.3s ease;
}

@keyframes modalShow {
    from {
        opacity: 0;
        transform: translateY(-30px) scale(0.9);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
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
    font-size: 38px;
    margin: 0 auto 20px;
}

.modal-box h2 {
    color: #1e293b;
    margin-bottom: 12px;
}

.modal-box p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 25px;
}

.modal-actions {
    display: flex;
    gap: 12px;
}

.cancel-btn,
.confirm-delete-btn {
    flex: 1;
    padding: 13px;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
    color: white;
}

.cancel-btn {
    background: #64748b;
}

.confirm-delete-btn {
    background: #dc2626;
}

@media(max-width: 600px) {

    body {
        padding: 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

    .search-box {
        flex-direction: column;
    }

    .modal-actions {
        flex-direction: column;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="header">

        <h2>🩺 Doctors Management</h2>

        <p>Manage hospital doctors and their information.</p>

        <div class="back-wrapper">
            <a href="dashboard.php" class="back">
                ← Back to Dashboard
            </a>
        </div>

    </div>

    <?php if ($success !== ""): ?>

        <div class="success">
            <?php echo htmlspecialchars($success); ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($errors)): ?>

        <div class="error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

    <!-- ADD DOCTOR FORM -->
    <div class="card">

        <h2>➕ Add New Doctor</h2>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name"
                           placeholder="Enter First Name" required>
                </div>

                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name"
                           placeholder="Enter Last Name" required>
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Specialization</label>
                    <input type="text" name="specialization"
                           placeholder="e.g. Cardiologist" required>
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone"
                           placeholder="Enter Phone Number" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email"
                           placeholder="Enter Email Address" required>
                </div>

                <div class="form-group full">
                    <label>Address</label>
                    <input type="text" name="address"
                           placeholder="Enter Doctor Address" required>
                </div>

            </div>

            <button type="submit" name="add_doctor" class="add-btn">
                Add Doctor
            </button>

        </form>

    </div>

    <!-- DOCTORS LIST -->
    <div class="card">

        <h2>👨‍⚕️ Doctors List</h2>

        <form method="GET" class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search doctor by full name, specialization or phone..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit" class="search-btn">
                Search
            </button>

            <a href="doctors.php" class="reset-btn">
                Reset
            </a>

        </form>

        <p style="margin-bottom:15px;color:#64748b;">
            Total Doctors:
            <strong><?php echo $total_doctors; ?></strong>
        </p>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Doctor Name</th>
                        <th>Gender</th>
                        <th>Specialization</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total_doctors > 0): ?>

                    <?php while ($doctor = $doctors->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo (int)$doctor["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $doctor["first_name"] . " " .
                                    $doctor["last_name"]
                                ); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["gender"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["specialization"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["phone"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["address"]); ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <!-- EDIT BUTTON -->
                                    <a
                                        href="edit-doctor.php?id=<?php echo (int)$doctor["id"]; ?>"
                                        class="edit"
                                    >
                                        ✏️ Edit
                                    </a>

                                    <!-- DELETE BUTTON -->
                                    <button
                                        type="button"
                                        class="delete"
                                        onclick="openDeleteModal(<?php echo (int)$doctor["id"]; ?>)"
                                    >
                                        🗑 Delete
                                    </button>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" style="text-align:center;">
                            No doctors found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- DELETE CONFIRMATION MODAL -->
<div class="modal-overlay" id="deleteModal">

    <div class="modal-box">

        <div class="warning-icon">⚠️</div>

        <h2>Are You Sure?</h2>

        <p>
            Do you really want to delete this doctor?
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

            <form method="POST" id="deleteForm" style="flex:1;">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                <input type="hidden" name="delete_id" id="deleteId">

                <button
                    type="submit"
                    name="delete_doctor"
                    class="confirm-delete-btn"
                    style="width:100%;"
                >
                    Yes, Delete
                </button>

            </form>

        </div>

    </div>

</div>

<script>

function openDeleteModal(id) {

    document.getElementById("deleteId").value = id;

    document.getElementById("deleteModal").style.display = "flex";
}

function closeDeleteModal() {

    document.getElementById("deleteModal").style.display = "none";

    document.getElementById("deleteId").value = "";
}

document.getElementById("deleteModal").addEventListener("click", function(event) {

    if (event.target === this) {
        closeDeleteModal();
    }

});

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closeDeleteModal();
    }

});

</script>

</body>
</html>
