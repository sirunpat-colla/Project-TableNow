<?php
session_start();
require('server.php');
require('auth.php');

$errors = [];

if (!isset($_POST['reg_user'])) {
    header('location: register.php');
    exit();
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password_1 = $_POST['password_1'] ?? '';
$password_2 = $_POST['password_2'] ?? '';

if ($username === '') {
    $errors[] = "Username is required";
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Email is incorrect";
}
if (!preg_match('/^0[0-9]{9}$/', $phone)) {
    $errors[] = "Phone is incorrect";
}
if ($password_1 === '') {
    $errors[] = "Password is required";
} elseif (strlen($password_1) < 6) {
    $errors[] = "Password must be at least 6 characters";
}
if ($password_1 !== $password_2) {
    $errors[] = "The two passwords do not match";
}

if (!$errors) {
    ensure_password_column($conn);

    $check = mysqli_prepare($conn, "SELECT username, email, phone FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1");
    mysqli_stmt_bind_param($check, "sss", $username, $email, $phone);
    mysqli_stmt_execute($check);
    $result = mysqli_stmt_get_result($check);
    $existing = mysqli_fetch_assoc($result);
    mysqli_stmt_close($check);

    if ($existing) {
        if ($existing['username'] === $username) {
            $errors[] = "Username already exists";
        }
        if ($existing['email'] === $email) {
            $errors[] = "Email already exists";
        }
        if ($existing['phone'] === $phone) {
            $errors[] = "Phone already exists";
        }
    }
}

if ($errors) {
    $_SESSION['error'] = $errors;
    header('location: register.php');
    exit();
}

$passwordHash = password_hash($password_1, PASSWORD_DEFAULT);
$insert = mysqli_prepare($conn, "INSERT INTO users (username, email, phone, password) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($insert, "ssss", $username, $email, $phone, $passwordHash);

if (mysqli_stmt_execute($insert)) {
    session_regenerate_id(true);
    $_SESSION['username'] = $username;
    header('location: index.php');
    exit();
}

$_SESSION['error'] = ["Database error: " . mysqli_error($conn)];
header('location: register.php');
exit();
?>