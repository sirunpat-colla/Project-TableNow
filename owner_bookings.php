<?php 
session_start();
require('server.php'); 

// ---------------- 1. เช็ค Login ----------------
if (!isset($_SESSION['username'])) {
    header('location: login.php');
    exit();
}

// ---------------- 2. รับ ID ร้าน ----------------
if (!isset($_GET['id'])) {
    header('location: owner.php');
    exit();
}
$restaurants_id = (int)$_GET['id'];

// ตั้ง timezone ให้ตรงไทย
date_default_timezone_set('Asia/Bangkok');
$today = date('Y-m-d');
$now   = date('H:i:s');

// ---------------- 3. ดึงชื่อร้าน + เช็คว่าเป็นเจ้าของจริงไหม ----------------
$sql_res = "SELECT name, username FROM restaurants WHERE restaurants_id = ?";
$stmtRes = mysqli_prepare($conn, $sql_res);
mysqli_stmt_bind_param($stmtRes, "i", $restaurants_id);
mysqli_stmt_execute($stmtRes);
$q_res = mysqli_stmt_get_result($stmtRes);
$res_data = mysqli_fetch_assoc($q_res);
mysqli_stmt_close($stmtRes);

if (!$res_data) {
    die("ไม่พบร้านนี้");
}

// เช็คว่าเป็นเจ้าของร้านจริงไหม
if ($res_data['username'] !== $_SESSION['username']) {
    die("คุณไม่มีสิทธิ์เข้าถึงข้อมูลร้านนี้");
}

// ---------------- 4. Auto-cancel: ถ้าเลยเวลาแล้วและยังเป็น booked ให้เปลี่ยนเป็น cancelled ----------------
$sql_auto = "
    UPDATE reservations
    SET status = 'cancelled'
    WHERE restaurants_id = ?
      AND status = 'booked'
      AND (
            booking_date < ?
         OR (booking_date = ? AND booking_end_time < ?)
      )
";
if ($stmtAuto = mysqli_prepare($conn, $sql_auto)) {
    mysqli_stmt_bind_param($stmtAuto, "isss", $restaurants_id, $today, $today, $now);
    mysqli_stmt_execute($stmtAuto);
    mysqli_stmt_close($stmtAuto);
}

// ---------------- 5. handle ปุ่ม action: confirmed / cancelled ----------------
if (isset($_GET['action']) && isset($_GET['booking_id'])) {
    $b_id   = (int)$_GET['booking_id'];
    $action = $_GET['action'];

    if ($action === 'cancelled') {
        // ยกเลิกได้ทุกเวลา (แต่แนะนำใช้เฉพาะ booked/confirmed)
        $sql_update = "UPDATE reservations 
                       SET status = 'cancelled'
                       WHERE reservations_id = ? 
                         AND restaurants_id = ?";
        if ($stmtUp = mysqli_prepare($conn, $sql_update)) {
            mysqli_stmt_bind_param($stmtUp, "ii", $b_id, $restaurants_id);
            mysqli_stmt_execute($stmtUp);
            mysqli_stmt_close($stmtUp);
        }
    } elseif ($action === 'confirmed') {
        // ลูกค้ามาแล้ว -> อนุญาตให้เปลี่ยนเป็น confirmed เฉพาะ:
        // - เดิมเป็น booked
        // - วันที่ = วันนี้
        // - เวลา now อยู่ระหว่าง booking_time - booking_end_time
        $sql_update = "
            UPDATE reservations
            SET status = 'confirmed'
            WHERE reservations_id = ?
              AND restaurants_id = ?
              AND status = 'booked'
              AND booking_date = ?
              AND booking_time <= ?
              AND booking_end_time >= ?
        ";
        if ($stmtUp = mysqli_prepare($conn, $sql_update)) {
            mysqli_stmt_bind_param($stmtUp, "iisss", $b_id, $restaurants_id, $today, $now, $now);
            mysqli_stmt_execute($stmtUp);
            mysqli_stmt_close($stmtUp);
        }
    }

    // Refresh หน้าเดิมเพื่ออัปเดตข้อมูล
    header("location: owner_bookings.php?id=".$restaurants_id);
    exit();
}

