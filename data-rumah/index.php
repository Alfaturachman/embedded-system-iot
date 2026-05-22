<?php

require 'koneksi.php';

$total    = $pdo->query("SELECT COUNT(*) FROM data_rumah")->fetchColumn();
$statuses = $pdo->query("SELECT status, COUNT(*) as count FROM data_rumah GROUP BY status")->fetchAll();
$rows     = $pdo->query("SELECT id, keterangan, status FROM data_rumah ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard – Data Rumah</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <div class="header-left">
        <div class="icon">&#9670;</div>
        <h1>Dashboard</h1>
      </div>
      <a href="tambah.php" class="btn btn-primary">+ Tambah Data</a>
    </div>

    <div class="stats-grid">
      <div class="stat-card accent-primary">
        <span class="stat-label">Total Data</span>
        <span class="stat-value"><?= $total ?></span>
      </div>
      <?php
      $colors = ['accent-sky', 'accent-green', 'accent-amber', 'accent-red'];
      $i = 0;
      foreach ($statuses as $s):
        $color = $colors[$i % count($colors)];
      ?>
      <div class="stat-card <?= $color ?>">
        <span class="stat-label">Status <?= htmlspecialchars($s['status']) ?></span>
        <span class="stat-value"><?= (int)$s['count'] ?></span>
      </div>
      <?php $i++; endforeach ?>
    </div>

    <div class="card">
      <div class="card-header">
        <h2>Semua Data</h2>
      </div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Keterangan</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($rows) > 0): ?>
              <?php foreach ($rows as $row): ?>
              <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['keterangan']) ?></td>
                <td><span class="badge badge-<?= htmlspecialchars(strtolower($row['status'])) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                <td class="actions">
                  <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-edit">Edit</a>
                  <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-hapus" onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>
                </td>
              </tr>
              <?php endforeach ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="empty">Belum ada data. Klik "Tambah Data" untuk memulai.</td>
              </tr>
            <?php endif ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
