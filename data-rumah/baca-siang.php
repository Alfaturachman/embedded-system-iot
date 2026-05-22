<?php

require 'koneksi.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = $_GET['id'] ?? null;

    if (!$id || !ctype_digit($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'ID tidak valid']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, keterangan, status FROM data_rumah WHERE id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch();

    if ($data) {
        echo json_encode($data);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Data tidak ditemukan']);
    }

} elseif ($method === 'POST') {
    $id = $_GET['id'] ?? null;

    if (!$id || !ctype_digit($id)) {
        http_response_code(400);
        echo json_encode(['error' => 'ID tidak valid']);
        exit;
    }

    $nilai = $_POST['nilai'] ?? null;

    $pdo->beginTransaction();
    try {
        if ($nilai !== null && is_numeric($nilai)) {
            $stmt = $pdo->prepare("INSERT INTO sensor_log (data_rumah_id, nilai, created_at) VALUES (?, ?, NOW())");
            $stmt->execute([$id, $nilai]);
        }

        $stmt = $pdo->prepare("SELECT id, keterangan, status FROM data_rumah WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        $pdo->commit();

        if ($data) {
            echo json_encode($data);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Data tidak ditemukan']);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Gagal memproses data']);
    }

} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan']);
}
