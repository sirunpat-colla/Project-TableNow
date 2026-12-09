<?php 
    require('auth.php');
    require('server.php'); 

    // 1. เช็ค Login
    require_login();

    // 2. รับ ID ร้าน (รองรับทั้ง ?restaurants_id= และ ?id= ที่ manage_tables_db.php ส่งกลับมา)
    $restaurants_id = (int)($_GET['restaurants_id'] ?? $_GET['id'] ?? 0);
    if ($restaurants_id <= 0) {
        header('location: owner.php');
        exit();
    }

    // 3. ต้องเป็นเจ้าของร้านนี้เท่านั้นถึงจะจัดการโต๊ะได้
    require_restaurant_owner($conn, $restaurants_id);

    // 4. ดึงข้อมูลร้าน (prepared statement กัน SQL injection)
    $stmtRes = mysqli_prepare($conn, "SELECT * FROM restaurants WHERE restaurants_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtRes, "i", $restaurants_id);
    mysqli_stmt_execute($stmtRes);
    $restaurant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRes));
    mysqli_stmt_close($stmtRes);

    if (!$restaurant) {
        die("Error: ไม่พบร้านค้านี้ในระบบ");
    }

    // 5. ดึงข้อมูลโต๊ะ
    $stmtTables = mysqli_prepare($conn, "SELECT * FROM tables WHERE restaurants_id = ?");
    mysqli_stmt_bind_param($stmtTables, "i", $restaurants_id);
    mysqli_stmt_execute($stmtTables);
    $result_tables = mysqli_stmt_get_result($stmtTables);
    mysqli_stmt_close($stmtTables);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผังโต๊ะ - <?php echo htmlspecialchars($restaurant['name']); ?></title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <style>
        /* CSS เดิมของคุณ */
        body { background-color: #f4f6f9; }
        .manage-container { max-width: 1200px; margin: 2rem auto; padding: 20px; display: grid; grid-template-columns: 300px 1fr; gap: 30px; }
        .sidebar { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); height: fit-content; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .btn-add { width: 100%; background: #d4af37; color: white; padding: 12px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .btn-add:hover { background: #b08d1a; }
        .btn-back { display: block; text-align: center; margin-top: 20px; color: #666; text-decoration: none; }
        .layout-area { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); min-height: 600px; }
        .screen { width: 80%; height: 8px; background: #ccc; margin: 0 auto 40px; border-radius: 4px; position: relative; }
        .screen::after { content: "หน้าร้าน / จอภาพ / เวที"; position: absolute; top: -25px; left: 0; right: 0; text-align: center; color: #999; font-size: 0.85rem; }
        .cinema-grid { display: grid; grid-template-columns: repeat(6, 100px); grid-auto-rows: 100px; gap: 15px; justify-content: center; background-color: #f9f9f9; padding: 40px; border-radius: 10px; border: 2px dashed #e0e0e0; overflow-x: auto; }
        .table-box { background: #fff; border: 2px solid #28a745; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; box-shadow: 0 2px 5px rgba(0,0,0,0.05); transition: 0.3s; }
        .table-box:hover { transform: scale(1.05); z-index: 5; border-color: #155724; }
        .table-name { font-weight: bold; font-size: 1.1rem; color: #333; }
        .table-seats { font-size: 0.8rem; color: #666; }
        .btn-del { position: absolute; top: -8px; right: -8px; background: #dc3545; color: white; width: 24px; height: 24px; border-radius: 50%; text-align: center; line-height: 24px; text-decoration: none; font-size: 14px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
        .btn-del:hover { background: #a71d2a; }
        @media (max-width: 800px) { .manage-container { grid-template-columns: 1fr; } .cinema-grid { justify-content: flex-start; } }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="manage-container">
        
        <div class="sidebar">
            <h3 style="margin-top:0;">🛠️ เพิ่มโต๊ะใหม่</h3>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div style="color:red; margin-bottom:10px;">⚠️ <?php echo htmlspecialchars(is_array($_SESSION['error']) ? implode(', ', $_SESSION['error']) : $_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <?php if(isset($_SESSION['success'])): ?>
                <div style="color:green; margin-bottom:10px;">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <form action="manage_tables_db.php" method="POST">
                <input type="hidden" name="restaurants_id" value="<?php echo (int)$restaurants_id; ?>">

                <div class="form-group">
                    <label>ชื่อโต๊ะ</label>
                    <input type="text" name="table_name" class="form-control" placeholder="เช่น A1, VIP" required>
                </div>

                <div class="form-group">
                    <label>จำนวนที่นั่ง</label>
                    <select name="seats" class="form-control">
                        <option value="2">2 ที่นั่ง</option>
                        <option value="4">4 ที่นั่ง</option>
                        <option value="6">6 ที่นั่ง</option>
                        <option value="8">8 ที่นั่ง</option>
                    </select>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>แถว (Y)</label>
                        <input type="number" name="y_axis" class="form-control" min="1" max="10" required placeholder="แนวตั้ง">
                    </div>
                    <div class="form-group">
                        <label>คอลัมน์ (X)</label>
                        <input type="number" name="x_axis" class="form-control" min="1" max="6" required placeholder="แนวนอน">
                    </div>
                </div>
                <small style="color:#999; display:block; margin-bottom:15px;">* ใส่เลขพิกัดเพื่อวางตำแหน่งโต๊ะ</small>

                <button type="submit" name="add_table" class="btn-add">+ เพิ่มโต๊ะ</button>
            </form>

            <a href="owner.php" class="btn-back">← กลับหน้ารวมร้านค้า</a>
        </div>

        <div class="layout-area">
            <h2 style="margin-top:0;">ผังร้าน: <?php echo htmlspecialchars($restaurant['name']); ?></h2>
            <p style="color:#777; margin-bottom:30px;">จำนวนโต๊ะทั้งหมด: <strong><?php echo mysqli_num_rows($result_tables); ?></strong> โต๊ะ</p>

            <div class="screen"></div>

            <div class="cinema-grid">
                <?php 
                if (mysqli_num_rows($result_tables) > 0) {
                    while($row = mysqli_fetch_assoc($result_tables)) {
                        $style = "grid-column: " . (int)$row['x_axis'] . "; grid-row: " . (int)$row['y_axis'] . ";";

                        echo "<div class='table-box' style='$style'>";
                        echo "<span class='table-name'>" . htmlspecialchars($row['table_name']) . "</span>";
                        echo "<span class='table-seats'>👤 " . (int)$row['seats'] . "</span>";
                        
                        // ปุ่มลบโต๊ะ
                        echo "<a href='manage_tables_db.php?delete=" . (int)$row['tables_id'] . "&res_id=" . (int)$restaurants_id . "' class='btn-del' onclick='return confirm(\"ยืนยันลบโต๊ะนี้?\");'>×</a>";
                        echo "</div>";
                    }
                } else {
                    echo "<div style='grid-column: 1 / -1; text-align:center; color:#aaa; padding:50px;'>ยังไม่มีโต๊ะในระบบ<br>กรุณาเพิ่มโต๊ะจากเมนูด้านซ้าย</div>";
                }
                ?>
            </div>
        </div>
    </div>

    <?php include('footer.php'); ?>
</body>
</html>