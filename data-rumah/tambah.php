<?php

require 'koneksi.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $keterangan = trim($_POST['keterangan'] ?? '');
    $status     = trim($_POST['status'] ?? '');

    if ($keterangan === '') {
        $errors[] = 'Keterangan wajib diisi.';
    }
    if ($status === '') {
        $errors[] = 'Status wajib diisi.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO data_rumah (keterangan, status) VALUES (?, ?)");
            $stmt->execute([$keterangan, $status]);

            $id_baru = $pdo->lastInsertId();

            $stmt_log = $pdo->prepare("INSERT INTO history (keterangan) VALUES (?)");
            $stmt_log->execute(["Penambahan data_rumah dengan id=$id_baru"]);

            $pdo->commit();

            echo "<script>alert('Data berhasil ditambahkan!'); window.location='index.php';</script>";
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan data. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Data – Data Rumah</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <div class="header-left">
        <div class="icon">+</div>
        <h1>Tambah Data</h1>
      </div>
      <a href="index.php" class="btn btn-outline">&larr; Kembali</a>
    </div>

    <div class="card form-card">
      <div class="card-header">
        <h2>Form Tambah</h2>
      </div>
      <div class="card-body">
        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
              <?php endforeach ?>
            </ul>
          </div>
        <?php endif ?>

        <form action="" method="POST">
          <div class="form-group">
            <label for="keterangan">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" class="form-control" value="<?= htmlspecialchars($_POST['keterangan'] ?? '') ?>" placeholder="Contoh: Lampu Ruang Tamu">
          </div>

          <div class="form-group">
            <label for="status">Status</label>
            <input type="text" id="status" name="status" class="form-control" value="<?= htmlspecialchars($_POST['status'] ?? '') ?>" placeholder="Misal: on / off">
          </div>

          <div class="form-actions">
            <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn btn-outline">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
