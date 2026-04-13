<?php
require_once __DIR__ . '/../app/auth.php';
require_auth();
require_once __DIR__ . '/../app/functions.php';

$lifecycleChanged = processScheduledContents();
$lifecycleChanged = processReminderContents() || $lifecycleChanged;
$lifecycleChanged = processExpiredContents(false) || $lifecycleChanged;
if ($lifecycleChanged) {
    syncSpreadsheetContents();
}

$flash = getFlash();
$search = trim((string) ($_GET['q'] ?? ''));
$filter = trim((string) ($_GET['filter'] ?? 'all'));
$allowedFilters = ['all', 'active', 'inactive', 'expired'];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$contents = getAllContents($search, $filter);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Konten - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand-stack">
                <div class="brand-mark">IPTV</div>
                <div class="brand-title">IPTV Content Manager</div>
                <div class="brand-subtitle">Bandara - Konten Monitoring</div>
            </div>

            <div class="sidebar-divider"></div>

            <div class="nav-section-label">Menu Utama</div>

            <nav class="sidebar-nav">
                <a href="<?= e(app_url('dashboard.php')) ?>" class="nav-link">
                    <span class="nav-icon nav-icon--dashboard" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 13.5L12 5l9 8.5"></path>
                            <path d="M5.5 11.5V20h13v-8.5"></path>
                            <path d="M10 20v-5h4v5"></path>
                        </svg>
                    </span>
                    <span class="nav-copy">
                        <span class="nav-title">Dashboard</span>
                        <span class="nav-desc">Ringkasan monitoring</span>
                    </span>
                    <span class="nav-arrow">&rsaquo;</span>
                </a>
                <a href="<?= e(app_url('tambah_konten.php')) ?>" class="nav-link">
                    <span class="nav-icon nav-icon--add" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 5v14"></path>
                            <path d="M5 12h14"></path>
                            <path d="M6.5 4.5h11A1.5 1.5 0 0 1 19 6v12a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 18V6a1.5 1.5 0 0 1 1.5-1.5z"></path>
                        </svg>
                    </span>
                    <span class="nav-copy">
                        <span class="nav-title">Tambah Konten</span>
                        <span class="nav-desc">Input konten baru</span>
                    </span>
                    <span class="nav-arrow">&rsaquo;</span>
                </a>
                <a href="<?= e(app_url('semua_konten.php')) ?>" class="nav-link active">
                    <span class="nav-icon nav-icon--list" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M9 6.5h10"></path>
                            <path d="M9 12h10"></path>
                            <path d="M9 17.5h10"></path>
                            <path d="M5 6.5h.01"></path>
                            <path d="M5 12h.01"></path>
                            <path d="M5 17.5h.01"></path>
                        </svg>
                    </span>
                    <span class="nav-copy">
                        <span class="nav-title">Semua Konten</span>
                        <span class="nav-desc">Riwayat dan filter</span>
                    </span>
                    <span class="nav-arrow">&rsaquo;</span>
                </a>
                <?php $spreadsheetUrl = resolveSpreadsheetUrl(); ?>
                <a href="<?= e($spreadsheetUrl) ?>" class="nav-link"<?= $spreadsheetUrl !== '#' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span class="nav-icon nav-icon--sheet" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 3.5h7l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 20V5A1.5 1.5 0 0 1 7.5 3.5z"></path>
                            <path d="M14 3.5V8h4"></path>
                            <path d="M8.5 11h7"></path>
                            <path d="M8.5 14.5h7"></path>
                            <path d="M8.5 18h5"></path>
                        </svg>
                    </span>
                    <span class="nav-copy">
                        <span class="nav-title">Spreadsheet</span>
                        <span class="nav-desc">Buka sinkron data live</span>
                    </span>
                    <span class="nav-arrow">&rsaquo;</span>
                </a>
                <a href="<?= e(app_url('logout.php')) ?>" class="nav-link js-logout-link">
                    <span class="nav-icon nav-icon--logout" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M14 7l5 5-5 5"></path>
                            <path d="M19 12H9"></path>
                            <path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"></path>
                        </svg>
                    </span>
                    <span class="nav-copy">
                        <span class="nav-title">Logout</span>
                        <span class="nav-desc">Keluar dari aplikasi</span>
                    </span>
                    <span class="nav-arrow">&rsaquo;</span>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">
            <div><strong>Versi <?= e(APP_VERSION) ?></strong></div>
            <div id="serverClock" data-server-ts="<?= time() ?>" data-server-tz="<?= e(date_default_timezone_get()) ?>">
                <?= date('d/m/Y, H:i:s') ?>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <div class="page-topbar">
            <div>
                <h1 class="page-title">Semua Konten IPTV</h1>
                <p class="page-subtitle">
                    Menampilkan seluruh data konten, termasuk active, inactive, dan expired.
                </p>
            </div>

            <div class="top-actions">
                <a href="<?= e(app_url('tambah_konten.php')) ?>" class="btn btn-primary">+ Tambah Konten</a>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Riwayat Konten</h2>
                    <p class="panel-subtitle">
                        Gunakan pencarian dan filter untuk melihat data secara lebih cepat.
                    </p>
                </div>

                <form method="GET" class="search-form search-form--inline search-form--wide">
                    <input type="text" name="q" class="input" value="<?= e($search) ?>" placeholder="Cari nama, requester, no, keterangan">
                    <select name="filter" class="input input-select">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Semua</option>
                        <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="expired" <?= $filter === 'expired' ? 'selected' : '' ?>>Expired</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                    <a href="<?= e(app_url('semua_konten.php')) ?>" class="btn btn-secondary">Reset</a>
                </form>
            </div>

            <div class="table-wrap">
                <table class="clean-table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Konten</th>
                        <th>Durasi</th>
                        <th>Requester</th>
                        <th>Tgl Mulai</th>
                        <th>Tgl Selesai</th>
                        <th>Keterangan</th>
                        <th>Notif Email</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$contents): ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    Data tidak ditemukan. Coba ubah kata kunci pencarian atau filter status.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($contents as $index => $row): ?>
                            <?php
                            $status = getContentDisplayStatus($row);
                            $canActivate = canActivateManually($row);
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><div class="cell-title"><?= e($row['nama_konten']) ?></div></td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?= e(formatDuration((int) $row['durasi_menit'], (int) $row['durasi_detik'])) ?>
                                    </span>
                                </td>
                                <td><?= e($row['requester']) ?></td>
                                <td><?= e(formatDateId($row['tanggal_mulai'])) ?></td>
                                <td><?= e(formatDateId($row['tanggal_selesai'])) ?></td>
                                <td><?= e($row['keterangan'] ?: '-') ?></td>
                                <td>
                                    <?php if ((int) $row['email_notified'] === 1): ?>
                                        <span class="badge badge-success">Terkirim</span>
                                    <?php else: ?>
                                        <span class="badge badge-neutral">Belum</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= e(statusBadgeClass($status)) ?>">
                                        <?= e($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <form method="POST" action="<?= e(app_url('toggle_status.php')) ?>" class="inline-form" onsubmit="return confirm('Ubah status konten ini?');">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <?php if ((int) $row['is_active'] === 1): ?>
                                                <button type="submit" class="btn btn-danger btn-sm">Deactivate</button>
                                            <?php elseif ($canActivate): ?>
                                                <button type="submit" class="btn btn-primary btn-sm">Activate</button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-secondary btn-sm btn-disabled" disabled>Menunggu Mulai</button>
                                            <?php endif; ?>
                                        </form>

                                        <form method="POST" action="<?= e(app_url('hapus_konten.php')) ?>" class="inline-form" onsubmit="return confirm('Hapus konten ini secara permanen?');">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="icon-btn icon-btn-danger" aria-label="Hapus konten" title="Hapus konten">
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M4 7h16"></path>
                                                    <path d="M9.5 3.5h5"></path>
                                                    <path d="M8 7l.8 11a2 2 0 0 0 2 1.8h2.4a2 2 0 0 0 2-1.8L16 7"></path>
                                                    <path d="M10 10.5v5"></path>
                                                    <path d="M14 10.5v5"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script>
    const serverClock = document.getElementById('serverClock');
    const flashAlert = document.querySelector('.alert');
    const logoutLinks = document.querySelectorAll('.js-logout-link');

    function startServerClock() {
        if (!serverClock) {
            return;
        }

        const baseServerTs = Number(serverClock.dataset.serverTs || 0);
        const serverTz = serverClock.dataset.serverTz || 'Asia/Makassar';

        if (!baseServerTs) {
            return;
        }

        const baseClientTs = Date.now();
        const formatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: serverTz,
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });

        const renderClock = () => {
            const elapsedSeconds = Math.floor((Date.now() - baseClientTs) / 1000);
            const currentServerTime = new Date((baseServerTs + elapsedSeconds) * 1000);
            serverClock.textContent = formatter.format(currentServerTime).replace(',', '');
        };

        renderClock();
        setInterval(renderClock, 1000);
    }

    startServerClock();

    if (flashAlert) {
        setTimeout(() => {
            flashAlert.classList.add('is-hiding');
            setTimeout(() => {
                flashAlert.remove();
            }, 350);
        }, 2000);
    }

    logoutLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (!window.confirm('Yakin ingin logout dari aplikasi?')) {
                event.preventDefault();
            }
        });
    });
</script>
</body>
</html>
