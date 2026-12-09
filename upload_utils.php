<?php
function save_uploaded_image($file, $prefix, &$errors, $required = false, $maxBytes = 5242880) {
    if (!isset($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            $errors[] = "กรุณาอัปโหลดรูปภาพ";
        }
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "อัปโหลดรูปภาพไม่สำเร็จ";
        return null;
    }

    if ($file['size'] > $maxBytes) {
        $errors[] = "รูปภาพต้องมีขนาดไม่เกิน 5MB";
        return null;
    }

    $info = @getimagesize($file['tmp_name']);
    if (!$info || empty($info['mime'])) {
        $errors[] = "ไฟล์ที่อัปโหลดไม่ใช่รูปภาพที่ถูกต้อง";
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png'
    ];

    if (!isset($allowed[$info['mime']])) {
        $errors[] = "รองรับเฉพาะไฟล์ JPG หรือ PNG";
        return null;
    }

    $uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }

    $newName = uniqid($prefix, true) . '.' . $allowed[$info['mime']];
    $targetPath = $uploadsDir . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $errors[] = "ไม่สามารถบันทึกรูปภาพได้";
        return null;
    }

    return $newName;
}
?>