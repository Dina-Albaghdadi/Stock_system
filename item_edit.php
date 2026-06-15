<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("SELECT * FROM items WHERE item_id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: items.php');
    exit;
}

$categories = $pdo->query("SELECT category_id, name, parent_id FROM categories ORDER BY parent_id IS NULL DESC, name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete'])) {
        try {
            $pdo->prepare("DELETE FROM items WHERE item_id = ?")->execute([$id]);
            header('Location: items.php');
            exit;
        } catch (PDOException $e) {
            $error = 'لا يمكن حذف هذا الصنف لوجود بيانات مرتبطة به (مخزون أو حركات)';
        }
    } else {
        $code          = trim($_POST['code'] ?? '');
        $name          = trim($_POST['name'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $category_id   = $_POST['category_id'] ?: null;
        $unit          = trim($_POST['unit'] ?? 'قطعة');
        $min_stock     = $_POST['min_stock'] ?? 0;
        $max_stock     = $_POST['max_stock'] ?? 0;
        $reorder_level = $_POST['reorder_level'] ?? 0;
        $status        = $_POST['status'] ?? 'فعال';

        if (empty($code) || empty($name)) {
            $error = 'الكود واسم الصنف مطلوبان';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE items SET code=?, name=?, description=?, category_id=?, unit=?, min_stock=?, max_stock=?, reorder_level=?, status=? WHERE item_id=?");
                $stmt->execute([$code, $name, $description, $category_id, $unit, $min_stock ?: 0, $max_stock ?: 0, $reorder_level ?: 0, $status, $id]);
                header('Location: items.php');
                exit;
            } catch (PDOException $e) {
                $error = 'الكود مستخدم من قبل، الرجاء اختيار كود آخر';
            }
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM items WHERE item_id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تعديل صنف — نظام المخزون</title>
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
.btn-delete { background:#E74C3C; color:white; padding:8px 24px; border-radius:8px; border:none; font-size:14px; float:left; }
.btn-cancel { background:#eee; color:#333; padding:8px 20px; border-radius:8px; text-decoration:none; font-size:14px; margin-right:8px; }
.row-2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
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
        <h4>تعديل صنف: <?= htmlspecialchars($item['name']) ?></h4>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">كود الصنف (SKU) *</label>
                    <input type="text" name="code" class="form-control" required
                           value="<?= htmlspecialchars($item['code']) ?>">
                </div>
                <div>
                    <label class="form-label">اسم الصنف *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($item['name']) ?>">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">الوصف</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
            </div>
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">التصنيف</label>
                    <select name="category_id" class="form-select">
                        <option value="">— بدون —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['category_id'] ?>" <?= $item['category_id'] == $c['category_id'] ? 'selected' : '' ?>>
                                <?= $c['parent_id'] ? '— ' : '' ?><?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">وحدة القياس</label>
                    <input type="text" name="unit" class="form-control" value="<?= htmlspecialchars($item['unit']) ?>">
                </div>
            </div>
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">الحد الأدنى</label>
                    <input type="number" step="0.01" name="min_stock" class="form-control" value="<?= $item['min_stock'] ?>">
                </div>
                <div>
                    <label class="form-label">الحد الأقصى</label>
                    <input type="number" step="0.01" name="max_stock" class="form-control" value="<?= $item['max_stock'] ?>">
                </div>
            </div>
            <div class="row-2 mb-4">
                <div>
                    <label class="form-label">مستوى إعادة الطلب</label>
                    <input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= $item['reorder_level'] ?>">
                </div>
                <div>
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <?php foreach (['فعال','موقوف'] as $s): ?>
 <?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("SELECT * FROM items WHERE item_id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: items.php');
    exit;
}

$categories = $pdo->query("SELECT category_id, name, parent_id FROM categories ORDER BY parent_id IS NULL DESC, name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete'])) {
        try {
            $pdo->prepare("DELETE FROM items WHERE item_id = ?")->execute([$id]);
            header('Location: items.php');
            exit;
        } catch (PDOException $e) {
            $error = 'لا يمكن حذف هذا الصنف لوجود بيانات مرتبطة به (مخزون أو حركات)';
        }
    } else {
        $code          = trim($_POST['code'] ?? '');
        $name          = trim($_POST['name'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $category_id   = $_POST['category_id'] ?: null;
        $unit          = trim($_POST['unit'] ?? 'قطعة');
        $min_stock     = $_POST['min_stock'] ?? 0;
        $max_stock     = $_POST['max_stock'] ?? 0;
        $reorder_level = $_POST['reorder_level'] ?? 0;
        $status        = $_POST['status'] ?? 'فعال';

        if (empty($code) || empty($name)) {
            $error = 'الكود واسم الصنف مطلوبان';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE items SET code=?, name=?, description=?, category_id=?, unit=?, min_stock=?, max_stock=?, reorder_level=?, status=? WHERE item_id=?");
                $stmt->execute([$code, $name, $description, $category_id, $unit, $min_stock ?: 0, $max_stock ?: 0, $reorder_level ?: 0, $status, $id]);
                header('Location: items.php');
                exit;
            } catch (PDOException $e) {
                $error = 'الكود مستخدم من قبل، الرجاء اختيار كود آخر';
            }
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM items WHERE item_id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تعديل صنف — نظام المخزون</title>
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
.btn-delete { background:#E74C3C; color:white; padding:8px 24px; border-radius:8px; border:none; font-size:14px; float:left; }
.btn-cancel { background:#eee; color:#333; padding:8px 20px; border-radius:8px; text-decoration:none; font-size:14px; margin-right:8px; }
.row-2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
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
        <h4>تعديل صنف: <?= htmlspecialchars($item['name']) ?></h4>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">كود الصنف (SKU) *</label>
                    <input type="text" name="code" class="form-control" required
                           value="<?= htmlspecialchars($item['code']) ?>">
                </div>
                <div>
                    <label class="form-label">اسم الصنف *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($item['name']) ?>">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">الوصف</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
            </div>
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">التصنيف</label>
                    <select name="category_id" class="form-select">
                        <option value="">— بدون —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['category_id'] ?>" <?= $item['category_id'] == $c['category_id'] ? 'selected' : '' ?>>
                                <?= $c['parent_id'] ? '— ' : '' ?><?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">وحدة القياس</label>
                    <input type="text" name="unit" class="form-control" value="<?= htmlspecialchars($item['unit']) ?>">
                </div>
            </div>
            <div class="row-2 mb-3">
                <div>
                    <label class="form-label">الحد الأدنى</label>
                    <input type="number" step="0.01" name="min_stock" class="form-control" value="<?= $item['min_stock'] ?>">
                </div>
                <div>
                    <label class="form-label">الحد الأقصى</label>
                    <input type="number" step="0.01" name="max_stock" class="form-control" value="<?= $item['max_stock'] ?>">
                </div>
            </div>
            <div class="row-2 mb-4">
                <div>
                    <label class="form-label">مستوى إعادة الطلب</label>
                    <input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= $item['reorder_level'] ?>">
                </div>
                <div>
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <?php foreach (['فعال','موقوف'] as $s): ?>
                            <option value="<?= $s ?>" <?= $item['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" name="delete" value="1" class="btn-delete"
                    onclick="return confirm('هل أنت متأكد من حذف هذا الصنف؟')">حذف</button>
            <a href="items.php" class="btn-cancel">رجوع</a>
            <button type="submit" class="btn-save">حفظ التعديلات</button>
        </form>
    </div>
</div>
</body>
</html>                           <option value="<?= $s ?>" <?= $item['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" name="delete" value="1" class="btn-delete"
                    onclick="return confirm('هل أنت متأكد من حذف هذا الصنف؟')">حذف</button>
            <a href="items.php" class="btn-cancel">رجوع</a>
            <button type="submit" class="btn-save">حفظ التعديلات</button>
        </form>
    </div>
</div>
</body>
</html>