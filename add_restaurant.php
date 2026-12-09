<?php 
    session_start();
    include('server.php'); 

    // เช็คว่าล็อกอินหรือยัง
    if (!isset($_SESSION['username'])) {
        header('location: login.php');
        exit();
    }
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลงทะเบียนร้านอาหาร - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <style>
        /* --- Style เฉพาะหน้านี้ --- */
        .form-container {
            max-width: 850px;
            margin: 40px auto;
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border-top: 5px solid #d4af37; /* สีทอง */
        }

        h2.form-title {
            text-align: center;
            color: #000;
            margin-bottom: 10px;
            font-size: 2rem;
        }
        
        .form-subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 30px;
        }

        .form-group { margin-bottom: 25px; }
        
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: bold; 
            color: #333; 
            font-size: 1rem;
        }
        
        /* Input Field Styling */
        input[type="text"], 
        input[type="time"], 
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
            box-sizing: border-box;
            background: #fdfdfd;
        }

        input:focus, textarea:focus {
            border-color: #d4af37;
            background: #fff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Checkbox Group Styling */
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 8px 15px;
            border-radius: 50px; /* ทรงแคปซูล */
            cursor: pointer;
            transition: 0.2s;
            user-select: none;
        }
        .checkbox-label input { display: none; /* ซ่อน checkbox เดิม */ }
        
        .checkbox-label span { font-size: 0.95rem; color: #555; }

        /* เมื่อติ๊กถูก */
        .checkbox-label:has(input:checked) {
            background-color: #fffdf5;
            border-color: #d4af37;
            box-shadow: 0 2px 5px rgba(212, 175, 55, 0.2);
        }
        .checkbox-label:has(input:checked) span {
            color: #b08d1a;
            font-weight: bold;
        }

        /* Upload Box */
        .upload-box {
            border: 2px dashed #ddd;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
            background: #fafafa;
            transition: 0.3s;
        }
        .upload-box:hover { border-color: #d4af37; background: #fffcf0; }

        small { color: #888; display: block; margin-top: 5px; font-size: 0.85rem; }

        /* ปุ่ม Submit */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background-color: #000;
            color: #d4af37;
            border: none;
            border-radius: 8px;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
            letter-spacing: 1px;
        }
        .btn-submit:hover {
            background-color: #333;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            .form-container { padding: 25px; margin: 15px; }
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="form-container">
        <h2 class="form-title">ลงทะเบียนร้านอาหาร</h2>
        <p class="form-subtitle">กรอกข้อมูลร้านของคุณเพื่อเริ่มต้นใช้งานระบบจองโต๊ะ</p>

        <?php if (isset($_SESSION['error'])) : ?>
            <div class="error" style="background: #ffe6e6; color: #d93025; padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #f5c6cb;">
                <h4 style="margin: 0 0 5px 0;">❌ เกิดข้อผิดพลาด:</h4>
                <?php 
                    if(is_array($_SESSION['error'])){
                        foreach($_SESSION['error'] as $err){ echo "• $err<br>"; }
                    } else {
                        echo $_SESSION['error'];
                    }
                    unset($_SESSION['error']);
                ?>
            </div>
        <?php endif ?>

        <form action="ownerrestaurant_db.php" method="POST" enctype="multipart/form-data">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="name">ชื่อร้านอาหาร <span style="color:red">*</span></label>
                    <input type="text" name="name" id="name" placeholder="เช่น TableNow Grill" required>
                </div>
                <div class="form-group">
                    <label for="branchname">สาขา (ถ้ามี)</label>
                    <input type="text" name="branchname" id="branchname" placeholder="เช่น สาขาสยาม">
                </div>
            </div>

            <div class="form-group">
                <label>📂 ประเภทร้านอาหาร (เลือกได้มากกว่า 1) <span style="color:red">*</span></label>
                <div class="checkbox-group">
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Restaurant"> <span>Restaurant</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Bar"> <span>Bar</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Café"> <span>Café</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Buffet"> <span>Buffet</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Fast Food"> <span>Fast Food</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Izakaya"> <span>Izakaya</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="category[]" value="Rooftop"> <span>Rooftop</span></label>
                </div>
            </div>

            <div class="form-group">
                <label for="description">รายละเอียดร้าน</label>
                <textarea name="description" id="description" rows="4" placeholder="คำอธิบายร้าน เมนูแนะนำ บรรยากาศ..."></textarea>
            </div>

            <div class="form-group">
                <label for="address">ที่อยู่ <span style="color:red">*</span></label>
                <input type="text" name="address" id="address" placeholder="บ้านเลขที่, ถนน, เขต, จังหวัด" required>
            </div>

            <div class="form-group">
                <label for="contact">เบอร์โทรศัพท์ <span style="color:red">*</span></label>
                <input type="text" name="contact" id="contact" placeholder="08XXXXXXXX (ตัวเลข 10 หลัก)" maxlength="10" required 
                       oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                <small>กรอกเฉพาะตัวเลขเท่านั้น</small>
            </div>

            <hr style="border: 0; border-top: 1px solid #eee; margin: 30px 0;">
            
            <div class="form-group">
                <label>📅 วันที่เปิดให้บริการ <span style="color:red">*</span></label>
                <div class="checkbox-group">
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Mon"> <span>จันทร์</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Tue"> <span>อังคาร</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Wed"> <span>พุธ</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Thu"> <span>พฤหัส</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Fri"> <span>ศุกร์</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Sat"> <span>เสาร์</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Sun"> <span>อาทิตย์</span></label>
                    <label class="checkbox-label"><input type="checkbox" name="open_days[]" value="Daily"> <span>ทุกวัน</span></label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="opentime">เวลาเปิด <span style="color:red">*</span></label>
                    <input type="time" name="opentime" id="opentime" required>
                </div>
                <div class="form-group">
                    <label for="closetime">เวลาปิด <span style="color:red">*</span></label>
                    <input type="time" name="closetime" id="closetime" required>
                </div>
            </div>

            <hr style="border: 0; border-top: 1px solid #eee; margin: 30px 0;">
            <h3 style="margin-bottom: 15px; color:#333;">รูปภาพร้านค้า</h3>

            <div class="form-group">
                <label>📸 รูปหลัก / โลโก้ร้าน (1 รูป) <span style="color:red">*</span></label>
                <div class="upload-box">
                    <input type="file" name="main_image" accept="image/*" required>
                    <small>รูปนี้จะแสดงเป็นรูปแรกสุดในการค้นหา (แนะนำแนวนอน)</small>
                </div>
            </div>

            <div class="form-group">
                <label>🖼️ รูปบรรยากาศเพิ่มเติม (สูงสุด 5 รูป)</label>
                <div class="upload-box">
                    <input type="file" name="gallery_images[]" accept="image/*" multiple>
                    <small>กดปุ่ม Ctrl (หรือ Cmd) ค้างไว้เพื่อเลือกหลายรูปพร้อมกัน</small>
                </div>
            </div>

            <button type="submit" name="owner_res" class="btn-submit">บันทึกข้อมูลร้าน</button>

        </form>
    </div>

    <?php include('footer.php'); ?>
</body>
</html>
