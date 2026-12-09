<?php
session_start();
require('server.php');

// ตั้ง timezone ให้ตรงไทย
date_default_timezone_set('Asia/Bangkok');

$today = date('Y-m-d');
$now   = date('H:i:s');

// จองไว้ (booked) แต่หมดเวลาไปแล้ว => cancelled
$sqlAuto = "
    UPDATE reservations
    SET status = 'cancelled'
    WHERE status = 'booked'
      AND (
            booking_date < ?
            OR (booking_date = ? AND booking_end_time < ?)
          )
";
if ($stmtAuto = mysqli_prepare($conn, $sqlAuto)) {
    mysqli_stmt_bind_param($stmtAuto, "sss", $today, $today, $now);
    mysqli_stmt_execute($stmtAuto);
    mysqli_stmt_close($stmtAuto);
}


// ---------------- ตรวจว่า login แล้วหรือยัง ----------------
if (!isset($_SESSION['username'])) {
    header('location: login.php');
    exit();
}

$username = $_SESSION['username'];

// ---------------- handle ยกเลิกการจอง (เปลี่ยน status) ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cancelId = intval($_POST['cancel_id']);

    $sqlCancel = "UPDATE reservations 
                  SET status = 'cancelled'
                  WHERE reservations_id = ? AND username = ?";
    $stmtCancel = mysqli_prepare($conn, $sqlCancel);
    if ($stmtCancel) {
        mysqli_stmt_bind_param($stmtCancel, "is", $cancelId, $username);
        mysqli_stmt_execute($stmtCancel);
        mysqli_stmt_close($stmtCancel);
    }

    // กลับมาหน้า history อีกที
    header('Location: history.php');
    exit();
}

// ---------------- ดึงประวัติการจองของ user ----------------

// NOTE: ตรงชื่อคอลัมน์รูป ให้เปลี่ยน 'cover_image' เป็นชื่อจริงในตาราง restaurants ของเรา
// เช่น restaurant_image, image_path ฯลฯ
$sql = "
    SELECT 
        r.*,
        rest.name AS restaurant_name,
        rest.main_image AS restaurant_image,   -- <-- เปลี่ยนชื่อนี้ให้ตรง DB
        li.label AS table_label,
        li.capacity AS table_capacity
    FROM reservations r
    JOIN restaurants rest 
        ON r.restaurants_id = rest.restaurants_id
    LEFT JOIN layout_items li
        ON li.item_id = r.item_id
    WHERE r.username = ?
    ORDER BY r.booking_date DESC, r.booking_time DESC
";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("SQL error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$reservations = [];
while ($row = mysqli_fetch_assoc($result)) {
    $reservations[] = $row;
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ประวัติการจองของฉัน - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <link rel="stylesheet" href="/Project_TableNow/assets/css/history.css">

</head>
<body>
<?php include('header.php'); ?>

<div class="history-page">
    <div class="history-header">
        <h2>การจองของฉัน</h2>
        <p>ดูประวัติการจองโต๊ะร้านอาหารทั้งหมดของคุณ แก้ไขหรือยกเลิกได้จากหน้านี้</p>
    </div>

    <?php if (empty($reservations)): ?>
        <div class="history-empty">
            ยังไม่มีประวัติการจองโต๊ะ <br>
            ลองเริ่มจองจากหน้าค้นหาร้านดูก่อนนะ 🌟
        </div>
    <?php else: ?>
        <div class="history-grid">
            <?php foreach ($reservations as $row): ?>
                <?php
                    // รูป – ถ้าไม่มีให้ใช้ placeholder
                    $imgFile = $row['restaurant_image'] ?? '';
                    $imgSrc = !empty($imgFile)
                        ? "/Project_TableNow/uploads/" . htmlspecialchars($imgFile)
                        : "/Project_TableNow/assets/img/restaurant-placeholder.png"; // ทำรูป default ไว้เองได้

                    // สถานะ pill
                    // map status -> text / class
                    if ($row['status'] === 'booked') {
                        $statusClass = 'status-booked';
                        $statusText  = 'จองแล้ว (ยังไม่รับโต๊ะ)';
                    } elseif ($row['status'] === 'confirmed') {
                        $statusClass = 'status-confirmed';
                        $statusText  = 'รับโต๊ะแล้ว';
                    } elseif ($row['status'] === 'cancelled') {
                        $statusClass = 'status-cancelled';
                        $statusText  = 'ยกเลิกแล้ว';
                    } else {
                        // กันกรณีแปลก ๆ
                        $statusClass = 'status-booked';
                        $statusText  = htmlspecialchars($row['status']);
                    }


                    $timeStart = substr($row['booking_time'], 0, 5);
                    $timeEnd   = substr($row['booking_end_time'], 0, 5);
                    $tableLabel = $row['table_label'] ?? '-';
                    $capacity   = $row['table_capacity'] ?? null;
                ?>
                <div class="history-card">
                    <div class="history-card-left">
                        <img src="<?= $imgSrc ?>" alt="รูปภาพร้าน">
                    </div>

                    <div class="history-card-main">
                        <div class="history-title-row">
                            <div>
                                <div class="history-restaurant-name">
                                    <?= htmlspecialchars($row['restaurant_name']) ?>
                                </div>
                                <div class="history-row">
                                    <span class="history-label">โต๊ะที่จอง:</span>
                                    <span class="history-value history-strong">
                                        <?= htmlspecialchars($tableLabel) ?>
                                        <?php if ($capacity): ?>
                                            (<?= (int)$capacity ?> ที่นั่ง)
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <span class="history-status-pill <?= $statusClass ?>">
                                <?= $statusText ?>
                            </span>
                        </div>

                        <div>
                            <div class="history-row">
                                <span class="history-label">วันที่</span><br>
                                <span class="history-value">
                                    <?= htmlspecialchars($row['booking_date']) ?>
                                </span>
                            </div>
                            <div class="history-row">
                                <span class="history-label">เวลา</span><br>
                                <span class="history-value">
                                    <?= $timeStart ?> - <?= $timeEnd ?>
                                </span>
                            </div>
                        </div>

                        <div>
                            <div class="history-row">
                                <span class="history-label">ชื่อผู้จอง</span><br>
                                <span class="history-value">
                                    <?= htmlspecialchars($row['customer_name']) ?>
                                </span>
                            </div>
                            <div class="history-row">
                                <span class="history-label">เบอร์โทร</span><br>
                                <span class="history-value">
                                    <?= htmlspecialchars($row['customer_phone']) ?>
                                </span>
                            </div>
                        </div>

                        <div class="history-actions">
                            <?php if ($row['status'] !== 'cancelled'): ?>
                                <!-- ปุ่มแก้ไข: ส่งไปหน้า booking พร้อม reservation_id -->
                                <a
                                    class="btn-history-edit"
                                    href="booking.php?restaurants_id=<?= (int)$row['restaurants_id'] ?>&reservation_id=<?= (int)$row['reservations_id'] ?>"
                                >
                                    แก้ไขจอง
                                </a>

                                <!-- ปุ่มยกเลิก: POST กลับมาหน้านี้ -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="cancel_id" value="<?= (int)$row['reservations_id'] ?>">
                                    <button type="submit" class="btn-history-cancel"
                                            onclick="return confirm('ยืนยันยกเลิกการจองนี้ไหม?');">
                                        ยกเลิก
                                    </button>
                                </form>
                            <?php else: ?>
                                <!-- ถ้ายกเลิกแล้ว ไม่ต้องมีปุ่ม -->
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include('footer.php'); ?>
</body>
</html>
