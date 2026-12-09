<?php 
    session_start();
    include('server.php'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คำถามที่พบบ่อย - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <script src="/Project_TableNow/assets/Javascript/main.js" defer></script>
</head>
<body>
    <?php include('header.php'); ?>
    <h3 class="faq-title">คำถามที่พบบ่อย</h3>
    <div class="faq-item">
        <button class="faq-question">
        จองโต๊ะล่วงหน้าได้กี่วัน?
        <span class="arrow">▼</span> 
        </button>
        <div class="faq-answer">
            <p>สามารถจองล่วงหน้าได้สูงสุดถึง 7 วัน ขึ้นอยู่กับนโยบายของแต่ละร้าน</p>
        </div> 
    </div>
    
    <div class="faq-item">
        <button class="faq-question">
        ยกเลิกการจองได้ไหม?
        <span class="arrow">▼</span> 
        </button>
        <div class="faq-answer">
            <p>สามารถยกเลิกการจองได้ภายในเวลาที่
            ร้านกำหนด โดยไม่เสียค่าใช้จ่ายเพิ่มเติม</p>
        </div> 
    </div>

    <div class="faq-item">
        <button class="faq-question">
        ต้องชำระเงินก่อนหรือจ่ายที่ร้าน?
        <span class="arrow">▼</span> 
        </button>
        <div class="faq-answer">
            <p>บางร้านอาจต้องวางมัดจำออนไลน์
                ส่วนใหญ่สามารถชำระเงินที่ร้านในวันที่ไปใช้บริการได้</p>
        </div> 
    </div>

    <div class="faq-item">
        <button class="faq-question">
        หากมาช้ากว่าที่จองไว้ จะยังเก็บโต๊ะไว้ไหม?
        <span class="arrow">▼</span> 
        </button>
        <div class="faq-answer">
            <p>ส่วนใหญ่ร้านจะเก็บโต๊ะไว้ 15–20 นาทีหลังเวลาที่จอง หากเกินกว่านี้จะทำให้โต๊ะหลุดจอง</p>
        </div> 
    </div>
    <?php include('footer.php'); ?>
</body>
</html>