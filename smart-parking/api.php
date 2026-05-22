<?php

require 'koneksi.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT slot_number, status, distance_cm, updated_at FROM parking_slots WHERE slot_number = 1");
    $slot = $stmt->fetch();

    if (!$slot) {
        http_response_code(404);
        echo json_encode(['error' => 'Slot tidak ditemukan']);
        exit;
    }

    $stmt = $pdo->query("SELECT id, enter_at, TIMESTAMPDIFF(MINUTE, enter_at, NOW()) AS duration_minutes, total_cost FROM parking_bills WHERE slot_id = (SELECT id FROM parking_slots WHERE slot_number = 1) AND status = 'active' LIMIT 1");
    $bill = $stmt->fetch();

    $slot['active_bill'] = $bill ?: null;

    echo json_encode($slot);

} elseif ($method === 'POST') {
    $slot = (int)($_POST['slot'] ?? 1);
    $distance = $_POST['distance'] ?? null;

    if ($distance === null || !is_numeric($distance)) {
        http_response_code(400);
        echo json_encode(['error' => 'Parameter distance wajib dikirim']);
        exit;
    }

    $distance = (float)$distance;
    $threshold = 20;
    $newStatus = $distance <= $threshold ? 'occupied' : 'empty';

    $stmt = $pdo->prepare("SELECT id, status FROM parking_slots WHERE slot_number = ?");
    $stmt->execute([$slot]);
    $current = $stmt->fetch();

    if (!$current) {
        http_response_code(404);
        echo json_encode(['error' => 'Slot tidak ditemukan']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE parking_slots SET status = ?, distance_cm = ?, updated_at = NOW() WHERE slot_number = ?");
        $stmt->execute([$newStatus, $distance, $slot]);

        if ($current['status'] !== $newStatus) {
            $action = $newStatus === 'occupied' ? 'enter' : 'exit';
            $stmt = $pdo->prepare("INSERT INTO parking_log (slot_id, action, distance_cm) VALUES (?, ?, ?)");
            $stmt->execute([$current['id'], $action, $distance]);

            if ($newStatus === 'occupied') {
                $stmt = $pdo->prepare("INSERT INTO parking_bills (slot_id, enter_at) VALUES (?, NOW())");
                $stmt->execute([$current['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE parking_bills SET exit_at = NOW(), duration_minutes = TIMESTAMPDIFF(MINUTE, enter_at, NOW()), total_cost = CEIL(TIMESTAMPDIFF(MINUTE, enter_at, NOW()) / 60) * 5000, status = 'done' WHERE slot_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
                $stmt->execute([$current['id']]);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Gagal update data']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT slot_number, status, distance_cm, updated_at FROM parking_slots WHERE slot_number = ?");
    $stmt->execute([$slot]);
    $data = $stmt->fetch();

    $stmt = $pdo->query("SELECT id, enter_at, TIMESTAMPDIFF(MINUTE, enter_at, NOW()) AS duration_minutes, total_cost FROM parking_bills WHERE slot_id = (SELECT id FROM parking_slots WHERE slot_number = 1) AND status = 'active' LIMIT 1");
    $bill = $stmt->fetch();
    $data['active_bill'] = $bill ?: null;

    echo json_encode($data);

} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan']);
}
