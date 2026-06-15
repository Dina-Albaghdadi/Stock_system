<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

// فلاتر اختيارية
$warehouse_id = $_GET['warehouse_id'] ?? '';
$type         = $_GET['type'] ?? '';

$sql = "
    SELECT t.*, i.name AS item_name, w.name AS warehouse_name, u.full_name AS user_name
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    JOIN warehouses w ON t.warehouse_id = w.warehouse_id
    JOIN users u ON t.created_by = u.user_id
    WHERE 1=1
";
$params = [];

if ($warehouse_id !== '') {
    $sql .= " AND t.warehouse_id = ?";
    $params[] = $warehouse_id;
}
if ($type !== '') {
    $sql .= " AND t.type = ?";
    $params[] = $type;
}

$sql .= " ORDER BY t.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$warehouses = $pdo->query("SELECT warehouse_id, name FROM warehouses ORDER BY name")->fetchAll();

$typeBadges = [
    'وارد'         => 'badge-in',
    'صادر'         => 'badge-out',
    'تسوية_زيادة'  => 'badge-adjust-up',
    'تسوية_نقص'    => 'badge-adjust-down',
    'إتلاف'        => 'badge-disposal',
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>الحركات — نظام المخزون</title>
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
.filters { background:white; border-radius:12px; padding:1rem 1.5rem; margin-bottom:1rem; display:flex; gap:1rem; align-items:end; }
table { background:white; border-radius:12px; overflow:hidden; width:100%; border-collapse:collapse; }
th { background:#1F4E79; color:white; padding:10px 14px; font-weight:500; }
td { padding:10px 14px; border-bottom:1px solid #f0f0f0; }
.badge-in          { background:#E2F0D9; color:#1E5631; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-out         { background:#FDEBE5; color:#8B2500; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-adjust-up   { background:#D6E4F0; color:#1F4E79; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-adjust-down { background:#FFF2CC; color:#7D4E00; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-disposal    { background:#EEE8F9; color:#3C2A6B; padding:3px 10px; border-radius:20px; font-size:12px; }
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
        <h4>🔄 حركات المخزون</h4>
        <a href="transaction_add.php" class="btn-add">+ تسجيل حركة جديدة</a>
    </div>

    <form method="GET" class="filters">
        <div>
            <label class="form-label">المخزن</label>
            <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
                <option value="">الكل</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['warehouse_id'] ?>" <?= $warehouse_id == $w['warehouse_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">النوع</label>
            <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="">الكل</option>
                <?php foreach (array_keys($typeBadges) as $t): ?>
                    <option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($warehouse_id !== '' || $type !== ''): ?>
            <a href="transactions.php" class="btn-cancel" style="background:#eee;color:#333;padding:8px 16px;border-radius:8px;text-decoration:none;font-size:14px">إزالة الفلاتر</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>رقم الحركة</th>
                <th>النوع</th>
                <th>الصنف</th>
                <th>المخزن</th>
                <th>الكمية</th>
                <th>سعر الوحدة</th>
                <th>الإجمالي</th>
                <th>بواسطة</th>
                <th>التاريخ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr><td colspan="9" style="text-align:center;color:#999">لا توجد حركات</td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?= htmlspecialchars($t['transaction_no']) ?></td>
                    <td><span class="<?= $typeBadges[$t['type']] ?? '' ?>"><?= htmlspecialchars($t['type']) ?></span></td>
                    <td><?= htmlspecialchars($t['item_name']) ?></td>
                    <td><?= htmlspecialchars($t['warehouse_name']) ?></td>
                    <td><?= $t['quantity'] ?></td>
                    <td><?= number_format($t['unit_cost'], 2) ?></td>
                    <td><?= number_format($t['total_cost'], 2) ?></td>
                    <td><?= htmlspecialchars($t['user_name']) ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($t['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>