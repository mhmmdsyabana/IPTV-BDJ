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

$q = trim((string) ($_GET['q'] ?? ''));
$openModal = isset($_GET['open_modal']);
$flash = getFlash();
$stats = getDashboardStats();
$items = getActiveContents($q);
$dailyTrend = getDashboardContentTrend('day', 7);
$monthlyTrend = getDashboardContentTrend('month', 6);
$dailyMax = $dailyTrend ? max(array_column($dailyTrend, 'count')) : 0;
$monthlyMax = $monthlyTrend ? max(array_column($monthlyTrend, 'count')) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> - Dashboard</title>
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
                <a href="<?= e(app_url('dashboard.php')) ?>" class="nav-link active">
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
                <a href="<?= e(app_url('semua_konten.php')) ?>" class="nav-link">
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
                <div class="page-title-row">
                    <h1 class="page-title">Dashboard</h1>
                </div>
            </div>

            <div class="top-actions">
                <button type="button" class="btn btn-primary" id="openModalBtn">+ Tambah Konten</button>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="dashboard-overview">
            <div class="stat-card stat-card-feature">
                <div class="stat-label">Konten Aktif</div>
                <div class="stat-value"><?= (int) $stats['aktif'] ?></div>
                <div class="stat-note">Konten yang masih tayang di dashboard saat ini.</div>
            </div>

            <div class="chart-card">
                <div class="chart-card-head">
                    <div class="chart-title">Konten Aktif per Hari</div>
                    <div class="chart-subtitle">7 hari terakhir dari data dashboard.</div>
                </div>
                <?php if (!$dailyTrend): ?>
                    <div class="chart-empty">Belum ada data harian untuk divisualisasikan.</div>
                <?php else: ?>
                    <div class="chart-shell">
                        <div class="chart-axis">
                            <span><?= (int) $dailyMax ?></span>
                            <span><?= (int) ceil($dailyMax / 2) ?></span>
                            <span>0</span>
                        </div>
                        <div class="chart-bars">
                            <?php foreach ($dailyTrend as $entry): ?>
                                <?php $height = $dailyMax > 0 ? max(18, (int) round(($entry['count'] / $dailyMax) * 100)) : 18; ?>
                                <div class="chart-col">
                                    <div class="chart-value"><?= (int) $entry['count'] ?></div>
                                    <div class="chart-bar-wrap">
                                        <div class="chart-bar" style="height: <?= $height ?>%;"></div>
                                    </div>
                                    <div class="chart-label"><?= e($entry['label']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chart-card">
                <div class="chart-card-head">
                    <div class="chart-title">Konten Aktif per Bulan</div>
                    <div class="chart-subtitle">6 bulan terakhir dari data dashboard.</div>
                </div>
                <?php if (!$monthlyTrend): ?>
                    <div class="chart-empty">Belum ada data bulanan untuk divisualisasikan.</div>
                <?php else: ?>
                    <div class="chart-shell">
                        <div class="chart-axis">
                            <span><?= (int) $monthlyMax ?></span>
                            <span><?= (int) ceil($monthlyMax / 2) ?></span>
                            <span>0</span>
                        </div>
                        <div class="chart-bars">
                            <?php foreach ($monthlyTrend as $entry): ?>
                                <?php $height = $monthlyMax > 0 ? max(18, (int) round(($entry['count'] / $monthlyMax) * 100)) : 18; ?>
                                <div class="chart-col">
                                    <div class="chart-value"><?= (int) $entry['count'] ?></div>
                                    <div class="chart-bar-wrap">
                                        <div class="chart-bar" style="height: <?= $height ?>%;"></div>
                                    </div>
                                    <div class="chart-label"><?= e($entry['label']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Daftar Konten IPTV Aktif</h2>
                </div>

                <form method="GET" action="<?= e(app_url('dashboard.php')) ?>" class="search-form search-form--inline">
                    <input
                        type="text"
                        name="q"
                        class="input"
                        placeholder="Cari nama, requester, nomor, keterangan"
                        value="<?= e($q) ?>"
                    >
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <a href="<?= e(app_url('dashboard.php')) ?>" class="btn btn-secondary">Reset</a>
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
                        <th>Sisa Waktu</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$items): ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    Belum ada konten aktif yang sesuai pencarian.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $index => $item): ?>
                            <?php
                            $status = getContentDisplayStatus($item);
                            $remaining = remainingInfo($item);
                            $endAt = buildEndDateTime($item);
                            $watchExpire = $endAt && $endAt->getTimestamp() > time();
                            $canActivate = canActivateManually($item);
                            ?>
                            <tr<?= $endAt ? ' data-end-ts="' . e((string) $endAt->getTimestamp()) . '"' : '' ?><?= $watchExpire ? ' data-watch-expire="1"' : '' ?>>
                                <td><?= $index + 1 ?></td>
                                <td><div class="cell-title"><?= e($item['nama_konten']) ?></div></td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?= e(formatDuration((int) $item['durasi_menit'], (int) $item['durasi_detik'])) ?>
                                    </span>
                                </td>
                                <td><?= e($item['requester']) ?></td>
                                <td><?= e(formatDateId($item['tanggal_mulai'])) ?></td>
                                <td><?= e(formatDateId($item['tanggal_selesai'])) ?></td>
                                <td>
                                    <span class="badge <?= e($remaining['class']) ?>">
                                        <?= e($remaining['label']) ?>
                                    </span>
                                </td>
                                <td><?= e($item['keterangan'] ?: '-') ?></td>
                                <td>
                                    <span class="badge <?= e(statusBadgeClass($status)) ?>">
                                        <?= e($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <form method="POST" action="<?= e(app_url('toggle_status.php')) ?>" class="inline-form" onsubmit="return confirm('Ubah status konten ini?');">
                                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                            <?php if ((int) $item['is_active'] === 1): ?>
                                                <button type="submit" class="btn btn-danger btn-sm">Deactivate</button>
                                            <?php elseif ($canActivate): ?>
                                                <button type="submit" class="btn btn-primary btn-sm">Activate</button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-secondary btn-sm btn-disabled" disabled>Menunggu Mulai</button>
                                            <?php endif; ?>
                                        </form>

                                        <form method="POST" action="<?= e(app_url('hapus_konten.php')) ?>" class="inline-form" onsubmit="return confirm('Hapus konten ini secara permanen?');">
                                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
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

<div class="modal-overlay <?= $openModal ? 'show' : '' ?>" id="kontenModal">
    <div class="modal-card">
        <div class="modal-header">
            <div>
                <h3 class="modal-title">Tambah Konten IPTV</h3>
            </div>
            <button type="button" class="modal-close" id="closeModalBtn">&times;</button>
        </div>

        <form action="<?= e(app_url('proses_tambah.php')) ?>" method="POST" class="modal-form">
            <div class="form-group">
                <label>Nama Konten</label>
                <input type="text" name="nama_konten" class="input" required>
            </div>

            <div class="form-group">
                <label>Durasi</label>
                <div class="duration-field">
                    <div class="duration-input">
                        <input type="number" name="durasi_menit" class="input" min="0" required>
                        <span class="duration-suffix">Menit</span>
                    </div>
                    <div class="duration-separator">:</div>
                    <div class="duration-input">
                        <input type="number" name="durasi_detik" class="input" min="0" max="59" required>
                        <span class="duration-suffix">Detik</span>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Requester</label>
                <input type="text" name="requester" class="input" required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="input">
                </div>

                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="input">
                </div>
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <textarea name="keterangan" class="textarea" rows="4" placeholder="Contoh: tayang di gate internasional, promo musiman, dll."></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="cancelModalBtn">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Konten</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('kontenModal');
    const openBtn = document.getElementById('openModalBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');
    const serverClock = document.getElementById('serverClock');
    const flashAlert = document.querySelector('.alert');
    const logoutLinks = document.querySelectorAll('.js-logout-link');
    const expiryRows = Array.from(document.querySelectorAll('tr[data-watch-expire="1"]'));
    const baseServerTs = Number(serverClock?.dataset.serverTs || 0);
    const serverTz = serverClock?.dataset.serverTz || 'Asia/Makassar';
    const baseClientTs = Date.now();
    const baseServerDate = new Date(baseServerTs * 1000).toISOString().slice(0, 10);
    let expiryReloadTriggered = false;

    function getCurrentServerTimestamp() {
        if (!baseServerTs) {
            return Math.floor(Date.now() / 1000);
        }

        return baseServerTs + Math.floor((Date.now() - baseClientTs) / 1000);
    }

    function startServerClock() {
        if (!serverClock) {
            return;
        }

        if (!baseServerTs) {
            return;
        }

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
            const currentServerTime = new Date(getCurrentServerTimestamp() * 1000);
            serverClock.textContent = formatter.format(currentServerTime).replace(',', '');
        };

        renderClock();
        setInterval(renderClock, 1000);
    }

    function openModal() {
        modal.classList.add('show');
        document.body.classList.add('body-lock');
    }

    function closeModal() {
        modal.classList.remove('show');
        document.body.classList.remove('body-lock');

        const url = new URL(window.location.href);
        if (url.searchParams.has('open_modal')) {
            url.searchParams.delete('open_modal');
            window.history.replaceState({}, '', url.toString());
        }
    }

    openBtn?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);

    modal?.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    <?php if ($openModal): ?>
    document.body.classList.add('body-lock');
    <?php endif; ?>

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

    setInterval(() => {
        if (expiryReloadTriggered || !expiryRows.length) {
            const nowDate = new Date(getCurrentServerTimestamp() * 1000).toISOString().slice(0, 10);
            if (nowDate !== baseServerDate) {
                expiryReloadTriggered = true;
                window.location.reload();
            }
            return;
        }

        const modalOpen = modal && modal.classList.contains('show');

        if (modalOpen || document.visibilityState !== 'visible') {
            return;
        }

        const nowTs = getCurrentServerTimestamp();
        const nowDate = new Date(nowTs * 1000).toISOString().slice(0, 10);
        if (nowDate !== baseServerDate) {
            expiryReloadTriggered = true;
            window.location.reload();
            return;
        }

        const hasExpiredRow = expiryRows.some((row) => {
            const expireTs = Number(row.dataset.endTs || 0);
            return expireTs > 0 && nowTs >= expireTs;
        });

        if (hasExpiredRow) {
            expiryReloadTriggered = true;
            window.location.reload();
        }
    }, 1000);
</script>
</body>
</html>
