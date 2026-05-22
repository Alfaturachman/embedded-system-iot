<?php

require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['update'])) {
    die("Akses tidak sah.");
}

$id         = $_POST['id'] ?? null;
$keterangan = trim($_POST['keterangan'] ?? '');
$status     = trim($_POST['status'] ?? '');

if (!$id || !ctype_digit($id)) {
    die("ID tidak valid.");
}
if ($keterangan === '' || $status === '') {
    die("Keterangan dan status wajib diisi.");
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("UPDATE data_rumah SET keterangan = ?, status = ? WHERE id = ?");
    $stmt->execute([$keterangan, $status, $id]);

    $stmt_log = $pdo->prepare("INSERT INTO history (keterangan) VALUES (?)");
    $stmt_log->execute(["Perubahan data_rumah dengan id=$id, keterangan=$keterangan, status=$status"]);

    $pdo->commit();

    echo "<script>alert('Data berhasil diperbarui!'); window.location='index.php';</script>";
} catch (Exception $e) {
    $pdo->rollBack();
    die("Gagal memperbarui data.");
}
