<?php
require_once __DIR__ . '/../app/auth.php';
require_auth();
require_once __DIR__ . '/../app/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('ID konten tidak valid.', 'error');
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$stmt = db()->prepare("SELECT id, nama_konten FROM konten_iptv WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('Konten tidak ditemukan.', 'error');
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$delete = db()->prepare("DELETE FROM konten_iptv WHERE id = :id");
$delete->execute(['id' => $id]);

syncSpreadsheetContents();

setFlash('Konten berhasil dihapus.');
$back = $_SERVER['HTTP_REFERER'] ?? app_url('dashboard.php');
header('Location: ' . $back);
exit;
