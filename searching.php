<?php
session_start();
include('server.php');
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search Restaurant</title>
  <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
  <link rel="stylesheet" href="/Project_TableNow/assets/css/search.css">
</head>
<body>

<?php include('header.php'); ?>

<div class="searching-input">
  <div class="container-input">
    <!-- ไม่ต้อง form ก็ได้ เพราะเราจะ live search -->
    <input 
      type="text"
      id="searchInput"
      placeholder="ค้นหาร้านอาหาร"
      class="input"
      autocomplete="off"
    >

    <svg fill="#000000" width="20px" height="20px" viewBox="0 0 1920 1920"
      xmlns="http://www.w3.org/2000/svg">
      <path d="M790.588 1468.235c-373.722 0-677.647-303.924-677.647-677.647 0-373.722 303.925-677.647 677.647-677.647 373.723 0 677.647 303.925 677.647 677.647 0 373.723-303.924 677.647-677.647 677.647Zm596.781-160.715c120.396-138.692 193.807-319.285 193.807-516.932C1581.176 354.748 1226.428 0 790.588 0S0 354.748 0 790.588s354.748 790.588 790.588 790.588c197.647 0 378.24-73.411 516.932-193.807l516.028 516.142 79.963-79.963-516.142-516.028Z"/>
    </svg>
  </div>
</div>

<!-- ตรงนี้เป็นกล่องผลลัพธ์ -->
<div id="results" class="results-grid"></div>

<?php include('footer.php'); ?>

<script>
  const input = document.getElementById("searchInput");
  const resultsBox = document.getElementById("results");

  let timer = null;

  input.addEventListener("keyup", () => {
    clearTimeout(timer);

    // debounce 300ms กันยิงรัว
    timer = setTimeout(() => {
      const q = input.value.trim();

      fetch("search_api.php?q=" + encodeURIComponent(q))
        .then(res => res.text())
        .then(html => {
          resultsBox.innerHTML = html;
        })
        .catch(err => {
          console.error(err);
          resultsBox.innerHTML = "<p style='opacity:.7'>เกิดข้อผิดพลาด</p>";
        });

    }, 300);
  });

  // โหลดร้านทั้งหมดตอนเปิดหน้า
  window.addEventListener("load", () => {
    fetch("search_api.php?q=")
      .then(res => res.text())
      .then(html => resultsBox.innerHTML = html);
  });
</script>

</body>
</html>
