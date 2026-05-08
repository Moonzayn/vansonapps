<?php
// process/process_register.php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    flash('register_error', 'Invalid request. Please try again.', 'danger');
    header('Location: ../register.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

// Validation
if (empty($fullName) || empty($email) || empty($password)) {
    flash('register_error', 'All required fields must be filled.', 'danger');
    header('Location: ../register.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('register_error', 'Please enter a valid email address.', 'danger');
    header('Location: ../register.php');
    exit;
}

if (strlen($password) < 6) {
    flash('register_error', 'Password must be at least 6 characters.', 'danger');
    header('Location: ../register.php');
    exit;
}

if ($password !== $passwordConfirm) {
    flash('register_error', 'Passwords do not match.', 'danger');
    header('Location: ../register.php');
    exit;
}

$db = (new Database())->getConnection();

// Check existing email
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    flash('register_error', 'Email address already registered.', 'danger');
    header('Location: ../register.php');
    exit;
}

// Generate avatar color
$colors = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6'];
$avatarColor = $colors[array_rand($colors)];

// Create user
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password, avatar_color) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$fullName, $email, $phone, $hashedPassword, $avatarColor]);

flash('login_success', 'Account created successfully! Please sign in.', 'success');
header('Location: ../login.php');
exit;
?>