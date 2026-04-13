<?php
require_once __DIR__ . '/database.php';

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->query("PRAGMA table_info($table)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columns as $col) {
        if (($col['name'] ?? '') === $column) {
            return true;
        }
    }

    return false;
}

function initializeDatabase(): void
{
    $pdo = db();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS konten_iptv (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            no_urut INTEGER NOT NULL,
            nama_konten TEXT NOT NULL,
            durasi_menit INTEGER NOT NULL DEFAULT 0,
            durasi_detik INTEGER NOT NULL DEFAULT 0,
            requester TEXT NOT NULL,
            tanggal_mulai TEXT NULL,
            tanggal_selesai TEXT NULL,
            keterangan TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            email_notified INTEGER NOT NULL DEFAULT 0,
            email_notified_at TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    if (!columnExists($pdo, 'konten_iptv', 'jam_selesai')) {
        $pdo->exec("ALTER TABLE konten_iptv ADD COLUMN jam_selesai TEXT NULL");
    }

    if (!columnExists($pdo, 'konten_iptv', 'jam_mulai')) {
        $pdo->exec("ALTER TABLE konten_iptv ADD COLUMN jam_mulai TEXT NULL");
    }

    if (!columnExists($pdo, 'konten_iptv', 'auto_start_pending')) {
        $pdo->exec("ALTER TABLE konten_iptv ADD COLUMN auto_start_pending INTEGER NOT NULL DEFAULT 0");
    }

    if (!columnExists($pdo, 'konten_iptv', 'reminder_notified')) {
        $pdo->exec("ALTER TABLE konten_iptv ADD COLUMN reminder_notified INTEGER NOT NULL DEFAULT 0");
    }

    if (!columnExists($pdo, 'konten_iptv', 'reminder_notified_at')) {
        $pdo->exec("ALTER TABLE konten_iptv ADD COLUMN reminder_notified_at TEXT NULL");
    }

    $pdo->exec("
        CREATE INDEX IF NOT EXISTS idx_konten_iptv_is_active
        ON konten_iptv(is_active)
    ");

    $pdo->exec("
        CREATE INDEX IF NOT EXISTS idx_konten_iptv_tanggal_selesai
        ON konten_iptv(tanggal_selesai)
    ");

    $pdo->exec("
        CREATE INDEX IF NOT EXISTS idx_konten_iptv_auto_start_pending
        ON konten_iptv(auto_start_pending)
    ");
}

initializeDatabase();
