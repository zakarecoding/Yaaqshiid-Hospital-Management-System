
<?php
session_start();
require_once "connection.php";

// CHECK LOGIN
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// SESSION TIMEOUT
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

// CHECK ADMIN ACCESS
$current_id = (int)$_SESSION["user_id"];

$admin_check = $conn->prepare(
    "SELECT user_type FROM users WHERE id = ?"
);
$admin_check->bind_param("i", $current_id);
$admin_check->execute();
$admin_result = $admin_check->get_result();
$current_user = $admin_result->fetch_assoc();
$admin_check->close();

if (!$current_user || strtolower($current_user["user_type"]) !== "admin") {
    die("Access Denied! Only Admin can manage users.");
}

$message = "";
$message_type = "success";

// ADD USER
if (isset($_POST["add_user"])) {

    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $sex = $_POST["sex"];
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);
    $user_type = $_POST["user_type"];
    $user_status = $_POST["user_status"];

    if (
        empty($first_name) ||
        empty($last_name) ||
        empty($username) ||
        empty($password) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !in_array($sex, ["Male", "Female"], true) ||
        !in_array($user_type, ["Admin", "Staff"], true) ||
        !in_array($user_status, ["Active", "Not Active"], true)
    ) {
        $message = "Please enter valid user information.";
        $message_type = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ?"
        );
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $duplicate = $check->get_result()->num_rows;
        $check->close();

        if ($duplicate > 0) {

            $message = "Username or email already exists.";
            $message_type = "error";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users
                (first_name, last_name, sex, username, password,
                 phone, email, user_type, user_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssssssss",
                $first_name,
                $last_name,
                $sex,
                $username,
                $hashed_password,
                $phone,
                $email,
                $user_type,
                $user_status
            );

            if ($stmt->execute()) {
                header("Location: manage-users.php?added=1");
                exit();
            } else {
                $message = "Unable to add user.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }
}

// UPDATE USER
if (isset($_POST["update_user"])) {

    $id = (int)$_POST["edit_id"];
    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $sex = $_POST["sex"];
    $username = trim($_POST["username"]);
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);
    $user_type = $_POST["user_type"];
    $user_status = $_POST["user_status"];
    $new_password = $_POST["new_password"] ?? "";

    if (
        $id <= 0 ||
        empty($first_name) ||
        empty($last_name) ||
        empty($username) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !in_array($sex, ["Male", "Female"], true) ||
        !in_array($user_type, ["Admin", "Staff"], true) ||
        !in_array($user_status, ["Active", "Not Active"], true)
    ) {
        $message = "Please enter valid information.";
        $message_type = "error";

    } elseif ($id === $current_id && $user_type !== "Admin") {

        $message = "You cannot remove your own Admin access.";
        $message_type = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE (username = ? OR email = ?) AND id != ?"
        );

        $check->bind_param("ssi", $username, $email, $id);
        $check->execute();
        $duplicate = $check->get_result()->num_rows;
        $check->close();

        if ($duplicate > 0) {

            $message = "Username or email already exists.";
            $message_type = "error";

        } else {

            if ($new_password !== "") {

                $hashed_password = password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "UPDATE users SET
                    first_name = ?,
                    last_name = ?,
                    sex = ?,
                    username = ?,
                    password = ?,
                    phone = ?,
                    email = ?,
                    user_type = ?,
                    user_status = ?
                    WHERE id = ?"
                );

                $stmt->bind_param(
                    "sssssssssi",
                    $first_name,
                    $last_name,
                    $sex,
                    $username,
                    $hashed_password,
                    $phone,
                    $email,
                    $user_type,
                    $user_status,
                    $id
                );

            } else {

                $stmt = $conn->prepare(
                    "UPDATE users SET
                    first_name = ?,
                    last_name = ?,
                    sex = ?,
                    username = ?,
                    phone = ?,
                    email = ?,
                    user_type = ?,
                    user_status = ?
                    WHERE id = ?"
                );

                $stmt->bind_param(
                    "ssssssssi",
                    $first_name,
                    $last_name,
                    $sex,
                    $username,
                    $phone,
                    $email,
                    $user_type,
                    $user_status,
                    $id
                );
            }

            if ($stmt->execute()) {
                header("Location: manage-users.php?updated=1");
                exit();
            } else {
                $message = "Unable to update user.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }
}

// DELETE USER
if (isset($_POST["delete_user"])) {

    $id = (int)$_POST["delete_id"];

    if ($id === $current_id) {

        $message = "You cannot delete your own account.";
        $message_type = "error";

    } elseif ($id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM users WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            header("Location: manage-users.php?deleted=1");
            exit();
        } else {
            $message = "Unable to delete user.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// EDIT USER DATA
$edit_user = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT id, first_name, last_name, sex, username,
                phone, email, user_type, user_status
         FROM users WHERE id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// NOTIFICATIONS
if (isset($_GET["added"])) {
    $message = "User added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "User updated successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "User deleted successfully!";
}

// SEARCH USERS
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT id, first_name, last_name, sex, username,
                phone, email, user_type, user_status
         FROM users
         WHERE first_name LIKE ?
            OR last_name LIKE ?
            OR username LIKE ?
            OR email LIKE ?
         ORDER BY id DESC"
    );

    $term = "%" . $search . "%";

    $stmt->bind_param(
        "ssss",
        $term,
        $term,
        $term,
        $term
    );

    $stmt->execute();
    $users = $stmt->get_result();

} else {

    $users = $conn->query(
        "SELECT id, first_name, last_name, sex, username,
                phone, email, user_type, user_status
         FROM users
         ORDER BY id DESC"
    );
}

// USER SUMMARY
$total_users = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()["total"];

$active_users = $conn->query(
    "SELECT COUNT(*) AS total FROM users
     WHERE user_status = 'Active'"
)->fetch_assoc()["total"];

$inactive_users = $conn->query(
    "SELECT COUNT(*) AS total FROM users
     WHERE user_status = 'Not Active'"
)->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Yaaqshiid Hospital Management System</title>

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

header {
    background: linear-gradient(135deg, #172554, #2563eb);
    color: white;
    padding: 25px 30px;
}

header h2 {
    margin-bottom: 8px;
}

nav {
    background: white;
    padding: 17px 30px;
    box-shadow: 0 2px 8px #ddd;
}

nav a {
    color: #1d4ed8;
    text-decoration: none;
    font-weight: bold;
    margin-right: 18px;
}

nav a:hover {
    color: #172554;
}

.container {
    max-width: 1400px;
    margin: 30px auto;
    padding: 0 18px;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,.05);
}

.summary-card h4 {
    color: #64748b;
    margin-bottom: 12px;
}

.summary-card h2 {
    color: #172554;
    font-size: 27px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,.06);
    margin-bottom: 25px;
}

