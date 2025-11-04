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
$successMsg = $errorMsg = "";

// Handle contact form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $message = trim($_POST["message"] ?? "");

    if (!empty($first_name) && !empty($last_name) && !empty($email) && !empty($message)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO contact_inquiries (user_id, first_name, last_name, email, message)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $first_name, $last_name, $email, $message]);
            $successMsg = "Your inquiry has been sent successfully!";
        } catch (PDOException $e) {
            $errorMsg = "Database Error: " . htmlspecialchars($e->getMessage());
        }
    } else {
        $errorMsg = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customercontact.css">
<title>Contact | Vika de Luxe</title>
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
        <a href="/salonsystem/views/users/customercontact.php" class="active">Contact</a>
         <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
        <a href="?action=logout">Logout</a>
    </div>
</nav>

<div class="page-container">
    <h1>Contact Us</h1>

    <?php if ($successMsg): ?>
        <p style="color: green;"><?= htmlspecialchars($successMsg) ?></p>
    <?php elseif ($errorMsg): ?>
        <p style="color: red;"><?= htmlspecialchars($errorMsg) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <label for="first_name">First Name:</label>
        <input type="text" name="first_name" id="first_name" required>

        <label for="last_name">Last Name:</label>
        <input type="text" name="last_name" id="last_name" required>

        <label for="email">Email:</label>
        <input type="email" name="email" id="email" required>

        <label for="message">Message:</label>
        <textarea name="message" id="message" rows="5" required></textarea>

        <button type="submit">Send Message</button>
    </form>
</div>
</body>
</html>
