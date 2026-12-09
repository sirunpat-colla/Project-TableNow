<?php
require('auth.php');
require('server.php');

require_login();
if (!isset($_GET['restaurants_id'])) {
  header('location: owner.php'); exit();
}
$restaurants_id = intval($_GET['restaurants_id']);

// เปิดหน้าสร้างผังได้เฉพาะเจ้าของร้านนี้ (API ฝั่ง layout_owner_api.php ก็เช็กซ้ำอีกชั้น)
require_restaurant_owner($conn, $restaurants_id);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>สร้างแพลนร้าน</title>
<link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
<link rel="stylesheet" href="/Project_TableNow/assets/css/manage_layout.css">
</head>
<body>
<?php include('header.php'); ?>

<div class="layout-page">
  <header class="topbar">
    <h2>สร้างแพลนร้าน (Owner)</h2>
    <div class="toolbar">
      <button id="mode-boundary">วาดขอบร้าน</button>
      <button id="boundary-undo" type="button">Undo</button>
      <button id="boundary-reset" type="button">Reset</button>
      <button id="mode-table" class="active">โต๊ะ</button>
      <button id="mode-object">ออฟเจกต์</button>
      <button id="mode-erase">ลบ</button>
      <div class="toolbar-spacer"></div>
      <button id="btn-save" class="btn-primary">Save Draft</button>
      <button id="btn-publish" class="btn-success">Publish</button>
    </div>
  </header>

  <main class="workspace">
    <section class="canvas">
      <div class="grid-wrap">
  <div id="grid" class="grid">
      
      <!-- SVG สำหรับเส้น boundary -->
      <svg id="boundaryLines" class="boundary-lines"></svg>

      <!-- Overlay ของโต๊ะ/ออบเจกต์ -->
      <div id="overlays" class="item-overlays"></div>

  </div>
</div>

      <div class="hint" id="hint"></div>
    </section>

    <aside class="inspector">
      <div class="panel-header">
        <h3>รายละเอียด</h3>
        <p class="muted">คลิกช่องเพื่อวาง หรือคลิกของเดิมเพื่อแก้ไข</p>
      </div>

      <form id="itemForm" class="panel-body" onsubmit="return false;">
        <input type="hidden" id="editIndex" value="-1">

        <div class="field">
          <label>ประเภท</label>
          <input id="fType" type="text" disabled value="table">
        </div>

        <div class="field">
          <label>ชื่อ</label>
          <input id="fLabel" type="text" placeholder="เช่น A1 / เสา1">
        </div>

        <div class="field" id="capField">
          <label>จำนวนที่นั่ง</label>
          <input id="fCapacity" type="number" min="1" placeholder="เช่น 4">
        </div>

        <div class="field" id="kindField" style="display:none;">
          <label>ชนิดออฟเจกต์</label>
          <select id="fKind">
            <option value="pillar">เสา</option>
            <option value="tv">ทีวี</option>
            <option value="counter">เคาน์เตอร์</option>
            <option value="door">ประตู</option>
            <option value="wc">ห้องน้ำ</option>
            <option value="other">อื่น ๆ</option>
          </select>
        </div>

        <div class="field">
          <label>ตำแหน่งช่อง (cells)</label>
          <div id="fCells" class="cells-chip muted">—</div>
        </div>

        <div class="panel-actions">
          <button id="btn-apply" class="btn-primary">ยืนยัน / อัปเดต</button>
          <button id="btn-cancel" class="btn-ghost" type="button">ยกเลิก</button>
          <button id="btn-delete" class="btn-danger" type="button" style="margin-left:auto;">ลบไอเท็มนี้</button>
        </div>
      </form>

      <div class="panel-empty" id="panelEmpty">
        ยังไม่ได้เลือกอะไร
      </div>
    </aside>
  </main>
</div>


<script>
  const restaurantsId = <?= $restaurants_id ?>;
</script>
<script src="/Project_TableNow/assets/Javascript/manage_layout.js"></script>


<?php include('footer.php'); ?>
</body>
</html>