h3 {
    color: #172554;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

label {
    font-weight: bold;
    font-size: 14px;
}

input, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d4dce8;
    border-radius: 8px;
    margin-top: 8px;
    outline: none;
}

input:focus, select:focus {
    border-color: #2563eb;
}

button {
    border: none;
    padding: 12px 18px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}

.save-btn {
    background: #2563eb;
    color: white;
    margin-top: 20px;
}

.save-btn:hover {
    background: #1d4ed8;
}

.cancel-btn {
    display: inline-block;
    background: #e2e8f0;
    color: #334155;
    padding: 12px 18px;
    border-radius: 8px;
    text-decoration: none;
    margin-top: 20px;
}

.message {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: bold;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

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

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

th {
    background: #eff6ff;
    color: #172554;
}

tbody tr:hover {
    background: #f8fafc;
}

.badge {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.admin {
    background: #dbeafe;
    color: #1e40af;
}

.staff {
    background: #f3e8ff;
    color: #7e22ce;
}

.active {
    background: #dcfce7;
    color: #166534;
}

.not-active {
    background: #fee2e2;
    color: #991b1b;
}

.edit-btn {
    background: #dbeafe;
    color: #1d4ed8;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 7px;
    display: inline-block;
}

.delete-btn {
    background: #fee2e2;
    color: #dc2626;
}

@media(max-width: 700px) {
    .summary-grid,
    .form-grid {
        grid-template-columns: 1fr;
    }

    .search {
        flex-direction: column;
    }

    nav a {
        display: inline-block;
        margin-bottom: 10px;
    }
}
</style>
</head>

<body>

<header>
    <h2>Yaaqshiid Hospital Management System</h2>
    <p>Manage Users</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="appointments.php">Appointments</a>
    <a href="payments.php">Payments</a>
    <a href="manage-users.php">Manage Users</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <div class="summary-grid">

        <div class="summary-card">
            <h4>Total Users</h4>
            <h2><?= (int)$total_users ?></h2>
        </div>

        <div class="summary-card">
            <h4>Active Users</h4>
            <h2><?= (int)$active_users ?></h2>
        </div>

        <div class="summary-card">
            <h4>Not Active Users</h4>
            <h2><?= (int)$inactive_users ?></h2>
        </div>

    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <?php if ($edit_user): ?>

            <h3>Edit User</h3>

            <form method="POST">

                <input type="hidden" name="edit_id"
                       value="<?= (int)$edit_user["id"] ?>">

                <div class="form-grid">

                    <div>
                        <label>First Name</label>
                        <input type="text" name="first_name" required
                               value="<?= htmlspecialchars($edit_user["first_name"]) ?>">
                    </div>

                    <div>
                        <label>Last Name</label>
                        <input type="text" name="last_name" required
                               value="<?= htmlspecialchars($edit_user["last_name"]) ?>">
                    </div>

                    <div>
                        <label>Gender</label>
                        <select name="sex" required>
                            <option value="Male" <?= $edit_user["sex"] === "Male" ? "selected" : "" ?>>Male</option>
                            <option value="Female" <?= $edit_user["sex"] === "Female" ? "selected" : "" ?>>Female</option>
                        </select>
                    </div>

                    <div>
                        <label>Username</label>
                        <input type="text" name="username" required
                               value="<?= htmlspecialchars($edit_user["username"]) ?>">
                    </div>

                    <div>
                        <label>Phone</label>
                        <input type="text" name="phone"
                               value="<?= htmlspecialchars($edit_user["phone"] ?? "") ?>">
                    </div>

                    <div>
                        <label>Email</label>
                        <input type="email" name="email" required
                               value="<?= htmlspecialchars($edit_user["email"]) ?>">
                    </div>

                    <div>
                        <label>User Type</label>
                        <select name="user_type" required>
                            <option value="Admin" <?= $edit_user["user_type"] === "Admin" ? "selected" : "" ?>>Admin</option>
                            <option value="Staff" <?= $edit_user["user_type"] === "Staff" ? "selected" : "" ?>>Staff</option>
                        </select>
                    </div>

                    <div>
                        <label>User Status</label>
                        <select name="user_status" required>
                            <option value="Active" <?= $edit_user["user_status"] === "Active" ? "selected" : "" ?>>Active</option>
                            <option value="Not Active" <?= $edit_user["user_status"] === "Not Active" ? "selected" : "" ?>>Not Active</option>
                        </select>
                    </div>

                    <div>
                        <label>New Password (Optional)</label>
                        <input type="password" name="new_password"
                               placeholder="Leave blank to keep old password">
                    </div>

                </div>

                <button type="submit" name="update_user" class="save-btn">
                    Update User
                </button>

                <a href="manage-users.php" class="cancel-btn">
                    Cancel
                </a>

            </form>

        <?php else: ?>

            <h3>+ Add New User</h3>

            <form method="POST">

                <div class="form-grid">

                    <div>
                        <label>First Name</label>
                        <input type="text" name="first_name" required>
                    </div>

                    <div>
                        <label>Last Name</label>
                        <input type="text" name="last_name" required>
                    </div>

                    <div>
                        <label>Gender</label>
                        <select name="sex" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>

                    <div>
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>

                    <div>
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>

                    <div>
                        <label>Phone</label>
                        <input type="text" name="phone">
                    </div>

                    <div>
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>

                    <div>
                        <label>User Type</label>
                        <select name="user_type" required>
                            <option value="Staff">Staff</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>

                    <div>
                        <label>User Status</label>
                        <select name="user_status" required>
                            <option value="Active">Active</option>
                            <option value="Not Active">Not Active</option>
                        </select>
                    </div>

                </div>

                <button type="submit" name="add_user" class="save-btn">
                    Save User
                </button>

            </form>

        <?php endif; ?>

    </div>

    <div class="card">

        <h3>All Users</h3>

        <form method="GET" class="search">

            <input type="text" name="search"
                   placeholder="Search name, username or email..."
                   value="<?= htmlspecialchars($search) ?>">

            <button type="submit">Search</button>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Gender</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>User Type</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($users && $users->num_rows > 0): ?>

                    <?php while ($user = $users->fetch_assoc()): ?>

                        <tr>

                            <td><?= (int)$user["id"] ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $user["first_name"] . " " . $user["last_name"]
                                ) ?>
                            </td>

                            <td><?= htmlspecialchars($user["sex"]) ?></td>

                            <td><?= htmlspecialchars($user["username"]) ?></td>

                            <td><?= htmlspecialchars($user["phone"] ?? "") ?></td>

                            <td><?= htmlspecialchars($user["email"]) ?></td>

                            <td>
                                <span class="badge <?= strtolower($user["user_type"]) ?>">
                                    <?= htmlspecialchars($user["user_type"]) ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge <?= strtolower(str_replace(" ", "-", $user["user_status"])) ?>">
                                    <?= htmlspecialchars($user["user_status"]) ?>
                                </span>
                            </td>

                            <td>

                                <a class="edit-btn"
                                   href="manage-users.php?edit=<?= (int)$user["id"] ?>">
                                    Edit
                                </a>

                                <?php if ((int)$user["id"] !== $current_id): ?>

                                    <form method="POST"
                                          style="display:inline;"
                                          onsubmit="return confirm('Are you sure you want to delete this user?');">

                                        <input type="hidden" name="delete_id"
                                               value="<?= (int)$user["id"] ?>">

                                        <button type="submit"
                                                name="delete_user"
                                                class="delete-btn">
                                            Delete
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">No users found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>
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
