<?php
session_start();
require('server.php');
require('auth.php');

$errors = [];

if (!isset($_POST['login_user'])) {
    header('location: login.php');
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '') {
    $errors[] = "Username is required";
}
if ($password === '') {
    $errors[] = "Password is required";
}

if ($errors) {
    $_SESSION['error'] = $errors;
    header('location: login.php');
    exit();
}

ensure_password_column($conn);

$sql = "SELECT username, password FROM users WHERE username = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$valid = false;
$needsRehash = false;

if ($user) {
    $storedHash = $user['password'];
    if (password_verify($password, $storedHash)) {
        $valid = true;
        $needsRehash = password_needs_rehash($storedHash, PASSWORD_DEFAULT);
    } elseif (strlen($storedHash) === 32 && ctype_xdigit($storedHash) && hash_equals($storedHash, md5($password))) {
        $valid = true;
        $needsRehash = true;
    }
}

if ($valid) {
    if ($needsRehash) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE username = ?");
        mysqli_stmt_bind_param($update, "ss", $newHash, $username);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
    }

    session_regenerate_id(true);
    $_SESSION['username'] = $user['username'];
    header('location: index.php');
    exit();
}

$_SESSION['error'] = ["Wrong username or password combination"];
header('location: login.php');
exit();
?>