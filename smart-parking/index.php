<?php
require 'koneksi.php';

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="riwayat-parkir-' . date('Y-m-d') . '.csv"');
    $rows = $pdo->query("SELECT pb.enter_at, pb.exit_at, pb.duration_minutes, pb.total_cost, pb.status FROM parking_bills pb JOIN parking_slots ps ON pb.slot_id = ps.id ORDER BY pb.id DESC")->fetchAll();
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['No', 'Masuk', 'Keluar', 'Durasi', 'Biaya', 'Status']);
    $n = 1;
    foreach ($rows as $r) {
        fputcsv($out, [$n++, $r['enter_at'], $r['exit_at'] ?? '-', $r['duration_minutes'] ?? '-', $r['total_cost'] ? 'Rp ' . number_format($r['total_cost'], 0, ',', '.') : 'Rp 0', $r['status']]);
    }
    fclose($out);
    exit;
}

function formatTgl($timestamp) {
    $bulan = ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
    $t = explode(' ', $timestamp);
    $d = explode('-', $t[0]);
    return (int)$d[2] . ' ' . $bulan[$d[1]] . ' ' . $d[0] . ', ' . $t[1];
}

$slot = $pdo->query("SELECT slot_number, status, distance_cm, updated_at FROM parking_slots WHERE slot_number = 1")->fetch();

$espOnline = $slot && $slot['updated_at'] && (time() - strtotime($slot['updated_at'])) <= 35;

$bill = $pdo->query("SELECT id, enter_at, TIMESTAMPDIFF(MINUTE, enter_at, NOW()) AS duration_minutes, total_cost FROM parking_bills WHERE slot_id = (SELECT id FROM parking_slots WHERE slot_number = 1) AND status = 'active' LIMIT 1")->fetch();

