<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: customerpage.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <link rel="stylesheet" href="/salonsystem/assets/css/login.css">
    <title>login page</title>
</head>
<body>

    <nav class="navbar">
        <div class="brand">
            <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
            <h1 class="name">Vika de Luxe</h1>
        </div>
        <div class="navbar-links">
            <a href="/salonsystem/views/index.php">Home</a>
        </div>
    </nav>
    <form action="../controllers/authController.php?a=login" method="POST">
        <h2>Login</h2>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required><br><br>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required><br><br>

        <button type="submit">Login</button>
        <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
    </form>
</body>
</html>