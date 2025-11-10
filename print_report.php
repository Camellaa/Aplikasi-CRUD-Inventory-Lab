<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$res_in = $mysqli->query("SELECT COALESCE(SUM(quantity),0) AS total_in FROM items WHERE direction='in'")->fetch_assoc();
$res_out = $mysqli->query("SELECT COALESCE(SUM(quantity),0) AS total_out FROM items WHERE direction='out'")->fetch_assoc();
$total_in = $res_in['total_in'];
$total_out = $res_out['total_out'];
$stock = $total_in - $total_out;
$items = $mysqli->query('SELECT * FROM items ORDER BY created_at DESC');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Print - Laporan Inventori</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style_orange.css" rel="stylesheet">
  <style>@media print { .no-print { display:none } }</style>
</head>
<body>
<div class="container p-4">
  <h3>Laporan Inventori Barang Laboratorium</h3>
  <div class="small text-muted mb-3">Generated on <?= date('Y-m-d H:i:s') ?></div>
  <div class="mb-3"><strong>Total Masuk:</strong> <?= $total_in ?> &nbsp;&nbsp; <strong>Total Keluar:</strong> <?= $total_out ?> &nbsp;&nbsp; <strong>Stok Akhir:</strong> <?= $stock ?></div>
  <table class="table table-bordered">
    <thead><tr><th>ID</th><th>Nama</th><th>Qty</th><th>Tipe</th><th>Notes</th><th>Waktu</th></tr></thead>
    <tbody>
      <?php while($r = $items->fetch_assoc()): ?>
        <tr>
          <td><?= $r['id'] ?></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= $r['quantity'] ?></td>
          <td><?= $r['direction']==='in' ? 'Masuk' : 'Keluar' ?></td>
          <td><?= htmlspecialchars($r['notes']) ?></td>
          <td><?= $r['created_at'] ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <div class="no-print mt-3">
    <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan sebagai PDF</button>
    <a href="index.php" class="btn btn-secondary">Kembali</a>
  </div>
</div>
</body>
</html>
