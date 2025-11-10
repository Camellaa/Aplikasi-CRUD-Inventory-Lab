<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $jumlah = $_POST['jumlah'];
    $direction = $_POST['direction'];
    $notes = $_POST['notes'];
    
    // 🖼️ Upload foto barang
    $photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "uploads/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES["photo"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

        // Validasi jenis file
        $allowedTypes = ['jpg','jpeg','png','gif'];
        if (in_array($fileType, $allowedTypes)) {
            move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath);
            $photo = $fileName;
        }
    }

    // Simpan ke database
    $stmt = $mysqli->prepare("INSERT INTO items (name, jumlah, direction, notes, photo) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('sisss', $name, $jumlah, $direction, $notes, $photo);
    $stmt->execute();

    header('Location: index.php');
    exit;
}
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Tambah Barang</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <h3>Tambah Barang</h3>
  <form method="post" enctype="multipart/form-data">
    <div class="mb-3">
      <label>Nama Barang</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Jumlah</label>
      <input type="number" name="jumlah" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Tipe</label>
      <select name="direction" class="form-select">
        <option value="in">Masuk</option>
        <option value="out">Keluar</option>
      </select>
    </div>
    <div class="mb-3">
      <label>Catatan</label>
      <textarea name="notes" class="form-control"></textarea>
    </div>
    <div class="mb-3">
      <label>Foto Barang (opsional)</label>
      <input type="file" name="photo" accept="image/*" class="form-control">
    </div>
    <button class="btn btn-success">Simpan</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
  </form>
</body>
</html>
