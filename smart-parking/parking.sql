CREATE TABLE IF NOT EXISTS parking_slots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slot_number INT NOT NULL UNIQUE,
  status ENUM('empty','occupied') DEFAULT 'empty',
  distance_cm DECIMAL(5,1) DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS parking_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slot_id INT NOT NULL,
  action ENUM('enter','exit') NOT NULL,
  distance_cm DECIMAL(5,1) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (slot_id) REFERENCES parking_slots(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS parking_bills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slot_id INT NOT NULL,
  enter_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  exit_at TIMESTAMP NULL,
  duration_minutes INT DEFAULT NULL,
  total_cost INT DEFAULT 0,
  status ENUM('active','done') DEFAULT 'active',
  FOREIGN KEY (slot_id) REFERENCES parking_slots(id) ON DELETE CASCADE
);

INSERT INTO parking_slots (slot_number, status) VALUES (1, 'empty');
