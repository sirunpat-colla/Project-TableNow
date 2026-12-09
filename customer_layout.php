<?php
session_start();
require('server.php');

if (!isset($_GET['restaurants_id'])) {
  header('location: search.php'); exit();
}
$restaurants_id = intval($_GET['restaurants_id']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>เลือกโต๊ะ</title>

<link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
<link rel="stylesheet" href="/Project_TableNow/assets/css/manage_layout.css">
<link rel="stylesheet" href="/Project_TableNow/assets/css/customer_layout.css"><!-- เพิ่ม file นี้ -->

</head>
<body>
<?php include('header.php'); ?>

<div class="layout-page">
  <header class="topbar">
    <h2>เลือกโต๊ะ</h2>
    <div class="toolbar">
      <!-- customer ไม่มีปุ่มวาด/แก้ -->
      <div class="toolbar-spacer"></div>
      <label class="time-label">เวลา</label>
      <input id="timeFrom" type="time">
      <input id="timeTo" type="time">
      <button id="btn-check">เช็คโต๊ะว่าง</button>
    </div>
  </header>

  <main class="workspace">
    <section class="canvas">
      <div class="grid-wrap">
        <div id="grid" class="grid">
          <svg id="boundaryLines" class="boundary-lines"></svg>
          <div id="overlays" class="item-overlays"></div>
        </div>
      </div>
      <div class="hint" id="hint"></div>
    </section>

    <aside class="inspector">
      <div class="panel-header">
        <h3>รายละเอียดโต๊ะ</h3>
        <p class="muted">คลิกโต๊ะเพื่อดูและจอง</p>
      </div>

      <div id="tableInfo" class="panel-body" style="display:none;"></div>

      <div class="panel-empty" id="panelEmpty">
        ยังไม่ได้เลือกโต๊ะ
      </div>

      <button id="btn-book" class="btn-success" style="display:none;margin:16px;">
        จองโต๊ะนี้
      </button>
    </aside>
  </main>
</div>

<script>
  const restaurantsId = <?= $restaurants_id ?>;
</script>
<script src="/Project_TableNow/assets/Javascript/customer_layout.js"></script>

<?php include('footer.php'); ?>
</body>
</html>
