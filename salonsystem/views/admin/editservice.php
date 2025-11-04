<?php
session_start();
require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Get service ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid service ID.");
}

$service_id = $_GET['id'];

// Fetch the existing service data
try {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        die("Service not found.");
    }
} catch (PDOException $e) {
    die("Error fetching service: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service | Admin</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/editservice.css">
</head>
<body>
<div class="top-navbar">
    <div class="brand">
        <h1>Admin Dashboard</h1>
    </div>
    <div class="user-actions">
        <a href="/salonsystem/controllers/authController.php?a=logout">Logout</a>
    </div>
</div>

<div class="container">
    <div class="sidebar">
        <a href="/salonsystem/views/admin/adminpage.php">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php" class="active">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
    </div>

    <div class="dashboard-content">
        <h2>Edit Service</h2>

        <div class="card form-card">
            <form action="/salonsystem/controllers/serviceController.php?a=update" method="POST">
                <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']); ?>">

                <div>
                    <label for="service_name">Service Name:</label>
                    <input type="text" id="service_name" name="service_name" 
                        value="<?= htmlspecialchars($service['service_name']); ?>" required>
                </div>

                <div>
                    <label for="category">Category:</label>
                    <select id="category" name="category" required>
                        <option value="Hair" <?= ($service['category'] == 'Hair') ? 'selected' : ''; ?>>Hair</option>
                        <option value="Nails" <?= ($service['category'] == 'Nails') ? 'selected' : ''; ?>>Nails</option>
                        <option value="Skin" <?= ($service['category'] == 'Skin') ? 'selected' : ''; ?>>Skin</option>
                    </select>
                </div>

                <div>
                    <label for="duration_minutes">Duration (minutes):</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" 
                        value="<?= htmlspecialchars($service['duration_minutes']); ?>" required>
                </div>

                <div>
                    <label for="price">Price (₱):</label>
                    <input type="number" id="price" name="price" step="0.01" 
                        value="<?= htmlspecialchars($service['price']); ?>" required>
                </div>

                <button type="submit">Update Service</button>
                <a href="adminmanageservices.php" class="back-btn">Cancel</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
