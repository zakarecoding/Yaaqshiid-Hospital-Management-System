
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

// CHECK DOCTOR ID
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: doctors.php");
    exit();
}

$doctor_id = (int) $_GET["id"];

$message = "";
$message_type = "";

// GET DOCTOR INFORMATION
$stmt = $conn->prepare(
    "SELECT * FROM doctors WHERE id = ?"
);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();

$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$stmt->close();

if (!$doctor) {
    header("Location: doctors.php?error=notfound");
    exit();
}

// UPDATE DOCTOR
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $specialization = trim($_POST["specialization"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if (
        $first_name === "" ||
        $last_name === "" ||
        $gender === "" ||
        $specialization === "" ||
        $phone === "" ||
        $email === ""
    ) {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } else {

        // CHECK DUPLICATE EMAIL
        $check = $conn->prepare(
            "SELECT id FROM doctors WHERE email = ? AND id != ?"
        );
        $check->bind_param("si", $email, $doctor_id);
        $check->execute();
        $duplicate = $check->get_result();
        $check->close();

        if ($duplicate->num_rows > 0) {
            $message = "This email is already used by another doctor.";
            $message_type = "error";
        } else {

            // UPDATE DATABASE
            $update = $conn->prepare(
                "UPDATE doctors
                 SET first_name = ?,
                     last_name = ?,
                     gender = ?,
                     specialization = ?,
                     phone = ?,
                     email = ?,
                     address = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "sssssssi",
                $first_name,
                $last_name,
                $gender,
                $specialization,
                $phone,
                $email,
                $address,
                $doctor_id
            );

            if ($update->execute()) {
                $update->close();

                header("Location: doctors.php?updated=1");
                exit();
            } else {
                $message = "Doctor could not be updated.";
                $message_type = "error";
                $update->close();
            }
        }
    }

    // Keep entered values if validation fails
    $doctor["first_name"] = $first_name;
    $doctor["last_name"] = $last_name;
    $doctor["gender"] = $gender;
    $doctor["specialization"] = $specialization;
    $doctor["phone"] = $phone;
    $doctor["email"] = $email;
    $doctor["address"] = $address;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Doctor | Hospital Management System</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.container {
    max-width: 750px;
    margin: 0 auto;
}

.header {
    text-align: center;
    margin-bottom: 25px;
}

.header h1 {
    color: #1d4ed8;
    margin-bottom: 8px;
}

.header p {
    color: #64748b;
}

.back-wrapper {
    text-align: left;
    margin-bottom: 20px;
}

.back {
    display: inline-block;
    background: #475569;
    color: white;
    padding: 11px 18px;
    text-decoration: none;
    border-radius: 6px;
}

.back:hover {
    background: #334155;
}

.form-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.form-card h2 {
    text-align: center;
    margin-top: 0;
    margin-bottom: 25px;
    color: #1e40af;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
    outline: none;
}

input:focus, select:focus, textarea:focus {
    border-color: #2563eb;
}

textarea {
    resize: vertical;
    min-height: 85px;
}

.row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

button {
    width: 100%;
    padding: 14px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.message {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
}

@media(max-width: 600px) {
    .row {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .form-card {
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>🏥 Hospital Management System</h1>
        <p>Edit Doctor Information</p>
    </div>

    <div class="back-wrapper">
        <a href="doctors.php" class="back">← Back to Doctors</a>
    </div>

    <div class="form-card">

        <h2>✏️ Update Doctor</h2>

        <?php if ($message !== ""): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="row">

                <div class="form-group">
                    <label>First Name *</label>
                    <input
                        type="text"
                        name="first_name"
                        value="<?php echo htmlspecialchars($doctor["first_name"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input
                        type="text"
                        name="last_name"
                        value="<?php echo htmlspecialchars($doctor["last_name"]); ?>"
                        required
                    >
                </div>

            </div>

            <div class="row">

                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" required>
                        <option value="">Select Gender</option>

                        <option value="Male"
                            <?php if ($doctor["gender"] === "Male") echo "selected"; ?>>
                            Male
                        </option>

                        <option value="Female"
                            <?php if ($doctor["gender"] === "Female") echo "selected"; ?>>
                            Female
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Specialization *</label>
                    <input
                        type="text"
                        name="specialization"
                        value="<?php echo htmlspecialchars($doctor["specialization"]); ?>"
                        required
                    >
                </div>

            </div>

            <div class="row">

                <div class="form-group">
                    <label>Phone *</label>
                    <input
                        type="text"
                        name="phone"
                        value="<?php echo htmlspecialchars($doctor["phone"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input
                        type="email"
                        name="email"
                        value="<?php echo htmlspecialchars($doctor["email"]); ?>"
                        required
                    >
                </div>

            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address"><?php
                    echo htmlspecialchars($doctor["address"] ?? "");
                ?></textarea>
            </div>

            <button type="submit">Update Doctor</button>

        </form>

    </div>

</div>

</body>
</html>
