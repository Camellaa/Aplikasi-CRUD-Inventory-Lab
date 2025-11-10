<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$q = $_GET['q'] ?? '';
$direction = $_GET['direction'] ?? 'all';
$category = $_GET['category'] ?? 'all';

// Hitung total barang masuk, keluar, dan stok
$res_in = $mysqli->query("SELECT COALESCE(SUM(jumlah),0) AS total_in FROM items WHERE direction='in'")->fetch_assoc();
$res_out = $mysqli->query("SELECT COALESCE(SUM(jumlah),0) AS total_out FROM items WHERE direction='out'")->fetch_assoc();

$total_in = $res_in['total_in'];
$total_out = $res_out['total_out'];
$stock = $total_in - $total_out;

// Siapkan data untuk grafik 30 hari terakhir
$dates = [];
$data_points = [];
$start = new DateTime();
$start->modify('-29 days');
$period = new DatePeriod($start, new DateInterval('P1D'), 30);

foreach ($period as $dt) {
    $dstr = $dt->format('Y-m-d');
    $dates[] = $dstr;
    $stmt = $mysqli->prepare("
        SELECT 
            (SELECT COALESCE(SUM(jumlah),0) FROM items WHERE DATE(created_at)=? AND direction='in') AS tin,
            (SELECT COALESCE(SUM(jumlah),0) FROM items WHERE DATE(created_at)=? AND direction='out') AS tout
    ");
    $stmt->bind_param('ss', $dstr, $dstr);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $data_points[] = ['date'=>$dstr, 'in'=>intval($r['tin']), 'out'=>intval($r['tout'])];
}

// Ambil daftar kategori unik untuk dropdown filter
$cats = $mysqli->query("SELECT DISTINCT category FROM items WHERE category IS NOT NULL AND category <> ''")->fetch_all(MYSQLI_ASSOC);

// Query untuk tabel data
$sql = 'SELECT * FROM items WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND name LIKE ?';
    $params[] = '%' . $q . '%';
}
if ($direction === 'in' || $direction === 'out') {
    $sql .= ' AND direction = ?';
    $params[] = $direction;
}
if ($category !== 'all' && $category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $mysqli->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Laporan Inventori Barang Laboratorium</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
  <link href="assets/css/style_orange.css" rel="stylesheet">
</head>
<body>
<div class="container p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Laporan Inventori Barang Laboratorium</h4>
    <div>
      <a href="add.php" class="btn btn-success me-2">+ Tambah Item</a>
      <a href="logout.php" class="btn btn-outline-secondary">
        Logout (<?= htmlspecialchars($_SESSION['username']) ?>)
      </a>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="card p-3 stat bg-white card-custom">
        <div class="muted small">Total Masuk</div>
        <div class="h4"><?= $total_in ?></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3 stat bg-white card-custom">
        <div class="muted small">Total Keluar</div>
        <div class="h4"><?= $total_out ?></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3 stat bg-white card-custom">
        <div class="muted small">Stok Akhir</div>
        <div class="h4"><?= $stock ?></div>
      </div>
    </div>
  </div>

  <div class="card card-custom p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="muted">Grafik & Laporan</div>
      <div>
        <a class="btn btn-outline-primary" href="print_report.php" target="_blank" id="printBtn">Download PDF</a>
      </div>
    </div>
    <div class="row">
      <div class="col-md-6">
        <div id="chart_comparison" style="width:100%;height:320px"></div>
      </div>
      <div class="col-md-6">
        <div id="chart_trend" style="width:100%;height:320px"></div>
      </div>
    </div>
  </div>

  <div class="card card-custom p-3">
    <form class="row g-2 mb-3" method="get">
      <div class="col-md-4">
        <input name="q" value="<?= htmlspecialchars($q) ?>" class="form-control" placeholder="Cari nama barang...">
      </div>
      <div class="col-auto">
        <select name="direction" class="form-select">
          <option value="all" <?= $direction==='all' ? 'selected' : '' ?>>Semua</option>
          <option value="in" <?= $direction==='in' ? 'selected' : '' ?>>Masuk</option>
          <option value="out" <?= $direction==='out' ? 'selected' : '' ?>>Keluar</option>
        </select>
      </div>
      <div class="col-auto">
        <select name="category" class="form-select">
          <option value="all" <?= $category==='all' ? 'selected' : '' ?>>Semua Kategori</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?= htmlspecialchars($c['category']) ?>" <?= $category===$c['category'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['category']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button class="btn btn-primary">Filter</button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Foto</th>
            <th>Nama</th>
            <th>Kategori</th>
            <th>Qty</th>
            <th>Tipe</th>
            <th>Notes</th>
            <th>Waktu</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td>
              <?php if (!empty($row['photo'])): ?>
                <img src="uploads/<?= htmlspecialchars($row['photo']) ?>" width="60" height="60" style="object-fit:cover;border-radius:8px;">
              <?php else: ?>
                <span class="text-muted small">Tidak ada foto</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td><?= $row['jumlah'] ?></td>
            <td><?= $row['direction']==='in' ? 'Masuk' : 'Keluar' ?></td>
            <td><?= htmlspecialchars($row['notes']) ?></td>
            <td><?= $row['created_at'] ?></td>
            <td>
              <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
              <form method="post" action="delete.php" style="display:inline" onsubmit="return confirm('Hapus item?')">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
        <?php if ($res->num_rows === 0): ?>
          <tr><td colspan="9" class="text-center muted">Belum ada data.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
  const totalIn = <?= json_encode(intval($total_in)) ?>;
  const totalOut = <?= json_encode(intval($total_out)) ?>;
  const dataPoints = <?= json_encode($data_points) ?>;
  google.charts.load('current', {'packages':['corechart','line']});
  google.charts.setOnLoadCallback(drawCharts);

  function drawCharts() {
    var compData = google.visualization.arrayToDataTable([
      ['Type','Jumlah'],
      ['Masuk', totalIn],
      ['Keluar', totalOut]
    ]);
    var compOptions = {legend: {position: 'bottom'}, pieHole: 0.4, colors:['#ff7a00','#e14a1f']};
    var compChart = new google.visualization.PieChart(document.getElementById('chart_comparison'));
    compChart.draw(compData, compOptions);

    var trendData = new google.visualization.DataTable();
    trendData.addColumn('string','Tanggal');
    trendData.addColumn('number','Masuk');
    trendData.addColumn('number','Keluar');
    dataPoints.forEach(function(pt){
      trendData.addRow([pt.date, pt.in, pt.out]);
    });
    var trendOptions = {legend: {position:'bottom'}, hAxis:{slantedText:true, slantedTextAngle:45}, colors:['#ff7a00','#e14a1f']};
    var trendChart = new google.visualization.LineChart(document.getElementById('chart_trend'));
    trendChart.draw(trendData, trendOptions);
  }
</script>
</body>
</html>
