<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<header class="site-header">
        <div class="container header-inner">
            <div class="brand">
                <div class="brand-logo">
                    <img src="/Project_TableNow/assets/img/logoแนวนอน true true.png" alt="โลโก้ TableNow" class="brand-logo-img">
                </div>
            </div>
            <button class="hamburger" id="hamburgerBtn"> ☰ </button>
            <nav class="nav">
            <a href="/Project_TableNow/index.php" class="nav-link">หน้าแรก</a>
            <a href="/Project_TableNow/searching.php" class="nav-link">ค้นหาร้าน</a>
            <a href="/Project_TableNow/question.php" class="nav-link">คำถามที่พบบ่อย</a>
            <?php if(isset($_SESSION['username'])) : ?>
                <a href="/Project_TableNow/profile.php"><div class="nav-user">
                    <img src="/Project_TableNow/assets/img/defaultprofile.jpg" alt="profile" class="nav-avatar">
                    <span class="nav-username"><?= htmlspecialchars($_SESSION['username']); ?></span>
                </div></a>
                <?php else: ?>
                    <a href="/Project_TableNow/login.php" class="btn"><span> เข้าสู่ระบบ </span> </a>
                    <?php endif; ?>
        </nav>
        <div class="mobile-nav" id="mobileNav">
            <a href="/Project_TableNow/index.php" class="mobile-link">หน้าแรก</a>
            <a href="/Project_TableNow/searching.php" class="mobile-link">ค้นหาร้าน</a>
            <a href="/Project_TableNow/question.php" class="mobile-link">คำถามที่พบบ่อย</a>
            <?php if(isset($_SESSION['username'])) : ?>
                <a href="/Project_TableNow/profile.php"><div class="mobile-user">
                    <img src="/Project_TableNow/assets/img/defaultprofile.jpg" alt="profile" class="nav-avatar">
                    <span class="nav-username"><?= htmlspecialchars($_SESSION['username']); ?></span>
                </div></a>
                <?php else: ?>
                    <a href="/Project_TableNow/login.php" class="btn"><span> เข้าสู่ระบบ </span> </a>
                    <?php endif; ?>
        </div>
        </div>
     </header>