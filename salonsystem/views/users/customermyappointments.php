<?php
session_start();
require_once "../../config/database.php";

// ===== LOGOUT FUNCTION =====
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// ===== SECURE PAGE =====
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];
$successMsg = '';
$errorMsg = '';

// ===== HANDLE CANCEL APPOINTMENT =====
if (isset($_GET['cancel_id'])) {
    $cancelId = (int)$_GET['cancel_id'];

    $stmtCheck = $pdo->prepare("SELECT status, staff_id, service_id FROM appointments WHERE appointment_id = ? AND user_id = ?");
    $stmtCheck->execute([$cancelId, $userId]);
    $appointment = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($appointment) {
        if (in_array(strtolower($appointment['status']), ['pending', 'confirmed'])) {
            // Update appointment to cancelled
            $stmtUpdate = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND user_id = ?");
            $stmtUpdate->execute([$cancelId, $userId]);
            $successMsg = "Appointment canceled successfully.";

            // Notify staff
            if (!empty($appointment['staff_id'])) {
                $stmtNotif = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message) VALUES (?, ?)");
                $notifMessage = "User canceled the appointment (Service ID: {$appointment['service_id']}).";
                $stmtNotif->execute([$appointment['staff_id'], $notifMessage]);
            }
        } else {
            $errorMsg = "This appointment cannot be canceled.";
        }
    } else {
        $errorMsg = "Appointment not found or does not belong to you.";
    }
}

// ===== HANDLE RESCHEDULE APPOINTMENT =====
if (isset($_POST['reschedule_id'], $_POST['new_datetime'])) {
    $rescheduleId = (int)$_POST['reschedule_id'];
    $newDatetime = $_POST['new_datetime'];

    $stmtCheck = $pdo->prepare("SELECT staff_id, service_id FROM appointments WHERE appointment_id = ? AND user_id = ?");
    $stmtCheck->execute([$rescheduleId, $userId]);
    $appointment = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($appointment) {
        // Update appointment datetime but keep status as pending
        $stmtUpdate = $pdo->prepare("UPDATE appointments SET appointment_datetime = ? WHERE appointment_id = ? AND user_id = ?");
        $stmtUpdate->execute([$newDatetime, $rescheduleId, $userId]);
        $successMsg = "Appointment rescheduled to " . date('M d, Y h:i A', strtotime($newDatetime)) . ". Waiting for staff confirmation.";

        // Notify staff
        if (!empty($appointment['staff_id'])) {
            $stmtNotif = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message) VALUES (?, ?)");
            $notifMessage = "User rescheduled the appointment (Service ID: {$appointment['service_id']}) to " . date('M d, Y h:i A', strtotime($newDatetime)) . ". Status: pending.";
            $stmtNotif->execute([$appointment['staff_id'], $notifMessage]);
        }
    } else {
        $errorMsg = "Appointment not found or does not belong to you.";
    }
}

// ===== FETCH APPOINTMENTS =====
try {
    $stmt = $pdo->prepare("
        SELECT a.appointment_id, a.appointment_datetime, a.status,
               s.service_name, 
               st.first_name AS staff_first, st.last_name AS staff_last,
               a.service_id, a.staff_id
        FROM appointments a
        JOIN services s ON a.service_id = s.service_id
        LEFT JOIN staff st ON a.staff_id = st.staff_id
        WHERE a.user_id = ?
        ORDER BY a.appointment_datetime DESC
    ");
    $stmt->execute([$userId]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $appointments = [];
    $errorMsg = "Error fetching appointments: " . $e->getMessage();
}

// ===== FUNCTION TO GET STATUS COLOR =====
function statusColor($status) {
    return match(strtolower($status)) {
        'pending' => 'orange',
        'confirmed' => 'blue',
        'completed' => 'green',
        'cancelled' => 'red',
        default => 'gray',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customermyappointments.css">
<title>My Appointments | Vika de Luxe</title>
<style>
    .btn { padding:6px 12px; border:none; border-radius:5px; cursor:pointer; color:#fff; font-size:0.9rem; margin-right:5px; }
    .cancel-btn { background-color:#e74c3c; }
    .cancel-btn:hover { background-color:#c0392b; }
    .reschedule-btn { background-color:#3498db; }
    .reschedule-btn:hover { background-color:#2980b9; }
    .reschedule-input { padding:4px 6px; border-radius:5px; border:1px solid #ccc; font-size:0.9rem; }
</style>
</head>
<body>
<nav class="navbar">
    <div class="brand">
        <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
        <h1 class="name">Vika de Luxe</h1>
    </div>
    <div class="navbar-links">
        <a href="/salonsystem/views/customerpage.php">Home</a>
        <a href="/salonsystem/views/users/customerservices.php">Services</a>
        <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
        <a href="/salonsystem/views/users/customermyappointments.php" class="active">My Appointments</a>
        <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
        <a href="/salonsystem/views/users/customercontact.php">Contact</a>
        <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
        <a href="?action=logout">Logout</a>
    </div>
</nav>

<div class="page-container">
    <h1>My Appointments</h1>

    <?php if ($successMsg): ?>
        <div class="message success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="message error"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Service</th>
                <th>Staff</th>
                <th>Date & Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($appointments): ?>
            <?php foreach ($appointments as $index => $appt): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($appt['service_name']) ?></td>
                    <td><?= htmlspecialchars($appt['staff_first'] . ' ' . $appt['staff_last'] ?? '-') ?></td>
                    <td><?= htmlspecialchars(date('M d, Y h:i A', strtotime($appt['appointment_datetime']))) ?></td>
                    <td><span class="status <?= statusColor($appt['status']) ?>"><?= ucfirst($appt['status']) ?></span></td>
                    <td>
                        <?php if (in_array(strtolower($appt['status']), ['pending', 'confirmed'])): ?>
                            <form method="GET" style="display:inline-block;">
                                <input type="hidden" name="cancel_id" value="<?= $appt['appointment_id'] ?>">
                                <button type="submit" class="btn cancel-btn" onclick="return confirm('Are you sure you want to cancel this appointment?')">Cancel</button>
                            </form>

                            <form method="POST" style="display:inline-block;">
                                <input type="hidden" name="reschedule_id" value="<?= $appt['appointment_id'] ?>">
                                <input type="datetime-local" name="new_datetime" class="reschedule-input" required>
                                <button type="submit" class="btn reschedule-btn">Reschedule</button>
                            </form>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6" style="text-align:center;">You have no appointments booked.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
