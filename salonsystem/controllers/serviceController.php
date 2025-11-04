<?php
require_once "../config/database.php";

$action = isset($_GET['a']) ? $_GET['a'] : null;

if (!$action) {
    die("Invalid action.");
}

try {
    switch ($action) {
        // ==========================
        // ADD NEW SERVICE
        // ==========================
        case 'add':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $service_name = $_POST['service_name'] ?? $_POST['name'] ?? '';
                $category = $_POST['category'] ?? '';
                $duration_minutes = $_POST['duration_minutes'] ?? $_POST['duration'] ?? '';
                $price = $_POST['price'] ?? '';

                if (empty($service_name) || empty($category) || empty($duration_minutes) || empty($price)) {
                    die("All fields are required.");
                }

                $stmt = $pdo->prepare("INSERT INTO services (service_name, category, duration_minutes, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$service_name, $category, $duration_minutes, $price]);

                header("Location: /salonsystem/views/admin/adminmanageservices.php?added=1");
                exit;
            }
            break;

        // ==========================
        // UPDATE SERVICE
        // ==========================
        case 'update':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $service_id = $_POST['service_id'] ?? null;
                $service_name = $_POST['service_name'] ?? '';
                $category = $_POST['category'] ?? '';
                $duration_minutes = $_POST['duration_minutes'] ?? '';
                $price = $_POST['price'] ?? '';

                if (!$service_id) {
                    die("Invalid service ID.");
                }

                $stmt = $pdo->prepare("UPDATE services 
                                       SET service_name = ?, category = ?, duration_minutes = ?, price = ? 
                                       WHERE service_id = ?");
                $stmt->execute([$service_name, $category, $duration_minutes, $price, $service_id]);

                header("Location: /salonsystem/views/admin/adminmanageservices.php?updated=1");
                exit;
            }
            break;

        // ==========================
        // DELETE SERVICE
        // ==========================
        case 'delete':
            if (isset($_GET['id'])) {
                $service_id = $_GET['id'];

                $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
                $stmt->execute([$service_id]);

                header("Location: /salonsystem/views/admin/adminmanageservices.php?deleted=1");
                exit;
            } else {
                die("Missing service ID.");
            }
            break;

        default:
            die("Unknown action.");
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
