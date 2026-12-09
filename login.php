<?php 
    session_start();
    include('server.php'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <script src="/Project_TableNow/assets/Javascript/main.js"></script>
</head>
<body>
    <!--<a href="skip-link" href="#main">ข้ามไปยังเนื้อหา</a>-->
    <?php include('header.php'); ?>
<body>
        <fieldset class="login-box">
            <legend>Login</legend>
            <div class="login-container">
                <div class="login-left">
                    <form action="login_db.php" method="POST">
                    <h3>ลงชื่อเข้าใช้งาน</h3>
                        <?php if (isset($_SESSION['error']) && is_array($_SESSION['error'])) : ?>
                    <div class="error">
                        <?php foreach ($_SESSION['error'] as $err) : ?>
                            <p><?= $err ?></p>
                        <?php endforeach; ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <label for="Username">Username</label><br>
                <input type="text" id="Username" name="username"><br>
                <label for="Password">Password</label><br>
                <input type="password" id="password" name="password">
                <div class="btn-row">
                    <button class="btn" name="login_user" type="submit"><span>ลงชื่อเข้าใช้</span></button>
                    </form>
                    <button class="btn btn--ghost" type="button"><a href="/Project_TableNow/register.php"><span>สมัครสมาชิก</span></a></button>
                </div>
            </div>
            <div class="divider"></div>
            <div class="login-right">
                <img src="/Project_TableNow/assets/img/Gemini_Generated_Image_sf92ursf92ursf92.png" alt="logo" class="login-logo">
                </div>
            </div>
        </fieldset>
    <?php include('footer.php'); ?>
</body>
</html>