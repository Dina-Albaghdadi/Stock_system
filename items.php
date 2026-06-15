<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$items = $pdo->query("
    SELECT i.*, c.name AS category_name,
           COALESCE(SUM(s.quantity), 0) AS total_qty
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.category_id
    LEFT JOIN stock s ON i.item_id = s.item_id
    GROUP BY i.item_id
    ORDER BY i.name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>الأصناف — نظام المخزون</title>
<link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
<style>
body { background:#f0f4f8; font-family:'Segoe UI',sans-serif; }
.navbar { background:#1F4E79; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; color:white; }
.navbar a { color:rgba(255,255,255,0.8); text-decoration:none; margin-right:1.5rem; }
.navbar a:hover { color:white; }
.main { padding:2rem; }
.page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; }
.page-header h4 { color:#1F4E79; margin:0; }
.btn-add { background:#1F4E79; color:white; padding:8px 20px; border-radius:8px; text-decoration:none; font-size:14px; }
table { background:white; border-radius:12px; overflow:hidden; width:100%; border-collapse:collapse; }
th { background:#1F4E79; color:white; padding:10px 14px; font-weight:500; }
td { padding:10px 14px; border-bottom:1px solid #f0f0f0; }
.status-active { background:#E2F0D9; color:#1E5631; padding:3px 10px; border-radius:20px; font-size:12px; }
.status-off    { background:#FDEBE5; color:#8B2500; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-low { background:#FDEBE5; color:#8B2500; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-ok  { background:#E2F0D9; color:#1E5631; padding:3px 10px; border-radius:20px; font-size:12px; }
a.edit-link { color:#2E75B6; text-decoration:none; font-size:13px; }
</style>
</head>
<body>
<div class="navbar">
    <strong>🏛️ بلدية غزة — نظام المخزون</strong>
    <div>
        <a href="dashboard.php">الرئيسية</a>
        <a href="warehouses.php">المخازن</a>
        <a href="items.php">الأصناف</a>
        <a href="transactions.php">الحركات</a>
        <a href="suppliers.php">الموردون</a>
        <a href="reports.php">التقارير</a>
        <a href="logout.php">خروج</a>
    </div>
</div>

<div class="main">
    <div class="page-header">
        <h4>📦 الأصناف</h4>
        <a href="item_add.php" class="btn-add">+ إضافة صنف</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>الكود</th>
                <th>اسم الصنف</th>
                <th>التصنيف</th>
                <th>الوحدة</th>
                <th>الرصيد الكلي</th>
                <th>الحد الأدنى</th>
                <th>الحالة</th>
                <th>إجراء</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($item['code']) ?></td>
                <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                <td><?= htmlspecialchars($item['category_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($item['unit']) ?></td>
                <td>
                    <?php if ($item['total_qty'] <= $item['min_stock']): ?>
                        <span class="badge-low"><?= $item['total_qty'] ?></span>
                    <?php else: ?>
                        <span class="badge-ok"><?= $item['total_qty'] ?></span>
                    <?php endif; ?>
                </td>
                <td><?= $item['min_stock'] ?></td>
                <td>
                    <span class="<?= $item['status'] === 'فعال' ? 'status-active' : 'status-off' ?>">
                        <?= htmlspecialchars($item['status']) ?>
                    </span>
                </td>
                <td><a href="item_edit.php?id=<?= $item['item_id'] ?>" class="edit-link">تعديل</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>