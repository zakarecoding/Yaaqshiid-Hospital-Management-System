
<?php
session_start();
require_once "connection.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Automatic session timeout: 5 minutes
if (isset($_SESSION["last_activity"]) &&
    (time() - $_SESSION["last_activity"] > 300)) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}

$_SESSION["last_activity"] = time();

$message = "";
$messageType = "success";

// ADD DEPARTMENT
if (isset($_POST["add_department"])) {
    $department_name = trim($_POST["department_name"]);
    $description = trim($_POST["description"]);

    if ($department_name === "") {
        $message = "Department name is required!";
        $messageType = "error";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM departments WHERE department_name = ?"
        );
        $check->bind_param("s", $department_name);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "This department already exists!";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO departments (department_name, description)
                 VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $department_name, $description);

            if ($stmt->execute()) {
                header("Location: departments.php?added=1");
                exit();
            } else {
                $message = "Unable to add department.";
                $messageType = "error";
            }
        }
    }
}

// UPDATE DEPARTMENT
if (isset($_POST["update_department"])) {
    $id = (int) $_POST["department_id"];
    $department_name = trim($_POST["department_name"]);
    $description = trim($_POST["description"]);

    if ($department_name === "") {
        $message = "Department name is required!";
        $messageType = "error";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM departments
             WHERE department_name = ? AND id != ?"
        );
        $check->bind_param("si", $department_name, $id);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $message = "This department name already exists!";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare(
                "UPDATE departments
                 SET department_name = ?, description = ?
                 WHERE id = ?"
            );
            $stmt->bind_param("ssi", $department_name, $description, $id);

            if ($stmt->execute()) {
                header("Location: departments.php?updated=1");
                exit();
            } else {
                $message = "Unable to update department.";
                $messageType = "error";
            }
        }
    }
}

// DELETE DEPARTMENT
if (isset($_POST["delete_department"])) {
    $id = (int) $_POST["department_id"];

    $stmt = $conn->prepare(
        "DELETE FROM departments WHERE id = ?"
    );
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: departments.php?deleted=1");
        exit();
    } else {
        $message = "Unable to delete department.";
        $messageType = "error";
    }
}

// SUCCESS MESSAGES
if (isset($_GET["added"])) {
    $message = "Department added successfully!";
}
if (isset($_GET["updated"])) {
    $message = "Department updated successfully!";
}
if (isset($_GET["deleted"])) {
    $message = "Department deleted successfully!";
}

// SEARCH
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $conn->prepare(
        "SELECT * FROM departments
         WHERE department_name LIKE ? OR description LIKE ?
         ORDER BY id DESC"
    );
    $keyword = "%" . $search . "%";
    $stmt->bind_param("ss", $keyword, $keyword);
    $stmt->execute();
    $departments = $stmt->get_result();
} else {
    $departments = $conn->query(
        "SELECT * FROM departments ORDER BY id DESC"
    );
}

// TOTAL DEPARTMENTS
$totalResult = $conn->query(
    "SELECT COUNT(*) AS total FROM departments"
);
$totalDepartments = $totalResult->fetch_assoc()["total"];

// EDIT DATA
$editDepartment = null;

if (isset($_GET["edit"])) {
    $editId = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM departments WHERE id = ?"
    );
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editDepartment = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Department Management</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f6fb;
    color: #263449;
}

.sidebar {
    width: 240px;
    height: 100vh;
    background: #173b70;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 15px;
    color: white;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
    font-size: 21px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 8px;
    border-radius: 7px;
    transition: 0.3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.header h1 {
    color: #173b70;
    font-size: 27px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
    margin-bottom: 25px;
}

.total-card {
    width: 250px;
    border-left: 5px solid #2563eb;
}

.total-card h3 {
    color: #64748b;
    font-size: 15px;
    margin-bottom: 12px;
}

.total-card h2 {
    color: #173b70;
    font-size: 30px;
}

.card h2 {
    color: #173b70;
    margin-bottom: 20px;
    font-size: 20px;
}

.form-group {
    margin-bottom: 17px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d6deeb;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
}

input:focus, textarea:focus {
    border-color: #2563eb;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

.btn {
    padding: 11px 17px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    color: white;
    font-weight: bold;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #2563eb;
}

.btn-primary:hover {
    background: #174fc4;
}

.btn-edit {
    background: #e99a16;
}

.btn-delete {
    background: #dc3545;
}

.btn-delete:hover {
    background: #b91c1c;
}

.btn-cancel {
    background: #64748b;
}

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-form input {
    max-width: 400px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #e8edf5;
}

th {
    background: #f1f5fb;
    color: #173b70;
}

tr:hover {
    background: #f8faff;
}

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.success {
    background: #d1fae5;
    color: #065f46;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #64748b;
}

/* DELETE CONFIRMATION MODAL */

.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.65);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.modal-overlay.show {
    display: flex;
    animation: fadeIn 0.3s ease;
}

.modal-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 30px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0,0,0,0.2);
    animation: slideUp 0.3s ease;
}

