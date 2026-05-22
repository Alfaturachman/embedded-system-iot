<?php

require 'koneksi.php';

$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit($id)) {
    die("ID tidak valid.");
}

$stmt = $pdo->prepare("SELECT id, keterangan, status FROM data_rumah WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    die("Data tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Data – Data Rumah</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <div class="header-left">
        <div class="icon">&#9998;</div>
        <h1>Edit Data</h1>
      </div>
      <a href="index.php" class="btn btn-outline">&larr; Kembali</a>
    </div>

    <div class="card form-card">
      <div class="card-header">
        <h2>Form Edit</h2>
      </div>
      <div class="card-body">
        <form action="proses_update.php" method="POST">
          <input type="hidden" name="id" value="<?= htmlspecialchars($row['id']) ?>">

          <div class="form-group">
            <label for="keterangan">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" class="form-control" value="<?= htmlspecialchars($row['keterangan']) ?>" placeholder="Masukkan keterangan">
          </div>

          <div class="form-group">
            <label for="status">Status</label>
            <input type="text" id="status" name="status" class="form-control" value="<?= htmlspecialchars($row['status']) ?>" placeholder="Misal: on / off">
          </div>

          <div class="form-actions">
            <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn btn-outline">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
