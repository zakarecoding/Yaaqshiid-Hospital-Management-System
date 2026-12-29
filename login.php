
<?php
session_start();
require_once "connection.php";

$message = "";

if (isset($_GET["logout"]) && $_GET["logout"] === "success") {
    $message = "Logout Successfully! Please login again.";
}

if (isset($_GET["registered"]) && $_GET["registered"] === "success") {
    $message = "Registration Successful! Please enter your username and password.";
}

if (isset($_POST["login"])) {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if (empty($username) || empty($password)) {
        $message = "Please enter your username and password.";
    } else {

        $sql = "SELECT * FROM users WHERE username = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {

            if (
                password_verify($password, $user["password"]) &&
                $user["user_status"] === "Active"
            ) {

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["user_type"] = $user["user_type"];
                $_SESSION["last_activity"] = time();

                if (isset($_POST["remember"])) {
                    setcookie(
                        "remember_username",
                        $username,
                        time() + (86400 * 30),
                        "/",
                        "",
                        false,
                        true
                    );
                }

                header("Location: dashboard.php");
                exit();

            } else {
                $message = "Incorrect password or account is inactive.";
            }

        } else {
            $message = "Username not found.";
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

<title>Yaaqshiid Hospital Managment System</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: linear-gradient(135deg, #e8efff, #dce7f7);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-container {
    width: 400px;
    max-width: 100%;
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
}

h2 {
    text-align: center;
    color: #173b70;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

label {
    display: block;
    color: #333;
    font-weight: bold;
    margin-bottom: 8px;
}

input[type="text"],
input[type="password"],
input[type="email"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5e0;
    border-radius: 6px;
    margin-bottom: 20px;
    outline: none;
}

input:focus {
    border-color: #2563eb;
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 48px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 10px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 20px;
    width: auto;
    padding: 0;
    color: #555;
}

.toggle-password:hover {
    background: transparent;
}

.remember {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
    color: #555;
}

.remember input {
    margin: 0;
}

button.login-button {
    width: 100%;
    padding: 13px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button.login-button:hover {
    background: #173b70;
}

.message {
    background: #eaf2ff;
    color: #173b70;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 20px;
    text-align: center;
    font-size: 14px;
}

.links {
    text-align: center;
    margin-top: 20px;
    line-height: 2;
}

a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}
</style>
</head>

<body>

<div class="login-container">

    <h2>Hospital Management System</h2>
    <p class="subtitle">Login to Your Account</p>

    <?php if (!empty($message)): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>

        <input
            type="text"
            name="username"
            placeholder="Enter your username"
            value="<?php echo isset($_COOKIE["remember_username"]) ? htmlspecialchars($_COOKIE["remember_username"]) : ""; ?>"
            required
        >

        <label>Password</label>

        <div class="password-box">

            <input
                type="password"
                name="password"
                id="password"
                placeholder="Enter your password"
                required
            >

            <button
                type="button"
                class="toggle-password"
                id="togglePassword"
                onclick="togglePasswordVisibility()"
                aria-label="Show password"
            >👁</button>

        </div>

        <div class="remember">
            <input type="checkbox" name="remember" id="remember">
            <label for="remember" style="margin:0;">Remember Me</label>
        </div>

        <button type="submit" name="login" class="login-button">
            Login
        </button>

    </form>

    <div class="links">
        <a href="forgot-password.php">Forgot Password?</a>
        <br>
        Don't have an account?
        <a href="register.php">Sign Up</a>
    </div>

</div>

<script>
function togglePasswordVisibility() {

    const password = document.getElementById("password");
    const eye = document.getElementById("togglePassword");

    if (password.type === "password") {
        password.type = "text";
        eye.textContent = "🙈";
        eye.setAttribute("aria-label", "Hide password");
    } else {
        password.type = "password";
        eye.textContent = "👁";
        eye.setAttribute("aria-label", "Show password");
    }
}
</script>

</body>
</html>
