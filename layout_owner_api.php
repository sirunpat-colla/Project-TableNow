<?php
session_start();
require('server.php');
require('auth.php');

$action = $_GET['action'] ?? '';

function json_input() {
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function send_json($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function load_layout_items($conn, $layout_id) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM layout_items WHERE layout_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $layout_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['cells_json'] = json_decode($row['cells_json'], true);
        $items[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $items;
}

if ($action === 'load_published') {
    $rid = intval($_GET['restaurants_id'] ?? 0);
    if ($rid <= 0) {
        send_json(["layout" => null, "items" => []]);
    }

    $stmt = mysqli_prepare($conn, "SELECT * FROM restaurant_layouts WHERE restaurants_id = ? AND status = 'published' ORDER BY version DESC, layout_id DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $rid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $layout = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$layout) {
        send_json(["layout" => null, "items" => []]);
    }

    $layout['boundary_json'] = $layout['boundary_json'] ? json_decode($layout['boundary_json'], true) : null;
    send_json(["layout" => $layout, "items" => load_layout_items($conn, (int)$layout['layout_id'])]);
}

if ($action === 'load') {
    $restaurants_id = intval($_GET['restaurants_id'] ?? 0);
    require_restaurant_owner_json($conn, $restaurants_id);

    $stmt = mysqli_prepare($conn, "SELECT * FROM restaurant_layouts WHERE restaurants_id = ? ORDER BY CASE WHEN status = 'draft' THEN 0 ELSE 1 END, version DESC, layout_id DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $restaurants_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $layout = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$layout) {
        send_json(["layout" => null, "items" => []]);
    }

    $layout['boundary_json'] = $layout['boundary_json'] ? json_decode($layout['boundary_json'], true) : null;
    send_json(["layout" => $layout, "items" => load_layout_items($conn, (int)$layout['layout_id'])]);
}

if ($action === 'save_draft') {
    $data = json_input();
    $restaurants_id = intval($data['restaurants_id'] ?? 0);
    require_restaurant_owner_json($conn, $restaurants_id);

    $grid_rows = max(1, intval($data['grid_rows'] ?? 0));
    $grid_cols = max(1, intval($data['grid_cols'] ?? 0));
    $boundary = $data['boundary'] ?? null;
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
    $boundary_json = $boundary ? json_encode($boundary, JSON_UNESCAPED_UNICODE) : null;

    mysqli_begin_transaction($conn);
    try {
        $oldStmt = mysqli_prepare($conn, "SELECT layout_id FROM restaurant_layouts WHERE restaurants_id = ? AND status = 'draft' ORDER BY layout_id DESC LIMIT 1");
        mysqli_stmt_bind_param($oldStmt, "i", $restaurants_id);
        mysqli_stmt_execute($oldStmt);
        $oldResult = mysqli_stmt_get_result($oldStmt);
        $oldLayout = mysqli_fetch_assoc($oldResult);
        mysqli_stmt_close($oldStmt);

        if ($oldLayout) {
            $old_id = (int)$oldLayout['layout_id'];
            $delItems = mysqli_prepare($conn, "DELETE FROM layout_items WHERE layout_id = ?");
            mysqli_stmt_bind_param($delItems, "i", $old_id);
            mysqli_stmt_execute($delItems);
            mysqli_stmt_close($delItems);

            $delLayout = mysqli_prepare($conn, "DELETE FROM restaurant_layouts WHERE layout_id = ?");
            mysqli_stmt_bind_param($delLayout, "i", $old_id);
            mysqli_stmt_execute($delLayout);
            mysqli_stmt_close($delLayout);
        }

        $insertLayout = mysqli_prepare($conn, "INSERT INTO restaurant_layouts (restaurants_id, grid_rows, grid_cols, boundary_json, status) VALUES (?, ?, ?, ?, 'draft')");
        mysqli_stmt_bind_param($insertLayout, "iiis", $restaurants_id, $grid_rows, $grid_cols, $boundary_json);
        mysqli_stmt_execute($insertLayout);
        mysqli_stmt_close($insertLayout);
        $layout_id = mysqli_insert_id($conn);

        $insertItem = mysqli_prepare($conn, "INSERT INTO layout_items (layout_id, type, label, capacity, object_kind, cells_json) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($items as $it) {
            $type = (string)($it['type'] ?? 'table');
            $label = trim((string)($it['label'] ?? ''));
            $capacity = isset($it['capacity']) && $it['capacity'] !== '' ? intval($it['capacity']) : null;
            $object_kind = isset($it['object_kind']) ? (string)$it['object_kind'] : null;
            $cells_json = json_encode($it['cells'] ?? [], JSON_UNESCAPED_UNICODE);
            mysqli_stmt_bind_param($insertItem, "ississ", $layout_id, $type, $label, $capacity, $object_kind, $cells_json);
            mysqli_stmt_execute($insertItem);
        }
        mysqli_stmt_close($insertItem);

        mysqli_commit($conn);
        send_json(["ok" => true, "layout_id" => $layout_id]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        json_error("save_failed", 500);
    }
}

if ($action === 'publish') {
    $data = json_input();
    $restaurants_id = intval($data['restaurants_id'] ?? 0);
    require_restaurant_owner_json($conn, $restaurants_id);

    $draftStmt = mysqli_prepare($conn, "SELECT * FROM restaurant_layouts WHERE restaurants_id = ? AND status = 'draft' ORDER BY layout_id DESC LIMIT 1");
    mysqli_stmt_bind_param($draftStmt, "i", $restaurants_id);
    mysqli_stmt_execute($draftStmt);
    $draftResult = mysqli_stmt_get_result($draftStmt);
    $draft = mysqli_fetch_assoc($draftResult);
    mysqli_stmt_close($draftStmt);

    if (!$draft) {
        json_error("no draft", 400);
    }

    $versionStmt = mysqli_prepare($conn, "SELECT version FROM restaurant_layouts WHERE restaurants_id = ? AND status = 'published' ORDER BY version DESC LIMIT 1");
    mysqli_stmt_bind_param($versionStmt, "i", $restaurants_id);
    mysqli_stmt_execute($versionStmt);
    $versionResult = mysqli_stmt_get_result($versionStmt);
    $published = mysqli_fetch_assoc($versionResult);
    mysqli_stmt_close($versionStmt);
    $new_version = $published ? ((int)$published['version'] + 1) : 1;

    mysqli_begin_transaction($conn);
    try {
        $archive = mysqli_prepare($conn, "UPDATE restaurant_layouts SET status = 'archived' WHERE restaurants_id = ? AND status = 'published'");
        mysqli_stmt_bind_param($archive, "i", $restaurants_id);
        mysqli_stmt_execute($archive);
        mysqli_stmt_close($archive);

        $layout_id = (int)$draft['layout_id'];
        $publish = mysqli_prepare($conn, "UPDATE restaurant_layouts SET status = 'published', version = ? WHERE layout_id = ?");
        mysqli_stmt_bind_param($publish, "ii", $new_version, $layout_id);
        mysqli_stmt_execute($publish);
        mysqli_stmt_close($publish);

        mysqli_commit($conn);
        send_json(["ok" => true, "version" => $new_version, "layout_id" => $layout_id]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        json_error("publish_failed", 500);
    }
}

json_error("unknown action", 404);
?>