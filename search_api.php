<?php
session_start();
include('server.php');

$q = isset($_GET['q']) ? trim($_GET['q']) : "";

if ($q === "") {
    $sql = "SELECT * FROM restaurants ORDER BY created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
} else {
    $sql = "SELECT * FROM restaurants
            WHERE name LIKE ?
               OR branchname LIKE ?
               OR category LIKE ?
            ORDER BY created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    $like = "%".$q."%";
    mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    echo "<p style='opacity:.8;'>ไม่พบร้านที่ค้นหา</p>";
    exit();
}

while($row = mysqli_fetch_assoc($result)) {

    $id = $row['restaurants_id'];
    $name = $row['name'];
    $branch = $row['branchname'];
    $desc = $row['description'];
    $cat = $row['category'];

    $open = substr($row['opentime'], 0, 5);
    $close= substr($row['closetime'], 0, 5);

    $img = $row['main_image'];
    $imgPath = "/Project_TableNow/uploads/" . $img;
    if(empty($img)){
        $imgPath = "/Project_TableNow/assets/img/default_rest.jpg";
    }

    ?>

    <a href="booking.php?restaurants_id=<?= $id ?>" class="restaurant-card">
        <div class="restaurant-thumb">
            <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($name) ?>">
        </div>

        <div class="restaurant-info">
            <h3 class="restaurant-name">
            <?= htmlspecialchars($name) ?>
            <?php if($branch){ ?>
                <span style="font-weight:400; opacity:.8;">
                (<?= htmlspecialchars($branch) ?>)
                </span>
            <?php } ?>
            </h3>

            <p class="restaurant-meta"><b>Category :</b> <?= htmlspecialchars($cat) ?></p>
            <p class="restaurant-meta"><b>Operating Hours :</b> <?= $open ?> - <?= $close ?></p>
            <p class="restaurant-desc"><?= htmlspecialchars($desc) ?></p>
        </div>
    </a>

<?php } ?>
