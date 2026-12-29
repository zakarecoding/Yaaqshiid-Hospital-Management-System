
<?php
session_start();
require_once "connection.php";

// CHECK LOGIN
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// SESSION TIMEOUT: 5 MINUTES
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

$message = "";
$message_type = "success";

// ADD PAYMENT
if (isset($_POST["add_payment"])) {

    $patient_id = (int)($_POST["patient_id"] ?? 0);
    $amount = (float)($_POST["amount"] ?? 0);

    $payment_method = trim($_POST["payment_method"] ?? "");

    $payment_date = str_replace(
        "T",
        " ",
        trim($_POST["payment_date"] ?? "")
    );

    if (strlen($payment_date) == 16) {
        $payment_date .= ":00";
    }

    $status = trim($_POST["status"] ?? "");
    $description = trim($_POST["description"] ?? "");

    $allowed_methods = [
        "Cash",
        "Card",
        "Mobile Money",
        "Bank Transfer"
    ];

    $allowed_status = [
        "Paid",
        "Pending",
        "Unpaid"
    ];

    if (
        $patient_id <= 0 ||
        $amount <= 0 ||
        empty($payment_date) ||
        !in_array($payment_method, $allowed_methods, true) ||
        !in_array($status, $allowed_status, true)
    ) {
        $message = "Please enter valid payment information.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO payments
            (patient_id, amount, payment_method, payment_date, status, description)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            die("Database error: " . $conn->error);
        }

        $stmt->bind_param(
            "idssss",
            $patient_id,
            $amount,
            $payment_method,
            $payment_date,
            $status,
            $description
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: payments.php?added=1");
            exit();
        } else {
            $message = "Unable to save payment.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// DELETE PAYMENT
if (isset($_POST["delete_payment"])) {

    $id = (int)($_POST["delete_id"] ?? 0);

    if ($id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM payments WHERE id = ?"
        );

        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: payments.php?deleted=1");
            exit();
        } else {
            $message = "Unable to delete payment.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// SUCCESS MESSAGES
if (isset($_GET["added"])) {
    $message = "Payment added successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Payment deleted successfully!";
}

// GET PATIENTS
$patients = $conn->query(
    "SELECT id, first_name, last_name
     FROM patients
     ORDER BY first_name"
);

// SEARCH PAYMENTS
$search = trim($_GET["search"] ?? "");

$sql = "SELECT
            py.id,
            py.amount,
            py.payment_method,
            py.payment_date,
            py.status,
            py.description,
            p.first_name AS patient_first,
            p.last_name AS patient_last
        FROM payments py
        INNER JOIN patients p ON py.patient_id = p.id";

if ($search !== "") {

    $sql .= " WHERE
        CONCAT(p.first_name, ' ', p.last_name) LIKE ?
        OR p.first_name LIKE ?
        OR p.last_name LIKE ?
        OR py.payment_method LIKE ?
        OR py.status LIKE ?
        OR py.description LIKE ?
        OR CAST(py.amount AS CHAR) LIKE ?
        OR CAST(py.payment_date AS CHAR) LIKE ?
        OR CAST(py.id AS CHAR) LIKE ?";
}

$sql .= " ORDER BY py.payment_date DESC";

if ($search !== "") {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Search database error: " . $conn->error);
    }

    $term = "%" . $search . "%";

    $stmt->bind_param(
        "sssssssss",
        $term,
        $term,
        $term,
        $term,
        $term,
        $term,
        $term,
        $term,
        $term
    );

    if (!$stmt->execute()) {
        die("Search execution error: " . $stmt->error);
    }

    $payments = $stmt->get_result();
    $stmt->close();

} else {

    $payments = $conn->query($sql);

    if (!$payments) {
        die("Database error: " . $conn->error);
    }
}

// PAYMENT SUMMARY
$total_result = $conn->query(
    "SELECT
        COUNT(*) AS total_payments,
        COALESCE(
            SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0
        ) AS total_paid,
        COALESCE(
            SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END), 0
        ) AS total_pending
     FROM payments"
);

$summary = $total_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment Management</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f6fb;
    color: #263449;
}

