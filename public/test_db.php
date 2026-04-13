<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo '<h3>Test Database SQLite</h3>';

echo 'PHP_BINARY: ' . PHP_BINARY . '<br>';
echo 'Loaded php.ini: ' . php_ini_loaded_file() . '<br>';
echo 'pdo_sqlite loaded: ' . (extension_loaded('pdo_sqlite') ? 'YES' : 'NO') . '<br>';
echo 'sqlite3 loaded: ' . (extension_loaded('sqlite3') ? 'YES' : 'NO') . '<br>';
echo 'PDO drivers: ' . implode(', ', PDO::getAvailableDrivers()) . '<br>';

require_once __DIR__ . '/../app/database.php';

echo 'DB_PATH: ' . DB_PATH . '<br>';
echo 'Folder data exists: ' . (is_dir(dirname(DB_PATH)) ? 'YES' : 'NO') . '<br>';

$pdo = db();

echo 'Koneksi SQLite berhasil.<br>';
echo 'File DB exists: ' . (file_exists(DB_PATH) ? 'YES' : 'NO') . '<br>';