<?php

require 'koneksi.php';

$id = $_GET['id'] ?? null;

if (!$id || !ctype_digit($id)) {
    die("ID tidak valid.");
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("DELETE FROM data_rumah WHERE id = ?");
    $stmt->execute([$id]);

    $stmt_log = $pdo->prepare("INSERT INTO history (keterangan) VALUES (?)");
    $stmt_log->execute(["Penghapusan data_rumah dengan id=$id"]);

    $pdo->commit();

    echo "<script>alert('Data berhasil dihapus!'); window.location='index.php';</script>";
} catch (Exception $e) {
    $pdo->rollBack();
    die("Gagal menghapus data.");
}
