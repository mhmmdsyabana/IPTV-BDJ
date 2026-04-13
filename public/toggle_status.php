<?php
require_once __DIR__ . '/../app/auth.php';
require_auth();
require_once __DIR__ . '/../app/functions.php';

$id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
} else {
    $id = (int) ($_GET['id'] ?? 0);
}

if ($id <= 0) {
    setFlash('ID konten tidak valid.', 'error');
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$stmt = db()->prepare("SELECT * FROM konten_iptv WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('Konten tidak ditemukan.', 'error');
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$cannotActivateYet = ((int) $item['is_active'] === 0) && !canActivateManually($item);
if ($cannotActivateYet) {
    setFlash('Konten belum masuk tanggal mulai, jadi belum bisa diaktifkan.', 'error');
    $back = $_SERVER['HTTP_REFERER'] ?? app_url('dashboard.php');
    header('Location: ' . $back);
    exit;
}

$newStatus = ((int) $item['is_active'] === 1) ? 0 : 1;
$newAutoStartPending = 0;

$update = db()->prepare("
    UPDATE konten_iptv
    SET
        is_active = :is_active,
        auto_start_pending = :auto_start_pending,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = :id
");

$update->execute([
    'id' => $id,
    'is_active' => $newStatus,
    'auto_start_pending' => $newAutoStartPending,
]);

syncSpreadsheetContents();

setFlash('Status konten berhasil diperbarui.');
$back = $_SERVER['HTTP_REFERER'] ?? app_url('dashboard.php');
header('Location: ' . $back);
exit;
