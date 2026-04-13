<?php
require_once __DIR__ . '/../app/auth.php';
require_auth();
require_once __DIR__ . '/../app/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$namaKonten = trim((string) ($_POST['nama_konten'] ?? ''));
$durasiMenit = (int) ($_POST['durasi_menit'] ?? 0);
$durasiDetik = (int) ($_POST['durasi_detik'] ?? 0);
$requester = trim((string) ($_POST['requester'] ?? ''));
$tanggalMulai = trim((string) ($_POST['tanggal_mulai'] ?? ''));
$tanggalSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));

if ($namaKonten === '' || $requester === '') {
    setFlash('Nama konten dan requester wajib diisi.', 'error');
    header('Location: ' . app_url('dashboard.php?open_modal=1'));
    exit;
}

if ($durasiDetik < 0 || $durasiDetik > 59) {
    setFlash('Durasi detik harus berada di antara 0 sampai 59.', 'error');
    header('Location: ' . app_url('dashboard.php?open_modal=1'));
    exit;
}

if ($tanggalSelesai !== '' && $jamSelesai === '') {
    setFlash('Jika tanggal selesai diisi, jam selesai juga wajib diisi agar notifikasi akurat.', 'error');
    header('Location: ' . app_url('dashboard.php?open_modal=1'));
    exit;
}

$noUrut = nextNoUrut();
$isActive = shouldAutoStartOnCreate($tanggalMulai) ? 1 : 0;
$autoStartPending = $isActive === 1 ? 0 : 1;

$stmt = db()->prepare("
    INSERT INTO konten_iptv (
        no_urut,
        nama_konten,
        durasi_menit,
        durasi_detik,
        requester,
        tanggal_mulai,
        tanggal_selesai,
        keterangan,
        is_active,
        auto_start_pending,
        email_notified,
        updated_at
    ) VALUES (
        :no_urut,
        :nama_konten,
        :durasi_menit,
        :durasi_detik,
        :requester,
        :tanggal_mulai,
        :tanggal_selesai,
        :keterangan,
        :is_active,
        :auto_start_pending,
        0,
        CURRENT_TIMESTAMP
    )
");

$stmt->execute([
    'no_urut' => $noUrut,
    'nama_konten' => $namaKonten,
    'durasi_menit' => $durasiMenit,
    'durasi_detik' => $durasiDetik,
    'requester' => $requester,
    'tanggal_mulai' => $tanggalMulai !== '' ? $tanggalMulai : null,
    'tanggal_selesai' => $tanggalSelesai !== '' ? $tanggalSelesai : null,
    'keterangan' => $keterangan !== '' ? $keterangan : null,
    'is_active' => $isActive,
    'auto_start_pending' => $autoStartPending,
]);

syncSpreadsheetContents();

setFlash('Konten IPTV berhasil ditambahkan.');
header('Location: ' . app_url('dashboard.php'));
exit;
