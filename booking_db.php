<?php
session_start();
require('server.php');

if (isset($_POST['confirm_booking'])) {

    // 1) ต้องล็อกอินก่อน
    if (!isset($_SESSION['username'])) {
        $_SESSION['error'] = "กรุณาเข้าสู่ระบบก่อนทำการจอง";
        header('location: login.php');
        exit();
    }

    $username       = $_SESSION['username'];

    // 2) รับค่าจากฟอร์ม
    $restaurants_id   = intval($_POST['restaurants_id']);
    $booking_date     = mysqli_real_escape_string($conn, $_POST['booking_date']);
    $booking_time     = mysqli_real_escape_string($conn, $_POST['booking_time']);
    $booking_end_time = mysqli_real_escape_string($conn, $_POST['booking_end_time']);
    $item_id          = intval($_POST['item_id']);

    $customer_name  = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $customer_email = mysqli_real_escape_string($conn, $_POST['customer_email']);
    $customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);

    // ถ้าไม่ได้เลือกโต๊ะเลย
    if ($item_id <= 0) {
        $_SESSION['error'] = "กรุณาเลือกโต๊ะก่อนกดยืนยันการจอง";
        header("location: booking_customer.php?restaurants_id=$restaurants_id&date=$booking_date");
        exit();
    }

    // 3) เช็คว่าช่วงเวลาโต๊ะนี้ชนกับการจองอื่นไหม
    $sqlCheck = "
        SELECT 1
        FROM reservations
        WHERE restaurants_id = ?
          AND item_id        = ?
          AND booking_date   = ?
          AND status         IN ('booked','confirmed')
          AND booking_time   < ?
          AND booking_end_time > ?
        LIMIT 1
    ";
    $stmt = mysqli_prepare($conn, $sqlCheck);
    mysqli_stmt_bind_param(
        $stmt,
        "iisss",
        $restaurants_id,
        $item_id,
        $booking_date,
        $booking_end_time,
        $booking_time
    );
    mysqli_stmt_execute($stmt);
    $resCheck = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resCheck) > 0) {
        $_SESSION['error'] = "โต๊ะนี้มีคนจองเวลาใกล้เคียงอยู่แล้ว กรุณาเลือกเวลาอื่นหรือโต๊ะอื่น";
        header("location: booking_customer.php?restaurants_id=$restaurants_id&date=$booking_date");
        exit();
    }

    // 4) INSERT ลงตาราง reservations ใหม่
    $sqlInsert = "
        INSERT INTO reservations
            (username, restaurants_id, item_id,
             booking_date, booking_time, booking_end_time,
             status,
             customer_name, customer_email, customer_phone)
        VALUES
            (?, ?, ?, ?, ?, ?, 'booked', ?, ?, ?)
    ";

    $stmt2 = mysqli_prepare($conn, $sqlInsert);
    mysqli_stmt_bind_param(
        $stmt2,
        "siissssss",
        $username,
        $restaurants_id,
        $item_id,
        $booking_date,
        $booking_time,
        $booking_end_time,
        $customer_name,
        $customer_email,
        $customer_phone
    );

    if (mysqli_stmt_execute($stmt2)) {
        $_SESSION['success'] = "จองโต๊ะสำเร็จเรียบร้อยแล้ว!";
        header('location: history.php');   // หน้าแสดงประวัติการจอง
        exit();
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการจอง กรุณาลองใหม่อีกครั้ง";
        header("location: booking_customer.php?restaurants_id=$restaurants_id&date=$booking_date");
        exit();
    }

} else {
    header('location: index.php');
    exit();
}
