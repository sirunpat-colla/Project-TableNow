<?php
session_start();
require('server.php');
require('auth.php');
require_login();

$username = $_SESSION['username'];
$stmt = mysqli_prepare($conn, "SELECT username, email, phone FROM users WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION['error'] = ["ไม่พบข้อมูลผู้ใช้"];
    header('location: logout.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์ของฉัน - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
</head>
<body>
    <?php include('header.php'); ?>
    <main class="profile-shell">
        <section class="profile-box">
            <legend>Profile</legend>
            <div class="profile-container">
                <img src="/Project_TableNow/assets/img/defaultprofile.jpg" alt="profile" class="profile-img">
                <div class="profile-grid">
                    <div class="profile">Username</div>
                    <span class="show-profile"><?= htmlspecialchars($row['username']); ?></span>
                    <div class="profile">Email</div>
                    <span class="show-profile"><?= htmlspecialchars($row['email']); ?></span>
                    <div class="profile">Phone</div>
                    <span class="show-profile"><?= htmlspecialchars($row['phone']); ?></span>
                </div>
                <div class="profile-button">
                    <a href="/Project_TableNow/history.php" class="btn profile-btn"><span>การจองของฉัน</span></a>
                    <a href="/Project_TableNow/logout.php" class="btn btn--ghost profile-btn"><span>Log Out</span></a>
                </div>
            </div>
        </section>
    </main>
    <?php include('footer.php'); ?>
</body>
</html>