$search = $_GET['search'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$sql = "SELECT pb.enter_at, pb.exit_at, pb.duration_minutes, pb.total_cost, pb.status FROM parking_bills pb JOIN parking_slots ps ON pb.slot_id = ps.id WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND (pb.enter_at LIKE ? OR pb.exit_at LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($dateFrom) { $sql .= " AND DATE(pb.enter_at) >= ?"; $params[] = $dateFrom; }
if ($dateTo) { $sql .= " AND DATE(pb.enter_at) <= ?"; $params[] = $dateTo; }
$sql .= " ORDER BY pb.id DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bills = $stmt->fetchAll();

$today = $pdo->query("SELECT COUNT(*) as kendaraan, COALESCE(SUM(total_cost),0) as pendapatan, COALESCE(ROUND(AVG(duration_minutes)),0) as rata_durasi FROM parking_bills WHERE DATE(enter_at)=CURDATE() AND status='done'")->fetch();
$weekTotal = $pdo->query("SELECT COALESCE(SUM(total_cost),0) as t FROM parking_bills WHERE YEARWEEK(enter_at,1)=YEARWEEK(CURDATE(),1) AND status='done'")->fetch()['t'];
$monthTotal = $pdo->query("SELECT COALESCE(SUM(total_cost),0) as t FROM parking_bills WHERE MONTH(enter_at)=MONTH(CURDATE()) AND YEAR(enter_at)=YEAR(CURDATE()) AND status='done'")->fetch()['t'];

$chartRaw = $pdo->query("SELECT (HOUR(created_at) DIV 2)*2 as jam, COUNT(*) as total FROM parking_log WHERE created_at>=NOW()-INTERVAL 24 HOUR GROUP BY (HOUR(created_at) DIV 2)*2 ORDER BY jam")->fetchAll();
$chartMap = [];
foreach ($chartRaw as $d) { $chartMap[(int)$d['jam']] = (int)$d['total']; }
$chartData = [];
for ($i = 0; $i < 24; $i += 2) { $chartData[] = ['jam' => $i, 'total' => $chartMap[$i] ?? 0]; }
$maxChart = max(array_column($chartData, 'total')) ?: 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Smart Parking System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="loading-bar" id="loadingBar"></div>
  <div class="orb orb--1"></div>
  <div class="orb orb--2"></div>
  <div class="orb orb--3"></div>
  <div class="grid-overlay"></div>

  <div class="app">
    <header class="header">
      <div class="header-inner">
        <div class="header-brand">
          <div class="brand-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="11" width="18" height="10" rx="2"/>
              <circle cx="7" cy="17" r="2"/>
              <circle cx="17" cy="17" r="2"/>
              <path d="M3 11V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4"/>
            </svg>
          </div>
          <div class="brand-text">
            <h1>Smart Parking</h1>
            <span>Real-time Monitoring</span>
          </div>
        </div>
        <div class="header-actions">
          <div class="live-clock" id="liveClock">--:--:--</div>
          <a href="api.php" class="btn btn-glass" target="_blank">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
              <polyline points="17 8 12 3 7 8"/>
              <line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            <span>API</span>
          </a>
        </div>
      </div>
    </header>

    <main class="dashboard">
      <div class="card card-slot <?= $slot && $slot['status'] === 'occupied' ? 'occupied' : 'empty' ?>" id="parkingSlot">
        <div class="card-glow"></div>
        <div class="slot-visual">
          <?php if ($slot && $slot['status'] === 'occupied'): ?>
          <svg class="slot-car" viewBox="0 0 120 70" width="140" height="82" fill="none">
            <rect x="15" y="8" width="90" height="38" rx="8" fill="currentColor" opacity="0.3"/>
            <rect x="22" y="14" width="22" height="14" rx="4" fill="currentColor" opacity="0.5"/>
            <rect x="76" y="14" width="22" height="14" rx="4" fill="currentColor" opacity="0.5"/>
            <rect x="8" y="38" width="104" height="26" rx="10" fill="#ef4444"/>
            <circle cx="32" cy="54" r="11" fill="#0f172a"/>
            <circle cx="88" cy="54" r="11" fill="#0f172a"/>
            <circle cx="32" cy="54" r="6" fill="#64748b"/>
            <circle cx="88" cy="54" r="6" fill="#64748b"/>
            <rect x="30" y="28" width="60" height="6" rx="3" fill="#dc2626"/>
          </svg>
          <?php else: ?>
          <svg class="slot-car" viewBox="0 0 120 70" width="140" height="82" fill="none">
            <rect x="15" y="8" width="90" height="38" rx="8" fill="currentColor" opacity="0.3"/>
            <rect x="22" y="14" width="22" height="14" rx="4" fill="currentColor" opacity="0.5"/>
            <rect x="76" y="14" width="22" height="14" rx="4" fill="currentColor" opacity="0.5"/>
            <rect x="8" y="38" width="104" height="26" rx="10" fill="#22c55e"/>
            <circle cx="32" cy="54" r="11" fill="#0f172a"/>
            <circle cx="88" cy="54" r="11" fill="#0f172a"/>
            <circle cx="32" cy="54" r="6" fill="#64748b"/>
            <circle cx="88" cy="54" r="6" fill="#64748b"/>
          </svg>
          <?php endif ?>
        </div>
        <div class="slot-meta">
          <span class="slot-badge">Slot 01</span>
          <span class="slot-status"><?= $slot ? ucfirst($slot['status']) : 'Unknown' ?></span>
          <?php if ($slot && $slot['distance_cm'] !== null): ?>
          <span class="slot-distance"><?= $slot['distance_cm'] ?> cm</span>
          <?php endif ?>
        </div>
      </div>

      <div class="card card-stat">
        <div class="stat-dot <?= $slot && $slot['status'] === 'occupied' ? 'dot-red' : 'dot-green' ?>" id="statDot"></div>
        <div class="stat-body">
          <span class="stat-label">Status</span>
          <span class="stat-value" id="statusText"><?= $slot ? ucfirst($slot['status']) : 'Unknown' ?></span>
        </div>
      </div>

      <div class="card card-stat">
        <div class="stat-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
          </svg>
        </div>
        <div class="stat-body">
          <span class="stat-label">Jarak</span>
          <span class="stat-value" id="distanceText"><?= $slot && $slot['distance_cm'] !== null ? $slot['distance_cm'] . ' cm' : '-' ?></span>
        </div>
      </div>

      <div class="card card-stat">
        <div class="stat-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 18h6"/><path d="M10 22h4"/><path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 0 1 8.91 14"/>
          </svg>
        </div>
        <div class="stat-body">
          <span class="stat-label">LED</span>
          <span class="stat-value" id="ledIndicator"><?= $slot && $slot['status'] === 'occupied' ? '🔴' : '🟢' ?></span>
        </div>
      </div>

      <div class="card card-stat card-esp">
        <div class="stat-icon esp-icon <?= $espOnline ? 'esp-online' : 'esp-offline' ?>" id="espIcon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>
          </svg>
        </div>
        <div class="stat-body">
          <span class="stat-label">ESP32</span>
          <span class="stat-value stat-value--esp" id="espText"><?= $espOnline ? 'Online' : 'Offline' ?></span>
          <span class="stat-sub" id="updateText"><?= $slot && $slot['updated_at'] ? date('H:i:s', strtotime($slot['updated_at'])) : '-' ?></span>
        </div>
      </div>

      <div class="card card-summary">
        <div class="summary-header">
          <span class="summary-title">Ringkasan Hari Ini</span>
          <span class="summary-sub"><?= date('d M Y') ?></span>
        </div>
        <div class="summary-grid">
          <div class="summary-item">
            <span class="summary-value"><?= (int)$today['kendaraan'] ?></span>
            <span class="summary-label">Kendaraan</span>
          </div>
          <div class="summary-divider"></div>
          <div class="summary-item">
            <span class="summary-value summary-value--cost">Rp <?= number_format((int)$today['pendapatan'], 0, ',', '.') ?></span>
            <span class="summary-label">Pendapatan</span>
          </div>
          <div class="summary-divider"></div>
          <div class="summary-item">
            <span class="summary-value"><?= $today['rata_durasi'] ?> <span class="summary-unit">mnt</span></span>
            <span class="summary-label">Rata-rata</span>
          </div>
        </div>
        <div class="summary-footer">
          <span>Minggu ini: Rp <?= number_format((int)$weekTotal, 0, ',', '.') ?></span>
          <span class="summary-dot"></span>
          <span>Bulan ini: Rp <?= number_format((int)$monthTotal, 0, ',', '.') ?></span>
        </div>
      </div>

      <div class="card card-billing <?= $bill ? 'active' : 'hidden' ?>" id="billCard">
        <div class="billing-header">
          <div class="billing-dot"></div>
          <span>Parkir Aktif</span>
        </div>
        <div class="billing-grid">
          <div class="billing-item">
            <span class="billing-label">Durasi</span>
            <span class="billing-value" id="timerDisplay">00:00:00</span>
          </div>
          <div class="billing-divider"></div>
          <div class="billing-item">
            <span class="billing-label">Biaya</span>
            <span class="billing-value billing-value--cost" id="costDisplay">Rp 0</span>
          </div>
        </div>
      </div>

      <div class="card card-chart" id="chartCard">
        <div class="chart-header">
          <h2>Occupancy — 24 Jam Terakhir</h2>
        </div>
        <div class="chart-body">
          <div class="chart-bars" id="chartBars">
            <?php foreach ($chartData as $c): ?>
            <div class="chart-col">
              <div class="chart-bar">
                <div class="chart-fill" style="height: <?= max(4, ($c['total'] / $maxChart) * 100) ?>%"></div>
              </div>
              <span class="chart-label"><?= str_pad($c['jam'], 2, '0', STR_PAD_LEFT) ?></span>
            </div>
            <?php endforeach ?>
          </div>
        </div>
      </div>

      <div class="card card-history">
        <div class="history-header">
          <h2>Riwayat Parkir</h2>
          <div class="history-actions">
            <span class="history-count"><?= count($bills) ?> transaksi</span>
            <button class="btn btn-glass btn-xs" id="filterToggle" onclick="toggleFilter()" title="Filter">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="8" y1="12" x2="20" y2="12"/><line x1="12" y1="18" x2="20" y2="18"/></svg>
            </button>
            <a href="?export=1" class="btn btn-glass btn-xs" title="Export CSV">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            </a>
          </div>
        </div>
        <form class="history-filter <?= $search || $dateFrom || $dateTo ? 'open' : '' ?>" id="historyFilter" method="GET">
          <div class="filter-row">
            <input type="text" name="search" placeholder="Cari tanggal..." value="<?= htmlspecialchars($search) ?>">
            <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
            <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
            <button type="submit" class="btn btn-glass btn-xs">Terapkan</button>
            <a href="?" class="btn btn-glass btn-xs">Reset</a>
          </div>
        </form>
        <div class="history-body">
          <?php if (count($bills) > 0): ?>
          <div class="table-wrap">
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
                <?php foreach ($bills as $b): ?>
                <tr class="<?= $b['status'] === 'active' ? 'tr-active' : '' ?>">
                  <td><?= formatTgl($b['enter_at']) ?></td>
                  <td><?= $b['exit_at'] ? formatTgl($b['exit_at']) : '<span class="badge-active">Aktif</span>' ?></td>
                  <td><?= $b['duration_minutes'] ? $b['duration_minutes'] . ' menit' : '-' ?></td>
                  <td class="td-cost">Rp <?= number_format($b['total_cost'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="history-empty">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.3">
              <rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M3 11V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4"/>
            </svg>
            <p>Belum ada riwayat parkir</p>
          </div>
          <?php endif ?>
        </div>
      </div>
    </main>
  </div>

  <?php if ($bill): ?>
  <script>window.activeBillEnterAt = '<?= $bill['enter_at'] ?>';</script>
  <?php endif ?>
  <script>
    var prevStatus = '<?= $slot ? $slot['status'] : 'empty' ?>';

    function formatCost(minutes) {
      var hours = Math.ceil(minutes / 60);
      var cost = Math.max(1, hours) * 5000;
      return 'Rp ' + cost.toLocaleString('id-ID');
    }

    function formatDuration(seconds) {
      var h = String(Math.floor(seconds / 3600)).padStart(2, '0');
      var m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
      var s = String(seconds % 60).padStart(2, '0');
      return h + ':' + m + ':' + s;
    }

    function updateClock() {
      var now = new Date();
      document.getElementById('liveClock').textContent =
        String(now.getHours()).padStart(2, '0') + ':' +
        String(now.getMinutes()).padStart(2, '0') + ':' +
        String(now.getSeconds()).padStart(2, '0');
    }

    function updateTimer() {
      if (window.activeBillEnterAt) {
        var now = new Date();
        var enter = new Date(window.activeBillEnterAt + ' UTC');
        var diffSec = Math.floor((now - enter) / 1000);
        var diffMin = Math.floor(diffSec / 60);
        if (diffSec > 0) {
          var timerEl = document.getElementById('timerDisplay');
          var costEl = document.getElementById('costDisplay');
          if (timerEl) timerEl.textContent = formatDuration(diffSec);
          if (costEl) costEl.textContent = formatCost(diffMin);
        }
      }
    }

    function toggleFilter() {
      var f = document.getElementById('historyFilter');
      f.classList.toggle('open');
    }

    function updateESP(updatedAt) {
      var espText = document.getElementById('espText');
      var espIcon = document.getElementById('espIcon');
      var updateText = document.getElementById('updateText');
      if (!espText || !espIcon) return;

      var now = new Date();
      var updated = updatedAt ? new Date(updatedAt + ' UTC') : null;
      var diff = updated ? (now - updated) / 1000 : 999;

      if (diff <= 35) {
        espText.textContent = 'Online';
        espText.className = 'stat-value stat-value--esp';
        espIcon.className = 'stat-icon esp-icon esp-online';
      } else {
        espText.textContent = 'Offline';
        espText.className = 'stat-value stat-value--esp esp-offline-text';
        espIcon.className = 'stat-icon esp-icon esp-offline';
      }

      if (updated && updateText) {
        updateText.textContent =
          String(updated.getHours()).padStart(2, '0') + ':' +
          String(updated.getMinutes()).padStart(2, '0') + ':' +
          String(updated.getSeconds()).padStart(2, '0');
      }
    }

    function pulseLoading() {
      var bar = document.getElementById('loadingBar');
      if (bar) {
        bar.classList.add('active');
        setTimeout(function() { bar.classList.remove('active'); }, 600);
      }
    }

    async function updateStatus() {
      try {
        pulseLoading();
        var res = await fetch('api.php');
        var data = await res.json();

        var slot = document.getElementById('parkingSlot');
        var statusText = document.getElementById('statusText');
        var ledIndicator = document.getElementById('ledIndicator');
        var statDot = document.getElementById('statDot');
        var distanceText = document.getElementById('distanceText');

        var newStatus = data.status;
        var changed = prevStatus && prevStatus !== newStatus;
        prevStatus = newStatus;

        if (newStatus === 'occupied') {
          slot.className = 'card card-slot occupied';
          if (statusText) statusText.textContent = 'Occupied';
          if (ledIndicator) ledIndicator.textContent = '\uD83D\uDD34';
          if (statDot) statDot.className = 'stat-dot dot-red';
        } else {
          slot.className = 'card card-slot empty';
          if (statusText) statusText.textContent = 'Empty';
          if (ledIndicator) ledIndicator.textContent = '\uD83D\uDFE2';
          if (statDot) statDot.className = 'stat-dot dot-green';
        }

        if (changed) {
          slot.classList.add('status-changing');
          setTimeout(function() { slot.classList.remove('status-changing'); }, 700);
        }

        if (data.distance_cm !== null) {
          if (distanceText) distanceText.textContent = data.distance_cm + ' cm';
          var distEl = slot.querySelector('.slot-distance');
          if (distEl) distEl.textContent = data.distance_cm + ' cm';
        }

        updateESP(data.updated_at);

        var billCard = document.getElementById('billCard');
        var billEnter = data.active_bill ? data.active_bill.enter_at : null;

        if (billEnter) {
          if (!billCard || billCard.classList.contains('hidden')) {
            location.reload();
          } else {
            window.activeBillEnterAt = billEnter;
          }
        } else {
          if (billCard && !billCard.classList.contains('hidden')) {
            location.reload();
          }
        }

        document.body.classList.remove('is-loading');
      } catch (_) {
        updateESP(null);
      }
    }

    document.body.classList.add('is-loading');

    updateClock();
    setInterval(updateClock, 1000);

    if (window.activeBillEnterAt) {
      updateTimer();
      setInterval(updateTimer, 1000);
    }

    updateStatus();
    setInterval(updateStatus, 5000);
  </script>
</body>
</html>
