```php
<?php
session_start();
require_once "connection.php";

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Session timeout: 5 minutes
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

// Get logged-in user
$user_id = $_SESSION["user_id"];

$user_sql = "SELECT first_name, last_name, user_type, profile_picture
             FROM users WHERE id = ?";

$user_stmt = mysqli_prepare($conn, $user_sql);
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);

$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$full_name = $user["first_name"] . " " . $user["last_name"];

// Count database records
function getCount($conn, $table) {

    $allowed_tables = [
        "patients",
        "doctors",
        "appointments",
        "departments",
        "users"
    ];

    if (!in_array($table, $allowed_tables, true)) {
        return 0;
    }

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM $table"
    );

    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return $row["total"];
    }

    return 0;
}

// Dashboard Statistics
$total_patients = getCount($conn, "patients");
$total_doctors = getCount($conn, "doctors");
$total_appointments = getCount($conn, "appointments");
$total_departments = getCount($conn, "departments");
$total_users = getCount($conn, "users");

// Recent Appointments
$recent_sql = "
SELECT
    appointments.id,
    appointments.appointment_date,
    appointments.status,
    patients.first_name AS patient_first,
    patients.last_name AS patient_last,
    doctors.first_name AS doctor_first,
    doctors.last_name AS doctor_last
FROM appointments
LEFT JOIN patients ON appointments.patient_id = patients.id
LEFT JOIN doctors ON appointments.doctor_id = doctors.id
ORDER BY appointments.id DESC
LIMIT 5
";

$recent_result = mysqli_query($conn, $recent_sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard | Hospital Management System</title>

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
}

/* Sidebar */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #173b70;
    position: fixed;
    top: 0;
    left: 0;
    padding: 25px 15px;
    color: white;
}

.logo {
    font-size: 20px;
    font-weight: bold;
    text-align: center;
    padding-bottom: 30px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.menu {
    margin-top: 30px;
}

.menu a {
    display: block;
    color: #dce8fa;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 7px;
    transition: 0.3s;
}

.menu a:hover,
.menu a.active {
    background: #2563eb;
    color: white;
}

.menu .logout {
    margin-top: 40px;
    background: #dc3545;
    color: white;
}

/* Main Content */

.main {
    margin-left: 250px;
    padding: 30px;
}

/* Topbar */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
    padding: 20px 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    margin-bottom: 30px;
}

.topbar h2 {
    color: #173b70;
}

.admin-info {
    color: #64748b;
    font-size: 14px;
    text-align: right;
}

.admin-info strong {
    color: #173b70;
}

/* Welcome */

.welcome {
    background: linear-gradient(120deg, #173b70, #2563eb);
    padding: 30px;
    border-radius: 12px;
    color: white;
    margin-bottom: 30px;
}

.welcome h2 {
    margin-bottom: 10px;
    font-size: 25px;
}

.welcome p {
    color: #dce8fa;
}

/* Statistics Cards */

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    border-left: 4px solid #2563eb;
}

.card-link {
    display: block;
    color: inherit;
    text-decoration: none;
    border-radius: 10px;
}

.card-link .card {
    height: 100%;
    cursor: pointer;
    transition: 0.3s;
}

.card-link:hover .card {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.card h3 {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 15px;
}

.card h1 {
    font-size: 30px;
    color: #173b70;
}

.card .icon {
    font-size: 25px;
    margin-bottom: 12px;
}

.view-link {
    color: #2563eb;
    margin-top: 10px;
    font-size: 13px;
}

/* Recent Appointments Table */

.table-container {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    overflow-x: auto;
}

.table-container h2 {
    color: #173b70;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    text-align: left;
    padding: 15px;
    border-bottom: 1px solid #edf0f5;
    font-size: 14px;
}

th {
    background: #f4f7fc;
    color: #173b70;
}

.status {
    padding: 6px 10px;
    border-radius: 20px;
    background: #e0f2fe;
    color: #0369a1;
    font-size: 12px;
}

/* Responsive */

@media(max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .menu {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
    }

    .menu .logout {
        margin-top: 0;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .topbar {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
    }

    .cards {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<!-- Sidebar -->

<div class="sidebar">

    <div class="logo">
        🏥 Hospital System
    </div>

    <div class="menu">

        <a href="dashboard.php" class="active">
            🏠 Dashboard
        </a>

        <a href="patients.php">
            👨‍⚕️ Patients
        </a>

        <a href="doctors.php">
            🩺 Doctors
        </a>

        <a href="departments.php">
            🏢 Departments
        </a>

        <a href="appointments.php">
            📅 Appointments
        </a>

        <a href="payments.php">
            💳 Payments
        </a>

        <?php if ($user["user_type"] === "Admin"): ?>

            <a href="users.php">
                👥 Manage Users
            </a>

        <?php endif; ?>

        <a href="logout.php" class="logout">
            🚪 Logout
        </a>

    </div>

</div>

<!-- Main Dashboard -->

<div class="main">

    <div class="topbar">

        <h2>Dashboard</h2>

        <div class="admin-info">

            Welcome,<br>

            <strong>
                <?php echo htmlspecialchars($full_name); ?>
            </strong>

            <br>

            <?php echo htmlspecialchars($user["user_type"]); ?>

        </div>

    </div>

    <!-- Welcome Section -->

    <div class="welcome">

        <h2>Welcome To Yaaqshiid Hospital Management System</h2>

        <p>
            Manage your hospital activities, patients,
            doctors and appointments in one place.
        </p>

    </div>

    <!-- Statistics Cards -->

    <div class="cards">

        <!-- Total Patients -->

        <a href="patients.php" class="card-link">

            <div class="card">

                <div class="icon">👨‍👩‍👧‍👦</div>

                <h3>Total Patients</h3>

                <h1><?php echo $total_patients; ?></h1>

                <p class="view-link">
                    View All Patients →
                </p>

            </div>

        </a>

        <!-- Total Doctors -->

        <a href="doctors.php" class="card-link">

            <div class="card">

                <div class="icon">🩺</div>

                <h3>Total Doctors</h3>

                <h1><?php echo $total_doctors; ?></h1>

                <p class="view-link">
                    View All Doctors →
                </p>

            </div>

        </a>

        <!-- Total Appointments -->

        <a href="appointments.php" class="card-link">

            <div class="card">

                <div class="icon">📅</div>

                <h3>Total Appointments</h3>

                <h1><?php echo $total_appointments; ?></h1>

                <p class="view-link">
                    View All Appointments →
                </p>

            </div>

        </a>

        <!-- Total Departments -->

        <a href="departments.php" class="card-link">

            <div class="card">

                <div class="icon">🏢</div>

                <h3>Total Departments</h3>

                <h1><?php echo $total_departments; ?></h1>

                <p class="view-link">
                    View All Departments →
                </p>

            </div>

        </a>

    </div>

    <!-- Recent Appointments -->

    <div class="table-container">

        <h2>Recent Appointments</h2>

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

            <?php if ($recent_result && mysqli_num_rows($recent_result) > 0): ?>

                <?php while ($row = mysqli_fetch_assoc($recent_result)): ?>

                    <tr>

                        <td>
                            <?php echo $row["id"]; ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                ($row["patient_first"] ?? "") . " " .
                                ($row["patient_last"] ?? "")
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                ($row["doctor_first"] ?? "") . " " .
                                ($row["doctor_last"] ?? "")
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars($row["appointment_date"]);
                            ?>
                        </td>

                        <td>

                            <span class="status">
                                <?php echo htmlspecialchars($row["status"]); ?>
                            </span>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">
                        No appointments available yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
```