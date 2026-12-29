
<?php
session_start();
require_once "connection.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";
    } else {

        // Check email in users table
        $stmt = $conn->prepare(
            "SELECT id, email FROM users WHERE email = ? LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user) {

            // Generate secure reset token
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash("sha256", $token);
            $expires = date("Y-m-d H:i:s", time() + 1800);

            // Save token and expiry in database
            $update = $conn->prepare(
                "UPDATE users
                 SET reset_token = ?, reset_expires = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "ssi",
                $tokenHash,
                $expires,
                $user["id"]
            );

            if ($update->execute()) {

                $resetLink = "http://" .
                    $_SERVER["HTTP_HOST"] .
                    dirname($_SERVER["PHP_SELF"]) .
                    "/reset-password.php?token=" .
                    urlencode($token);

                $subject = "Hospital Management System - Password Reset";

                $body = "Hello,\n\n";
                $body .= "Click the link below to reset your password:\n";
                $body .= $resetLink . "\n\n";
                $body .= "This link expires in 30 minutes.\n";
                $body .= "If you did not request this, ignore this email.";

                $headers = "From: no-reply@hospital.local";

                if (mail($email, $subject, $body, $headers)) {
                    $message = "If this email is registered, a password reset link has been sent.";
                    $messageType = "success";
                } else {
                    $message = "Email could not be sent. Please contact the administrator.";
                    $messageType = "error";
                }

            } else {
                $message = "Something went wrong. Please try again.";
                $messageType = "error";
            }

            $update->close();

        } else {
            // Do not reveal whether an email exists
            $message = "If this email is registered, a password reset link has been sent.";
            $messageType = "success";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.container {
    background: white;
    width: 90%;
    max-width: 420px;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

h2 {
    text-align: center;
    color: #1e293b;
}

p {
    text-align: center;
    color: #64748b;
    line-height: 1.5;
}

label {
    display: block;
    margin: 20px 0 8px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 20px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.message {
    padding: 12px;
    border-radius: 6px;
    margin-top: 15px;
    text-align: center;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #2563eb;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

    <h2>Forgot Password?</h2>

    <p>
        Enter your registered email address.
        We will send you a password reset link.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your email"
            required
        >

        <button type="submit">Send Reset Link</button>

    </form>

    <a href="login.php" class="back">Back to Login</a>

</div>

</body>
</html>