.modal-icon {
    width: 75px;
    height: 75px;
    background: #fee2e2;
    color: #dc2626;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 35px;
    margin: 0 auto 20px;
}

.modal-box h2 {
    color: #173b70;
    margin-bottom: 12px;
}

.modal-box p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 25px;
}

.modal-buttons {
    display: flex;
    justify-content: center;
    gap: 12px;
}

.modal-buttons button {
    min-width: 125px;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media(max-width: 800px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .sidebar h2 {
        margin-bottom: 15px;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>🏥 Hospital System</h2>

    <a href="dashboard.php">📊 Dashboard</a>
    <a href="patients.php">👥 Patients</a>
    <a href="doctors.php">🩺 Doctors</a>
    <a href="departments.php" class="active">🏢 Departments</a>
    <a href="appointments.php">📅 Appointments</a>
    <a href="payments.php">💳 Payments</a>
    <a href="users.php">👤 Users</a>
    <a href="logout.php">🚪 Logout</a>
</div>

<div class="main">

    <div class="header">
        <h1>Department Management</h1>
        <a href="dashboard.php" class="btn btn-primary">← Dashboard</a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="card total-card">
        <h3>Total Departments</h3>
        <h2><?= (int)$totalDepartments ?></h2>
    </div>

    <div class="card">
        <h2>
            <?= $editDepartment ? "Edit Department" : "Add New Department" ?>
        </h2>

        <form method="POST" action="departments.php">

            <?php if ($editDepartment): ?>
                <input type="hidden" name="department_id"
                       value="<?= (int)$editDepartment["id"] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Department Name</label>
                <input
                    type="text"
                    name="department_name"
                    placeholder="Enter department name"
                    value="<?= htmlspecialchars($editDepartment["department_name"] ?? "") ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description"
                          placeholder="Enter department description"><?= htmlspecialchars($editDepartment["description"] ?? "") ?></textarea>
            </div>

            <?php if ($editDepartment): ?>
                <button type="submit" name="update_department"
                        class="btn btn-primary">
                    Update Department
                </button>

                <a href="departments.php" class="btn btn-cancel">
                    Cancel
                </a>
            <?php else: ?>
                <button type="submit" name="add_department"
                        class="btn btn-primary">
                    + Add Department
                </button>
            <?php endif; ?>

        </form>
    </div>

    <div class="card">
        <h2>All Departments</h2>

        <form method="GET" action="departments.php" class="search-form">
            <input type="text" name="search"
                   placeholder="Search department..."
                   value="<?= htmlspecialchars($search) ?>">

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="departments.php" class="btn btn-cancel">
                Reset
            </a>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Department Name</th>
                        <th>Description</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($departments && $departments->num_rows > 0): ?>

                    <?php while ($row = $departments->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?= (int)$row["id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["department_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["description"] ?? "") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["created_at"] ?? "") ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="departments.php?edit=<?= (int)$row["id"] ?>">
                                        Edit
                                    </a>

                                    <button
                                        type="button"
                                        class="btn btn-delete"
                                        onclick="openDeleteModal(
                                            <?= (int)$row['id'] ?>,
                                            <?= htmlspecialchars(json_encode($row['department_name']), ENT_QUOTES, 'UTF-8') ?>
                                        )">
                                        Delete
                                    </button>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No departments found.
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

        <div class="modal-icon">⚠️</div>

        <h2>Delete Department?</h2>

        <p>
            Are you sure you want to delete
            <strong id="departmentName"></strong>?
            <br>
            This action cannot be undone.
        </p>

        <form method="POST" action="departments.php">

            <input type="hidden"
                   name="department_id"
                   id="deleteDepartmentId">

            <div class="modal-buttons">

                <button type="button"
                        class="btn btn-cancel"
                        onclick="closeDeleteModal()">
                    Cancel
                </button>

                <button type="submit"
                        name="delete_department"
                        class="btn btn-delete">
                    Yes, Delete
                </button>

            </div>

        </form>

    </div>
</div>

<script>

// Open Delete Modal
function openDeleteModal(id, name) {

    document.getElementById("deleteDepartmentId").value = id;

    document.getElementById("departmentName").textContent = name;

    document.getElementById("deleteModal").classList.add("show");
}

// Close Delete Modal
function closeDeleteModal() {

    document.getElementById("deleteModal").classList.remove("show");
}

// Close when clicking outside
document.getElementById("deleteModal").addEventListener("click", function(event) {

    if (event.target === this) {
        closeDeleteModal();
    }

});

// Close using Escape key
document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closeDeleteModal();
    }

});

</script>

</body>
</html>
