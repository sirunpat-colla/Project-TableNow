<?php
require('auth.php');
require('server.php');

require_login();

$username = current_username();

$stmtOwner = mysqli_prepare($conn,
    "SELECT * FROM restaurants WHERE username = ? ORDER BY restaurants_id DESC"
);
mysqli_stmt_bind_param($stmtOwner, "s", $username);
mysqli_stmt_execute($stmtOwner);
$result = mysqli_stmt_get_result($stmtOwner);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ร้านอาหารของฉัน - TableNow</title>
    <link rel="stylesheet" href="/Project_TableNow/assets/css/style.css">
    <style>
        .owner-container { max-width: 1200px; margin: 2rem auto; padding: 0 1.5rem 5rem; }

        .owner-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 28px; padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .owner-header h2 { color: var(--text); font-size: 1.6rem; font-weight: 700; margin: 0; }

        .shop-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px; margin-bottom: 60px;
        }

        .shop-card {
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 16px; overflow: hidden;
            display: flex; flex-direction: column;
            transition: transform .2s, border-color .2s, box-shadow .2s;
        }
        .shop-card:hover {
            transform: translateY(-4px);
            border-color: rgba(124,92,255,.45);
            box-shadow: 0 8px 32px rgba(124,92,255,.15);
        }

        .shop-img {
            width: 100%; height: 200px; object-fit: cover;
            background: rgba(255,255,255,.05);
        }
        .shop-img-placeholder {
            width: 100%; height: 200px;
            background: linear-gradient(135deg, rgba(124,92,255,.15) 0%, rgba(34,197,94,.08) 100%);
            display: flex; align-items: center; justify-content: center;
            font-size: 3rem;
        }

        .shop-content { padding: 18px; flex-grow: 1; display: flex; flex-direction: column; }

        .shop-name { font-size: 1.15rem; font-weight: 700; color: var(--text); margin-bottom: 6px; }

        .shop-meta { font-size: 0.88rem; color: var(--muted); margin-bottom: 14px; line-height: 1.6; }

        .shop-branch {
            display: inline-block; background: rgba(255,255,255,.07);
            padding: 2px 10px; border-radius: 999px; font-size: 0.8rem;
            color: var(--text); border: 1px solid rgba(255,255,255,.1); margin-bottom: 4px;
        }

        .shop-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto; }

        .btn-owner {
            flex: 1; text-align: center; padding: 9px 6px;
            border-radius: 10px; text-decoration: none; font-weight: 600;
            font-size: 0.85rem; transition: .2s; border: 1px solid transparent;
        }
        .btn-owner-purple {
            background: rgba(124,92,255,.15); color: #a78bfa;
            border-color: rgba(124,92,255,.3);
        }
        .btn-owner-purple:hover { background: rgba(124,92,255,.28); border-color: rgba(124,92,255,.6); }
        .btn-owner-gold {
            background: rgba(240,192,64,.1); color: #fbbf24;
            border-color: rgba(240,192,64,.3);
        }
        .btn-owner-gold:hover { background: rgba(240,192,64,.22); border-color: rgba(240,192,64,.6); }
        .btn-owner-muted {
            flex: 0 0 100%; background: rgba(255,255,255,.05);
            color: var(--muted); border-color: rgba(255,255,255,.08);
        }
        .btn-owner-muted:hover { background: rgba(255,255,255,.09); color: var(--text); }

        .fab-add {
            position: fixed; bottom: 40px; right: 40px;
            width: 60px; height: 60px;
            background: var(--brand, #7c5cff); color: #fff;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 30px; box-shadow: 0 4px 20px rgba(124,92,255,.5);
            text-decoration: none; transition: .2s; z-index: 1000;
        }
        .fab-add:hover { background: #6a4de8; transform: scale(1.1); }

        .empty-state {
            text-align: center; padding: 50px;
            background: rgba(255,255,255,.02); border-radius: 16px;
            border: 1px dashed rgba(255,255,255,.1);
            color: var(--muted); grid-column: 1 / -1;
        }
        .empty-state h3 { color: var(--text); margin-bottom: 8px; }

        .alert-success {
            background: rgba(34,197,94,.1); color: #4ade80;
            padding: 14px 18px; border-radius: 10px; margin-bottom: 24px;
            border: 1px solid rgba(34,197,94,.2); font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="owner-container">

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <div class="owner-header">
            <h2>🏪 ร้านอาหารของฉัน</h2>
        </div>

        <div class="shop-grid">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                <div class="shop-card">
                    <?php if (!empty($row['main_image'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($row['main_image']); ?>" class="shop-img" alt="รูปร้าน" loading="lazy">
                    <?php else: ?>
                        <div class="shop-img-placeholder">🍽️</div>
                    <?php endif; ?>

                    <div class="shop-content">
                        <div class="shop-name"><?php echo htmlspecialchars($row['name']); ?></div>

                        <div class="shop-meta">
                            <?php if($row['branchname']): ?>
                                <span class="shop-branch">📍 <?php echo htmlspecialchars($row['branchname']); ?></span><br>
                            <?php endif; ?>
                            ⏰ <?php echo substr($row['opentime'],0,5) . ' – ' . substr($row['closetime'],0,5); ?> น.
                        </div>

                        <div class="shop-actions">
                            <a href="manage_layout.php?restaurants_id=<?php echo $row['restaurants_id']; ?>" class="btn-owner btn-owner-purple">🪑 ผังร้าน</a>
                            <a href="owner_bookings.php?id=<?php echo $row['restaurants_id']; ?>" class="btn-owner btn-owner-gold">📄 รายการจอง</a>
                            <a href="edit_restaurant.php?id=<?php echo $row['restaurants_id']; ?>" class="btn-owner btn-owner-muted">⚙️ ตั้งค่าข้อมูลร้าน</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>คุณยังไม่มีร้านอาหาร</h3>
                    <p>กดปุ่ม + มุมขวาล่าง เพื่อเพิ่มร้านแรกของคุณ</p>
                </div>
            <?php endif; ?>
        </div>

        <a href="add_restaurant.php" class="fab-add">+</a>
    </div>

    <?php include('footer.php'); ?>
</body>
</html>
