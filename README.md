# API IoT - Data Rumah

Sistem API berbasis PHP (PDO) dan MySQL untuk menghubungkan perangkat IoT (ESP32/NodeMCU) dengan database terpusat, dilengkapi dashboard web modern dan bot WhatsApp.

## Struktur Folder

```
api-st/
├── .gitignore
├── README.md
├── style.css                     # Stylesheet dashboard Data Rumah
│
├── *.php                         # API & CRUD (latihan data_rumah)
├── arduino_*.txt                 # Contoh kode ESP32 (data_rumah)
│
├── wa-bot/                       # WhatsApp Bot (Node.js)
│   ├── package.json
│   ├── index.js                  # Bot utama (+ perintah !parkir)
│   ├── wa_migration.sql          # Migration tabel WA
│   └── node_modules/
│
└── smart-parking/                # 🚗 Smart Parking System (UAS)
    ├── koneksi.php               # Koneksi database
    ├── api.php                   # JSON API untuk ESP32
    ├── index.php                 # Dashboard parkir (dark mode)
    ├── style.css                 # Stylesheet dark theme
    ├── parking.sql               # Migration tabel parkir
    └── esp32_smart_parking.txt   # Arduino code ESP32
```

## 1. Konfigurasi Database

Kredensial diatur dalam `koneksi.php`:

```php
$host     = "localhost";
$username = "root";
$password = "";
$database = "api-st";
```

## 2. Skema Database

Buat database `api-st`, lalu jalankan:

