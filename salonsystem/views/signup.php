<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/salonsystem/assets/css/signup.css">
    <title>Sign Up</title>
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
    <form action="../controllers/userController.php?a=register" method="POST">
        <h2>Sign Up</h2>

        <label for="first-name" placeholder="Enter First name">First Name:</label>
        <input type="text" id="first-name" name="first_name" placeholder="Enter First name"required><br><br>

        <label for="last-name">Last Name:</label>
        <input type="text" id="last-name" name="last_name" placeholder="Enter Last name" required><br><br>

        <label for="phone">Phone:</label>
        <input type="tel" id="phone" name="phone" pattern="[0-9]{10}" placeholder="Enter 10-digit number" required><br><br>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email"  placeholder="email@gmail.com" required><br><br>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password"  placeholder="*******" required><br><br>

        <label for="rpassword">Repeat Password:</label>
        <input type="password" id="rpassword" name="confirm_password" placeholder="*******" required><br><br>

        <button type="submit">Sign Up</button>
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </form>
</body>
</html>
