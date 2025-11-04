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
$errors = [];
$success = "";

// Handle status updates and reschedule
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($appointment_id && $action) {
        try {
            // Fetch appointment details including service price
            $stmt = $pdo->prepare("SELECT u.user_id, u.first_name, u.last_name, s.service_name, s.price, a.appointment_datetime 
                                   FROM appointments a 
                                   JOIN users u ON a.user_id = u.user_id
                                   JOIN services s ON a.service_id = s.service_id
                                   WHERE a.appointment_id = ? AND a.staff_id = ?");
            $stmt->execute([$appointment_id, $staff_id]);
            $apptDetails = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$apptDetails) throw new Exception("Appointment not found.");

            $customerName = $apptDetails['first_name'] . ' ' . $apptDetails['last_name'];
            $serviceName = $apptDetails['service_name'];
            $servicePrice = $apptDetails['price'];
            $notifMessage = "";

            if ($action === 'complete') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Completed' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
                $success = "Appointment marked as Completed.";
                $notifMessage = "Your appointment for $serviceName has been marked as Completed by staff.";

                // Insert revenue
                $stmt_rev = $pdo->prepare("INSERT INTO revenue (appointment_id, amount) VALUES (?, ?)");
                $stmt_rev->execute([$appointment_id, $servicePrice]);

            } elseif ($action === 'confirm') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Confirmed' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
                $success = "Appointment marked as Confirmed.";
                $notifMessage = "Your appointment for $serviceName has been Confirmed by staff.";

                // Insert revenue
                $stmt_rev = $pdo->prepare("INSERT INTO revenue (appointment_id, amount) VALUES (?, ?)");
                $stmt_rev->execute([$appointment_id, $servicePrice]);

            } elseif ($action === 'cancel') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Canceled' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
                $success = "Appointment canceled.";
                $notifMessage = "Your appointment for $serviceName has been Canceled by staff.";

            } elseif ($action === 'reschedule') {
                $new_datetime = $_POST['new_datetime'] ?? '';
                if ($new_datetime) {
                    $stmt = $pdo->prepare("UPDATE appointments SET appointment_datetime = ?, status='Confirmed' WHERE appointment_id = ? AND staff_id = ?");
                    $stmt->execute([$new_datetime, $appointment_id, $staff_id]);
                    $success = "Appointment rescheduled to " . date('M d, Y h:i A', strtotime($new_datetime));
                    $notifMessage = "Your appointment for $serviceName has been rescheduled to " . date('M d, Y h:i A', strtotime($new_datetime)) . " by staff.";

                    // Insert revenue because reschedule confirms it
                    $stmt_rev = $pdo->prepare("INSERT INTO revenue (appointment_id, amount) VALUES (?, ?)");
                    $stmt_rev->execute([$appointment_id, $servicePrice]);
                } else {
                    $errors[] = "Please provide a new date and time to reschedule.";
                }
            }

            // Insert notification for the user
            if ($notifMessage) {
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, is_read, created_at) VALUES (?, ?, 'Appointment', 0, NOW())");
                $stmt->execute([$apptDetails['user_id'], $notifMessage]);
            }

            // Insert notification for staff log
            if ($notifMessage) {
                $stmt = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message, created_at) VALUES (?, ?, NOW())");
                $stmt->execute([$staff_id, $notifMessage]);
            }

        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Fetch all appointments for this staff member
$stmt = $pdo->prepare("
    SELECT a.appointment_id, a.user_id, u.first_name, u.last_name, s.service_name, a.status, a.appointment_datetime
    FROM appointments a
    JOIN users u ON a.user_id = u.user_id
    JOIN services s ON a.service_id = s.service_id
    WHERE a.staff_id = ?
    ORDER BY a.appointment_datetime ASC
");
$stmt->execute([$staff_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/staffappointments.css">
<title>Staff Appointments | Vika de Luxe</title>
</head>
<body>
<nav class="navbar">
    <h2>Staff Dashboard</h2>
    <ul>
        <li><a href="/salonsystem/views/staff/staffpage.php">Dashboard</a></li>
        <li><a href="/salonsystem/views/staff/staffappointments.php" class="active">Appointments</a></li>
        <li><a href="/salonsystem/views/staff/staffcustomers.php">Customers</a></li>
        <li><a href="/salonsystem/views/staff/staffservices.php">Services</a></li>
        <li><a href="/salonsystem/controllers/authController.php?a=logout">Logout</a></li>
    </ul>
</nav>

<div class="page-container">
    <h1>All Appointments for <?= $staffName ?></h1>

    <?php if(!empty($errors)): ?>
        <div class="error-message">
            <?php foreach($errors as $err) echo $err . "<br>"; ?>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="success-message"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!empty($appointments)): ?>
        <table border="1" cellspacing="0" cellpadding="5">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                <?php $status = strtolower($appt['status']); ?>
                <tr>
                    <td><?= htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']) ?></td>
                    <td><?= htmlspecialchars($appt['service_name']) ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($appt['appointment_datetime'])) ?></td>
                    <td><?= htmlspecialchars($appt['status']) ?></td>
                    <td>
                        <?php if($status === 'pending'): ?>
                            <form method="POST" style="display:inline-block;">
                                <input type="hidden" name="appointment_id" value="<?= $appt['appointment_id'] ?>">
                                <button type="submit" name="action" value="confirm">Confirm</button>
                                <button type="submit" name="action" value="cancel">Cancel</button>
                            </form>

                        <?php elseif($status === 'confirmed'): ?>
                            <form method="POST" style="display:inline-block;">
                                <input type="hidden" name="appointment_id" value="<?= $appt['appointment_id'] ?>">
                                <button type="submit" name="action" value="complete">Mark Completed</button>
                                <button type="submit" name="action" value="cancel">Cancel</button>
                            </form>
                            <br><br>
                            <!-- Separate Reschedule form -->
                            <form method="POST" style="display:inline-block;">
                                <input type="hidden" name="appointment_id" value="<?= $appt['appointment_id'] ?>">
                                Reschedule: <input type="datetime-local" name="new_datetime" required>
                                <button type="submit" name="action" value="reschedule">Reschedule</button>
                            </form>

                        <?php else: ?>
                            <em>No actions</em>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No appointments assigned.</p>
    <?php endif; ?>
</div>
</body>
</html>