// ---------------- 6. ดึงรายการจองทั้งหมดของร้านนี้ ----------------
// ใช้ layout_items แทน tables: เอา label เป็น "เลขโต๊ะ"
// เอาชื่อ/เบอร์จาก reservations ก่อน ถ้าไม่มีค่อย fallback users
$sql = "
    SELECT 
        r.*,
        li.label    AS table_label,
        li.capacity AS table_capacity,
        u.phone     AS user_phone,
        u.email     AS user_email
    FROM reservations r
    LEFT JOIN layout_items li 
        ON r.item_id = li.item_id
    LEFT JOIN users u 
        ON r.username = u.username
    WHERE r.restaurants_id = ?
    ORDER BY r.booking_date DESC, r.booking_time ASC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $restaurants_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการจอง - <?php echo htmlspecialchars($res_data['name']); ?></title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <style>
        .container-fluid { max-width: 1200px; margin: 2rem auto; padding: 20px; }
        .table-wrapper {
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            padding: 24px; border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0,0,0,.35); overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid rgba(255,255,255,.05); white-space: nowrap; }
        th {
            background: rgba(255,255,255,.04); font-size: 0.75rem;
            font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
            color: var(--muted, #8b93a7);
        }
        td { color: var(--text, #e9ecf1); font-size: 0.9rem; }
        tbody tr:hover { background: rgba(255,255,255,.03); }

        .status-badge { padding: 4px 10px; border-radius: 999px; font-size: 0.78rem; font-weight: 600; }
        .status-booked    { background: rgba(59,130,246,.15);  color: #60a5fa; }
        .status-confirmed { background: rgba(34,197,94,.15);   color: #4ade80; }
        .status-cancelled { background: rgba(239,68,68,.15);   color: #f87171; }

        .btn-action {
            padding: 5px 12px; border-radius: 8px; text-decoration: none;
            font-size: 0.82rem; font-weight: 600; margin-right: 5px;
            display: inline-block; border: 1px solid transparent;
        }
        .btn-cancel  { background: rgba(239,68,68,.15);  color: #f87171; border-color: rgba(239,68,68,.25); }
        .btn-cancel:hover  { background: rgba(239,68,68,.28); }
        .btn-approve { background: rgba(34,197,94,.15);  color: #4ade80; border-color: rgba(34,197,94,.25); }
        .btn-approve:hover { background: rgba(34,197,94,.28); }

        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .header-flex h2 { margin: 0; color: var(--text, #e9ecf1); font-size: 1.4rem; }
        .back-link { color: var(--muted, #8b93a7); text-decoration: none; font-size: 0.9rem; }
        .back-link:hover { color: var(--text, #e9ecf1); }
        .subtime { color: var(--muted, #8b93a7); font-size: 0.8rem; }
        .gold-label { color: #f0c040; font-weight: 600; }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="container-fluid">
        <div class="header-flex">
            <h2>📅 รายการจองโต๊ะ: <?php echo htmlspecialchars($res_data['name']); ?></h2>
            <a href="owner.php" class="back-link">← กลับหน้ารวมร้าน</a>
        </div>

        <div class="table-wrapper">
            <?php if(mysqli_num_rows($result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>วันที่ / เวลา</th>
                            <th>โต๊ะ</th>
                            <th>ชื่อลูกค้า</th>
                            <th>เบอร์โทร</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                                // format วันเวลา
                                $dateStr  = date('d/m/Y', strtotime($row['booking_date']));
                                $timeFrom = substr($row['booking_time'], 0, 5);
                                $timeTo   = substr($row['booking_end_time'], 0, 5);

                                // ชื่อลูกค้า: ใช้ customer_name ก่อน ถ้าไม่มีค่อยใช้ username
                                $customerName = !empty($row['customer_name']) 
                                    ? $row['customer_name'] 
                                    : $row['username'];

                                // เบอร์โทร: ใช้ customer_phone ก่อน ถ้าไม่มีค่อย fallback user_phone
                                $phone = !empty($row['customer_phone'])
                                    ? $row['customer_phone']
                                    : $row['user_phone'];

                                // เลขโต๊ะ / capacity
                                $tableLabel = $row['table_label'] ?? 'N/A';
                                $capacity   = $row['table_capacity'] ?? null;

                                // map status -> badge text / class
                                $s = $row['status'];
                                if ($s === 'booked') {
                                    $class = 'status-booked';
                                    $text  = 'จองแล้ว (ยังไม่รับโต๊ะ)';
                                } elseif ($s === 'confirmed') {
                                    $class = 'status-confirmed';
                                    $text  = 'รับโต๊ะแล้ว';
                                } elseif ($s === 'cancelled') {
                                    $class = 'status-cancelled';
                                    $text  = 'ยกเลิกแล้ว';
                                } else {
                                    $class = 'status-booked';
                                    $text  = htmlspecialchars($s);
                                }
                            ?>
                            <tr>
                                <td>
                                    <div><?php echo $dateStr; ?></div>
                                    <div class="subtime"><?php echo "{$timeFrom} - {$timeTo} น."; ?></div>
                                </td>
                                <td>
                                    <span class="gold-label">
                                        <?php echo htmlspecialchars($tableLabel); ?>
                                        <?php if ($capacity): ?>
                                            (<?php echo (int)$capacity; ?> ที่นั่ง)
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($customerName); ?></td>
                                <td><?php echo htmlspecialchars($phone); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $class; ?>">
                                        <?php echo $text; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($s === 'booked'): ?>
                                        <a href="owner_bookings.php?id=<?= $restaurants_id ?>&booking_id=<?= $row['reservations_id'] ?>&action=confirmed" 
                                           class="btn-action btn-approve"
                                           onclick="return confirm('ยืนยันว่าลูกค้ามาแล้วและรับโต๊ะนี้?');">
                                            ลูกค้ามาแล้ว
                                        </a>
                                        <a href="owner_bookings.php?id=<?= $restaurants_id ?>&booking_id=<?= $row['reservations_id'] ?>&action=cancelled" 
                                           class="btn-action btn-cancel"
                                           onclick="return confirm('ยืนยันจะยกเลิกการจองนี้?');">
                                            ยกเลิก
                                        </a>
                                    <?php elseif ($s === 'confirmed'): ?>
                                        <a href="owner_bookings.php?id=<?= $restaurants_id ?>&booking_id=<?= $row['reservations_id'] ?>&action=cancelled" 
                                           class="btn-action btn-cancel"
                                           onclick="return confirm('ต้องการยกเลิกการจองที่ยืนยันแล้วใช่ไหม?');">
                                            ยกเลิก
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align:center; color:#999; padding:30px;">ยังไม่มีรายการจองเข้ามา</p>
            <?php endif; ?>
        </div>
    </div>

    <?php include('footer.php'); ?>
</body>
</html>
