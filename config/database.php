<?php

$dbPath = __DIR__ . '/../data/booking_database.sqlite';
$isNewDatabase = !file_exists($dbPath);

$pdo = new PDO('sqlite:' . $dbPath);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // настройка отработой ошибок
$pdo->exec('PRAGMA foreign_keys = ON');

$sql1 = "
    CREATE TABLE IF NOT EXISTS rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL CHECK(length(name) <= 100),
        occupancy INTEGER NOT NULL CHECK(occupancy > 0),
        is_active BOOLEAN NOT NULL DEFAULT TRUE
    )
";
$sql2 = "
    CREATE TABLE IF NOT EXISTS bookings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_room INTEGER NOT NULL,
        client_name TEXT NOT NULL CHECK(length(client_name) <= 100),
        starts_at DATETIME NOT NULL,
        ends_at DATETIME NOT NULL,
        status TEXT NOT NULL CHECK(status IN ('pending', 'confirmed', 'cancelled')),
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CHECK (ends_at > starts_at),
        FOREIGN KEY (id_room) REFERENCES rooms(id)
        ON DELETE CASCADE
    )
";

$pdo->exec($sql1);
$pdo->exec($sql2);

if ($isNewDatabase) {
    $seedSql = file_get_contents(__DIR__ . '/../data/seed.sql');
    $pdo->exec($seedSql);
}
