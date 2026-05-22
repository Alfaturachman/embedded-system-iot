<?php
require 'koneksi.php';

function formatTgl($timestamp) {
    $bulan = ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
    $t = explode(' ', $timestamp);
    $d = explode('-', $t[0]);
    return (int)$d[2] . ' ' . $bulan[$d[1]] . ' ' . $d[0] . ', ' . $t[1];
}

$stmt = $pdo->query("SELECT slot_number, status, distance_cm, updated_at FROM parking_slots WHERE slot_number = 1");
$slot = $stmt->fetch();

$bill = $pdo->query("SELECT id, enter_at, TIMESTAMPDIFF(MINUTE, enter_at, NOW()) AS duration_minutes, total_cost FROM parking_bills WHERE slot_id = (SELECT id FROM parking_slots WHERE slot_number = 1) AND status = 'active' LIMIT 1")->fetch();

$bills = $pdo->query("SELECT pb.enter_at, pb.exit_at, pb.duration_minutes, pb.total_cost, pb.status FROM parking_bills pb JOIN parking_slots ps ON pb.slot_id = ps.id ORDER BY pb.id DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Smart Parking System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <div class="header-left">
        <div class="icon">&#9670;</div>
        <div>
          <h1>Smart Parking System</h1>
          <p class="header-sub">Real-time monitoring + billing</p>
        </div>
      </div>
      <a href="api.php" class="btn btn-outline" target="_blank">API JSON</a>
    </div>

    <div class="hero">
      <div class="parking-slot <?= $slot && $slot['status'] === 'occupied' ? 'occupied' : 'empty' ?>" id="parkingSlot">
        <div class="slot-icon">
          <?php if ($slot && $slot['status'] === 'occupied'): ?>
            <svg viewBox="0 0 100 100" width="80" height="80">
              <rect x="25" y="10" width="50" height="35" rx="5" fill="#94a3b8"/>
              <rect x="30" y="15" width="15" height="12" rx="2" fill="#475569"/>
              <rect x="50" y="15" width="15" height="12" rx="2" fill="#475569"/>
              <rect x="15" y="40" width="70" height="45" rx="8" fill="#ef4444"/>
              <circle cx="35" cy="62" r="10" fill="#1e293b"/>
              <circle cx="65" cy="62" r="10" fill="#1e293b"/>
              <rect x="28" y="25" width="44" height="8" rx="4" fill="#dc2626"/>
            </svg>
          <?php else: ?>
            <svg viewBox="0 0 100 100" width="80" height="80">
              <rect x="25" y="10" width="50" height="35" rx="5" fill="#94a3b8"/>
              <rect x="30" y="15" width="15" height="12" rx="2" fill="#475569"/>
              <rect x="50" y="15" width="15" height="12" rx="2" fill="#475569"/>
              <rect x="15" y="40" width="70" height="45" rx="8" fill="#22c55e"/>
              <circle cx="35" cy="62" r="10" fill="#1e293b"/>
              <circle cx="65" cy="62" r="10" fill="#1e293b"/>
            </svg>
          <?php endif ?>
        </div>
        <div class="slot-info">
          <span class="slot-label">Slot 1</span>
          <span class="slot-status"><?= $slot ? ucfirst($slot['status']) : 'Unknown' ?></span>
        </div>
        <?php if ($slot && $slot['distance_cm'] !== null): ?>
          <div class="slot-distance"><?= $slot['distance_cm'] ?> cm</div>
        <?php endif ?>
      </div>

      <div class="hero-stats">
        <div class="hero-stat">
          <span class="hero-stat-value" id="statusText"><?= $slot ? ucfirst($slot['status']) : 'Unknown' ?></span>
          <span class="hero-stat-label">Status</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-value"><?= $slot && $slot['distance_cm'] !== null ? $slot['distance_cm'] : '-' ?></span>
          <span class="hero-stat-label">Jarak (cm)</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-value" id="ledIndicator"><?= $slot && $slot['status'] === 'occupied' ? '🔴' : '🟢' ?></span>
          <span class="hero-stat-label">LED</span>
        </div>
      </div>
    </div>

    <?php if ($bill): ?>
    <div class="bill-card active" id="billCard">
      <div class="bill-header">
        <span class="bill-dot"></span>
        Parkir Aktif
      </div>
      <div class="bill-body">
        <div class="bill-time">
          <span class="bill-label">Durasi</span>
          <span class="bill-value" id="timerDisplay">00:00:00</span>
        </div>
        <div class="bill-cost">
          <span class="bill-label">Biaya</span>
          <span class="bill-value" id="costDisplay">Rp 0</span>
        </div>
      </div>
    </div>
    <script>window.activeBillEnterAt = '<?= $bill['enter_at'] ?>';</script>
    <?php endif ?>

    <div class="card">
      <div class="card-header">
        <h2>Riwayat Parkir</h2>
      </div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Masuk</th>
              <th>Keluar</th>
              <th>Durasi</th>
              <th>Biaya</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($bills) > 0): ?>
              <?php foreach ($bills as $b): ?>
                <tr class="<?= $b['status'] === 'active' ? 'row-active' : '' ?>">
                  <td><?= formatTgl($b['enter_at']) ?></td>
                  <td><?= $b['exit_at'] ? formatTgl($b['exit_at']) : '<span class="text-active">Aktif</span>' ?></td>
                  <td><?= $b['duration_minutes'] ? $b['duration_minutes'] . ' menit' : '-' ?></td>
                  <td class="text-cost">Rp <?= number_format($b['total_cost'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="empty">Belum ada riwayat parkir.</td>
              </tr>
            <?php endif ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    function formatCost(minutes) {
      const hours = Math.ceil(minutes / 60);
      const cost = Math.max(1, hours) * 5000;
      return 'Rp ' + cost.toLocaleString('id-ID');
    }

    function formatDuration(seconds) {
      const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
      const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
      const s = String(seconds % 60).padStart(2, '0');
      return h + ':' + m + ':' + s;
    }

    function updateTimer() {
      if (window.activeBillEnterAt) {
        const now = new Date();
        const enter = new Date(window.activeBillEnterAt + ' UTC');
        const diffSec = Math.floor((now - enter) / 1000);
        const diffMin = Math.floor(diffSec / 60);

        if (diffSec > 0) {
          document.getElementById('timerDisplay').textContent = formatDuration(diffSec);
          document.getElementById('costDisplay').textContent = formatCost(diffMin);
        }
      }
    }

    async function updateStatus() {
      try {
        const res = await fetch('api.php');
        const data = await res.json();

        const slot = document.getElementById('parkingSlot');
        const statusText = document.getElementById('statusText');
        const ledIndicator = document.getElementById('ledIndicator');

        if (data.status === 'occupied') {
          slot.className = 'parking-slot occupied';
          statusText.textContent = 'Occupied';
          ledIndicator.textContent = '🔴';
        } else {
          slot.className = 'parking-slot empty';
          statusText.textContent = 'Empty';
          ledIndicator.textContent = '🟢';
        }

        if (data.distance_cm !== null) {
          const distEl = slot.querySelector('.slot-distance');
          if (distEl) distEl.textContent = data.distance_cm + ' cm';
          document.querySelector('.hero-stat:nth-child(2) .hero-stat-value').textContent = data.distance_cm;
        }

        const billCard = document.getElementById('billCard');
        const billEnter = data.active_bill ? data.active_bill.enter_at : null;

        if (billEnter) {
          if (!billCard) {
            location.reload();
          } else {
            window.activeBillEnterAt = billEnter;
          }
        } else {
          if (billCard) {
            location.reload();
          }
        }
      } catch (_) {}
    }

    if (window.activeBillEnterAt) {
      updateTimer();
      setInterval(updateTimer, 1000);
    }

    setInterval(updateStatus, 5000);
  </script>
</body>
</html>
