<?php
session_start();
require_once "../../config/database.php";

// LOGOUT HANDLER
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Redirect if user not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Mark notification as read
if (isset($_GET['read_id'])) {
    $read_id = intval($_GET['read_id']);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
    $stmt->execute([$read_id, $user_id]);
}

// Fetch notifications for the logged-in customer
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customernotification.css">
<title>Notifications | Vika de Luxe</title>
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
        <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
        <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
        <a href="/salonsystem/views/users/customercontact.php">Contact</a>
        <a href="/salonsystem/views/users/customernotification.php" class="active">Notifications</a>
        <a href="?action=logout">Logout</a>
    </div>
</nav>

<div class="page-container">
    <h1>My Notifications</h1>

    <?php if (empty($notifications)): ?>
        <p>No notifications at the moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="10" cellspacing="0">
            <thead>
                <tr>
                    <th>Message</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notifications as $note): ?>
                <tr style="<?= $note['is_read'] ? '' : 'font-weight:bold;' ?>">
                    <td><?= htmlspecialchars($note['message']); ?></td>
                    <td><?= htmlspecialchars($note['type']); ?></td>
                    <td><?= $note['is_read'] ? 'Read' : 'Unread'; ?></td>
                    <td><?= date("M d, Y H:i", strtotime($note['created_at'])); ?></td>
                    <td>
                        <?php if (!$note['is_read']): ?>
                            <a href="?read_id=<?= $note['notification_id'] ?>">Mark as Read</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