/* HEADER */
header {
    background: linear-gradient(135deg, #172554, #2563eb);
    color: white;
    padding: 25px 30px;
    text-align: center;
}

header h2 {
    margin-bottom: 8px;
}

/* NAVIGATION - RIGHT SIDE */
nav {
    background: white;
    padding: 17px 30px;
    box-shadow: 0 2px 8px #ddd;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

nav a {
    text-decoration: none;
    color: #1d4ed8;
    font-weight: bold;
    margin: 0;
    transition: 0.3s;
}

nav a:hover {
    color: #172554;
}

/* MAIN CONTAINER */
.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 18px;
}

/* SUMMARY */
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
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.summary-card h4 {
    color: #64748b;
    margin-bottom: 12px;
}

.summary-card h2 {
    color: #172554;
    font-size: 25px;
}

/* CARDS */
.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    margin-bottom: 25px;
}

h3 {
    margin-bottom: 22px;
    color: #172554;
}

/* FORM */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

label {
    font-weight: bold;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #d4dce8;
    border-radius: 8px;
    margin-top: 8px;
    outline: none;
}

input:focus, select:focus, textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}

textarea {
    min-height: 85px;
    resize: vertical;
}

button {
    border: none;
    padding: 12px 22px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.2s;
}

.save-btn {
    background: #2563eb;
    color: white;
    margin-top: 20px;
}

.save-btn:hover {
    background: #1d4ed8;
}

/* MESSAGES */
.message {
    padding: 15px 18px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-weight: bold;
    animation: slideDown 0.4s ease;
}

.success {
    background: #dcfce7;
    color: #166534;
    border-left: 5px solid #16a34a;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    border-left: 5px solid #dc2626;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* SEARCH */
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

.clear-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 12px 18px;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    white-space: nowrap;
    transition: 0.2s;
}

.clear-btn:hover {
    background: #e2e8f0;
    color: #1e293b;
}

/* TABLE */
.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}

th {
    background: #eff6ff;
    color: #172554;
}

tbody tr:hover {
    background: #f8fafc;
}

/* PAYMENT STATUS */
.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    background: #dbeafe;
    color: #1e40af;
    font-size: 12px;
    font-weight: bold;
}

.paid {
    background: #dcfce7;
    color: #166534;
}

.pending {
    background: #fef3c7;
    color: #92400e;
}

.unpaid {
    background: #fee2e2;
    color: #991b1b;
}

/* DELETE BUTTON */
.delete-btn {
    background: #fee2e2;
    color: #dc2626;
    padding: 8px 13px;
}

.delete-btn:hover {
    background: #dc2626;
    color: white;
}

/* DELETE MODAL */
.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.65);
    justify-content: center;
    align-items: center;
    z-index: 999;
    padding: 15px;
}

.modal.show {
    display: flex;
}

.modal-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 30px;
    border-radius: 17px;
    text-align: center;
    animation: popUp 0.3s ease;
}

@keyframes popUp {
    from {
        opacity: 0;
        transform: scale(0.8);
    }
    to {
        opacity: 1;
        transform: scale(1);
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
    font-size: 35px;
    margin: 0 auto 18px;
}

.modal-box h2 {
    color: #172554;
    margin-bottom: 12px;
}

.modal-box p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 23px;
}

.modal-actions {
    display: flex;
    justify-content: center;
    gap: 12px;
}

.cancel-btn {
    background: #e2e8f0;
    color: #334155;
}

.confirm-btn {
    background: #dc2626;
    color: white;
}

