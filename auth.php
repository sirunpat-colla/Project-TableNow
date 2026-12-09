<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_username() {
    return $_SESSION['username'] ?? null;
}

function ensure_password_column($conn) {
    static $done = false;
    if ($done) {
        return;
    }
    @mysqli_query($conn, "ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL");
    $done = true;
}

function require_login($redirect = 'login.php') {
    if (!isset($_SESSION['username'])) {
        $_SESSION['error'] = ["กรุณาเข้าสู่ระบบก่อนใช้งาน"];
        header("location: $redirect");
        exit();
    }
}

function restaurant_owner_row($conn, $restaurants_id) {
    $restaurants_id = (int)$restaurants_id;
    if ($restaurants_id <= 0) {
        return null;
    }

    $sql = "SELECT restaurants_id, username FROM restaurants WHERE restaurants_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $restaurants_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

function user_owns_restaurant($conn, $restaurants_id) {
    $row = restaurant_owner_row($conn, $restaurants_id);
    return $row && isset($_SESSION['username']) && hash_equals($row['username'], $_SESSION['username']);
}

function require_restaurant_owner($conn, $restaurants_id, $redirect = 'owner.php') {
    require_login();

    if (!user_owns_restaurant($conn, $restaurants_id)) {
        $_SESSION['error'] = ["คุณไม่มีสิทธิ์จัดการร้านนี้"];
        header("location: $redirect");
        exit();
    }
}

function json_error($message, $code = 400) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["ok" => false, "error" => $message], JSON_UNESCAPED_UNICODE);
    exit();
}

function require_restaurant_owner_json($conn, $restaurants_id) {
    if (!isset($_SESSION['username'])) {
        json_error("unauthorized", 401);
    }
    if (!user_owns_restaurant($conn, $restaurants_id)) {
        json_error("forbidden", 403);
    }
}
?>