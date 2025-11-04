<?php
session_start();
require_once "../../config/database.php";

// Redirect if not staff
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$staffName = htmlspecialchars($_SESSION['staff_name']);

// Fetch unique customers who booked with this staff
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.user_id, u.first_name, u.last_name, u.phone, u.email
        FROM appointments a
        JOIN users u ON a.user_id = u.user_id
        WHERE a.staff_id = ?
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute([$staff_id]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customers = [];
    error_log("Staff customers fetch error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/staffcustomers.css">
<title>Staff Customers | Vika de Luxe</title>
</head>
<body>
<nav class="navbar">
    <h2>Staff Dashboard</h2>
    <ul>
        <li><a href="/salonsystem/views/staff/staffpage.php">Dashboard</a></li>
        <li><a href="/salonsystem/views/staff/staffappointments.php">Appointments</a></li>
        <li><a href="/salonsystem/views/staff/staffcustomers.php" class="active">Customers</a></li>
        <li><a href="/salonsystem/views/staff/staffservices.php">Services</a></li>
        <li><a href="/salonsystem/controllers/authController.php?a=logout">Logout</a></li>
    </ul>
</nav>

<div class="page-container">
    <h1>Customers who booked you, <?= $staffName ?></h1>

    <?php if (!empty($customers)): ?>
        <table>
            <thead>
                <tr>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['first_name']) ?></td>
                    <td><?= htmlspecialchars($c['last_name']) ?></td>
                    <td><?= htmlspecialchars($c['phone'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No customers have booked appointments with you yet.</p>
    <?php endif; ?>
</div>
</body>
</html>
