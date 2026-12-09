<?php
session_start();
require('server.php');

if (!isset($_GET['restaurants_id'])) {
  header("location: index.php"); exit();
}
$rid = intval($_GET['restaurants_id']);

$date = $_GET['date'] ?? date('Y-m-d');
$time = $_GET['time'] ?? date('H:00');

$stmtR = mysqli_prepare($conn, "SELECT * FROM restaurants WHERE restaurants_id = ?");
mysqli_stmt_bind_param($stmtR, "i", $rid);
mysqli_stmt_execute($stmtR);
$restaurant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtR));
mysqli_stmt_close($stmtR);
if(!$restaurant){ echo "Restaurant not found"; exit(); }

// ------------ โหมดแก้ไขการจอง (จาก history) ------------
$editReservation = null;
$selectedItemId = null;

if (isset($_GET['reservation_id'])) {
    $resId = intval($_GET['reservation_id']);

    $sqlEdit = "SELECT * FROM reservations 
                WHERE reservations_id = ? 
                  AND restaurants_id = ?
                  AND username = ?";
    $stmtEdit = mysqli_prepare($conn, $sqlEdit);
    if ($stmtEdit) {
        mysqli_stmt_bind_param($stmtEdit, "iis", $resId, $rid, $_SESSION['username']);
        mysqli_stmt_execute($stmtEdit);
        $rsEdit = mysqli_stmt_get_result($stmtEdit);
        $editReservation = mysqli_fetch_assoc($rsEdit);
        mysqli_stmt_close($stmtEdit);
    }

    if ($editReservation) {
        // override ค่าวัน/เวลา ด้วยของเดิม
        $date = $editReservation['booking_date'];
        $time = substr($editReservation['booking_time'], 0, 5);

        // โต๊ะเดิม
        $selectedItemId = (int)$editReservation['item_id'];

        // ถ้าตอนจองเก่าเก็บชื่อ/เมล/เบอร์ไว้ ก็เอามาเติมออโต้
        $userProfile = [
            'email' => $editReservation['customer_email'],
            'phone' => $editReservation['customer_phone'],
        ];
    }
}


$durationMins = intval($restaurant['reservation_duration_mins'] ?? 120);

// คำนวณ end ของ slot ใหม่
$startDT = new DateTime("$date $time");
$endDT   = (clone $startDT)->modify("+$durationMins minutes");
$newStart = $startDT->format("H:i:s");
$newEnd   = $endDT->format("H:i:s");

// หาโต๊ะที่ "ชนช่วงเวลา" ณ วันที่เลือก
$booked = [];
$bookedInfo = []; // item_id => [end, free_at]

$sqlBooked = "
  SELECT item_id, booking_time, booking_end_time
  FROM reservations
  WHERE restaurants_id = ?
    AND booking_date = ?
    AND status IN ('booked','confirmed')
    AND item_id IS NOT NULL
    AND booking_time < ?
    AND booking_end_time > ?
";

$stmt = mysqli_prepare($conn, $sqlBooked);
mysqli_stmt_bind_param($stmt, "isss", $rid, $date, $newEnd, $newStart);
mysqli_stmt_execute($stmt);
$rs = mysqli_stmt_get_result($stmt);

while($row = mysqli_fetch_assoc($rs)){
  $iid = intval($row['item_id']);
  $booked[] = $iid;

  $endT = $row['booking_end_time'];
  $freeAt = (new DateTime("$date $endT"))->modify("+10 minutes")->format("H:i");
  $bookedInfo[$iid] = [
    "end" => substr($endT,0,5),
    "free_at" => $freeAt
  ];
}

// ดึงโปรไฟล์ user (ถ้า login)
$userProfile = null;
if(isset($_SESSION['username'])){
  $stmtU = mysqli_prepare($conn, "SELECT username, email, phone FROM users WHERE username = ? LIMIT 1");
  mysqli_stmt_bind_param($stmtU, "s", $_SESSION['username']);
  mysqli_stmt_execute($stmtU);
  $userProfile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtU));
  mysqli_stmt_close($stmtU);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>จองโต๊ะ - <?= htmlspecialchars($restaurant['name']) ?></title>
  <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
  <link rel="stylesheet" href="/Project_TableNow/assets/css/booking_customer.css">
</head>
<body>
<?php include('header.php'); ?>

