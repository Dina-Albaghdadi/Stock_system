<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>الموردون — نظام المخزون</title>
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
        <h4>🚚 الموردون</h4>
        <a href="supplier_add.php" class="btn-add">+ إضافة مورد</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>اسم المورد</th>
                <th>الشخص المسؤول</th>
                <th>الهاتف</th>
                <th>البريد الإلكتروني</th>
                <th>العنوان</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($suppliers)): ?>
                <tr><td colspan="7" style="text-align:center;color:#999">لا يوجد موردون</td></tr>
            <?php else: ?>
                <?php foreach ($suppliers as $i => $s): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                    <td><?= htmlspecialchars($s['contact_person'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($s['phone'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($s['email'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($s['address'] ?? '—') ?></td>
                    <td>
                        <span class="<?= $s['status'] === 'فعال' ? 'status-active' : 'status-off' ?>">
                            <?= htmlspecialchars($s['status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>