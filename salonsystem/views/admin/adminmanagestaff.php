<?php
session_start();
require_once "../../config/database.php";

// Only allow admins to access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Always initialize variables to prevent warnings
$staffList = [];
$specializations = [];

try {
    // Fetch all staff members
    $stmt = $pdo->query("
        SELECT s.staff_id, s.first_name, s.last_name, s.email, s.phone, s.status, 
               s.specialization_id, sp.specialization_name
        FROM staff s
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        ORDER BY s.staff_id DESC
    ");
    $staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all specializations
    $stmt = $pdo->query("SELECT specialization_id, specialization_name FROM specializations");
    $specializations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/managestaff.css">
</head>
<body>
<script src="/salonsystem/assets/js/security.js" defer></script>

<!-- Top Navbar -->
<div class="top-navbar">
    <div class="brand"><h1>Admin Dashboard</h1></div>
    <div class="user-actions">
        <a href="/salonsystem/controllers/authController.php?a=logout">Logout</a>
    </div>
</div>

<div class="container">
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <a href="/salonsystem/views/admin/adminpage.php">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php" class="active">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
    </div>

    <div class="main-content">
        <h1>Manage Staff</h1>
        <button class="btn btn-add" onclick="openAddModal()">Add Staff</button>

        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Specialization</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($staffList)): ?>
                    <?php foreach ($staffList as $staff): ?>
                        <tr>
                            <td><?= htmlspecialchars($staff['first_name'] . " " . $staff['last_name']) ?></td>
                            <td><?= htmlspecialchars($staff['email']) ?></td>
                            <td><?= htmlspecialchars($staff['phone']) ?></td>
                            <td><?= htmlspecialchars($staff['specialization_name'] ?? 'N/A') ?></td>
                            <td><?= ucfirst($staff['status']) ?></td>
                            <td>
                                <button class="btn btn-edit"
                                    onclick="openEditModal(
                                        <?= $staff['staff_id'] ?>,
                                        '<?= addslashes($staff['first_name']) ?>',
                                        '<?= addslashes($staff['last_name']) ?>',
                                        '<?= addslashes($staff['email']) ?>',
                                        '<?= addslashes($staff['phone']) ?>',
                                        '<?= $staff['specialization_id'] ?? '' ?>'
                                    )">Edit</button>
                                <button class="btn btn-toggle" onclick="toggleStatus(<?= $staff['staff_id'] ?>)">Toggle</button>
                                <button class="btn btn-delete" onclick="deleteStaff(<?= $staff['staff_id'] ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">No staff found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Add Staff Modal -->
        <div class="modal" id="addModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Add Staff</h3>
                    <span class="close-modal" onclick="closeAddModal()">&times;</span>
                </div>
                <form id="addStaffForm" method="POST" action="/salonsystem/controllers/staffController.php?a=add">
                    <input type="text" name="first_name" placeholder="First Name" required>
                    <input type="text" name="last_name" placeholder="Last Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <input type="text" name="phone" placeholder="Phone" required>
                    <select name="specialization_id" required>
                        <option value="">Select Specialization</option>
                        <?php foreach($specializations as $spec): ?>
                            <option value="<?= $spec['specialization_id'] ?>"><?= htmlspecialchars($spec['specialization_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-add">Add Staff</button>
                </form>
            </div>
        </div>

        <!-- Edit Staff Modal -->
        <div class="modal" id="editModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Edit Staff</h3>
                    <span class="close-modal" onclick="closeEditModal()">&times;</span>
                </div>
                <form id="editStaffForm" method="POST" action="/salonsystem/controllers/staffController.php?a=edit">
                    <input type="hidden" name="staff_id" id="editStaffId">
                    <input type="text" name="first_name" id="editFirstName" placeholder="First Name" required>
                    <input type="text" name="last_name" id="editLastName" placeholder="Last Name" required>
                    <input type="email" name="email" id="editEmail" placeholder="Email" required>
                    <input type="password" name="password" id="editPassword" placeholder="Password (leave blank to keep)">
                    <input type="text" name="phone" id="editPhone" placeholder="Phone" required>
                    <select name="specialization_id" id="editSpecialization" required>
                        <option value="">Select Specialization</option>
                        <?php foreach($specializations as $spec): ?>
                            <option value="<?= $spec['specialization_id'] ?>"><?= htmlspecialchars($spec['specialization_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-edit">Save Changes</button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    function openAddModal() { document.getElementById('addModal').style.display = 'flex'; }
    function closeAddModal() { document.getElementById('addModal').style.display = 'none'; }

    function openEditModal(id, first, last, email, phone, specId) {
        document.getElementById('editStaffId').value = id;
        document.getElementById('editFirstName').value = first;
        document.getElementById('editLastName').value = last;
        document.getElementById('editEmail').value = email;
        document.getElementById('editPhone').value = phone;
        document.getElementById('editSpecialization').value = specId;
        document.getElementById('editModal').style.display = 'flex';
    }
    function closeEditModal() { document.getElementById('editModal').style.display = 'none'; }

    function toggleStatus(id) {
        fetch("/salonsystem/controllers/staffController.php?a=toggle", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "staff_id=" + id
        }).then(() => location.reload());
    }

    function deleteStaff(id) {
        if (confirm("Are you sure you want to delete this staff member?")) {
            fetch("/salonsystem/controllers/staffController.php?a=delete", {
                method: "POST",
                headers: {"Content-Type": "application/x-www-form-urlencoded"},
                body: "staff_id=" + id
            }).then(() => location.reload());
        }
    }
</script>
</body>
</html>
