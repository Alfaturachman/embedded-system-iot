-- Pastikan slot 1 ada
INSERT IGNORE INTO parking_slots (slot_number, status) VALUES (1, 'empty');

-- Dummy data: 3 riwayat parkir
INSERT INTO parking_bills (slot_id, enter_at, exit_at, duration_minutes, total_cost, status) VALUES
(
  (SELECT id FROM parking_slots WHERE slot_number = 1),
  NOW() - INTERVAL 3 HOUR,
  NOW() - INTERVAL 2 HOUR,
  60,
  CEIL(60 / 60) * 5000,
  'done'
),
(
  (SELECT id FROM parking_slots WHERE slot_number = 1),
  NOW() - INTERVAL 5 HOUR,
  NOW() - INTERVAL 3 HOUR + INTERVAL 30 MINUTE,
  90,
  CEIL(90 / 60) * 5000,
  'done'
),
(
  (SELECT id FROM parking_slots WHERE slot_number = 1),
  NOW() - INTERVAL 8 HOUR,
  NOW() - INTERVAL 5 HOUR,
  180,
  CEIL(180 / 60) * 5000,
  'done'
);

-- Dummy log parkir
INSERT INTO parking_log (slot_id, action, distance_cm, created_at) VALUES
((SELECT id FROM parking_slots WHERE slot_number = 1), 'enter', 5, NOW() - INTERVAL 3 HOUR),
((SELECT id FROM parking_slots WHERE slot_number = 1), 'exit', 45, NOW() - INTERVAL 2 HOUR),
((SELECT id FROM parking_slots WHERE slot_number = 1), 'enter', 7, NOW() - INTERVAL 5 HOUR),
((SELECT id FROM parking_slots WHERE slot_number = 1), 'exit', 50, NOW() - INTERVAL 3 HOUR + INTERVAL 30 MINUTE),
((SELECT id FROM parking_slots WHERE slot_number = 1), 'enter', 3, NOW() - INTERVAL 8 HOUR),
((SELECT id FROM parking_slots WHERE slot_number = 1), 'exit', 42, NOW() - INTERVAL 5 HOUR);
