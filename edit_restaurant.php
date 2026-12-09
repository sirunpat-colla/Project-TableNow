<?php
require('auth.php');
require('server.php');
require('upload_utils.php');

$res_id = (int)($_GET['id'] ?? 0);
require_restaurant_owner($conn, $res_id);

$stmtFetch = mysqli_prepare($conn, "SELECT * FROM restaurants WHERE restaurants_id = ?");
mysqli_stmt_bind_param($stmtFetch, "i", $res_id);
mysqli_stmt_execute($stmtFetch);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtFetch));
mysqli_stmt_close($stmtFetch);

if (!$row) { header('location: owner.php'); exit(); }

if (isset($_POST['update_restaurant'])) {
    $name     = $_POST['name'] ?? '';
    $branch   = $_POST['branchname'] ?? '';
    $desc     = $_POST['description'] ?? '';
    $phone    = $_POST['contact'] ?? '';
    $open_t   = $_POST['opentime'] ?? '';
    $close_t  = $_POST['closetime'] ?? '';
    $duration = (int)($_POST['booking_duration'] ?? 0);

    $open_days_str = '';
    if (isset($_POST['open_days']) && is_array($_POST['open_days'])) {
        $valid_days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
        $clean = array_filter($_POST['open_days'], fn($d) => in_array($d, $valid_days, true));
        $open_days_str = implode(',', $clean);
    }

    $stmtUp = mysqli_prepare($conn,
        "UPDATE restaurants SET name=?, branchname=?, description=?, contact=?,
         opentime=?, closetime=?, open_days=?, booking_duration=? WHERE restaurants_id=?"
    );
    mysqli_stmt_bind_param($stmtUp, "sssssssii",
        $name, $branch, $desc, $phone, $open_t, $close_t, $open_days_str, $duration, $res_id);
    mysqli_stmt_execute($stmtUp);
    mysqli_stmt_close($stmtUp);

    $errors = [];
    $new_img = save_uploaded_image($_FILES['main_image'] ?? null, 'MAIN-', $errors);
    if ($new_img) {
        $stmtImg = mysqli_prepare($conn, "UPDATE restaurants SET main_image=? WHERE restaurants_id=?");
        mysqli_stmt_bind_param($stmtImg, "si", $new_img, $res_id);
        mysqli_stmt_execute($stmtImg);
        mysqli_stmt_close($stmtImg);
    } elseif (!empty($errors)) {
        $_SESSION['error'] = implode(', ', $errors);
        header("location: edit_restaurant.php?id=$res_id"); exit();
    }

    $_SESSION['success'] = "บันทึกข้อมูลเรียบร้อยแล้ว";
    header('location: owner.php'); exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าร้าน - <?php echo htmlspecialchars($row['name']); ?> | TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <style>
        .edit-container { max-width: 800px; margin: 2rem auto; padding: 0 1rem 4rem; }
        .edit-panel {
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 18px;
            padding: 32px;
            box-shadow: 0 8px 32px rgba(0,0,0,.35);
        }
        .panel-title { font-size: 1.5rem; font-weight: 700; color: var(--text); text-align: center; margin: 0 0 32px; }
        .form-section { margin-bottom: 28px; border-bottom: 1px solid rgba(255,255,255,.06); padding-bottom: 24px; }
        .form-section:last-of-type { border-bottom: none; }
        .section-head {
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .08em; color: var(--brand, #7c5cff); margin-bottom: 16px;
        }
        label { display: block; margin-bottom: 6px; font-size: 0.85rem; font-weight: 500; color: var(--muted, #8b93a7); }
        .dark-input, textarea, select {
            width: 100%; padding: 10px 14px;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 10px; color: var(--text, #e9ecf1);
            font-size: 0.95rem; font-family: inherit;
            transition: border-color .2s, box-shadow .2s; box-sizing: border-box;
        }
        .dark-input:focus, textarea:focus, select:focus {
            outline: none; border-color: var(--brand, #7c5cff);
            box-shadow: 0 0 0 3px rgba(124,92,255,.18);
        }
        textarea { resize: vertical; }
        select option { background: #1a1a2e; color: var(--text); }
        .input-row { display: flex; gap: 14px; }
        .input-row > div { flex: 1; }
        .field { margin-bottom: 16px; }
        .day-switch-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 11px 0; border-bottom: 1px solid rgba(255,255,255,.04);
        }
        .day-switch-item:last-child { border-bottom: none; }
        .day-label { font-size: 0.95rem; color: var(--text, #e9ecf1); }
        .switch { position: relative; display: inline-block; width: 48px; height: 26px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute; cursor: pointer; inset: 0;
            background: rgba(255,255,255,.1); transition: .3s; border-radius: 999px;
            border: 1px solid rgba(255,255,255,.15);
        }
        .slider:before {
            position: absolute; content: ""; height: 18px; width: 18px;
            left: 3px; bottom: 3px; background: white; transition: .3s; border-radius: 50%;
        }
        input:checked + .slider { background: var(--brand-2, #22c55e); border-color: transparent; }
        input:checked + .slider:before { transform: translateX(22px); }
        .current-img {
            width: 100%; max-height: 200px; object-fit: cover;
            border-radius: 10px; margin-bottom: 12px; border: 1px solid rgba(255,255,255,.08);
        }
        .file-input {
            width: 100%; padding: 10px 14px;
            background: rgba(255,255,255,.04); border: 1px dashed rgba(255,255,255,.15);
            border-radius: 10px; color: var(--muted); font-size: 0.9rem;
            cursor: pointer; box-sizing: border-box;
        }
        .btn-save {
            width: 100%; padding: 13px; background: var(--brand, #7c5cff);
            color: #fff; border: none; border-radius: 10px; font-weight: 700;
            font-size: 1rem; cursor: pointer; transition: background .2s, transform .1s; margin-top: 8px;
        }
        .btn-save:hover { background: #6a4de8; transform: translateY(-1px); }
        .btn-back {
            display: block; text-align: center; margin-top: 14px;
            color: var(--muted); text-decoration: none; font-size: 0.9rem; transition: color .2s;
        }
        .btn-back:hover { color: var(--text); }
        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-error { background: rgba(239,68,68,.1); color: #f87171; border: 1px solid rgba(239,68,68,.2); }
        small { color: var(--muted); font-size: 0.8rem; display: block; margin-top: 4px; }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="edit-container">
        <div class="edit-panel">
            <h2 class="panel-title">⚙️ ตั้งค่าร้านอาหาร</h2>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-section">
                    <div class="section-head">ข้อมูลทั่วไป</div>
                    <div class="field">
                        <label>ชื่อร้าน</label>
                        <input class="dark-input" type="text" name="name" value="<?php echo htmlspecialchars($row['name']); ?>" required>
                    </div>
                    <div class="field">
                        <label>สาขา (ถ้ามี)</label>
                        <input class="dark-input" type="text" name="branchname" value="<?php echo htmlspecialchars($row['branchname']); ?>">
                    </div>
                    <div class="field">
                        <label>รายละเอียดร้าน</label>
                        <textarea name="description" rows="3"><?php echo htmlspecialchars($row['description']); ?></textarea>
                    </div>
                    <div class="field">
                        <label>เบอร์โทรติดต่อ</label>
                        <input class="dark-input" type="text" name="contact" value="<?php echo htmlspecialchars($row['contact']); ?>" required>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-head">การให้บริการ</div>
                    <div class="field">
                        <label>⏳ จำกัดเวลานั่งทาน (ต่อรอบ)</label>
                        <select name="booking_duration">
                            <?php
                            $opts = [0=>'ไม่จำกัดเวลา',60=>'1 ชั่วโมง',90=>'1 ชั่วโมง 30 นาที',
                                     120=>'2 ชั่วโมง',150=>'2 ชั่วโมง 30 นาที',180=>'3 ชั่วโมง'];
                            foreach ($opts as $v => $lbl):
                                $sel = ($row['booking_duration'] == $v) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $v; ?>" <?php echo $sel; ?>><?php echo $lbl; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small>ใช้สำหรับคำนวณรอบเวลาให้ลูกค้าจอง</small>
                    </div>

                    <div class="input-row field">
                        <div>
                            <label>เวลาเปิด</label>
                            <input class="dark-input" type="time" name="opentime" value="<?php echo htmlspecialchars($row['opentime']); ?>">
                        </div>
                        <div>
                            <label>เวลาปิด</label>
                            <input class="dark-input" type="time" name="closetime" value="<?php echo htmlspecialchars($row['closetime']); ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label>วันเปิดให้บริการ</label>
                        <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:0 16px;">
                            <?php
                            $open_days_arr = explode(',', $row['open_days'] ?? '');
                            $days = ['Mon'=>'วันจันทร์','Tue'=>'วันอังคาร','Wed'=>'วันพุธ',
                                     'Thu'=>'วันพฤหัสบดี','Fri'=>'วันศุกร์','Sat'=>'วันเสาร์','Sun'=>'วันอาทิตย์'];
                            foreach ($days as $key => $lbl):
                                $chk = in_array($key, $open_days_arr) ? 'checked' : '';
                            ?>
                                <div class="day-switch-item">
                                    <span class="day-label"><?php echo $lbl; ?></span>
                                    <label class="switch">
                                        <input type="checkbox" name="open_days[]" value="<?php echo $key; ?>" <?php echo $chk; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-head">รูปภาพร้าน</div>
                    <?php if (!empty($row['main_image'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($row['main_image']); ?>" class="current-img" alt="รูปร้าน">
                    <?php endif; ?>
                    <label>เปลี่ยนรูปภาพ (JPG หรือ PNG ไม่เกิน 5MB)</label>
                    <input type="file" name="main_image" accept="image/jpeg,image/png" class="file-input">
                </div>

                <button type="submit" name="update_restaurant" class="btn-save">💾 บันทึกการเปลี่ยนแปลง</button>
                <a href="owner.php" class="btn-back">← ยกเลิก กลับหน้าร้าน</a>

            </form>
        </div>
    </div>

    <?php include('footer.php'); ?>
</body>
</html>
