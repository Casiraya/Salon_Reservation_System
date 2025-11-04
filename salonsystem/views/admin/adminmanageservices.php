<?php
session_start();
require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Fetch filter inputs
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Fetch services with optional search and category filter
$query = "SELECT * FROM services WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND service_name LIKE :search";
    $params['search'] = "%$search%";
}

if ($category_filter) {
    $query .= " AND category = :category";
    $params['category'] = $category_filter;
}

$query .= " ORDER BY category, service_name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services | Admin</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/manageservices.css">
</head>
<body>

<!-- Top Navbar -->
<div class="top-navbar">
    <div class="brand">
        <h1>Admin Dashboard</h1>
    </div>
    <div class="user-actions">
        <a href="/salonsystem/controllers/authController.php?a=logout">Logout</a>
    </div>
</div>

<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
        <a href="/salonsystem/views/admin/adminpage.php">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php" class="active">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
    </div>

    <!-- Main Dashboard Content -->
    <div class="dashboard-content">
        <h2>Manage Services</h2>

        <!-- Flash messages -->
        <?php if(isset($_SESSION['success'])): ?>
            <p class="flash-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></p>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <p class="flash-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>

        <!-- Add New Service Form -->
        <div class="card form-card">
            <h3>Add New Service</h3>
            <form action="/salonsystem/controllers/serviceController.php?a=add" method="POST">
                <div>
                    <label for="service_name">Service Name:</label>
                    <input type="text" id="service_name" name="service_name" required>
                </div>
                
                <div>
                    <label for="category">Category:</label>
                    <select id="category" name="category" required>
                        <option value="Hair">Hair</option>
                        <option value="Nails">Nails</option>
                        <option value="Skin">Skin</option>
                    </select>
                </div>
                
                <div>
                    <label for="duration_minutes">Duration (minutes):</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" required>
                </div>
                
                <div>
                    <label for="price">Price (₱):</label>
                    <input type="number" id="price" name="price" step="0.01" required>
                </div>

                <button type="submit">Add Service</button>
            </form>
        </div>

        <!-- Search and Filter -->
        <div class="card form-card">
            <h3>Search / Filter Services</h3>
            <form method="get">
                <input type="text" name="search" placeholder="Search by service name..." value="<?= htmlspecialchars($search); ?>">
                <select name="category">
                    <option value="">All Categories</option>
                    <option value="Hair" <?= ($category_filter == 'Hair') ? 'selected' : ''; ?>>Hair</option>
                    <option value="Nails" <?= ($category_filter == 'Nails') ? 'selected' : ''; ?>>Nails</option>
                    <option value="Skin" <?= ($category_filter == 'Skin') ? 'selected' : ''; ?>>Skin</option>
                </select>
                <button type="submit">Filter</button>
            </form>
        </div>

        <!-- Existing Services Table -->
        <div class="card">
            <h3>Existing Services</h3>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Duration (mins)</th>
                        <th>Price (₱)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($services)): ?>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td><?= htmlspecialchars($service['service_name']); ?></td>
                                <td><?= htmlspecialchars($service['category']); ?></td>
                                <td><?= htmlspecialchars($service['duration_minutes']); ?></td>
                                <td>₱<?= htmlspecialchars(number_format($service['price'], 2)); ?></td>
                                <td>
                                    <a href="editservice.php?id=<?= $service['service_id']; ?>">Edit</a>
                                    |
                                    <a href="/salonsystem/controllers/serviceController.php?a=delete&id=<?= $service['service_id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No services found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
</body>
</html>
