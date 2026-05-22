<p align="center">
  <img src="https://img.shields.io/badge/ESP32-Embedded%20System-E7352C?style=flat-square&logo=espressif" alt="ESP32">
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=flat-square&logo=mysql" alt="MySQL">
  <img src="https://img.shields.io/badge/Node.js-22.x-339933?style=flat-square&logo=nodedotjs" alt="Node.js">
  <img src="https://img.shields.io/badge/WhatsApp%20Bot-25D366?style=flat-square&logo=whatsapp" alt="WhatsApp">
  <img src="https://img.shields.io/badge/UAS-Sistem%20Tertanam-0f172a?style=flat-square" alt="UAS">
</p>

<h1 align="center">Smart Parking System</h1>
<p align="center">Sistem parkir cerdas berbasis IoT — ESP32 + HC-SR04 + API + Dashboard + WhatsApp Bot</p>

---

## Daftar Isi

- [Tentang Project](#-tentang-project)
- [Fitur](#-fitur)
- [Arsitektur Sistem](#-arsitektur-sistem)
- [Struktur Folder](#-struktur-folder)
- [Persyaratan](#-persyaratan)
- [Instalasi](#-instalasi)
- [Smart Parking System](#-smart-parking-system-uas)
- [WhatsApp Bot](#-whatsapp-bot)
- [API Endpoint (ESP32)](#-api-endpoint-esp32)
- [Screenshot](#-screenshot)
- [Video Demo](#-video-demo)
- [Teknologi](#-teknologi)
- [Lisensi](#-lisensi)

---

## Tentang Project

Project ini adalah tugas **UAS Sistem Tertanam** yang mengimplementasikan **Smart Parking System** menggunakan ESP32. Sistem memonitoring 1 slot parkir secara real-time dengan deteksi jarak HC-SR04, menampilkan status di dashboard web, menghitung biaya parkir otomatis, dan dapat diakses via WhatsApp bot.

| Aspek           | Detail                                 |
| --------------- | -------------------------------------- |
| **Mata Kuliah** | Sistem Tertanam (Embedded System)      |
| **Tugas**       | Ujian Akhir Semester (UAS)             |
| **Tema**        | Smart Parking System                   |
| **Platform**    | ESP32 + Web API + MySQL + WhatsApp Bot |
| **Tahun**       | 2026                                   |

---

## Fitur

### Hardware

| Fitur               | Komponen                                |
| ------------------- | --------------------------------------- |
| Deteksi jarak mobil | HC-SR04 Ultrasonic Sensor               |
| Lampu indikator     | LED Merah (terisi) + LED Hijau (kosong) |

### Web Dashboard

| Fitur             | Detail                                      |
| ----------------- | ------------------------------------------- |
| Status real-time  | Visual slot parkir + jarak (update 5 detik) |
| Live billing      | Durasi + biaya parkir (update tiap detik)   |
| Riwayat parkir    | Tabel masuk/keluar + biaya                  |
| Desain responsive | Dark mode, mobile friendly                  |

### WhatsApp Bot

| Fitur        | Detail                                     |
| ------------ | ------------------------------------------ |
| `!parkir`    | Cek status + durasi + biaya aktif          |
| `!rekap`     | Riwayat parkir hari ini + total pendapatan |
| Auto-reply   | Balas otomatis berdasarkan keyword         |
| Log otomatis | Semua pesan tersimpan ke database          |

### Billing System

| Kondisi | Biaya            |
| ------- | ---------------- |
| < 1 jam | Rp **5.000**     |
| 1 jam   | Rp **5.000**     |
| 2 jam   | Rp **10.000**    |
| n jam   | **n × Rp 5.000** |

---

## Arsitektur Sistem

```
┌──────────────────────────────────────────────────────────┐
│                        ESP32                              │
│  ┌──────────┐  ┌──────────────┐  ┌──────────────────┐   │
│  │ HC-SR04  │  │ LED Merah    │  │ LED Hijau        │   │
│  │ (jarak)  │  │ (terisi)     │  │ (kosong)         │   │
│  └────┬─────┘  └──────┬───────┘  └────────┬─────────┘   │
│       │               │                    │             │
│       └───────────────┴────────────────────┘             │
│                        │                                 │
│                  WiFi (HTTP POST)                         │
└────────────────────────┬─────────────────────────────────┘
                         │
                         ▼
              ┌──────────────────┐
              │  api.php (JSON)  │
              │  - Update jarak  │
              │  - Status enter/ │
              │    exit + billing│
              └────────┬─────────┘
                       │
                 ┌─────┴──────┐
                 │  MySQL DB  │
                 │  parking_  │
                 │  slots     │
                 │  parking_  │
                 │  log       │
                 │  parking_  │
                 │  bills     │
                 └─────┬──────┘
                       │
              ┌────────┴────────────────┐
              │                         │
              ▼                         ▼
    ┌─────────────────┐     ┌──────────────────┐
    │  Web Dashboard  │     │  WhatsApp Bot    │
    │  (index.php)    │     │  (Node.js)       │
    │  - Visual slot  │     │  - !parkir       │
    │  - Live timer   │     │  - !rekap        │
    │  - Riwayat      │     │  - Auto-reply    │
    └─────────────────┘     └──────────────────┘
```

---

## Struktur Folder

```
smart-parking-iot/
├── .gitignore
├── README.md
│
├── wa-bot/                       # WhatsApp Bot (Node.js)
│   ├── package.json
│   ├── index.js                  # Bot utama
│   ├── wa_migration.sql          # Migration tabel WA
│   └── node_modules/
│
    └── smart-parking/                # Smart Parking System (UAS)
    ├── koneksi.php               # Koneksi database
    ├── api.php                   # JSON API untuk ESP32
    ├── index.php                 # Dashboard parkir
    ├── style.css                 # Dark theme stylesheet
    ├── parking.sql               # Migration tabel parkir
    ├── dummy_data.sql            # Sample data (3 record)
    └── esp32_smart_parking.txt   # Arduino code ESP32
```

> **Catatan:** Folder `wa-bot` dan `smart-parking` terpisah karena menggunakan stack yang berbeda (Node.js vs PHP), namun berbagi database yang sama (`api-st`).

---

## Persyaratan

### Software

| Tools           | Minimal Versi           |
| --------------- | ----------------------- |
| XAMPP / Laragon | PHP 8.x + MySQL 5.7+    |
| Node.js         | 18.x / 20.x / 22.x      |
| npm             | 9+                      |
| Web Browser     | Chrome / Firefox / Edge |

### Hardware (untuk deployment)

| Komponen                  | Jumlah     |
| ------------------------- | ---------- |
| ESP32 (NodeMCU / WROOM)   | 1          |
| HC-SR04 Ultrasonic Sensor | 1          |
| LED Merah                 | 1          |
| LED Hijau                 | 1          |
| Resistor 220Ω             | 2          |
| Breadboard + Kabel jumper | Secukupnya |

---

## Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/username/smart-parking-iot.git
cd smart-parking-iot
```

### 2. Setup Database

Buat database `api-st` di phpMyAdmin / MySQL CLI, lalu jalankan migration:

```bash
# Migration smart parking
mysql -u root api-st < smart-parking/parking.sql

# (Opsional) Data dummy untuk testing
mysql -u root api-st < smart-parking/dummy_data.sql

# Migration WhatsApp bot
mysql -u root api-st < wa-bot/wa_migration.sql
```

### 3. Konfigurasi Koneksi DB

Edit `smart-parking/koneksi.php` jika kredensial MySQL berbeda:

```php
$host     = "localhost";
$dbname   = "api-st";
$username = "root";
$password = "";
```

### 4. Jalankan Web Server

Akses dashboard melalui browser:

```
http://localhost/smart-parking/
```

### 5. Jalankan WhatsApp Bot

```bash
cd wa-bot
npm install
npm start
```

Scan QR code yang muncul di terminal dengan WhatsApp. Bot siap digunakan.

### 6. Upload ke ESP32

1. Buka `smart-parking/esp32_smart_parking.txt` di Arduino IDE
2. Ganti `serverUrl` dengan IP server kamu (baris ~20)
3. Sesuaikan SSID/password WiFi jika perlu
4. Upload ke ESP32

---

## Smart Parking System (UAS)

### Hardware Pinout

| Komponen     | Fungsi             | Pin GPIO |
| ------------ | ------------------ | -------- |
| HC-SR04 TRIG | Trigger ultrasonik | **5**    |
| HC-SR04 ECHO | Echo ultrasonik    | **18**   |
| LED Merah    | Indikator terisi   | **19**   |
| LED Hijau    | Indikator kosong   | **21**   |

> Skema rangkaian:
>
> - HC-SR04 VCC → 5V, GND → GND
> - LED Merah (+) → GPIO 19 (via resistor 220Ω), (-) → GND
> - LED Hijau (+) → GPIO 21 (via resistor 220Ω), (-) → GND

### Cara Kerja

```
ESP32 loop (setiap 3 detik):
1. Baca jarak dari HC-SR04
2. Kirim POST ke api.php: slot=1&distance=<jarak>
3. API menentukan status:
   - jarak ≤ 20cm → "occupied" (ada mobil)
   - jarak > 20cm → "empty" (kosong)
4. API UPDATE database + billing otomatis
5. ESP32 terima response JSON
6. ESP32 nyalakan LED sesuai status
7. Dashboard web refresh tiap 5 detik via AJAX
```

### API Endpoint

**URL:** `smart-parking/api.php`

| Method   | Parameter            | Deskripsi                                   | Response                                          |
| -------- | -------------------- | ------------------------------------------- | ------------------------------------------------- |
| **GET**  | -                    | Ambil status slot + active bill             | `{slot_number, status, distance_cm, active_bill}` |
| **POST** | `slot=1&distance=15` | Update jarak + deteksi enter/exit + billing | `{slot_number, status, distance_cm, active_bill}` |

Contoh response GET saat terisi:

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

### Dashboard

Akses `smart-parking/index.php` di browser untuk melihat:

- **Visual slot parkir** — SVG mobil dengan status (hijau/merah)
- **Real-time monitor** — jarak + status update tiap 5 detik
- **Billing aktif** — durasi parkir (counter live) + biaya
- **Riwayat parkir** — semua transaksi dengan enter_at, exit_at, durasi, biaya

---

## WhatsApp Bot

### Fitur

- Semua pesan masuk otomatis tersimpan ke tabel `wa_messages`
- Auto-reply berdasarkan keyword dari tabel `wa_replies`
- Perintah khusus parkir

### Perintah Lengkap

| Perintah  | Fungsi                    | Contoh    |
| --------- | ------------------------- | --------- |
| `!help`   | Menampilkan bantuan       | `!help`   |
| `!parkir` | Cek status parkir + biaya | `!parkir` |
| `!rekap`  | Riwayat parkir hari ini   | `!rekap`  |

### Contoh Output

**`!parkir`** (saat terisi):

```
┌── *Smart Parking* ──
│ 🔴 Slot 1: *Terisi* (15cm)
│ Durasi: 2j 30m
│ Biaya: Rp 15.000
└─────────────────────
```

**`!rekap`**:

```
┌── *Rekap Parkir Hari Ini* ──
│ ✅ 12:00 | 180m | Rp 15.000
│ ✅ 15:00 | 90m  | Rp 10.000
│ ✅ 17:00 | 60m  | Rp 5.000
│
│ 💰 *Total: Rp 30.000*
└──────────────────────────────
```

### Menambah Aturan Auto-Reply

```sql
INSERT INTO wa_replies (keyword, reply_text) VALUES
('pagi', 'Selamat pagi! Ada yang bisa dibantu?'),
('parkir', 'Ketik !parkir untuk melihat status parkir.');
```

---

## Screenshot

| Dashboard                                                |
| -------------------------------------------------------- |
| ![Dashboard](screenshot/screencapture-smart-parking.png) |

---

## Teknologi

| Stack          | Teknologi                                 |
| -------------- | ----------------------------------------- |
| **Hardware**   | ESP32, HC-SR04, LED                       |
| **Backend**    | PHP 8.x (PDO), MySQL                      |
| **Frontend**   | HTML5, CSS3, JavaScript (ES6+)            |
| **Bot**        | Node.js, whatsapp-web.js, qrcode-terminal |
| **Komunikasi** | HTTP REST JSON, WiFi (ESP32)              |
| **Tools**      | Arduino IDE, XAMPP/Laragon, VS Code       |

---

## Lisensi

Distributed under the MIT License. See `LICENSE` for more information.

---

<p align="center">
  <b>Smart Parking System</b> — UAS Sistem Tertanam<br>
  Dibuat dengan untuk tugas akhir semester sistem tertanam
</p>
