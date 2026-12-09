<?php
session_start();
require('server.php');

if (!isset($_POST['confirm_booking'])) {
    header('Location: index.php');
    exit();
}

// ต้อง login
if (!isset($_SESSION['username'])) {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบก่อนทำการจอง";
    header('location: login.php');
    exit();
}

$username       = $_SESSION['username'];
$reservations_id = intval($_POST['reservations_id'] ?? 0);
$restaurants_id = intval($_POST['restaurants_id'] ?? 0);
$booking_date   = mysqli_real_escape_string($conn, $_POST['booking_date'] ?? '');
$booking_time   = mysqli_real_escape_string($conn, $_POST['booking_time'] ?? '');
$booking_end    = mysqli_real_escape_string($conn, $_POST['booking_end_time'] ?? '');
$item_id        = intval($_POST['item_id'] ?? 0);

$customer_name  = mysqli_real_escape_string($conn, $_POST['customer_name'] ?? '');
$customer_email = mysqli_real_escape_string($conn, $_POST['customer_email'] ?? '');
$customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone'] ?? '');

if ($reservations_id <= 0 || $restaurants_id <= 0 || $item_id <= 0) {
    $_SESSION['error'] = "ข้อมูลการแก้ไขไม่ถูกต้อง";
    header("Location: booking.php?restaurants_id={$restaurants_id}");
    exit();
}

// 1) ตรวจว่า booking นี้เป็นของ user นี้จริงไหม
$sqlOwn = "SELECT * FROM reservations 
           WHERE reservations_id = ? AND username = ?";
$stmtOwn = mysqli_prepare($conn, $sqlOwn);
mysqli_stmt_bind_param($stmtOwn, "is", $reservations_id, $username);
mysqli_stmt_execute($stmtOwn);
$rsOwn = mysqli_stmt_get_result($stmtOwn);
$ownRow = mysqli_fetch_assoc($rsOwn);
mysqli_stmt_close($stmtOwn);

if (!$ownRow) {
    $_SESSION['error'] = "ไม่พบการจองนี้ หรือคุณไม่มีสิทธิ์แก้ไข";
    header("Location: history.php");
    exit();
}

// 2) เช็คว่าโต๊ะใหม่ชนกับการจองอื่นหรือไม่ (ไม่รวมตัวเอง)
$sqlCheck = "
    SELECT 1 FROM reservations
    WHERE restaurants_id = ?
      AND booking_date = ?
      AND status IN ('booked','confirmed')
      AND item_id = ?
      AND reservations_id <> ?
      AND booking_time < ?
      AND booking_end_time > ?
";
$stmtCheck = mysqli_prepare($conn, $sqlCheck);
mysqli_stmt_bind_param(
    $stmtCheck,
    "isiiss",
    $restaurants_id,
    $booking_date,
    $item_id,
    $reservations_id,
    $booking_end,
    $booking_time
);
mysqli_stmt_execute($stmtCheck);
$rsCheck = mysqli_stmt_get_result($stmtCheck);
$conflict = mysqli_num_rows($rsCheck) > 0;
mysqli_stmt_close($stmtCheck);

if ($conflict) {
    $_SESSION['error'] = "โต๊ะนี้มีคนจองในช่วงเวลานี้แล้ว กรุณาเลือกโต๊ะหรือเวลาอื่น";
    header("Location: booking.php?restaurants_id={$restaurants_id}&reservation_id={$reservations_id}");
    exit();
}

// 3) อัปเดตแถวเดิม (โต๊ะเก่าถูกปล่อยว่างอัตโนมัติ เพราะเปลี่ยน item_id)
$sqlUpdate = "
    UPDATE reservations
    SET item_id = ?,
        booking_date = ?,
        booking_time = ?,
        booking_end_time = ?,
        customer_name = ?,
        customer_email = ?,
        customer_phone = ?,
        status = 'booked'
    WHERE reservations_id = ?
      AND username = ?
";

$stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
mysqli_stmt_bind_param(
    $stmtUpdate,
    "issssssis",
    $item_id,
    $booking_date,
    $booking_time,
    $booking_end,
    $customer_name,
    $customer_email,
    $customer_phone,
    $reservations_id,
    $username
);
$ok = mysqli_stmt_execute($stmtUpdate);
mysqli_stmt_close($stmtUpdate);

if ($ok) {
    $_SESSION['success'] = "แก้ไขการจองเรียบร้อยแล้ว";
    header("Location: history.php");
} else {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการแก้ไขการจอง: " . mysqli_error($conn);
    header("Location: booking.php?restaurants_id={$restaurants_id}&reservation_id={$reservations_id}");
}
exit();
