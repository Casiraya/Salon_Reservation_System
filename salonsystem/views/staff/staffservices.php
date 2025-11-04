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

// Fetch all services
try {
    $stmt = $pdo->prepare("
        SELECT service_id, service_name, category, duration_minutes, price
        FROM services
        ORDER BY category, service_name
    ");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
    error_log("Error fetching services: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/staffservices.css">
<title>Staff Services | Vika de Luxe</title>
</head>
<body>
<nav class="navbar">
    <h2>Staff Dashboard</h2>
    <ul>
        <li><a href="/salonsystem/views/staff/staffpage.php">Dashboard</a></li>
        <li><a href="/salonsystem/views/staff/staffappointments.php">Appointments</a></li>
        <li><a href="/salonsystem/views/staff/staffcustomers.php">Customers</a></li>
        <li><a href="/salonsystem/views/staff/staffservices.php" class="active">Services</a></li>
        <li><a href="/salonsystem/controllers/authController.php?a=logout">Logout</a></li>
    </ul>
</nav>

<div class="page-container">
    <h1>Available Salon Services</h1>

    <?php if (!empty($services)): ?>
        <table>
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Category</th>
                    <th>Duration (mins)</th>
                    <th>Price (₱)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['service_name']) ?></td>
                    <td><?= htmlspecialchars($s['category'] ?? 'General') ?></td>
                    <td><?= htmlspecialchars($s['duration_minutes']) ?></td>
                    <td>₱<?= number_format($s['price'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No services available at the moment.</p>
    <?php endif; ?>
</div>
</body>
</html>
