<?php
session_start();

// Prevent page from being cached or accessed after logout
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/salonsystem/assets/css/customerpage.css">
    <title>Customer Page</title>
</head>
<body>
    <!-- Navbar -->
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
               <a href="/salonsystem/views/users/customerprofile.php" >Profile</a>
          <a href="/salonsystem/views/users/customercontact.php">Contact</a>
            <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
            <a href="../controllers/authController.php?a=logout">Logout</a>
        </div>
    </nav>

    <!-- Home Page Welcome -->
    <div class="home-page">
        <h1>Welcome, <?= $userName ?>!</h1>
        <p>Book your appointments, check your upcoming services, and manage your profile here.</p>
    </div>

    <script src="../assets/js/security.js"></script>
</body>
</html>
