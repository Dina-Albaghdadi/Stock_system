<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$warehouses = $pdo->query("SELECT warehouse_id, name FROM warehouses WHERE status='فعال' ORDER BY name")->fetchAll();
$items      = $pdo->query("SELECT item_id, code, name, unit FROM items WHERE status='فعال' ORDER BY name")->fetchAll();
$suppliers  = $pdo->query("SELECT supplier_id, name FROM suppliers WHERE status='فعال' ORDER BY name")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type         = $_POST['type'] ?? '';
    $warehouse_id = $_POST['warehouse_id'] ?? '';
    $item_id      = $_POST['item_id'] ?? '';
    $supplier_id  = $_POST['supplier_id'] ?: null;
    $quantity     = (float)($_POST['quantity'] ?? 0);
    $unit_cost    = (float)($_POST['unit_cost'] ?? 0);
    $reference_no = trim($_POST['reference_no'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');

    if (empty($type) || empty($warehouse_id) || empty($item_id) || $quantity <= 0) {
        $error = 'الرجاء تعبئة جميع الحقول المطلوبة والتأكد أن الكمية أكبر من صفر';
    } else {

        // فحص الرصيد المتاح للحركات السالبة
        if (in_array($type, ['صادر', 'تسوية_نقص', 'إتلاف'])) {
            $stmt = $pdo->prepare("SELECT quantity FROM stock WHERE warehouse_id = ? AND item_id = ?");
            $stmt->execute([$warehouse_id, $item_id]);
            $available = $stmt->fetchColumn();
            $available = $available === false ? 0 : (float)$available;

            if ($quantity > $available) {
                $error = "الكمية المطلوبة ($quantity) أكبر من الرصيد المتاح ($available)";
            }
        }

        if (empty($error)) {
            // توليد رقم الحركة TXN-YYYY-NNNNN
            $year = date('Y');
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE YEAR(created_at) = ?");
            $stmt->execute([$year]);
            $count = (int)$stmt->fetchColumn() + 1;
            $transaction_no = 'TXN-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare("
                INSERT INTO transactions
                (transaction_no, type, warehouse_id, item_id, supplier_id, quantity, unit_cost, reference_no, notes, created_by, status)
                VALUES (?,?,?,?,?,?,?,?,?,?, 'معتمدة')
            ");
            $stmt->execute([
                $transaction_no, $type, $warehouse_id, $item_id, $supplier_id,
                $quantity, $unit_cost, $reference_no, $notes, $_SESSION['user_id']
            ]);

            header('Location: transactions.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل حركة — نظام المخزون</title>
<link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
<style>
body { background:#f0f4f8; font-family:'Segoe UI',sans-serif; }
.navbar { background:#1F4E79; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; color:white; }
.navbar a { color:rgba(255,255,255,0.8); text-decoration:none; margin-right:1.5rem; }
.navbar a:hover { color:white; }
.main { padding:2rem; }
.form-card { background:white; border-radius:12px; padding:2rem; max-width:650px; box-shadow:0 2px 12px rgba(0,0,0,0.06); }
.form-card h4 { color:#1F4E79; margin-bottom:1.5rem; }
.btn-save { background:#1F4E79; color:white; padding:8px 24px; border-radius:8px; border:none; font-size:14px; }
.btn-cancel { background:#eee; color:#333; padding:8px 20px; border-radius:8px; text-decoration:none; font-size:14px; margin-right:8px; }
.row-2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
#supplier-field { display:none; }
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
    <div class="form-card">
        <h4>تسجيل حركة مخزونية جديدة</h4>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">نوع الحركة *</label>
                    <select name="type" id="type" class="form-select" required onchange="toggleSupplier()">
                        <option value="">— اختر —</option>
                        <option value="وارد">وارد</option>
                        <option value="صادر">صادر</option>
                        <option value="تسوية_زيادة">تسوية زيادة</option>
                        <option value="تسوية_نقص">تسوية نقص</option>
                        <option value="إتلاف">إتلاف</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">المخزن *</label>
                    <select name="warehouse_id" class="form-select" required>
                        <option value="">— اختر —</option>
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?= $w['warehouse_id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">الصنف *</label>
                <select name="item_id" class="form-select" required>
                    <option value="">— اختر —</option>
                    <?php foreach ($items as $it): ?>
                        <option value="<?= $it['item_id'] ?>">
                            <?= htmlspecialchars($it['code']) ?> — <?= htmlspecialchars($it['name']) ?> (<?= htmlspecialchars($it['unit']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3" id="supplier-field">
                <label class="form-label">المورد</label>
                <select name="supplier_id" class="form-select">
                    <option value="">— بدون —</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['supplier_id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">الكمية *</label>
                    <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" required>
                </div>
                <div>
                    <label class="form-label">سعر الوحدة</label>
                    <input type="number" step="0.01" min="0" name="unit_cost" class="form-control" value="0">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">رقم المرجع (فاتورة / أمر شراء)</label>
                <input type="text" name="reference_no" class="form-control">
            </div>

            <div class="mb-4">
                <label class="form-label">ملاحظات</label>
                <textarea name="notes" class="form-control" rows="2"></textarea>
            </div>

            <a href="transactions.php" class="btn-cancel">رجوع</a>
            <button type="submit" class="btn-save">حفظ الحركة</button>
        </form>
    </div>
</div>

<script>
function toggleSupplier() {
    const type = document.getElementById('type').value;
    const field = document.getElementById('supplier-field');
    field.style.display = (type === 'وارد') ? 'block' : 'none';
}
</script>
</body>
</html>