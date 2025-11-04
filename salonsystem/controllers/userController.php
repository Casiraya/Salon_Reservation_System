<?php
require_once "../config/database.php";
require_once "../models/UserModel.php";

$userModel = new UserModel($pdo);
$action = $_GET['a'] ?? '';

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name  = $_POST['last_name'];
    $email      = $_POST['email'];
    $phone      = $_POST['phone'];
    $password   = $_POST['password'];
    $confirm    = $_POST['confirm_password'];

    // Check passwords match
    if ($password !== $confirm) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit;
    }

    // Check if email exists
    if ($userModel->getUserByEmail($email)) {
        echo "<script>alert('Email already registered!'); window.history.back();</script>";
        exit;
    }

    // Hash and save
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $userModel->register($first_name, $last_name, $email, $phone, $hashedPassword);

    echo "<script>alert('Registration successful! Please login now.'); window.location='../views/login.php';</script>";
    exit;
}
?>