<div class="booking-page">

  <!-- หัวหน้าเพจ -->
  <div class="booking-header">
    <div>
      <h2>เลือกโต๊ะในร้าน</h2>
      <p><?= htmlspecialchars($restaurant['name']) ?></p>
    </div>
    <div class="booking-header-info">
      <div>วันที่: <strong><?= htmlspecialchars($date) ?></strong></div>
      <div>เวลา: <strong><?= $startDT->format("H:i") ?> - <?= $endDT->format("H:i") ?></strong></div>
      <div class="muted">ระยะเวลาจองมาตรฐาน <?= $durationMins ?> นาที</div>
    </div>
  </div>

  <!-- แถบเลือกวันเวลา -->
  <form class="filter-bar" method="GET">
    <input type="hidden" name="restaurants_id" value="<?= $rid ?>">

    <div class="filter-group">
      <label>📅 วันที่</label>
      <input type="date" name="date" value="<?= $date ?>" required>
    </div>

    <div class="filter-group">
      <label>⏰ เวลาเริ่ม</label>
      <input type="time" name="time" value="<?= $time ?>" required>
    </div>

    <button class="btn-check" type="submit">เช็คโต๊ะว่าง</button>

    <div class="filter-note">
      สิ้นสุดประมาณ <b><?= $endDT->format("H:i") ?></b> (รวมเวลานั่ง <?= $durationMins ?> นาที)
    </div>
  </form>

  <!-- เนื้อหาหลัก: ซ้ายแปลน / ขวาฟอร์ม -->
  <div class="booking-body">
    <!-- LEFT: layout -->
    <div class="layout-card">
      <p class="layout-note">
        เลือกโต๊ะจากแปลนด้านล่าง แล้วกรอกข้อมูลทางขวาเพื่อยืนยันการจอง
      </p>
      <div class="legend">
        <span><span class="dot free"></span>ว่าง</span>
        <span><span class="dot booked"></span>ไม่ว่าง</span>
        <span><span class="dot selected"></span>ที่เลือก</span>
      </div>

      <div class="booking-layout-container" id="layoutScroll">
        <div class="booking-layout-inner">
          <div id="grid" class="grid"></div>
        </div>
        <div id="tooltip" class="tooltip" style="display:none;"></div>
      </div>

      <div id="hint" class="hint">คลิกเลือกโต๊ะที่ต้องการจอง</div>

    </div>

    <!-- RIGHT: form -->
    <form class="form-card" action="<?= $editReservation ? 'booking_update.php' : 'booking_db.php' ?>"
      method="POST" id="bookingForm">

      <?php if ($editReservation): ?>
          <input type="hidden" name="reservations_id" value="<?= (int)$editReservation['reservations_id'] ?>">
      <?php endif; ?>

      <input type="hidden" name="restaurants_id" value="<?= $rid ?>">
      <input type="hidden" name="booking_date" value="<?= $date ?>">
      <input type="hidden" name="booking_time" value="<?= $startDT->format("H:i:s") ?>">
      <input type="hidden" name="booking_end_time" value="<?= $endDT->format("H:i:s") ?>">
      <input type="hidden" name="item_id" id="item_id">

      <h3>รายละเอียดการจอง</h3>

      <label>โต๊ะที่เลือก</label>
      <input type="text" id="table_label" readonly placeholder="ยังไม่ได้เลือกโต๊ะ">

      <label>ชื่อจริง-นามสกุล</label>
      <input type="text" name="customer_name" required
            value="<?= htmlspecialchars($editReservation['customer_name'] ?? '') ?>"
            placeholder="เช่น สมชาย ใจดี">

      <label>อีเมล</label>
      <input type="email" name="customer_email" required
            value="<?= htmlspecialchars($userProfile['email'] ?? '') ?>"
            placeholder="example@mail.com">

      <label>เบอร์โทร</label>
      <input type="text" name="customer_phone" required
            value="<?= htmlspecialchars($userProfile['phone'] ?? '') ?>"
            placeholder="0xxxxxxxxx">

      <div class="mini-info" id="miniInfo">
        <!-- JS จะใส่รายละเอียดสรุปโต๊ะ/เวลา -->
      </div>

      <button class="btn-confirm" type="submit" name="confirm_booking">
        ยืนยันการจอง
      </button>
    </form>
  </div>
</div>

<script>
  const restaurantsId = <?= $rid ?>;
  const bookingDate = "<?= $date ?>";
  const bookingStart = "<?= $startDT->format("H:i:s") ?>";
  const bookingEnd = "<?= $endDT->format("H:i:s") ?>";
  const durationMins = <?= $durationMins ?>;
  const bookedItemIds = <?= json_encode($booked) ?>;
  const bookedInfo = <?= json_encode($bookedInfo) ?>;
  const initialSelectedItemId = <?= $selectedItemId !== null ? (int)$selectedItemId : 'null' ?>;
</script>
<script src="/Project_TableNow/assets/Javascript/booking_customer.js"></script>


<?php include('footer.php'); ?>
</body>
</html>
