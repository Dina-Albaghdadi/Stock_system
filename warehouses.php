<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$warehouses = $pdo->query("
    SELECT w.*,
           COUNT(DISTINCT s.item_id) AS total_items
    FROM warehouses w
    LEFT JOIN stock s ON w.warehouse_id = s.warehouse_id
    GROUP BY w.warehouse_id
    ORDER BY w.name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>المخازن — نظام المخزون</title>
    <link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
    <style>
        body { background:#f0f4f8; font-family:'Segoe UI',sans-serif; }
        .navbar { background:#1F4E79; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; color:white; }
        .navbar a { color:rgba(255,255,255,0.8); text-decoration:none; margin-right:1.5rem; }
        .main { padding:2rem; }
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; }
        .page-header h4 { color:#1F4E79; margin:0; }
        .btn-add { background:#1F4E79; color:white; padding:8px 20px; border-radius:8px; text-decoration:none; font-size:14px; }
        table { background:white; border-radius:12px; overflow:hidden; width:100%; border-collapse:collapse; }
        th { background:#1F4E79; color:white; padding:10px 14px; font-weight:500; }
        td { padding:10px 14px; border-bottom:1px solid #f0f0f0; }
        .status-active  { background:#E2F0D9; color:#1E5631; padding:3px 10px; border-radius:20px; font-size:12px; }
        .status-closed  { background:#FDEBE5; color:#8B2500; padding:3px 10px; border-radius:20px; font-size:12px; }
    </style>
</head>
<body>
<div class="navbar">
    <strong>🏛️ بلدية غزة — نظام المخزون</strong>
    <div>
        <a href="dashboard.php">الرئيسية</a>
        <a href="items.php">الأصناف</a>
        <a href="transactions.php">الحركات</a>
        <a href="logout.php">خروج</a>
    </div>
</div>

<div class="main">
    <div class="page-header">
        <h4>🏭 المخازن</h4>
        <a href="warehouse_add.php" class="btn-add">+ إضافة مخزن</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>اسم المخزن</th>
                <th>الموقع</th>
                <th>النوع</th>
                <th>المسؤول</th>
                <th>الهاتف</th>
                <th>عدد الأصناف</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($warehouses as $i => $w): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><strong><?= htmlspecialchars($w['name']) ?></strong></td>
                <td><?= htmlspecialchars($w['location']) ?></td>
                <td><?= htmlspecialchars($w['type']) ?></td>
                <td><?= htmlspecialchars($w['manager_name']) ?></td>
                <td><?= htmlspecialchars($w['phone']) ?></td>
                <td><?= $w['total_items'] ?></td>
                <td>
                    <span class="<?= $w['status'] === 'فعال' ? 'status-active' : 'status-closed' ?>">
                        <?= htmlspecialchars($w['status']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>@