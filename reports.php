<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$warehouse_id = $_GET['warehouse_id'] ?? '';
$stock_status = $_GET['stock_status'] ?? '';

$sql = "SELECT * FROM v_stock_full WHERE 1=1";
$params = [];

if ($warehouse_id !== '') {
    $sql .= " AND warehouse_name = (SELECT name FROM warehouses WHERE warehouse_id = ?)";
    $params[] = $warehouse_id;
}
if ($stock_status !== '') {
    $sql .= " AND stock_status = ?";
    $params[] = $stock_status;
}
$sql .= " ORDER BY warehouse_name, item_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$warehouses = $pdo->query("SELECT warehouse_id, name FROM warehouses ORDER BY name")->fetchAll();

$totalValue = 0;
foreach ($rows as $r) { $totalValue += $r['total_value']; }

$statusBadges = [
    'طبيعي'           => 'badge-ok',
    'يحتاج طلب'       => 'badge-reorder',
    'تحت الحد الأدنى' => 'badge-low',
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>التقارير — نظام المخزون</title>
<link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
<style>
body { background:#f0f4f8; font-family:'Segoe UI',sans-serif; }
.navbar { background:#1F4E79; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; color:white; }
.navbar a { color:rgba(255,255,255,0.8); text-decoration:none; margin-right:1.5rem; }
.navbar a:hover { color:white; }
.main { padding:2rem; }
.page-header h4 { color:#1F4E79; margin:0 0 1rem; }
.filters { background:white; border-radius:12px; padding:1rem 1.5rem; margin-bottom:1rem; display:flex; gap:1rem; align-items:end; }
.summary-card { background:white; border-radius:12px; padding:1.25rem 1.5rem; margin-bottom:1rem; display:flex; justify-content:space-between; align-items:center; }
.summary-card .label { color:#666; font-size:14px; }
.summary-card .value { color:#1F4E79; font-size:1.6rem; font-weight:700; }
table { background:white; border-radius:12px; overflow:hidden; width:100%; border-collapse:collapse; }
th { background:#1F4E79; color:white; padding:10px 14px; font-weight:500; }
td { padding:10px 14px; border-bottom:1px solid #f0f0f0; }
.badge-ok      { background:#E2F0D9; color:#1E5631; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-reorder { background:#FFF2CC; color:#7D4E00; padding:3px 10px; border-radius:20px; font-size:12px; }
.badge-low     { background:#FDEBE5; color:#8B2500; padding:3px 10px; border-radius:20px; font-size:12px; }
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
        <h4>📊 تقرير الرصيد الحالي</h4>
    </div>

    <form method="GET" class="filters">
        <div>
            <label class="form-label">المخزن</label>
            <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
                <option value="">جميع المخازن</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['warehouse_id'] ?>" <?= $warehouse_id == $w['warehouse_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($w['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">حالة المخزون</label>
            <select name="stock_status" class="form-select" onchange="this.form.submit()">
                <option value="">الكل</option>
                <option value="طبيعي" <?= $stock_status === 'طبيعي' ? 'selected' : '' ?>>طبيعي</option>
                <option value="يحتاج طلب" <?= $stock_status === 'يحتاج طلب' ? 'selected' : '' ?>>يحتاج طلب</option>
                <option value="تحت الحد الأدنى" <?= $stock_status === 'تحت الحد الأدنى' ? 'selected' : '' ?>>تحت الحد الأدنى</option>
            </select>
        </div>
        <?php if ($warehouse_id !== '' || $stock_status !== ''): ?>
            <a href="reports.php" style="background:#eee;color:#333;padding:8px 16px;border-radius:8px;text-decoration:none;font-size:14px">إزالة الفلاتر</a>
        <?php endif; ?>
    </form>

    <div class="summary-card">
        <span class="label">إجمالي عدد السجلات: <?= count($rows) ?></span>
        <span class="value">القيمة الإجمالية: <?= number_format($totalValue, 2) ?> ₪</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>المخزن</th>
                <th>الكود</th>
                <th>الصنف</th>
                <th>التصنيف</th>
                <th>المتاح</th>
                <th>المحجوز</th>
                <th>الصافي</th>
                <th>الوحدة</th>
                <th>سعر الوحدة</th>
                <th>القيمة الإجمالية</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="11" style="text-align:center;color:#999">لا توجد بيانات</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['warehouse_name']) ?></td>
                    <td><?= htmlspecialchars($r['item_code']) ?></td>
                    <td><?= htmlspecialchars($r['item_name']) ?></td>
                    <td><?= htmlspecialchars($r['category'] ?? '—') ?></td>
                    <td><?= $r['qty_available'] ?></td>
                    <td><?= $r['reserved_qty'] ?></td>
                    <td><?= $r['qty_free'] ?></td>
                    <td><?= htmlspecialchars($r['unit']) ?></td>
                    <td><?= number_format($r['unit_cost'], 2) ?></td>
                    <td><?= number_format($r['total_value'], 2) ?></td>
                    <td><span class="<?= $statusBadges[$r['stock_status']] ?? '' ?>"><?= htmlspecialchars($r['stock_status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>