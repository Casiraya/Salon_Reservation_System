<?php
session_start();
require_once "../../config/database.php";

// LOGOUT handler
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// ensure logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Input from user
$searchService = trim($_GET['search_service'] ?? '');
$categoryFilter = trim($_GET['category_filter'] ?? '');
$searchStaff = trim($_GET['search_staff'] ?? '');
$staffStatus = trim($_GET['staff_status'] ?? '');

// --- Build services query ---
$servicesQuery = "SELECT * FROM services WHERE 1=1";
$servicesParams = [];

if ($searchService !== '') {
    $servicesQuery .= " AND LOWER(service_name) LIKE ?";
    $servicesParams[] = '%' . strtolower($searchService) . '%';
}

if ($categoryFilter !== '') {
    $cf = strtolower($categoryFilter);
    if (in_array($cf, ['hair','hair care'])) $servicesParams[] = 'hair%';
    elseif (in_array($cf, ['nails','nail care'])) $servicesParams[] = 'nail%';
    elseif (in_array($cf, ['skin','skin care'])) $servicesParams[] = 'skin%';
    $servicesQuery .= " AND LOWER(category) LIKE ?";
}

$servicesQuery .= " ORDER BY service_name ASC";
$stmt = $pdo->prepare($servicesQuery);
$stmt->execute($servicesParams);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Fetch staff with active/inactive filter ---
$staffQuery = "SELECT s.staff_id, s.first_name, s.last_name, s.status, sp.specialization_name
               FROM staff s
               LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
               WHERE 1=1";
$staffParams = [];
if ($searchStaff !== '') {
    $staffQuery .= " AND (LOWER(s.first_name) LIKE ? OR LOWER(s.last_name) LIKE ?)";
    $staffParams[] = '%' . strtolower($searchStaff) . '%';
    $staffParams[] = '%' . strtolower($searchStaff) . '%';
}
if ($staffStatus !== '') {
    $staffQuery .= " AND s.status = ?";
    $staffParams[] = $staffStatus;
}
$staffQuery .= " ORDER BY s.first_name";
$stmt = $pdo->prepare($staffQuery);
$stmt->execute($staffParams);
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Booking URL
$bookUrl = "/salonsystem/views/users/customerbookappointment.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Services | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/customerservices.css">
</head>
<body>
<nav class="navbar">
    <div class="brand">
        <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
        <h1 class="name">Vika de Luxe</h1>
    </div>
    <div class="navbar-links">
        <a href="/salonsystem/views/customerpage.php">Home</a>
        <a href="/salonsystem/views/users/customerservices.php" class="active">Services</a>
        <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
        <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
        <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
        <a href="/salonsystem/views/users/customercontact.php">Contact</a>
        <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
        <a href="?action=logout">Logout</a>
    </div>
</nav>

<div class="page-container">
    <h1>Available Services</h1>
    <form method="GET" class="filter-form" action="customerservices.php">
        <input type="text" name="search_service" placeholder="Search service..." value="<?= htmlspecialchars($searchService) ?>">
        <select name="category_filter">
            <option value="">All Categories</option>
            <option value="hair" <?= strtolower($categoryFilter) === 'hair' ? 'selected' : '' ?>>Hair Care</option>
            <option value="nails" <?= strtolower($categoryFilter) === 'nails' ? 'selected' : '' ?>>Nail Care</option>
            <option value="skin" <?= strtolower($categoryFilter) === 'skin' ? 'selected' : '' ?>>Skin Care</option>
        </select>
        <button type="submit">Filter</button>
        <a href="customerservices.php" class="reset-btn">Reset</a>
    </form>

    <div class="card">
        <h2>Service List</h2>
        <table>
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Category</th>
                    <th>Duration (mins)</th>
                    <th>Price (₱)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($services)): ?>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['service_name']) ?></td>
                            <td><?= htmlspecialchars($s['category'] ?? 'General') ?></td>
                            <td><?= htmlspecialchars($s['duration_minutes']) ?></td>
                            <td>₱<?= number_format($s['price'], 2) ?></td>
                            <td><a href="<?= $bookUrl ?>?service_id=<?= $s['service_id'] ?>">Book</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No services found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h1>Available Staff</h1>
    <form method="GET" class="filter-form" action="customerservices.php">
        <input type="text" name="search_staff" placeholder="Search staff..." value="<?= htmlspecialchars($searchStaff) ?>">
        <select name="staff_status">
            <option value="">All Status</option>
            <option value="active" <?= strtolower($staffStatus) === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= strtolower($staffStatus) === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <button type="submit">Filter</button>
        <a href="customerservices.php" class="reset-btn">Reset</a>
    </form>

    <div class="card">
        <h2>Staff List</h2>
        <table>
            <thead>
                <tr>
                    <th>Staff Name</th>
                    <th>Specialization</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($staff)): ?>
                    <?php foreach ($staff as $st): ?>
                        <tr>
                            <td><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?></td>
                            <td><?= htmlspecialchars($st['specialization_name'] ?? 'Unassigned') ?></td>
                            <td><?= ucfirst(htmlspecialchars($st['status'] ?? 'inactive')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3">No staff available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
