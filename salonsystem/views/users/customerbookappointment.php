<?php
session_start();
require_once "../../config/database.php";

// ===== LOGOUT FUNCTION =====
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$successMsg = '';
$errorMsg = '';

// ===== HANDLE APPOINTMENT BOOKING =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $serviceId = $_POST['service_id'] ?? null;
    $staffId = $_POST['staff_id'] ?? null;
    $datetime = $_POST['appointment_datetime'] ?? null;

    if (!$serviceId || !$staffId || !$datetime) {
        $errorMsg = "All fields are required!";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO appointments (user_id, service_id, staff_id, appointment_datetime, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
            $stmt->execute([$userId, $serviceId, $staffId, $datetime]);
            $successMsg = "Appointment booked successfully!";
        } catch (PDOException $e) {
            $errorMsg = "Error booking appointment: " . $e->getMessage();
        }
    }
}

// ===== GET SELECTED SERVICE & STAFF =====
$selectedServiceId = $_GET['service_id'] ?? '';
$selectedStaffId = $_GET['staff_id'] ?? '';

$selectedServiceName = '';
$selectedStaffName = '';
$selectedCategory = '';

// ===== CATEGORY TO SPECIALIZATION MAP =====
$categoryToSpecOptions = [
    'Hair' => ['Hair','Hair Care'],
    'Hair Care' => ['Hair','Hair Care'],
    'Skin' => ['Skin','Skin Care'],
    'Skin Care' => ['Skin','Skin Care'],
    'Nails' => ['Nails','Nail Care'],
    'Nail Care' => ['Nails','Nail Care']
];

// ===== FETCH SERVICES =====
$services = $pdo->query("SELECT * FROM services ORDER BY service_name")->fetchAll(PDO::FETCH_ASSOC);

// ===== GET SELECTED SERVICE =====
if ($selectedServiceId) {
    $stmt = $pdo->prepare("SELECT service_name, category FROM services WHERE service_id = ?");
    $stmt->execute([$selectedServiceId]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($service) {
        $selectedServiceName = $service['service_name'] . " (" . $service['category'] . ")";
        $selectedCategory = $service['category'];
    }
}

// ===== FETCH STAFF BASED ON SELECTED SERVICE =====
$filteredStaff = [];
if ($selectedCategory) {
    $staffCategories = $categoryToSpecOptions[$selectedCategory] ?? [$selectedCategory];
    $placeholders = implode(',', array_fill(0, count($staffCategories), '?'));

    $stmt = $pdo->prepare("
        SELECT s.staff_id, s.first_name, s.last_name, sp.specialization_name
        FROM staff s
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        WHERE s.status = 'active'
          AND sp.specialization_name IN ($placeholders)
        ORDER BY s.first_name
    ");
    $stmt->execute($staffCategories);
    $filteredStaff = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ===== GET SELECTED STAFF =====
if ($selectedStaffId) {
    $stmt = $pdo->prepare("
        SELECT s.first_name, s.last_name, sp.specialization_name
        FROM staff s
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        WHERE s.staff_id = ?
    ");
    $stmt->execute([$selectedStaffId]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($staff) {
        $selectedStaffName = $staff['first_name'] . " " . $staff['last_name'] . " (" . $staff['specialization_name'] . ")";
    }
}

$resetUrl = "/salonsystem/views/users/customerbookappointment.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customerbookappointment.css">
<title>Book Appointment | Vika de Luxe</title>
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
        <a href="/salonsystem/views/users/customerbookappointment.php" class="active">Book Appointment</a>
        <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
        <a href="/salonsystem/views/users/customerprofile.php" >Profile</a>
        <a href="/salonsystem/views/users/customercontact.php">Contact</a>
        <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
        <a href="?action=logout">Logout</a>
    </div>
</nav>

<div class="page-container">
    <h1>Book a New Appointment</h1>

    <?php if ($successMsg): ?>
        <p style="color:green;"><?= htmlspecialchars($successMsg) ?></p>
    <?php elseif ($errorMsg): ?>
        <p style="color:red;"><?= htmlspecialchars($errorMsg) ?></p>
    <?php endif; ?>

    <form method="POST">
        <!-- SERVICE SELECTION -->
        <label>Selected Service:</label>
        <?php if ($selectedServiceId): ?>
            <strong><?= htmlspecialchars($selectedServiceName) ?></strong>
            <input type="hidden" name="service_id" value="<?= $selectedServiceId ?>">
            <a href="/salonsystem/views/users/customerservices.php">Change Service</a>
        <?php else: ?>
            <a href="/salonsystem/views/users/customerservices.php">Select Service</a>
        <?php endif; ?>

        <br><br>

        <!-- STAFF SELECTION -->
        <label>Selected Staff:</label>
        <?php if ($selectedStaffId): ?>
            <strong><?= htmlspecialchars($selectedStaffName) ?></strong>
            <input type="hidden" name="staff_id" value="<?= $selectedStaffId ?>">
            <a href="<?= $resetUrl ?>?service_id=<?= $selectedServiceId ?>">Change Staff</a>
        <?php elseif ($selectedServiceId): ?>
            <?php if (!empty($filteredStaff)): ?>
                <ul>
                    <?php foreach ($filteredStaff as $s): ?>
                        <li>
                            <a href="<?= $resetUrl ?>?service_id=<?= $selectedServiceId ?>&staff_id=<?= $s['staff_id'] ?>">
                                <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['specialization_name'] . ')') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No staff available for this service yet.</p>
            <?php endif; ?>
        <?php else: ?>
            <p>Select a service first to choose staff.</p>
        <?php endif; ?>

        <br>

        <!-- DATE & TIME -->
        <label for="appointment_datetime">Select Date & Time:</label>
        <input type="datetime-local" name="appointment_datetime" id="appointment_datetime" required>

        <br><br>

        <button type="submit">Book Appointment</button>
        <a href="<?= $resetUrl ?>"><button type="button">Reset</button></a>
    </form>
</div>
</body>
</html>
