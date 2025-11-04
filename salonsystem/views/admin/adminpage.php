<?php
session_start();
require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$adminEmail = $_SESSION['email'] ?? 'Admin';

try {
    // Total Staff
    $stmt = $pdo->query("SELECT COUNT(*) as total_staff FROM staff");
    $staffCount = $stmt->fetch(PDO::FETCH_ASSOC)['total_staff'] ?? 0;

    // Total Active Staff
    $stmt = $pdo->query("SELECT COUNT(*) as active_staff FROM staff WHERE status = 'active'");
    $activeStaffCount = $stmt->fetch(PDO::FETCH_ASSOC)['active_staff'] ?? 0;

    // Total Customers
    $stmt = $pdo->query("SELECT COUNT(*) as total_customers FROM users");
    $customerCount = $stmt->fetch(PDO::FETCH_ASSOC)['total_customers'] ?? 0;

    // Total Appointments
    $stmt = $pdo->query("SELECT COUNT(*) as total_appointments FROM appointments");
    $appointmentCount = $stmt->fetch(PDO::FETCH_ASSOC)['total_appointments'] ?? 0;

    // Total Revenue (sum of completed appointments)
    $stmt = $pdo->query("
        SELECT SUM(s.price) as total_revenue
        FROM appointments a
        JOIN services s ON a.service_id = s.service_id
        WHERE a.status = 'completed'
    ");
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

    // Total Bookings
    $stmt = $pdo->query("SELECT COUNT(*) as total_bookings FROM appointments");
    $totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total_bookings'] ?? 0;

    // Upcoming Appointments
    $stmt = $pdo->prepare("
        SELECT a.appointment_id, a.appointment_datetime, a.status, 
               u.first_name AS customer_first, u.last_name AS customer_last, 
               s.first_name AS staff_first, s.last_name AS staff_last, 
               se.service_name AS service_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.user_id
        LEFT JOIN staff s ON a.staff_id = s.staff_id
        LEFT JOIN services se ON a.service_id = se.service_id
        WHERE a.appointment_datetime >= NOW()
        ORDER BY a.appointment_datetime ASC
        LIMIT 5
    ");
    $stmt->execute();
    $upcomingAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $staffCount = $activeStaffCount = $customerCount = $appointmentCount = 0;
    $totalRevenue = $totalBookings = 0;
    $upcomingAppointments = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/adminpage.css">
<title>Admin Dashboard</title>
</head>
<body>
<script src="/salonsystem/assets/js/security.js" defer></script>

<!-- Top Navbar -->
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
        <a href="/salonsystem/views/admin/adminpage.php" class="active">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
       <a href="/salonsystem/views/admin/adminappointments.php" class="active">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
    </div>

    <div class="dashboard-content">
        <h2>Welcome, <?php echo htmlspecialchars($adminEmail); ?>!</h2>

        <!-- ✅ Success alert -->
        <?php if (isset($_GET['added'])): ?>
            <div class="alert success">✅ New staff added successfully!</div>
        <?php endif; ?>

        <div class="stat-cards">
            <div class="card">
                <h3>Total Staff</h3>
                <p><?php echo $staffCount; ?></p>
            </div>
            <div class="card">
                <h3>Active Staff</h3>
                <p><?php echo $activeStaffCount; ?></p>
            </div>
            <div class="card">
                <h3>Total Customers</h3>
                <p><?php echo $customerCount; ?></p>
            </div>
            <div class="card">
                <h3>Total Appointments</h3>
                <p><?php echo $appointmentCount; ?></p>
            </div>
            <div class="card">
                <h3>Total Revenue</h3>
                <p>₱<?php echo number_format($totalRevenue, 2); ?></p>
            </div>
            <div class="card">
                <h3>Total Bookings</h3>
                <p><?php echo $totalBookings; ?></p>
            </div>
        </div>

        <div class="upcoming-appointments">
            <h2>Upcoming Appointments</h2>
            <?php if (!empty($upcomingAppointments)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Staff</th>
                            <th>Service</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcomingAppointments as $appt): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($appt['customer_first'] . ' ' . $appt['customer_last']); ?></td>
                                <td><?php echo htmlspecialchars($appt['staff_first'] . ' ' . $appt['staff_last']); ?></td>
                                <td><?php echo htmlspecialchars($appt['service_name']); ?></td>
                                <td><?php echo date("M d, Y H:i", strtotime($appt['appointment_datetime'])); ?></td>
                                <td><?php echo ucfirst($appt['status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No upcoming appointments.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
