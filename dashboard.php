<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

// إحصائيات سريعة
$totalWarehouses = $pdo->query("SELECT COUNT(*) FROM warehouses WHERE status='فعال'")->fetchColumn();
$totalItems      = $pdo->query("SELECT COUNT(*) FROM items WHERE status='فعال'")->fetchColumn();
$totalSuppliers  = $pdo->query("SELECT COUNT(*) FROM suppliers WHERE status='فعال'")->fetchColumn();
$lowStock        = $pdo->query("SELECT COUNT(*) FROM v_stock_full WHERE stock_status != 'طبيعي'")->fetchColumn();
$lastTransactions = $pdo->query("
    SELECT t.transaction_no, t.type, t.quantity, i.name AS item_name,
           w.name AS warehouse_name, t.created_at
    FROM transactions t
    JOIN items i ON t.item_id = i.item_id
    JOIN warehouses w ON t.warehouse_id = w.warehouse_id
    ORDER BY t.created_at DESC LIMIT 5
")->fetchAll();

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة التحكم — نظام المخزون</title>
    <link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
    <style>
        body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }
        .navbar {
            background: #1F4E79;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }
        .navbar a { color: rgba(255,255,255,0.8); text-decoration: none; margin-right: 1.5rem; }
        .navbar a:hover { color: white; }
        .main { padding: 2rem; }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            margin-bottom: 1rem;
        }
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1F4E79;
        }
        .stat-card .label { color: #666; font-size: 0.9rem; margin-top: 4px; }
        .stat-card.warning .number { color: #E74C3C; }
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1F4E79;
            margin: 1.5rem 0 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #D6E4F0;
        }
        table { background: white; border-radius: 12px; overflow: hidden; width: 100%; }
        th { background: #1F4E79; color: white; padding: 10px 14px; font-weight: 500; }
        td { padding: 10px 14px; border-bottom: 1px solid #f0f0f0; }
        .badge-in  { background: #E2F0D9; color: #1E5631; padding: 3px 10px; border-radius: 20px; font-size: 12px; }
        .badge-out { background: #FDEBE5; color: #8B2500; padding: 3px 10px; border-radius: 20px; font-size: 12px; }
    </style>
</head>
<body>

<div class="navbar">
    <div>
        <strong>🏛️ بلدية غزة — نظام المخزون</strong>
    </div>
    <div>
        <a href="warehouses.php">المخازن</a>
        <a href="items.php">الأصناف</a>
        <a href="transactions.php">الحركات</a>
        <a href="reports.php">التقارير</a>
        <span style="color:rgba(255,255,255,0.5);margin-right:1rem">|</span>
        <span><?= htmlspecialchars($user['name']) ?></span>
        <a href="logout.php" style="margin-right:1rem">خروج</a>
    </div>
</div>

<div class="main">
    <h4 style="color:#1F4E79;margin-bottom:1.5rem">لوحة التحكم</h4>

    <div class="row">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="number"><?= $totalWarehouses ?></div>
                <div class="label">🏭 المخازن الفعالة</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="number"><?= $totalItems ?></div>
                <div class="label">📦 الأصناف المسجلة</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="number"><?= $totalSuppliers ?></div>
                <div class="label">🚚 الموردون</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card warning">
                <div class="number"><?= $lowStock ?></div>
                <div class="label">⚠️ أصناف تحت الحد الأدنى</div>
            </div>
        </div>
    </div>

    <div class="section-title">آخر الحركات</div>
    <table>
        <thead>
            <tr>
                <th>رقم الحركة</th>
                <th>النوع</th>
                <th>الصنف</th>
                <th>المخزن</th>
                <th>الكمية</th>
                <th>التاريخ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($lastTransactions)): ?>
                <tr><td colspan="6" style="text-align:center;color:#999">لا توجد حركات بعد</td></tr>
            <?php else: ?>
                <?php foreach ($lastTransactions as $t): ?>
                <tr>
                    <td><?= htmlspecialchars($t['transaction_no']) ?></td>
                    <td>
                        <span class="<?= $t['type'] === 'وارد' ? 'badge-in' : 'badge-out' ?>">
                            <?= htmlspecialchars($t['type']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($t['item_name']) ?></td>
                    <td><?= htmlspecialchars($t['warehouse_name']) ?></td>
                    <td><?= $t['quantity'] ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($t['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>