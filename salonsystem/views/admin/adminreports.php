<?php
session_start();
require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Fetch filter for sales report (daily, weekly, monthly)
$sales_filter = $_GET['sales_filter'] ?? 'daily';

// Fetch sales report
$sales_query = "";
switch ($sales_filter) {
    case 'weekly':
        $sales_query = "SELECT YEAR(appointment_datetime) as year, WEEK(appointment_datetime) as week, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY year, week
                        ORDER BY year DESC, week DESC";
        break;
    case 'monthly':
        $sales_query = "SELECT YEAR(appointment_datetime) as year, MONTH(appointment_datetime) as month, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY year, month
                        ORDER BY year DESC, month DESC";
        break;
    default: // daily
        $sales_query = "SELECT DATE(appointment_datetime) AS day, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY day
                        ORDER BY day DESC";
}

$sales_stmt = $pdo->query($sales_query);
$sales_data = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch service popularity
$service_query = "SELECT srv.service_name, COUNT(*) AS bookings
                  FROM appointments a
                  JOIN services srv ON a.service_id = srv.service_id
                  WHERE a.status = 'Completed'
                  GROUP BY srv.service_name
                  ORDER BY bookings DESC";
$service_stmt = $pdo->query($service_query);
$service_data = $service_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch staff performance
$staff_query = "SELECT s.first_name, s.last_name, COUNT(*) AS completed_appointments
                FROM appointments a
                JOIN staff s ON a.staff_id = s.staff_id
                WHERE a.status = 'Completed'
                GROUP BY s.staff_id
                ORDER BY completed_appointments DESC";
$staff_stmt = $pdo->query($staff_query);
$staff_data = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Reports</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/adminreports.css">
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
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php" class="active">Reports</a>
    </div>

    <main class="main-content">
        <nav class="navbar">
            <h1>Business Reports</h1>
        </nav>

        <!-- Sales Report -->
        <section class="report-section">
            <h2>Sales Report</h2>
            <form method="get" class="filter-form">
                <label>View by: 
                    <select name="sales_filter" onchange="this.form.submit()">
                        <option value="daily" <?= ($sales_filter == 'daily') ? 'selected' : ''; ?>>Daily</option>
                        <option value="weekly" <?= ($sales_filter == 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                        <option value="monthly" <?= ($sales_filter == 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                    </select>
                </label>
            </form>
            <table class="report-table">
                <thead>
                    <tr>
                        <?php if ($sales_filter == 'daily'): ?>
                            <th>Date</th>
                        <?php elseif ($sales_filter == 'weekly'): ?>
                            <th>Year</th><th>Week</th>
                        <?php else: ?>
                            <th>Year</th><th>Month</th>
                        <?php endif; ?>
                        <th>Total Appointments</th>
                        <th>Total Sales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sales_data): ?>
                        <?php foreach ($sales_data as $row): ?>
                            <tr>
                                <?php if ($sales_filter == 'daily'): ?>
                                    <td><?= htmlspecialchars($row['day']); ?></td>
                                <?php elseif ($sales_filter == 'weekly'): ?>
                                    <td><?= $row['year']; ?></td><td><?= $row['week']; ?></td>
                                <?php else: ?>
                                    <td><?= $row['year']; ?></td><td><?= $row['month']; ?></td>
                                <?php endif; ?>
                                <td><?= $row['total_appointments']; ?></td>
                                <td><?= number_format($row['total_sales'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No sales data available.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <!-- Service Popularity -->
        <section class="report-section">
            <h2>Service Popularity</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Service Name</th>
                        <th>Number of Bookings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($service_data): ?>
                        <?php foreach ($service_data as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['service_name']); ?></td>
                                <td><?= $row['bookings']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="2">No data available.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <!-- Staff Performance -->
        <section class="report-section">
            <h2>Staff Performance</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Staff Name</th>
                        <th>Completed Appointments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($staff_data): ?>
                        <?php foreach ($staff_data as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                <td><?= $row['completed_appointments']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="2">No data available.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

    </main>
</div>
</body>
</html>
