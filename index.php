<?php
session_start();

if (isset($_SESSION['username'])) {
    $link = "owner.php";
} else {
    $link = "login.php";
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TableNow - จองโต๊ะร้านอาหาร</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <script src="/Project_TableNow/assets/Javascript/main.js"></script>
</head>
<body>
     <?php include('header.php'); ?>
     <section class="hero" aria-label="โปรโมทร้าน">
        <div class="container hero-inner">
            <div class="hero-text">
                <h2>จองโต๊ะได้ในไม่กี่คลิก</h2>
                <p>เลือกเวลาที่สะดวก ดูผังที่นั่งแบบเรียลไทม์ และยืนยันการจองทันที
                เจ้าของร้านสามารถสร้างผังโต๊ะได้เอง ลาก-วาง พร้อมกำหนดจำนวนที่นั่งเหมือนจองตั๋วโรงหนัง
                </p>
                <div class="hero-actions">
                    <a href="#roles" class="btn"> <span> เริ่มใช้งาน </span></a>
                    <a href="#" class="btn btn--ghost"> <span>ดูวิธีการทำงาน</span></a>
                </div>
            </div>
            <div class="hero-media">
                <img src="/Project_TableNow/assets/img/Gemini_Generated_Image_sf92ursf92ursf92.png" alt="Icon" loading="lazy">
            </div>
        </div>
     </section>
     <main id="main">
        <section id="roles" class="roles">
            <div class="container">
                <h3 class="section-title">คุณคือใคร?</h3>
                <div class="grid-2">
                    <article class="card role-card">
                        <img src="/Project_TableNow/assets/img/ลูกค้า.png" alt="ลูกค้า" class="card-icon">
                        <h4 class="card-title">ลูกค้า</h4>
                        <p class="card-desc">เลือกร้าน เลือกวันเวลา และเลือกโต๊ะจากแปลนร้านได้เลย
                            ระบบจะแสดงจำนวนที่นั่งและสถานะว่าง/ไม่ว่างแบบชัดเจน</p>
                        <ul class="list">
                            <li>ค้นหาร้านตามทำเล/ประเภทอาหาร</li>
                            <li>ดูรูปและรีวิวสั้นๆ</li>
                            <li>เลือกโต๊ะจากแผนผังแบบอินเทอร์แอคทีฟ</li>
                        </ul>
                        <a class="btn" href="/Project_TableNow/searching.php"><span>จองโต๊ะตอนนี้</span></a>
                    </article>
                    <article class="card role-card">
                        <img src="/Project_TableNow/assets/img/เจ้าของร้าน.png" alt="เจ้าของร้าน" class="card-icon">
                        <h4 class="card-title">เจ้าของร้าน</h4>
                        <p class="card-desc">สร้างแปลนร้าน (ลาก-วางโต๊ะได้) ตั้งค่าจำนวนที่นั่ง โซน และช่วงเวลาจอง
                            จัดการรายการจองและสถิติแบบเรียลไทม์</p>
                        <ul class="list">
                            <li>สร้าง/แก้ไขแปลนโต๊ะคล้ายจองตั๋วโรงหนัง</li>
                            <li>กำหนดจำนวนที่นั่งต่อโต๊ะและโซนพิเศษ</li>
                            <li>โปรโมตร้านพร้อมรูปและรายละเอียด</li>
                        </ul>
                        <a class="btn btn--ghost" href="<?php echo $link; ?>"><span>เริ่มสร้างร้าน</span></a>
                    </article>
                </div>
            </div>
        </section>
     </main>
     <?php include('footer.php'); ?>
</body>
</html>