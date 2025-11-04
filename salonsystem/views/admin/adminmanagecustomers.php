<?php
require_once "../../config/database.php";

// Function to fetch customers
function getCustomers($pdo, $search = '') {
    // If there is a search term
    if (!empty($search)) {
        $query = "SELECT user_id, first_name, last_name, email, phone 
                  FROM users 
                  WHERE first_name LIKE :search OR last_name LIKE :search OR email LIKE :search
                  ORDER BY user_id ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute(['search' => "%$search%"]);
    } else {
        $query = "SELECT user_id, first_name, last_name, email, phone FROM users ORDER BY user_id ASC";
        $stmt = $pdo->query($query);
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to fetch inquiries
function getInquiries($pdo) {
    $stmt = $pdo->query("SELECT inquiry_id, first_name, last_name, email, message, created_at FROM contact_inquiries ORDER BY created_at DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get search term
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$customers = getCustomers($pdo, $search);
$inquiries = getInquiries($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Manage Customers</title>
<link rel="stylesheet" href="/salonsystem/assets/css/managecustomers.css">
</head>
<body>
<div class="top-navbar">
    <div class="brand"><h1>Admin Dashboard</h1></div>
    <div class="user-actions"><a href="/salonsystem/controllers/authController.php?a=logout">Logout</a></div>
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
        <nav class="navbar"><h1>Manage Customers</h1></nav>

        <!-- Search -->
        <section class="search-bar">
            <form action="" method="get">
                <input type="text" name="search" placeholder="Search customers..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Search</button>
            </form>
        </section>

        <!-- Customers Table -->
        <section class="customers-section">
            <h2>Registered Customers</h2>
            <table class="customers-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($customers) > 0): ?>
                        <?php $count = 1; ?>
                        <?php foreach($customers as $customer): ?>
                            <tr>
                                <td><?= $count++; ?></td>
                                <td><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></td>
                                <td><?= htmlspecialchars($customer['email']) ?></td>
                                <td><?= htmlspecialchars($customer['phone'] ?? '-') ?></td>
                                <td>
                                    <a href="editcustomer.php?id=<?= $customer['user_id'] ?>">Edit</a> |
                                    <a href="admindeletecustomer.php?id=<?= $customer['user_id'] ?>" onclick="return confirm('Are you sure you want to remove this customer?')">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-result">
                                <?= !empty($search) ? "Customer does not exist." : "No customers found." ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <!-- Inquiries Table -->
        <section class="inquiries-section">
            <h2>Customer Inquiries</h2>
            <table class="inquiries-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Message</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($inquiries) > 0): ?>
                        <?php $count = 1; ?>
                        <?php foreach($inquiries as $inquiry): ?>
                            <tr>
                                <td><?= $count++; ?></td>
                                <td><?= htmlspecialchars($inquiry['first_name'] . ' ' . $inquiry['last_name']) ?></td>
                                <td><?= htmlspecialchars($inquiry['email']) ?></td>
                                <td><?= htmlspecialchars($inquiry['message']) ?></td>
                                <td><?= htmlspecialchars($inquiry['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No inquiries found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>
