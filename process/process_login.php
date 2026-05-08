<?php
// process/process_login.php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    flash('login_error', 'Invalid request. Please try again.', 'danger');
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    flash('login_error', 'Email and password are required.', 'danger');
    header('Location: ../login.php');
    exit;
}

$db = (new Database())->getConnection();
$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    flash('login_error', 'Invalid email or password.', 'danger');
    header('Location: ../login.php');
    exit;
}

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_email'] = $user['email'];

// Regenerate session ID for security
session_regenerate_id(true);

header('Location: ../dashboard.php');
exit;
?>