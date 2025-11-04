<?php
session_start();
require_once "../../config/database.php";

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect if not staff
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$staffName = htmlspecialchars($_SESSION['staff_name']);

// ===== Handle status updates (from staffappointments.php POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($appointment_id && $action) {
        try {
            if ($action === 'complete') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Completed' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
            } elseif ($action === 'confirm') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Confirmed' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
            } elseif ($action === 'cancel') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Canceled' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
            }

            // Add a notification
            $msg = "Appointment ID $appointment_id updated: $action";
            $stmt = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message) VALUES (?, ?)");
            $stmt->execute([$staff_id, $msg]);

        } catch (PDOException $e) {
            error_log("Appointment update error: " . $e->getMessage());
        }
    }
}

// ===== Fetch Today's Appointments (exclude canceled) =====
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT a.appointment_id, a.user_id, u.first_name, u.last_name, s.service_name, a.status, a.appointment_datetime 
    FROM appointments a
    JOIN users u ON a.user_id = u.user_id
    JOIN services s ON a.service_id = s.service_id
    WHERE a.staff_id = ? AND DATE(a.appointment_datetime) = ? AND a.status IN ('Pending','Confirmed')
    ORDER BY a.appointment_datetime ASC
");
$stmt->execute([$staff_id, $today]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== Quick Stats =====
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status IN ('Pending','Confirmed') THEN 1 ELSE 0 END) AS total_active,
        SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status='Canceled' THEN 1 ELSE 0 END) AS canceled
    FROM appointments
    WHERE staff_id = ? AND DATE(appointment_datetime) = ?
");
$stmt->execute([$staff_id, $today]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// ===== Recent Notifications =====
$stmt = $pdo->prepare("SELECT * FROM staff_notifications WHERE staff_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$staff_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/staffpage.css">
</head>
<body>
<nav class="navbar">
    <h2>Staff Dashboard</h2>
    <ul>
        <li><a href="/salonsystem/views/staff/staffpage.php" class="active">Dashboard</a></li>
        <li><a href="/salonsystem/views/staff/staffappointments.php">Appointments</a></li>
        <li><a href="/salonsystem/views/staff/staffcustomers.php">Customers</a></li>
        <li><a href="/salonsystem/views/staff/staffservices.php">Services</a></li>
        <li><a href="/salonsystem/controllers/authController.php?a=logout">Logout</a></li>
    </ul>
</nav>

<section class="content">
    <h1>Welcome, <?= $staffName ?>!</h1>
    <p>Here’s your overview for today’s operations.</p>

    <!-- Quick Stats -->
    <div class="quick-stats">
        <h2>Today's Stats</h2>
        <ul>
            <li>Total Active Appointments: <?= $stats['total_active'] ?? 0 ?></li>
            <li>Completed: <?= $stats['completed'] ?? 0 ?></li>
            <li>Canceled: <?= $stats['canceled'] ?? 0 ?></li>
        </ul>
    </div>

    <!-- Today's Appointments -->
    <div class="appointments-today">
        <h2>Today's Appointments</h2>
        <?php if (!empty($appointments)): ?>
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                <tr>
                    <td><?= date('h:i A', strtotime($appt['appointment_datetime'])) ?></td>
                    <td><?= htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']) ?></td>
                    <td><?= htmlspecialchars($appt['service_name']) ?></td>
                    <td><?= htmlspecialchars($appt['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>No active appointments for today.</p>
        <?php endif; ?>
    </div>

    <!-- Recent Notifications -->
    <div class="notifications">
        <h2>Recent Notifications</h2>
        <?php if (!empty($notifications)): ?>
        <ul>
            <?php foreach ($notifications as $note): ?>
                <li><?= htmlspecialchars($note['message']) ?> (<?= date('M d, Y H:i', strtotime($note['created_at'])) ?>)</li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
            <p>No notifications.</p>
        <?php endif; ?>
    </div>
</section>
</body>
</html>
