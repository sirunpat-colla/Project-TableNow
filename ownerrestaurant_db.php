<?php
session_start();
require('server.php');
require('auth.php');
require('upload_utils.php');

require_login();
$errors = [];

if (!isset($_POST['owner_res'])) {
    header('location: add_restaurant.php');
    exit();
}

$name = trim($_POST['name'] ?? '');
$branchname = trim($_POST['branchname'] ?? '');
$description = trim($_POST['description'] ?? '');
$address = trim($_POST['address'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$opentime = trim($_POST['opentime'] ?? '');
$closetime = trim($_POST['closetime'] ?? '');
$duration = isset($_POST['reservation_duration']) && $_POST['reservation_duration'] !== '' ? intval($_POST['reservation_duration']) : 120;

$category = $_POST['category'] ?? [];
$openDays = $_POST['open_days'] ?? [];
$category_str = implode(',', array_map('trim', is_array($category) ? $category : []));
$open_days_str = implode(',', array_map('trim', is_array($openDays) ? $openDays : []));

if ($name === '') {
    $errors[] = "กรุณากรอกชื่อร้าน";
}
if ($address === '') {
    $errors[] = "กรุณากรอกที่อยู่ร้าน";
}
if (!preg_match('/^[0-9]{10}$/', $contact)) {
    $errors[] = "เบอร์โทรศัพท์ไม่ถูกต้อง (ต้องเป็นตัวเลข 10 หลัก)";
}
if ($opentime === '' || $closetime === '') {
    $errors[] = "กรุณากำหนดเวลาเปิดและปิดร้าน";
}
if ($open_days_str === '') {
    $errors[] = "กรุณาเลือกวันที่เปิดให้บริการ";
}

$main_image_name = save_uploaded_image($_FILES['main_image'] ?? null, 'MAIN-', $errors, true);

if ($errors) {
    $_SESSION['error'] = $errors;
    header('location: add_restaurant.php');
    exit();
}

$username = $_SESSION['username'];
$sql = "INSERT INTO restaurants
        (username, name, branchname, description, address, contact, opentime, closetime, category, open_days, main_image, reservation_duration_mins)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sssssssssssi", $username, $name, $branchname, $description, $address, $contact, $opentime, $closetime, $category_str, $open_days_str, $main_image_name, $duration);

if (!mysqli_stmt_execute($stmt)) {
    $_SESSION['error'] = ["Database error: " . mysqli_error($conn)];
    mysqli_stmt_close($stmt);
    header('location: add_restaurant.php');
    exit();
}
mysqli_stmt_close($stmt);
$last_id = mysqli_insert_id($conn);

if (isset($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'])) {
    $galleryCount = min(count($_FILES['gallery_images']['name']), 5);
    for ($i = 0; $i < $galleryCount; $i++) {
        $galleryFile = [
            'name' => $_FILES['gallery_images']['name'][$i],
            'type' => $_FILES['gallery_images']['type'][$i],
            'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
            'error' => $_FILES['gallery_images']['error'][$i],
            'size' => $_FILES['gallery_images']['size'][$i]
        ];
        $galleryErrors = [];
        $galleryName = save_uploaded_image($galleryFile, 'GAL-', $galleryErrors, false);
        if ($galleryName) {
            $galStmt = mysqli_prepare($conn, "INSERT INTO restaurant_images (restaurants_id, image_url) VALUES (?, ?)");
            mysqli_stmt_bind_param($galStmt, "is", $last_id, $galleryName);
            mysqli_stmt_execute($galStmt);
            mysqli_stmt_close($galStmt);
        }
    }
}

$_SESSION['success'] = "เพิ่มร้านอาหารเรียบร้อยแล้ว";
header('location: owner.php');
exit();
?>