<?php
function create_schema(PDO $pdo): void {
    $t = [
    "CREATE TABLE IF NOT EXISTS users(
        id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL, role ENUM('admin','operator','viewer') NOT NULL DEFAULT 'viewer',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP, last_login DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS settings(k VARCHAR(64) PRIMARY KEY, v TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS attempts(id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45), ts INT, INDEX(ip)) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS audit(
        id BIGINT AUTO_INCREMENT PRIMARY KEY, ts DATETIME DEFAULT CURRENT_TIMESTAMP,
        user VARCHAR(50), action VARCHAR(40), detail VARCHAR(255), ip VARCHAR(45), INDEX(ts)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS clips(
        id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL,
        device_serial VARCHAR(20) NOT NULL, device_name VARCHAR(120), channel TINYINT NOT NULL DEFAULT 1,
        source ENUM('live','sdcard') NOT NULL, codec VARCHAR(8) NULL, range_start DATETIME NULL, duration INT NOT NULL,
        file VARCHAR(80) NULL, size BIGINT NOT NULL DEFAULT 0,
        status ENUM('processing','ready','failed') NOT NULL DEFAULT 'processing', error VARCHAR(255) NULL,
        created_by VARCHAR(50), created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(status), INDEX(device_serial), INDEX(created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    foreach ($t as $sql) $pdo->exec($sql);
}