/* RESPONSIVE */
@media(max-width: 700px) {

    .summary-grid {
        grid-template-columns: 1fr;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .search {
        flex-direction: column;
    }

    nav {
        justify-content: center;
        gap: 12px;
    }

    nav a {
        display: inline-block;
        margin-bottom: 5px;
    }
}
</style>
</head>

<body>

<header>
    <h2>Yaaqshiid Hospital Management System</h2>
    <p>Payment Management</p>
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

    <!-- PAYMENT SUMMARY -->
    <div class="summary-grid">

        <div class="summary-card">
            <h4>Total Payments</h4>
            <h2><?= (int)$summary["total_payments"] ?></h2>
        </div>

        <div class="summary-card">
            <h4>Total Paid</h4>
            <h2>$<?= number_format((float)$summary["total_paid"], 2) ?></h2>
        </div>

        <div class="summary-card">
            <h4>Pending Payments</h4>
            <h2>$<?= number_format((float)$summary["total_pending"], 2) ?></h2>
        </div>

    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- ADD PAYMENT -->
    <div class="card">

        <h3>+ Add New Payment</h3>

        <form method="POST" id="paymentForm">

            <div class="form-grid">

                <div>
                    <label>Select Patient</label>

                    <select name="patient_id" required>
                        <option value="">Choose Patient</option>

                        <?php while ($p = $patients->fetch_assoc()): ?>
                            <option value="<?= (int)$p["id"] ?>">
                                <?= htmlspecialchars(
                                    $p["first_name"] . " " . $p["last_name"]
                                ) ?>
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div>
                    <label>Payment Amount ($)</label>
                    <input
                        type="number"
                        name="amount"
                        min="0.01"
                        step="0.01"
                        placeholder="Enter amount"
                        required
                    >
                </div>

                <div>
                    <label>Payment Method</label>

                    <select name="payment_method" required>
                        <option value="">Choose Payment Method</option>
                        <option value="Cash">Cash</option>
                        <option value="Card">Card</option>
                        <option value="Mobile Money">Mobile Money</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>

                <div>
                    <label>Payment Date</label>
                    <input
                        type="datetime-local"
                        name="payment_date"
                        id="payment_date"
                        value="<?= date('Y-m-d\TH:i') ?>"
                        required
                    >
                </div>

                <div>
                    <label>Payment Status</label>

                    <select name="status" required>
                        <option value="Paid">Paid</option>
                        <option value="Pending">Pending</option>
                        <option value="Unpaid">Unpaid</option>
                    </select>
                </div>

                <div>
                    <label>Payment Details</label>
                    <textarea
                        name="description"
                        placeholder="Example: Hospital consultation payment."
                    ></textarea>
                </div>

            </div>

            <button type="submit" name="add_payment" class="save-btn">
                Save Payment
            </button>

        </form>

    </div>

    <!-- ALL PAYMENTS -->
    <div class="card">

        <h3>All Payments</h3>

        <form method="GET" class="search">

            <input
                type="text"
                name="search"
                placeholder="Search patient, method, status, amount or date..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit">Search</button>

            <?php if ($search !== ""): ?>
                <a href="payments.php" class="clear-btn">
                    Clear Search
                </a>
            <?php endif; ?>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Details</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($payments && $payments->num_rows > 0): ?>

                    <?php while ($row = $payments->fetch_assoc()): ?>

                        <tr>
                            <td><?= (int)$row["id"] ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $row["patient_first"] . " " . $row["patient_last"]
                                ) ?>
                            </td>

                            <td>
                                $<?= number_format((float)$row["amount"], 2) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["payment_method"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["payment_date"]) ?>
                            </td>

                            <td>
                                <span class="status <?= strtolower($row["status"]) ?>">
                                    <?= htmlspecialchars($row["status"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["description"] ?? "") ?>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="delete-btn"
                                    onclick="openDeleteModal(<?= (int)$row['id'] ?>)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">No payments found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

<!-- DELETE CONFIRMATION -->
<div class="modal" id="deleteModal">

    <div class="modal-box">

        <div class="warning-icon">!</div>

        <h2>Are You Sure?</h2>

        <p>
            Do you really want to delete this payment?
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

            <form method="POST">
                <input type="hidden" name="delete_id" id="delete_id">

                <button
                    type="submit"
                    name="delete_payment"
                    class="confirm-btn"
                >
                    Yes, Delete
                </button>
            </form>

        </div>

    </div>

</div>

<script>

// OPEN DELETE MODAL
function openDeleteModal(id) {
    document.getElementById("delete_id").value = id;
    document.getElementById("deleteModal").classList.add("show");
}

// CLOSE DELETE MODAL
function closeDeleteModal() {
    document.getElementById("deleteModal").classList.remove("show");
}

// CLOSE WHEN CLICKING OUTSIDE
document.getElementById("deleteModal").addEventListener("click", function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});

// PAYMENT FORM VALIDATION
document.getElementById("paymentForm").addEventListener("submit", function(e) {

    const amount = parseFloat(
        document.querySelector('[name="amount"]').value
    );

    const date = document.getElementById("payment_date").value;

    if (!amount || amount <= 0) {
        e.preventDefault();
        alert("Please enter a valid payment amount.");
        return;
    }

    if (!date) {
        e.preventDefault();
        alert("Please select payment date.");
    }
});

// AUTO HIDE MESSAGE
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
