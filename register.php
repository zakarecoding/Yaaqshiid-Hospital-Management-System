<?php
session_start();
require_once "connection.php";

// Waa in qofku soo galay (login)
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Session timeout: 5 daqiiqo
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

// Admin keliya (waxaa laga hubinayaa database-ka)
$current_id = (int)$_SESSION["user_id"];
$admin_check = mysqli_prepare(
    $conn,
    "SELECT user_type, user_status FROM users WHERE id = ?"
);
mysqli_stmt_bind_param($admin_check, "i", $current_id);
mysqli_stmt_execute($admin_check);
$current_user = mysqli_fetch_assoc(mysqli_stmt_get_result($admin_check));
mysqli_stmt_close($admin_check);

if (
    !$current_user ||
    $current_user["user_type"] !== "Admin" ||
    $current_user["user_status"] !== "Active"
) {
    http_response_code(403);
    die("Access Denied! Admin keliya ayaa account abuuri kara.");
}

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $sex = $_POST["sex"] ?? "";
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if (
        !hash_equals($_SESSION["csrf_token"], (string)($_POST["csrf_token"] ?? ""))
    ) {
        $errors[] = "Invalid request. Please try again.";
    }

    // Validate required fields
    if (
        $first_name === "" || $last_name === "" ||
        $username === "" || $password === "" ||
        $phone === "" || $email === "" || $address === ""
    ) {
        $errors[] = "Please fill in all required fields.";
    }

    if (!in_array($sex, ["Male", "Female"], true)) {
        $errors[] = "Please select your sex.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    $profile_picture = "";

    // Upload profile picture
    if (
        isset($_FILES["profile_picture"]) &&
        $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES["profile_picture"]["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "Image upload failed.";
        } else {

            $file_type = mime_content_type(
                $_FILES["profile_picture"]["tmp_name"]
            );

            $allowed_types = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!in_array($file_type, $allowed_types, true)) {
                $errors[] = "Only JPG, PNG and WEBP images are allowed.";
            }

            if ($_FILES["profile_picture"]["size"] > 2 * 1024 * 1024) {
                $errors[] = "Image must be less than 2MB.";
            }

            if (empty($errors)) {

                if (!is_dir("uploads")) {
                    mkdir("uploads", 0755, true);
                }

                $extensions = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $file_name = bin2hex(random_bytes(16))
                    . "." . $extensions[$file_type];

                $destination = "uploads/" . $file_name;

                if (
                    move_uploaded_file(
                        $_FILES["profile_picture"]["tmp_name"],
                        $destination
                    )
                ) {
                    $profile_picture = $destination;
                } else {
                    $errors[] = "Unable to save profile picture.";
                }
            }
        }
    }

    // Check username and email
    if (empty($errors)) {

        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE username = ? OR email = ?"
        );

        if (!$check) {
            die("Database error: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $check,
            "ss",
            $username,
            $email
        );

        mysqli_stmt_execute($check);

        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {
            $errors[] = "Username or email already exists.";
        }

        mysqli_stmt_close($check);
    }

    // Insert registration
    if (empty($errors)) {

        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $user_type = "Staff";
        $user_status = "Active";

        $sql = "INSERT INTO users
        (
            first_name,
            last_name,
            sex,
            username,
            password,
            phone,
            email,
            address,
            profile_picture,
            user_type,
            user_status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            die("Database error: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "sssssssssss",
            $first_name,
            $last_name,
            $sex,
            $username,
            $hashed_password,
            $phone,
            $email,
            $address,
            $profile_picture,
            $user_type,
            $user_status
        );

        if (mysqli_stmt_execute($stmt)) {

            mysqli_stmt_close($stmt);

            header("Location: users.php?added=1");
            exit();

        } else {

            $errors[] = "Registration failed: " . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register - Hospital Management System</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    min-height: 100vh;
    padding: 35px 15px;
}

.container {
    max-width: 700px;
    margin: auto;
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
}

h2 {
    color: #173b70;
    text-align: center;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-group {
    margin-bottom: 12px;
}

.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #333;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5e0;
    border-radius: 6px;
    outline: none;
    font-size: 14px;
}

input:focus, select:focus {
    border-color: #2563eb;
}

.buttons {
    display: flex;
    gap: 12px;
}

button {
    width: 100%;
    padding: 14px;
    margin-top: 15px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #173b70;
}

.reset-btn {
    background: #64748b;
}

.reset-btn:hover {
    background: #475569;
}

.errors {
    background: #fee2e2;
    color: #b91c1c;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.login-link {
    text-align: center;
    margin-top: 22px;
    color: #555;
}

.login-link a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width: 550px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

    .buttons {
        flex-direction: column;
    }
}

</style>
</head>

<body>

<div class="container">

    <h2>Yaaqshiid Hospital Management System</h2>

    <p class="subtitle">Create a Staff Account</p>

    <?php if (!empty($errors)): ?>

        <div class="errors">

            <?php foreach ($errors as $error): ?>

                <p><?php echo htmlspecialchars($error); ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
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
                <label>Sex</label>

                <select name="sex" required>
                    <option value="">Select Sex</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username"
                       placeholder="Enter Username" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Enter Password"
                       minlength="6" required>
            </div>

            <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone"
                       placeholder="Enter Phone" required>
            </div>

            <div class="form-group full">
                <label>Email Address</label>
                <input type="email" name="email"
                       placeholder="Enter Email Address" required>
            </div>

            <div class="form-group full">
                <label>Address</label>
                <input type="text" name="address"
                       placeholder="Enter Address" required>
            </div>

            <div class="form-group full">
                <label>Profile Picture</label>
                <input type="file" name="profile_picture"
                       accept=".jpg,.jpeg,.png,.webp">
            </div>

        </div>

        <div class="buttons">

            <button type="reset" class="reset-btn">
                Reset
            </button>

            <button type="submit">
                Register Now
            </button>

        </div>

    </form>

    <div class="login-link">

        <a href="users.php">&larr; Back to Manage Users</a>

    </div>

</div>

</body>
</html>