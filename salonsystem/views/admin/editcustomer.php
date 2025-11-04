<?php
// editcustomer.php
require_once "../../config/database.php";

// Check if customer ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: adminmanagecustomers.php");
    exit();
}

$user_id = $_GET['id'];

// Fetch customer data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
$stmt->execute(['id' => $user_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

// If customer not found, redirect back
if (!$customer) {
    header("Location: adminmanagecustomers.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    // Basic validation
    $errors = [];
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";

    if (empty($errors)) {
        // Update the customer in the database
        $updateStmt = $pdo->prepare("
            UPDATE users
            SET first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone
            WHERE user_id = :id
        ");
        $updateStmt->execute([
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'id' => $user_id
        ]);

        // Redirect back to manage customers after update
        header("Location: adminmanagecustomers.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/managecustomers.css">
</head>
<body>
<div class="top-navbar">
    <div class="brand">
        <h1>Edit Customer</h1>
    </div>
    <div class="user-actions">
        <a href="/salonsystem/controllers/authController.php?a=logout">Logout</a>
    </div>
</div>

<div class="container">
    <div class="sidebar">
        <a href="/salonsystem/views/admin/adminpage.php">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php" class="active">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
    </div>

    <main class="main-content">
        <section class="customers-section">
            <h2>Edit Customer Details</h2>

            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="" method="post">
                <label for="first_name">First Name:</label>
                <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($customer['first_name']); ?>" required>

                <label for="last_name">Last Name:</label>
                <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($customer['last_name']); ?>" required>

                <label for="email">Email:</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required>

                <label for="phone">Phone:</label>
                <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>">

                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-edit">Update Customer</button>
                    <a href="adminmanagecustomers.php" class="btn btn-delete">Cancel</a>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
