<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("SELECT * FROM warehouses WHERE warehouse_id = ?");
$stmt->execute([$id]);
$warehouse = $stmt->fetch();

if (!$warehouse) {
    header('Location: warehouses.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete'])) {
        try {
            $pdo->prepare("DELETE FROM warehouses WHERE warehouse_id = ?")->execute([$id]);
            header('Location: warehouses.php');
            exit;
        } catch (PDOException $e) {
            $error = 'لا يمكن حذف هذا المخزن لوجود بيانات مرتبطة به (مخزون أو حركات)';
        }
    } else {
        $name         = trim($_POST['name'] ?? '');
        $location     = trim($_POST['location'] ?? '');
        $type         = $_POST['type'] ?? 'عام';
        $manager_name = trim($_POST['manager_name'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');
        $capacity     = $_POST['capacity'] ?? 0;
        $status       = $_POST['status'] ?? 'فعال';

        if (empty($name)) {
            $error = 'اسم المخزن مطلوب';
        } else {
            $stmt = $pdo->prepare("UPDATE warehouses SET name=?, location=?, type=?, manager_name=?, phone=?, capacity=?, status=? WHERE warehouse_id=?");
            $stmt->execute([$name, $location, $type, $manager_name, $phone, $capacity ?: 0, $status, $id]);
            header('Location: warehouses.php');
            exit;
        }
    }

    // إعادة تحميل البيانات بعد محاولة فاشلة
    $stmt = $pdo->prepare("SELECT * FROM warehouses WHERE warehouse_id = ?");
    $stmt->execute([$id]);
    $warehouse = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تعديل مخزن — نظام المخزون</title>
<link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
<style>
body { background:#f0f4f8; font-family:'Segoe UI',sans-serif; }
.navbar { background:#1F4E79; padding:1rem 2rem; display:flex; justify-content:space-between; align-items:center; color:white; }
.navbar a { color:rgba(255,255,255,0.8); text-decoration:none; margin-right:1.5rem; }
.navbar a:hover { color:white; }
.main { padding:2rem; }
.form-card { background:white; border-radius:12px; padding:2rem; max-width:600px; box-shadow:0 2px 12px rgba(0,0,0,0.06); }
.form-card h4 { color:#1F4E79; margin-bottom:1.5rem; }
.btn-save { background:#1F4E79; color:white; padding:8px 24px; border-radius:8px; border:none; font-size:14px; }
.btn-delete { background:#E74C3C; color:white; padding:8px 24px; border-radius:8px; border:none; font-size:14px; float:left; }
.btn-cancel { background:#eee; color:#333; padding:8px 20px; border-radius:8px; text-decoration:none; font-size:14px; margin-right:8px; }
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
        <h4>تعديل مخزن: <?= htmlspecialchars($warehouse['name']) ?></h4>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">اسم المخزن *</label>
                <input type="text" name="name" class="form-control" required
                       value="<?= htmlspecialchars($warehouse['name']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">الموقع</label>
                <input type="text" name="location" class="form-control"
                       value="<?= htmlspecialchars($warehouse['location'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">النوع</label>
                <select name="type" class="form-select">
                    <?php foreach (['عام','متخصص','بارد','مؤقت'] as $t): ?>
                        <option value="<?= $t ?>" <?= $warehouse['type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">اسم المسؤول</label>
                <input type="text" name="manager_name" class="form-control"
                       value="<?= htmlspecialchars($warehouse['manager_name'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">رقم الهاتف</label>
                <input type="text" name="phone" class="form-control"
                       value="<?= htmlspecialchars($warehouse['phone'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">السعة (م³)</label>
                <input type="number" step="0.01" name="capacity" class="form-control"
                       value="<?= htmlspecialchars($warehouse['capacity'] ?? 0) ?>">
            </div>
            <div class="mb-4">
                <label class="form-label">الحالة</label>
                <select name="status" class="form-select">
                    <?php foreach (['فعال','مغلق','صيانة'] as $s): ?>
                        <option value="<?= $s ?>" <?= $warehouse['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="delete" value="1" class="btn-delete"
                    onclick="return confirm('هل أنت متأكد من حذف هذا المخزن؟')">حذف</button>
            <a href="warehouses.php" class="btn-cancel">رجوع</a>
            <button type="submit" class="btn-save">حفظ التعديلات</button>
        </form>
    </div>
</div>
</body>
</html>