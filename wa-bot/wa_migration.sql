-- Tabel untuk menyimpan pesan WhatsApp
CREATE TABLE IF NOT EXISTS wa_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `from` VARCHAR(20) NOT NULL,
  `name` VARCHAR(100) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `reply` TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel untuk aturan auto-reply
CREATE TABLE IF NOT EXISTS wa_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  keyword VARCHAR(100) NOT NULL,
  reply_text TEXT NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contoh aturan auto-reply
INSERT INTO wa_replies (keyword, reply_text) VALUES
('halo', 'Halo! Ada yang bisa dibantu? Ketik !help untuk melihat perintah.'),
('assalamualaikum', 'Waalaikumsalam. Ada yang bisa dibantu?'),
('makasih', 'Sama-sama!'),
('parkir', 'Ketik !parkir untuk melihat status parkir.');
