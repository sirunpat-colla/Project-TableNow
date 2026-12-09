<?php
require('server.php');
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

if ($action === 'availability') {
    $rid  = intval($_GET['restaurants_id'] ?? 0);
    $from = $_GET['from'] ?? '';
    $to   = $_GET['to']   ?? '';

    if (!$rid || !$from || !$to) {
        echo json_encode(['availability' => []]); exit();
    }

    // Get latest published layout
    $stmtL = mysqli_prepare($conn,
        "SELECT layout_id FROM restaurant_layouts
         WHERE restaurants_id = ? AND status = 'published'
         ORDER BY version DESC LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtL, "i", $rid);
    mysqli_stmt_execute($stmtL);
    $layout = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
    mysqli_stmt_close($stmtL);

    if (!$layout) {
        echo json_encode(['availability' => []]); exit();
    }
    $layout_id = (int)$layout['layout_id'];

    // Get all table items in this layout
    $stmtT = mysqli_prepare($conn,
        "SELECT item_id, label FROM layout_items WHERE layout_id = ? AND type = 'table'"
    );
    mysqli_stmt_bind_param($stmtT, "i", $layout_id);
    mysqli_stmt_execute($stmtT);
    $resT = mysqli_stmt_get_result($stmtT);
    $tables = [];
    while ($t = mysqli_fetch_assoc($resT)) {
        $tables[(int)$t['item_id']] = $t['label'];
    }
    mysqli_stmt_close($stmtT);

    // Get busy item_ids overlapping the time window
    $stmtB = mysqli_prepare($conn,
        "SELECT DISTINCT item_id FROM reservations
         WHERE restaurants_id = ?
           AND status IN ('booked','confirmed')
           AND item_id IS NOT NULL
           AND booking_time < ?
           AND booking_end_time > ?"
    );
    mysqli_stmt_bind_param($stmtB, "iss", $rid, $to, $from);
    mysqli_stmt_execute($stmtB);
    $resB = mysqli_stmt_get_result($stmtB);
    $busy = [];
    while ($b = mysqli_fetch_assoc($resB)) {
        $busy[] = (int)$b['item_id'];
    }
    mysqli_stmt_close($stmtB);

    $availability = [];
    foreach ($tables as $item_id => $label) {
        $availability[$label] = !in_array($item_id, $busy);
    }

    echo json_encode(['availability' => $availability]); exit();
}

echo json_encode(['error' => 'invalid action']);
