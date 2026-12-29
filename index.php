<?php
session_start();

$isLoggedIn = isset($_SESSION["user_id"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hospital Management System</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

html {
    scroll-behavior: smooth;
}

body {
    background: #f3f7fb;
    color: #263445;
}

/* HEADER */
header {
    background: #103b63;
    color: white;
    padding: 28px 6%;
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
}

.logo h2 {
    font-size: 30px;
}

.logo span {
    color: #36d6b0;
}

.logo p {
    font-size: 13px;
    margin-top: 7px;
    color: #dce8f5;
}

/* NAVIGATION */
nav {
    background: white;
    padding: 20px 6%;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

nav a {
    text-decoration: none;
    color: #263445;
    font-weight: bold;
    font-size: 14px;
    transition: 0.3s;
}

nav a:hover {
    color: #079879;
}

/* BUTTONS */
.btn {
    display: inline-block;
    padding: 12px 23px;
    background: #36d6b0;
    color: #103b63;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
    margin: 5px;
    transition: 0.3s;
}

.btn:hover {
    background: white;
    transform: translateY(-2px);
}

.btn-outline {
    background: transparent;
    border: 1px solid white;
    color: white;
}

/* MAIN LAYOUT */
.layout {
    display: grid;
    grid-template-columns: 230px 1fr;
    gap: 25px;
    padding: 30px 6%;
}

/* SIDEBAR */
aside {
    background: white;
    padding: 25px 18px;
    border-radius: 12px;
    height: fit-content;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

aside h3 {
    color: #103b63;
    margin-bottom: 20px;
}

aside a {
    display: block;
    padding: 13px 10px;
    margin-bottom: 7px;
    text-decoration: none;
    color: #45566a;
    border-radius: 7px;
    font-size: 14px;
}

aside a:hover {
    background: #eaf7f5;
    color: #079879;
}

/* HERO BACKGROUND IMAGE */
.hero {
    min-height: 440px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;

    padding: 55px 45px;
    border-radius: 15px;
    margin-bottom: 30px;

    background-image:
        linear-gradient(
            90deg,
            rgba(5, 30, 65, 0.88),
            rgba(5, 30, 65, 0.30)
        ),
        url("https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1800&q=85");

    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;

    color: white;
}

.hero h1 {
    font-size: 42px;
    max-width: 650px;
    margin-bottom: 20px;
}

.hero p {
    max-width: 600px;
    line-height: 1.9;
    font-size: 16px;
    margin-bottom: 25px;
    color: #f0f7ff;
}

/* CONTENT */
.section-title {
    color: #103b63;
    margin-bottom: 18px;
    font-size: 25px;
}

.about {
    background: white;
    padding: 28px;
    border-radius: 12px;
    margin-bottom: 30px;
    line-height: 1.9;
    box-shadow: 0 3px 15px rgba(0,0,0,0.04);
}

/* SERVICES */
.services {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.service-card {
    background: white;
    padding: 25px 20px;
    border-radius: 12px;
    border-bottom: 4px solid #36d6b0;
    box-shadow: 0 3px 15px rgba(0,0,0,0.04);
    transition: 0.3s;
}

.service-card:hover {
    transform: translateY(-5px);
}

.service-card .icon {
    font-size: 35px;
    margin-bottom: 15px;
}

.service-card h3 {
    color: #103b63;
    margin-bottom: 10px;
    font-size: 17px;
}

.service-card p {
    color: #667587;
    font-size: 14px;
    line-height: 1.7;
}

/* FOOTER */
footer {
    background: #103b63;
    color: white;
    text-align: center;
    padding: 30px 15px;
    margin-top: 30px;
    line-height: 2;
}

/* RESPONSIVE */
@media(max-width: 850px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .services {
        grid-template-columns: repeat(2, 1fr);
    }

    .hero h1 {
        font-size: 32px;
    }
}

@media(max-width: 550px) {
    header {
        padding: 22px 15px;
    }

    .logo h2 {
        font-size: 23px;
    }

    nav {
        justify-content: center;
        gap: 17px;
        padding: 18px 15px;
    }

    .layout {
        padding: 20px;
    }

    .hero {
        padding: 35px 22px;
        min-height: 400px;
    }

    .hero h1 {
        font-size: 28px;
    }

    .services {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- HEADER -->
<header>
    <div class="logo">
        <h2>🏥 Yaaqshiid <span>Hospital Management System</span></h2>
        <p>Healthcare Management System</p>
    </div>
</header>

<!-- NAVIGATION -->
<nav>
    <a href="index.php">Home</a>
    <a href="#about">About Us</a>
    <a href="#services">Services</a>
    <a href="#contact">Contact</a>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
</nav>

<!-- MAIN -->
<div class="layout">

    <!-- SIDEBAR -->
    <aside>
        <h3>Quick Menu</h3>

        <a href="index.php">🏠 Home Page</a>
        <a href="#about">ℹ️ About Hospital</a>
        <a href="#services">🩺 Our Services</a>
        <a href="login.php">🔐 User Login</a>
        <a href="register.php">📝 Create Account</a>

        <?php if ($isLoggedIn): ?>
            <a href="dashboard.php">📊 Dashboard</a>
        <?php endif; ?>
    </aside>

    <!-- CONTENT -->
    <main>

        <!-- HERO -->
        <section class="hero">

            <h1>Welcome to Our Hospital</h1>

            <p>
                Providing quality healthcare services through
                modern technology and professional medical care.
                Manage patients, doctors, appointments and payments
                through our Hospital Management System.
            </p>

            <?php if ($isLoggedIn): ?>

                <a href="dashboard.php" class="btn">
                    Go to Dashboard
                </a>

            <?php else: ?>

                <a href="login.php" class="btn">
                    Get Started
                </a>

                <a href="register.php" class="btn btn-outline">
                    Register Now
                </a>

            <?php endif; ?>

        </section>

        <!-- ABOUT -->
        <section id="about" class="about">

            <h2 class="section-title">
                About Our Hospital
            </h2>

            <p>
                Our Hospital Management System is designed to
                improve hospital administration and healthcare
                services. It provides an organized way to manage
                patient records, doctors, departments,
                appointments and payments.
            </p>

        </section>

        <!-- SERVICES -->
        <section id="services">

            <h2 class="section-title">
                Our Medical Services
            </h2>

            <div class="services">

                <div class="service-card">
                    <div class="icon">👨‍⚕️</div>
                    <h3>Doctors Management</h3>
                    <p>
                        Manage doctor information and medical specializations.
                    </p>
                </div>

                <div class="service-card">
                    <div class="icon">🧑‍🤝‍🧑</div>
                    <h3>Patient Management</h3>
                    <p>
                        Register and manage patient information and records.
                    </p>
                </div>

                <div class="service-card">
                    <div class="icon">📅</div>
                    <h3>Appointments</h3>
                    <p>
                        Organize patient appointments and their status.
                    </p>
                </div>

                <div class="service-card">
                    <div class="icon">🏥</div>
                    <h3>Departments</h3>
                    <p>
                        Manage different hospital medical departments.
                    </p>
                </div>

                <div class="service-card">
                    <div class="icon">💳</div>
                    <h3>Payments</h3>
                    <p>
                        Record and manage patient payments.
                    </p>
                </div>

                <div class="service-card">
                    <div class="icon">🔐</div>
                    <h3>User Management</h3>
                    <p>
                        Manage system users and control access.
                    </p>
                </div>

            </div>

        </section>

    </main>
</div>

<!-- FOOTER -->
<footer id="contact">

    <h3>Hospital Management System</h3>

    <p>Email: yaqshid.hospital32@gmail.com</p>
    <p>Phone: +2526100000000</p>

    <p>
        &copy; <?php echo date("Y"); ?>
        Yaaqshiid Hospital Management System. All Rights Reserved.
    </p>

</footer>

</body>
</html>
```