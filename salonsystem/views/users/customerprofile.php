<?php
session_start();
require_once "../../config/database.php";

// LOGOUT HANDLER
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset(); // remove all session variables
    session_destroy(); // destroy the session
    header("Location: /salonsystem/views/login.php"); // redirect to login page
    exit;
}

// Redirect if user not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = "";

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validation
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (empty($phone)) $errors[] = "Phone number is required.";
    elseif (!preg_match("/^[0-9]{10,15}$/", $phone)) $errors[] = "Phone number must be 10-15 digits.";

    // Password validation (optional)
    if (!empty($password)) {
        if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
        if ($password !== $confirm_password) $errors[] = "Passwords do not match.";
    }

    // If no errors, update database
    if (empty($errors)) {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, password=? WHERE user_id=?");
            $stmt->execute([$first_name, $last_name, $email, $phone, $hashed_password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE user_id=?");
            $stmt->execute([$first_name, $last_name, $email, $phone, $user_id]);
        }
        $success = "Profile updated successfully.";
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customerprofile.css">
<title>Profile | Vika de Luxe</title>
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
        <a href="customerprofile.php" class="active">Profile</a>
        <a href="/salonsystem/views/users/customercontact.php">Contact</a>
          <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
        <a href="?action=logout">Logout</a>
    </div>
</nav>

<div class="page-container">
    <div class="card">
        <h2>My Profile</h2>

        <?php if(!empty($errors)): ?>
            <div class="error-message">
                <?php foreach($errors as $err) echo $err . "<br>"; ?>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="success-message"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" action="customerprofile.php">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>

            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

            <label for="phone">Phone Number</label>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>

            <label for="password">New Password (optional)</label>
            <input type="password" id="password" name="password" placeholder="Enter new password">

            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">

            <button type="submit">Update Profile</button>
        </form>
    </div>
</div>
</body>
</html>