```sql
CREATE TABLE `data_rumah` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `keterangan` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sensor_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `data_rumah_id` int DEFAULT NULL,
  `nilai` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `data_rumah_id` (`data_rumah_id`),
  CONSTRAINT `sensor_log_ibfk_1` FOREIGN KEY (`data_rumah_id`) REFERENCES `data_rumah` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## 3. Fitur Web (Dashboard + CRUD)

| Aksi          | URL                      | Tampilan                   |
| ------------- | ------------------------ | -------------------------- |
| Dashboard     | `index.php`              | Stats cards + tabel modern |
| Tambah data   | `tambah.php`             | Form minimalis             |
| Edit data     | `edit.php?id={id}`       | Form minimalis             |
| Hapus data    | `hapus.php?id={id}`      | Konfirmasi + redirect      |
| Detail (JSON) | `baca-siang.php?id={id}` | API endpoint               |

Dashboard menampilkan statistik otomatis: total data dan jumlah per-status dengan warna aksen berbeda.

## 4. Smart Parking System (UAS)

Sistem monitoring parkir 1 slot menggunakan ESP32 + HC-SR04 + LED indikator.

### 4.1 Hardware

| Komponen  | Fungsi                                            | Pin GPIO                    |
| --------- | ------------------------------------------------- | --------------------------- |
| ESP32     | Kontrol utama + WiFi                              | -                           |
| HC-SR04   | Deteksi jarak mobil (threshold ≤ 20cm = occupied) | TRIG = **5**, ECHO = **18** |
| LED Merah | Menyala jika ada mobil                            | **19**                      |
| LED Hijau | Menyala jika kosong                               | **21**                      |

### 4.2 Database

Jalankan `smart-parking/parking.sql`:

```bash
mysql -u root api-st < smart-parking/parking.sql
```

Tabel:

- `parking_slots` — 1 slot with status & jarak
- `parking_log` — riwayat masuk/keluar
- `parking_bills` — billing parkir (enter_at, exit_at, durasi, biaya, status active/done)

Biaya parkir: **Rp 5.000 / jam** (flat, minimal Rp 5.000).<br>
Rumus: `CEIL(durasi_menit / 60) × 5000`

### 4.3 API Endpoint

`smart-parking/api.php`

| Method                        | Deskripsi                                                                        |
| ----------------------------- | -------------------------------------------------------------------------------- |
| **GET**                       | Ambil status slot parkir + `active_bill` jika ada                                |
| **POST** `slot=1&distance=15` | Update jarak, otomatis deteksi occupied/empty, log, **dan billing (enter/exit)** |

Response GET saat terisi:

```json
{
    "slot_number": 1,
    "status": "occupied",
    "distance_cm": 15.0,
    "updated_at": "2026-05-22 18:00:04",
    "active_bill": {
        "id": 1,
        "enter_at": "2026-05-22 17:00:04",
        "duration_minutes": 60,
        "total_cost": 5000
    }
}
```

### 4.4 Cara Kerja

1. ESP32 baca jarak HC-SR04 setiap 3 detik
2. Kirim POST ke `api.php` dengan `slot=1&distance=<jarak>`
3. API update DB: jika ≤ 20cm → occupied, > 20cm → empty
4. API log otomatis jika ada perubahan status (enter/exit)
5. ESP32 terima response JSON, nyalakan LED sesuai status
6. Dashboard `index.php` menampilkan status real-time (refresh tiap 5 detik)

### 4.5 Dashboard

Buka `smart-parking/index.php` di browser — tampilan dark mode dengan:

- Visual slot parkir (SVG mobil + status 🟢/🔴)
- Status + jarak real-time (refresh tiap 5 detik)
- **Kartu billing aktif** — durasi live counter (update tiap detik) + biaya实时
- Riwayat parkir + biaya dari tabel `parking_bills`

### 4.6 WhatsApp Bot

Cek status parkir dan rekap dari WhatsApp via bot:

| Perintah  | Fungsi                                      |
| --------- | ------------------------------------------- |
| `!parkir` | Status slot (🟢 Kosong / 🔴 Terisi) + biaya |
| `!rekap`  | Riwayat parkir hari ini + total pendapatan  |

## 7. WhatsApp Bot

Bot WhatsApp untuk memantau dan mengontrol device dari jarak jauh via chat.

### 7.1 Persiapan Database

Jalankan `wa-bot/wa_migration.sql` untuk membuat tabel `wa_messages` dan `wa_replies`:

```bash
mysql -u root api-st < wa-bot/wa_migration.sql
```

### 7.2 Menjalankan Bot

```bash
cd wa-bot
npm start
```

Scan QR code yang muncul di terminal dengan WhatsApp Anda. Bot akan aktif dan siap menerima perintah.

### 7.3 Fitur Bot

- **Semua pesan masuk** otomatis tersimpan ke tabel `wa_messages`
- **Auto-reply** berdasarkan keyword dari tabel `wa_replies`
- **Riwayat perubahan** tercatat di tabel `history`

### 7.4 Perintah

| Perintah            | Fungsi                                        |
| ------------------- | --------------------------------------------- |
| `!list` / `!status` | Menampilkan semua device data_rumah           |
| `!on 1`             | Menyalakan device data_rumah dengan ID        |
| `!off 1`            | Mematikan device data_rumah dengan ID         |
| `!detail 1`         | Menampilkan detail device data_rumah          |
| `!parkir`           | Status parkir (🟢 kosong / 🔴 terisi + biaya) |
| `!rekap`            | Riwayat parkir hari ini + total pendapatan    |
| `!help`             | Menampilkan bantuan                           |

### 7.5 Menambah Aturan Auto-Reply

Masukkan data ke tabel `wa_replies`:

```sql
INSERT INTO wa_replies (keyword, reply_text) VALUES ('pagi', 'Selamat pagi! Ada yang bisa dibantu?');
```

Bot akan otomatis membalas jika pesan mengandung keyword yang terdaftar.

## 8. API Endpoint untuk IoT

`baca-siang.php?id={id}` — mendukung GET dan POST, mengembalikan JSON.

### GET — Baca status device

```
GET /api-st/baca-siang.php?id=2
```

Response:

```json
{
    "id": "2",
    "keterangan": "Lampu Ruang Tamu",
    "status": "on"
}
```

### POST — Kirim data sensor + baca status

```
POST /api-st/baca-siang.php?id=2
Content-Type: application/x-www-form-urlencoded

nilai=28
```

## 9. Contoh ESP32 dengan WiFi

File: `arduino_wifi.txt` — kode lengkap ESP32 yang membaca/ menulis status device via API.

**Catatan:** ESP32 membutuhkan library **ArduinoJson** (versi 7.x). Install melalui Library Manager di Arduino IDE.

## 10. Perbaikan dari versi sebelumnya

- **PDO + Prepared Statements** — menggantikan `mysqli_query` dengan query parameter untuk keamanan SQL injection.
- **JSON API** — endpoint IoT sekarang mengembalikan JSON, bukan HTML.
- **Centralized config** — koneksi database ada di satu file (`koneksi.php`).
- **XSS protection** — semua output HTML menggunakan `htmlspecialchars()`.
- **Input validation** — validasi field wajib diisi sebelum diproses.
- **Transactions** — operasi CRUD + log dibungkus transaction.
- **Non-blocking Arduino** — `millis()` menggantikan `delay()`.
- **WiFi reconnect** — ESP32 otomatis reconnect saat WiFi putus.
- **Dashboard modern** — stats cards, tabel responsif, desain minimalis dengan CSS murni.
- **WhatsApp Bot** — kontrol device via chat dengan Node.js + whatsapp-web.js.
