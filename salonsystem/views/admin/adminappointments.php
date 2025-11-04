<?php
session_start();
require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Fetch filter inputs
$filter_date = $_GET['date'] ?? '';
$filter_staff = $_GET['staff'] ?? '';
$filter_customer = $_GET['customer'] ?? '';

// Fetch all staff
$staff_stmt = $pdo->query("SELECT staff_id, first_name, last_name FROM staff ORDER BY first_name");
$staff_list = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all customers
$customer_stmt = $pdo->query("SELECT user_id, first_name, last_name FROM users ORDER BY first_name");
$customer_list = $customer_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch appointments with optional filters
$query = "SELECT a.appointment_id, a.appointment_datetime, a.status,
                 s.first_name AS staff_first, s.last_name AS staff_last,
                 u.first_name AS customer_first, u.last_name AS customer_last,
                 srv.service_name
          FROM appointments a
          JOIN staff s ON a.staff_id = s.staff_id
          JOIN users u ON a.user_id = u.user_id
          JOIN services srv ON a.service_id = srv.service_id
          WHERE 1=1";

$params = [];

if ($filter_date) {
    $query .= " AND DATE(a.appointment_datetime) = :date";
    $params['date'] = $filter_date;
}

if ($filter_staff) {
    $query .= " AND a.staff_id = :staff";
    $params['staff'] = $filter_staff;
}

if ($filter_customer) {
    $query .= " AND a.user_id = :customer";
    $params['customer'] = $filter_customer;
}

$query .= " ORDER BY a.appointment_datetime DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Appointments</title>
<link rel="stylesheet" href="/salonsystem/assets/css/adminappointments.css">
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
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php" class="active">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
    </div>

    <main class="main-content">
        <nav class="navbar">
            <h1>Manage Appointments</h1>
        </nav>

        <!-- Filters -->
        <section class="filters">
            <form method="get" class="filter-form">
                <input type="date" name="date" value="<?= htmlspecialchars($filter_date); ?>">
                <select name="staff">
                    <option value="">All Staff</option>
                    <?php foreach ($staff_list as $staff): ?>
                        <option value="<?= $staff['staff_id']; ?>" <?= ($filter_staff == $staff['staff_id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="customer">
                    <option value="">All Customers</option>
                    <?php foreach ($customer_list as $customer): ?>
                        <option value="<?= $customer['user_id']; ?>" <?= ($filter_customer == $customer['user_id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Filter</button>
            </form>
        </section>

        <!-- Appointments Table -->
        <section class="appointments-section">
            <h2>Appointments</h2>
            <table class="appointments-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Datetime</th>
                        <th>Staff</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($appointments): ?>
                    <?php foreach ($appointments as $index => $appt): ?>
                        <tr>
                            <td><?= $index + 1; ?></td>
                            <td><?= htmlspecialchars($appt['appointment_datetime']); ?></td>
                            <td><?= htmlspecialchars($appt['staff_first'] . ' ' . $appt['staff_last']); ?></td>
                            <td><?= htmlspecialchars($appt['customer_first'] . ' ' . $appt['customer_last']); ?></td>
                            <td><?= htmlspecialchars($appt['service_name']); ?></td>
                            <td><?= ucfirst(htmlspecialchars($appt['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No appointments found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>
