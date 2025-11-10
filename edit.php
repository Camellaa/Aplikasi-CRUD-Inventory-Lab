<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }
$stmt = $mysqli->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id); $stmt->execute(); $res = $stmt->get_result(); $item = $res->fetch_assoc();
if (!$item) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $quantity = intval($_POST['quantity'] ?? 0); $direction = $_POST['direction'] ?? 'in'; $notes = trim($_POST['notes'] ?? '');
    if ($name === '' || $quantity <= 0) { $error = 'Nama dan kuantitas valid diperlukan.'; } else {
        $up = $mysqli->prepare('UPDATE items SET name=?, quantity=?, direction=?, notes=? WHERE id=?');
        $up->bind_param('sissi', $name, $quantity, $direction, $notes, $id); $up->execute();
        header('Location: index.php'); exit;
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit Item</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/style_orange.css" rel="stylesheet"></head><body class="p-4"><div class="container"><a href="index.php" class="btn btn-link mb-3">&larr; Kembali</a><div class="card p-3"><h5>Edit Item</h5><?php if ($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?><form method="post"><div class="mb-3"><label class="form-label">Nama</label><input name="name" class="form-control" value="<?=htmlspecialchars($item['name'])?>" required></div><div class="mb-3"><label class="form-label">Kuantitas</label><input name="quantity" type="number" min="1" value="<?=htmlspecialchars($item['quantity'])?>" class="form-control" required></div><div class="mb-3"><label class="form-label">Tipe</label><select name="direction" class="form-select"><option value="in" <?= $item['direction']==='in' ? 'selected' : '' ?>>Masuk</option><option value="out" <?= $item['direction']==='out' ? 'selected' : '' ?>>Keluar</option></select></div><div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control"><?=htmlspecialchars($item['notes'])?></textarea></div><div><button class="btn btn-orange">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div></form></div></div></body></html>
