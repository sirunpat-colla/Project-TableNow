<?php
require('auth.php');
require('server.php');

require_login();

// --- A. Add Table ---
if (isset($_POST['add_table'])) {
    $restaurants_id = (int)($_POST['restaurants_id'] ?? 0);

    if ($restaurants_id <= 0) {
        $_SESSION['error'] = "ไม่พบรหัสร้านค้า";
        header("location: owner.php"); exit();
    }

    if (!user_owns_restaurant($conn, $restaurants_id)) {
        $_SESSION['error'] = "คุณไม่มีสิทธิ์จัดการร้านนี้";
        header("location: owner.php"); exit();
    }

    $table_name = $_POST['table_name'] ?? '';
    $seats      = (int)($_POST['seats'] ?? 0);
    $x_axis     = (int)($_POST['x_axis'] ?? 0);
    $y_axis     = (int)($_POST['y_axis'] ?? 0);

    $stmtChk = mysqli_prepare($conn,
        "SELECT 1 FROM tables WHERE restaurants_id = ? AND x_axis = ? AND y_axis = ?"
    );
    mysqli_stmt_bind_param($stmtChk, "iii", $restaurants_id, $x_axis, $y_axis);
    mysqli_stmt_execute($stmtChk);
    $resultChk = mysqli_stmt_get_result($stmtChk);
    mysqli_stmt_close($stmtChk);

    if (mysqli_num_rows($resultChk) > 0) {
        $_SESSION['error'] = "ไม่สามารถเพิ่มได้: ตำแหน่งนี้มีโต๊ะวางอยู่แล้ว";
    } else {
        $stmtIns = mysqli_prepare($conn,
            "INSERT INTO tables (restaurants_id, table_name, seats, x_axis, y_axis) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmtIns, "isiii", $restaurants_id, $table_name, $seats, $x_axis, $y_axis);
        if (mysqli_stmt_execute($stmtIns)) {
            $_SESSION['success'] = "เพิ่มโต๊ะเรียบร้อยแล้ว";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
        }
        mysqli_stmt_close($stmtIns);
    }

    header("location: manage_tables.php?id=$restaurants_id"); exit();
}

// --- B. Delete Table ---
if (isset($_GET['delete'])) {
    $tables_id = (int)$_GET['delete'];
    $res_id    = (int)($_GET['res_id'] ?? 0);

    if ($tables_id <= 0 || $res_id <= 0) {
        header("location: owner.php"); exit();
    }

    if (!user_owns_restaurant($conn, $res_id)) {
        $_SESSION['error'] = "คุณไม่มีสิทธิ์จัดการร้านนี้";
        header("location: owner.php"); exit();
    }

    // DELETE only if table belongs to this restaurant (prevents IDOR)
    $stmtDel = mysqli_prepare($conn,
        "DELETE FROM tables WHERE tables_id = ? AND restaurants_id = ?"
    );
    mysqli_stmt_bind_param($stmtDel, "ii", $tables_id, $res_id);
    if (mysqli_stmt_execute($stmtDel)) {
        $_SESSION['success'] = "ลบโต๊ะเรียบร้อยแล้ว";
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาด กรุณาลองใหม่";
    }
    mysqli_stmt_close($stmtDel);

    header("location: manage_tables.php?id=$res_id"); exit();
}
