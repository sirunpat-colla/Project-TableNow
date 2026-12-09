
<?php 
    session_start();
    include('server.php'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
</head>
<body>
    <?php include('header.php'); ?>
     <form action="register_db.php" method="POST">
    <fieldset class="register-box">
        <legend>Register</legend>
        <div class="register-container">
            <h3 class="register-title">สมัครสมาชิก</h3>
            <?php if (isset($_SESSION['error']) && is_array($_SESSION['error'])) : ?>
                    <div class="error">
                        <?php foreach ($_SESSION['error'] as $err) : ?>
                            <p><?= $err ?></p>
                        <?php endforeach; ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
            <div class="register-grid">
            <label for="Username">Username</label>
            <input type="text" id="username" name="username">
            <label for="Email">Email</label>
            <input type="email" id="email" name="email">
            <label for="Phone">Phone</label>
            <input type="tel" id="phone" name="phone">
            <label for="Password">Password</label>
            <input type="password" id="password" name="password_1">
            <label for="Confirm_Password">Confirm Password</label>
            <input type="password" id="CPassword" name ="password_2">
            </div>
            <div class="register-button">
            <button class="btn" name ="reg_user" type="submit"><span>สมัครสมาชิก</span></button>
            </div>
        </div>
    </fieldset>
    </form>
    <?php include('footer.php'); ?>
</body>
</html>