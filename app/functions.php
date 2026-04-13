<?php
require_once __DIR__ . '/init_db.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type,
    ];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function formatDuration(int $menit, int $detik): string
{
    return sprintf('%02d:%02d', max(0, $menit), max(0, $detik));
}

function formatDateId(?string $date): string
{
    if (!$date) {
        return '-';
    }

    $time = strtotime($date);
    if ($time === false) {
        return $date;
    }

    return date('d M Y', $time);
}

function formatTimeOnly(?string $time): string
{
    if (!$time) {
        return '-';
    }

    return substr($time, 0, 5);
}

function nextNoUrut(): int
{
    $stmt = db()->query("SELECT COALESCE(MAX(no_urut), 0) + 1 AS next_no FROM konten_iptv");
    $row = $stmt->fetch();

    return (int) ($row['next_no'] ?? 1);
}

function buildEndDateTime(array $item): ?DateTimeImmutable
{
    $tanggal = trim((string) ($item['tanggal_selesai'] ?? ''));
    if ($tanggal === '') {
        return null;
    }

    $jam = trim((string) ($item['jam_selesai'] ?? ''));
    if ($jam === '') {
        $jam = '23:59';
    }

    if (strlen($jam) === 5) {
        $jam .= ':00';
    }

    try {
        return new DateTimeImmutable($tanggal . ' ' . $jam);
    } catch (Throwable $e) {
        return null;
    }
}

function buildStartDateTime(array $item): ?DateTimeImmutable
{
    $tanggal = trim((string) ($item['tanggal_mulai'] ?? ''));
    if ($tanggal === '') {
        return null;
    }

    $jam = trim((string) ($item['jam_mulai'] ?? ''));
    if ($jam === '') {
        $jam = '00:00';
    }

    if (strlen($jam) === 5) {
        $jam .= ':00';
    }

    try {
        return new DateTimeImmutable($tanggal . ' ' . $jam);
    } catch (Throwable $e) {
        return null;
    }
}

function isExpired(array $item): bool
{
    $endAt = buildEndDateTime($item);
    if (!$endAt) {
        return false;
    }

    $now = new DateTimeImmutable('now');

    return $now >= $endAt;
}

function isExpiredToday(array $item): bool
{
    $endAt = buildEndDateTime($item);
    if (!$endAt) {
        return false;
    }

    $now = new DateTimeImmutable('now');

    return $now >= $endAt && $now->format('Y-m-d') === $endAt->format('Y-m-d');
}

function hasStarted(array $item): bool
{
    $startAt = buildStartDateTime($item);
    if (!$startAt) {
        return true;
    }

    $now = new DateTimeImmutable('now');

    return $now >= $startAt;
}

function shouldAutoStartOnCreate(?string $tanggalMulai, ?string $jamMulai = null): bool
{
    $tanggalMulai = trim((string) $tanggalMulai);
    if ($tanggalMulai === '') {
        return true;
    }

    $jamMulai = trim((string) $jamMulai);
    if ($jamMulai === '') {
        $jamMulai = '00:00';
    }

    if (strlen($jamMulai) === 5) {
        $jamMulai .= ':00';
    }

    try {
        $startAt = new DateTimeImmutable($tanggalMulai . ' ' . $jamMulai);
    } catch (Throwable $e) {
        return true;
    }

    $now = new DateTimeImmutable('now');

    return $now >= $startAt;
}

function canActivateManually(array $item): bool
{
    return hasStarted($item) && !isExpired($item);
}

function getContentDisplayStatus(array $item): string
{
    if (isExpired($item)) {
        return 'Expired';
    }

    return ((int) ($item['is_active'] ?? 0) === 1) ? 'Active' : 'Inactive';
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Active' => 'badge-success',
        'Inactive' => 'badge-neutral',
        'Expired' => 'badge-warning',
        default => 'badge-neutral',
    };
}

function remainingInfo(array $item): array
{
    $endAt = buildEndDateTime($item);
    if (!$endAt) {
        return [
            'label' => '-',
            'class' => 'badge-neutral',
        ];
    }

    $now = new DateTimeImmutable('now');

    if ($now >= $endAt) {
        return [
            'label' => 'Expired',
            'class' => 'badge-warning',
        ];
    }

    $diff = $now->diff($endAt);

    if ($diff->days > 0) {
        $label = $diff->days . ' hari';
        if ($diff->h > 0) {
            $label .= ' ' . $diff->h . ' jam';
        }
    } elseif ($diff->h > 0) {
        $label = $diff->h . ' jam ' . $diff->i . ' menit';
    } else {
        $label = $diff->i . ' menit';
    }

    return [
        'label' => $label,
        'class' => 'badge-success',
    ];
}

function getDashboardStats(): array
{
    $items = db()->query("SELECT * FROM konten_iptv ORDER BY id DESC")->fetchAll();

    $stats = [
        'aktif' => 0,
        'total' => count($items),
        'nonaktif' => 0,
        'expired' => 0,
    ];

    foreach ($items as $item) {
        $status = getContentDisplayStatus($item);

        if ($status === 'Active') {
            $stats['aktif']++;
        } elseif ($status === 'Inactive') {
            $stats['nonaktif']++;
        } elseif ($status === 'Expired') {
            $stats['expired']++;
            $stats['nonaktif']++;
        }
    }

    return $stats;
}

function getDashboardContentTrend(string $groupBy = 'day', int $limit = 7): array
{
    $items = getActiveContents();
    $groups = [];

    foreach ($items as $item) {
        $sourceDate = trim((string) ($item['tanggal_mulai'] ?? ''));

        if ($sourceDate === '') {
            $sourceDate = trim((string) ($item['created_at'] ?? ''));
        }

        $time = strtotime($sourceDate);
        if ($time === false) {
            continue;
        }

        if ($groupBy === 'month') {
            $key = date('Y-m', $time);
            $label = date('M Y', $time);
        } else {
            $key = date('Y-m-d', $time);
            $label = date('d M', $time);
        }

        if (!isset($groups[$key])) {
            $groups[$key] = [
                'label' => $label,
                'count' => 0,
            ];
        }

        $groups[$key]['count']++;
    }

    if (!$groups) {
        return [];
    }

    ksort($groups);

    return array_values(array_slice($groups, -$limit, null, true));
}

function getActiveContents(string $keyword = ''): array
{
    $sql = "
        SELECT *
        FROM konten_iptv
        WHERE 1 = 1
    ";

    $params = [];

    if ($keyword !== '') {
        $sql .= "
            AND (
                CAST(no_urut AS TEXT) LIKE :q
                OR nama_konten LIKE :q
                OR requester LIKE :q
                OR keterangan LIKE :q
            )
        ";
        $params['q'] = '%' . $keyword . '%';
    }

    $sql .= "
        ORDER BY
            CASE WHEN tanggal_selesai IS NULL OR tanggal_selesai = '' THEN 1 ELSE 0 END,
            tanggal_selesai ASC,
            jam_selesai ASC,
            no_urut ASC
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll();

    return array_values(array_filter($rows, static function ($row) {
        $status = getContentDisplayStatus($row);

        if ($status === 'Active' || $status === 'Inactive') {
            return true;
        }

        return $status === 'Expired' && isExpiredToday($row);
    }));
}

function googleBase64UrlEncode(string $input): string
{
    return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
}

function resolveSpreadsheetId(): string
{
    if (defined('SPREADSHEET_ID') && trim((string) SPREADSHEET_ID) !== '') {
        return trim((string) SPREADSHEET_ID);
    }

    if (!defined('SPREADSHEET_URL') || SPREADSHEET_URL === '') {
        return '';
    }

    if (preg_match('~/spreadsheets/d/([a-zA-Z0-9-_]+)~', SPREADSHEET_URL, $matches)) {
        return $matches[1];
    }

    return trim((string) SPREADSHEET_URL);
}

function resolveSpreadsheetUrl(): string
{
    $spreadsheetId = resolveSpreadsheetId();
    if ($spreadsheetId === '') {
        return '#';
    }

    return 'https://docs.google.com/spreadsheets/d/' . rawurlencode($spreadsheetId) . '/edit?gid=0#gid=0';
}

function getGoogleServiceAccountCredentials(): ?array
{
    if (!defined('GOOGLE_SERVICE_ACCOUNT_FILE')) {
        return null;
    }

    $file = GOOGLE_SERVICE_ACCOUNT_FILE;
    if (!is_string($file) || !file_exists($file)) {
        return null;
    }

    $json = file_get_contents($file);
    if ($json === false) {
        return null;
    }

    $credentials = json_decode($json, true);
    if (!is_array($credentials)) {
        return null;
    }

    if (empty($credentials['client_email']) || empty($credentials['private_key'])) {
        return null;
    }

    return $credentials;
}

function googleApiRequest(string $method, string $url, ?string $accessToken = null, ?array $payload = null): ?array
{
    if (!function_exists('curl_init')) {
        return null;
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }

    $headers = [
        'Content-Type: application/json',
    ];

    if ($accessToken) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);

    if (defined('GOOGLE_API_VERIFY_SSL') && GOOGLE_API_VERIFY_SSL === false) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    }

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $error !== '') {
        error_log('[IPTV Portable] Google API error: ' . $error);
        return null;
    }

    $decoded = json_decode($response, true);

    if ($httpCode >= 400) {
        error_log('[IPTV Portable] Google API HTTP ' . $httpCode . ': ' . $response);
        return null;
    }

    return is_array($decoded) ? $decoded : [];
}

function getGoogleAccessToken(): ?string
{
    if (!extension_loaded('openssl')) {
        return null;
    }

    $credentials = getGoogleServiceAccountCredentials();
    if (!$credentials) {
        return null;
    }

    $issuedAt = time();
    $header = [
        'alg' => 'RS256',
        'typ' => 'JWT',
    ];

    $claimSet = [
        'iss' => $credentials['client_email'],
        'scope' => 'https://www.googleapis.com/auth/spreadsheets',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $issuedAt + 3600,
        'iat' => $issuedAt,
    ];

    $jwtUnsigned = googleBase64UrlEncode(json_encode($header)) . '.' . googleBase64UrlEncode(json_encode($claimSet));
    $signature = '';

    $signed = openssl_sign($jwtUnsigned, $signature, $credentials['private_key'], 'sha256WithRSAEncryption');
    if (!$signed) {
        return null;
    }

    $jwt = $jwtUnsigned . '.' . googleBase64UrlEncode($signature);

    if (!function_exists('curl_init')) {
        return null;
    }

    $ch = curl_init('https://oauth2.googleapis.com/token');
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]),
    ]);

    if (defined('GOOGLE_API_VERIFY_SSL') && GOOGLE_API_VERIFY_SSL === false) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $error !== '') {
        error_log('[IPTV Portable] Google token error: ' . $error);
        return null;
    }

    $decoded = json_decode($response, true);
    if ($httpCode >= 400 || !is_array($decoded) || empty($decoded['access_token'])) {
        error_log('[IPTV Portable] Google token HTTP ' . $httpCode . ': ' . $response);
        return null;
    }

    return (string) $decoded['access_token'];
}

function getSpreadsheetMetadata(string $spreadsheetId, string $accessToken): ?array
{
    return googleApiRequest(
        'GET',
        'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '?fields=sheets.properties(sheetId,title,index,gridProperties)',
        $accessToken
    );
}

function findSpreadsheetSheet(array $metadata, string $title): ?array
{
    $sheets = $metadata['sheets'] ?? [];

    foreach ($sheets as $sheet) {
        $sheetTitle = $sheet['properties']['title'] ?? '';
        if ($sheetTitle === $title) {
            return $sheet['properties'];
        }
    }

    return null;
}

function ensureSpreadsheetSheetExists(string $spreadsheetId, string $accessToken): bool
{
    $metadata = getSpreadsheetMetadata($spreadsheetId, $accessToken);

    if ($metadata === null) {
        return false;
    }

    $targetTitle = defined('SPREADSHEET_SHEET_NAME') ? SPREADSHEET_SHEET_NAME : 'Daftar Konten IPTV';

    if (findSpreadsheetSheet($metadata, $targetTitle)) {
        return true;
    }

    $created = googleApiRequest(
        'POST',
        'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . ':batchUpdate',
        $accessToken,
        [
            'requests' => [
                [
                    'addSheet' => [
                        'properties' => [
                            'title' => $targetTitle,
                        ],
                    ],
                ],
            ],
        ]
    );

    return $created !== null;
}

function formatSpreadsheetTemplate(string $spreadsheetId, string $accessToken): bool
{
    $metadata = getSpreadsheetMetadata($spreadsheetId, $accessToken);
    if ($metadata === null) {
        return false;
    }

    $sheetName = defined('SPREADSHEET_SHEET_NAME') ? SPREADSHEET_SHEET_NAME : 'Daftar Konten IPTV';
    $sheet = findSpreadsheetSheet($metadata, $sheetName);

    if (!$sheet || !isset($sheet['sheetId'])) {
        return false;
    }

    $sheetId = (int) $sheet['sheetId'];
    $lastColumnIndex = 9;
    $spreadsheetRows = buildSpreadsheetRows();

    $requests = [
        [
            'updateSheetProperties' => [
                'properties' => [
                    'sheetId' => $sheetId,
                    'gridProperties' => [
                        'frozenRowCount' => 1,
                    ],
                ],
                'fields' => 'gridProperties.frozenRowCount',
            ],
        ],
        [
            'setBasicFilter' => [
                'filter' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 0,
                        'endRowIndex' => 2000,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $lastColumnIndex,
                    ],
                ],
            ],
        ],
        [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 0,
                    'endRowIndex' => 1,
                    'startColumnIndex' => 0,
                    'endColumnIndex' => $lastColumnIndex,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'backgroundColor' => ['red' => 0.07, 'green' => 0.2, 'blue' => 0.42],
                        'horizontalAlignment' => 'CENTER',
                        'verticalAlignment' => 'MIDDLE',
                        'textFormat' => [
                            'foregroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1],
                            'fontSize' => 10,
                            'bold' => true,
                        ],
                    ],
                ],
                'fields' => 'userEnteredFormat(backgroundColor,textFormat,horizontalAlignment,verticalAlignment)',
            ],
        ],
        [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 1,
                    'endRowIndex' => 2000,
                    'startColumnIndex' => 0,
                    'endColumnIndex' => $lastColumnIndex,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'backgroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1],
                        'horizontalAlignment' => 'LEFT',
                        'verticalAlignment' => 'MIDDLE',
                        'wrapStrategy' => 'WRAP',
                        'textFormat' => [
                            'foregroundColor' => ['red' => 0.06, 'green' => 0.11, 'blue' => 0.2],
                            'fontSize' => 10,
                        ],
                    ],
                ],
                'fields' => 'userEnteredFormat(backgroundColor,textFormat,horizontalAlignment,verticalAlignment,wrapStrategy)',
            ],
        ],
        [
            'updateBorders' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 0,
                    'endRowIndex' => 2000,
                    'startColumnIndex' => 0,
                    'endColumnIndex' => $lastColumnIndex,
                ],
                'bottom' => [
                    'style' => 'SOLID',
                    'color' => ['red' => 0.87, 'green' => 0.91, 'blue' => 0.96],
                ],
            ],
        ],
        [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 1,
                    'endRowIndex' => 2000,
                    'startColumnIndex' => 0,
                    'endColumnIndex' => 1,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'horizontalAlignment' => 'CENTER',
                    ],
                ],
                'fields' => 'userEnteredFormat.horizontalAlignment',
            ],
        ],
        [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 1,
                    'endRowIndex' => 2000,
                    'startColumnIndex' => 2,
                    'endColumnIndex' => 7,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'horizontalAlignment' => 'CENTER',
                    ],
                ],
                'fields' => 'userEnteredFormat.horizontalAlignment',
            ],
        ],
        [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 1,
                    'endRowIndex' => 2000,
                    'startColumnIndex' => 8,
                    'endColumnIndex' => 9,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'horizontalAlignment' => 'CENTER',
                        'textFormat' => [
                            'bold' => true,
                        ],
                    ],
                ],
                'fields' => 'userEnteredFormat(horizontalAlignment,textFormat.bold)',
            ],
        ],
    ];

    $columnWidths = [
        0 => 60,
        1 => 240,
        2 => 95,
        3 => 140,
        4 => 120,
        5 => 120,
        6 => 120,
        7 => 240,
        8 => 110,
    ];

    foreach ($columnWidths as $index => $width) {
        $requests[] = [
            'updateDimensionProperties' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'dimension' => 'COLUMNS',
                    'startIndex' => $index,
                    'endIndex' => $index + 1,
                ],
                'properties' => [
                    'pixelSize' => $width,
                ],
                'fields' => 'pixelSize',
            ],
        ];
    }

    $requests[] = [
        'updateDimensionProperties' => [
            'range' => [
                'sheetId' => $sheetId,
                'dimension' => 'ROWS',
                'startIndex' => 0,
                'endIndex' => 1,
            ],
            'properties' => [
                'pixelSize' => 38,
            ],
            'fields' => 'pixelSize',
        ],
    ];

    $requests[] = [
        'updateDimensionProperties' => [
            'range' => [
                'sheetId' => $sheetId,
                'dimension' => 'ROWS',
                'startIndex' => 1,
                'endIndex' => 2000,
            ],
            'properties' => [
                'pixelSize' => 34,
            ],
            'fields' => 'pixelSize',
        ],
    ];

    foreach (array_slice($spreadsheetRows, 1) as $rowIndex => $row) {
        $sheetRow = $rowIndex + 1;
        $status = (string) ($row[8] ?? '');

        if ($rowIndex % 2 === 1) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => $sheetRow,
                        'endRowIndex' => $sheetRow + 1,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $lastColumnIndex,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.975, 'green' => 0.985, 'blue' => 1],
                        ],
                    ],
                    'fields' => 'userEnteredFormat.backgroundColor',
                ],
            ];
        }

        $statusStyle = match ($status) {
            'Active' => [
                'backgroundColor' => ['red' => 0.90, 'green' => 0.98, 'blue' => 0.92],
                'foregroundColor' => ['red' => 0.08, 'green' => 0.45, 'blue' => 0.21],
            ],
            'Inactive' => [
                'backgroundColor' => ['red' => 0.93, 'green' => 0.95, 'blue' => 0.98],
                'foregroundColor' => ['red' => 0.29, 'green' => 0.33, 'blue' => 0.41],
            ],
            'Expired' => [
                'backgroundColor' => ['red' => 1, 'green' => 0.95, 'blue' => 0.87],
                'foregroundColor' => ['red' => 0.78, 'green' => 0.40, 'blue' => 0.05],
            ],
            default => [
                'backgroundColor' => ['red' => 0.95, 'green' => 0.96, 'blue' => 0.98],
                'foregroundColor' => ['red' => 0.29, 'green' => 0.33, 'blue' => 0.41],
            ],
        };

        $requests[] = [
            'repeatCell' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => $sheetRow,
                    'endRowIndex' => $sheetRow + 1,
                    'startColumnIndex' => 8,
                    'endColumnIndex' => 9,
                ],
                'cell' => [
                    'userEnteredFormat' => [
                        'backgroundColor' => $statusStyle['backgroundColor'],
                        'horizontalAlignment' => 'CENTER',
                        'textFormat' => [
                            'foregroundColor' => $statusStyle['foregroundColor'],
                            'bold' => true,
                        ],
                    ],
                ],
                'fields' => 'userEnteredFormat(backgroundColor,horizontalAlignment,textFormat.foregroundColor,textFormat.bold)',
            ],
        ];
    }

    $formatted = googleApiRequest(
        'POST',
        'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . ':batchUpdate',
        $accessToken,
        [
            'requests' => $requests,
        ]
    );

    return $formatted !== null;
}

function buildSpreadsheetRows(): array
{
    $rows = getActiveContents();

    $values = [[
        'No',
        'Nama Konten',
        'Durasi',
        'Requester',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Sisa Waktu',
        'Keterangan',
        'Status',
    ]];

    foreach ($rows as $index => $row) {
        $remaining = remainingInfo($row);

        $values[] = [
            (string) ($index + 1),
            (string) ($row['nama_konten'] ?? ''),
            formatDuration((int) ($row['durasi_menit'] ?? 0), (int) ($row['durasi_detik'] ?? 0)),
            (string) ($row['requester'] ?? ''),
            formatDateId((string) ($row['tanggal_mulai'] ?? '')),
            formatDateId((string) ($row['tanggal_selesai'] ?? '')),
            (string) ($remaining['label'] ?? '-'),
            (string) ($row['keterangan'] ?? ''),
            getContentDisplayStatus($row),
        ];
    }

    return $values;
}

function syncSpreadsheetContents(): bool
{
    if (!defined('SPREADSHEET_SYNC_ENABLED') || SPREADSHEET_SYNC_ENABLED !== true) {
        return false;
    }

    $spreadsheetId = resolveSpreadsheetId();
    if ($spreadsheetId === '') {
        return false;
    }

    $accessToken = getGoogleAccessToken();
    if (!$accessToken) {
        return false;
    }

    if (!ensureSpreadsheetSheetExists($spreadsheetId, $accessToken)) {
        return false;
    }

    $sheetName = defined('SPREADSHEET_SHEET_NAME') ? SPREADSHEET_SHEET_NAME : 'Daftar Konten IPTV';
    $range = $sheetName . '!A1:I';
    $encodedRange = rawurlencode($range);

    $clearResult = googleApiRequest(
        'POST',
        'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '/values/' . $encodedRange . ':clear',
        $accessToken
    );

    if ($clearResult === null) {
        return false;
    }

    $updated = googleApiRequest(
        'PUT',
        'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '/values/' . $encodedRange . '?valueInputOption=RAW',
        $accessToken,
        [
            'range' => $range,
            'majorDimension' => 'ROWS',
            'values' => buildSpreadsheetRows(),
        ]
    );

    if ($updated === null) {
        return false;
    }

    formatSpreadsheetTemplate($spreadsheetId, $accessToken);

    return true;
}

function processScheduledContents(): bool
{
    $stmt = db()->query("
        SELECT *
        FROM konten_iptv
        WHERE auto_start_pending = 1
        ORDER BY id ASC
    ");

    $items = $stmt->fetchAll();
    $changed = false;

    foreach ($items as $item) {
        if (!hasStarted($item) || isExpired($item)) {
            continue;
        }

        $update = db()->prepare("
            UPDATE konten_iptv
            SET
                is_active = 1,
                auto_start_pending = 0,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");

        $update->execute([
            'id' => $item['id'],
        ]);

        $changed = true;
    }

    return $changed;
}

function getAllContents(string $keyword = '', string $filter = 'all'): array
{
    $sql = "SELECT * FROM konten_iptv WHERE 1 = 1";
    $params = [];

    if ($keyword !== '') {
        $sql .= "
            AND (
                CAST(no_urut AS TEXT) LIKE :q
                OR nama_konten LIKE :q
                OR requester LIKE :q
                OR keterangan LIKE :q
            )
        ";
        $params['q'] = '%' . $keyword . '%';
    }

    $sql .= "
        ORDER BY
            CASE WHEN tanggal_selesai IS NULL OR tanggal_selesai = '' THEN 1 ELSE 0 END,
            tanggal_selesai DESC,
            jam_selesai DESC,
            id DESC
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll();

    if ($filter === 'all') {
        return $rows;
    }

    return array_values(array_filter($rows, static function ($row) use ($filter) {
        $status = strtolower(getContentDisplayStatus($row));
        return $status === strtolower($filter);
    }));
}

function sendExpiryEmail(array $item): bool
{
    if (!defined('MAIL_ENABLED') || MAIL_ENABLED !== true) {
        return false;
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return false;
    }

    require_once $autoload;

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return false;
    }

    try {
        $mailTo = trim((string) MAIL_TO);
        $smtpUsername = trim((string) SMTP_USERNAME);
        $smtpPassword = preg_replace('/\s+/', '', (string) SMTP_PASSWORD);

        if ($mailTo === '' || $smtpUsername === '' || $smtpPassword === '') {
            return false;
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 20;

        if (strtolower((string) SMTP_SECURE) === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($mailTo);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        $mail->Subject = 'Notifikasi IPTV Selesai | ' . ($item['nama_konten'] ?? '-');
        $mail->Body = '
            <div style="margin:0;padding:24px;background:#eef4fb;font-family:Segoe UI,Arial,sans-serif;color:#0f172a;">
                <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #dbe5f1;border-radius:20px;overflow:hidden;">
                    <div style="padding:24px 28px;background:linear-gradient(135deg,#0f274d 0%,#1d4ed8 100%);color:#ffffff;">
                        <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;opacity:0.82;font-weight:700;">IPTV Notifier</div>
                        <h2 style="margin:12px 0 8px;font-size:24px;line-height:1.3;">Konten IPTV Telah Selesai</h2>
                        <p style="margin:0;font-size:14px;line-height:1.7;color:#dbe7ff;">
                            Sistem mendeteksi konten berikut telah melewati masa tayangnya dan memerlukan tindak lanjut.
                        </p>
                    </div>
                    <div style="padding:26px 28px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;width:190px;color:#64748b;font-size:13px;font-weight:700;">Nomor Konten</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;font-weight:600;">' . e((string) ($item['no_urut'] ?? '-')) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Nama Konten</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;font-weight:600;">' . e((string) ($item['nama_konten'] ?? '-')) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Requester</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">' . e((string) ($item['requester'] ?? '-')) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Tanggal Selesai</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">' . e(formatDateId((string) ($item['tanggal_selesai'] ?? ''))) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Keterangan</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">' . e((string) ($item['keterangan'] ?? '-')) . '</td>
                            </tr>
                        </table>
                        <div style="margin-top:22px;padding:16px 18px;border-radius:14px;background:#fff4e8;border:1px solid #fed7aa;color:#9a3412;font-size:13px;line-height:1.7;">
                            Mohon lakukan pengecekan dan pembaruan konten IPTV jika slot tayang masih perlu digunakan.
                        </div>
                    </div>
                    <div style="padding:18px 28px;background:#f8fbff;border-top:1px solid #e9eef5;color:#64748b;font-size:12px;">
                        Email otomatis dari <strong style="color:#0f172a;">IPTV Content Manager</strong>.
                    </div>
                </div>
            </div>
        ';

        $mail->AltBody =
            "Konten IPTV Telah Selesai\n\n" .
            "Sistem mendeteksi konten berikut telah melewati masa tayangnya.\n\n" .
            "Nomor Konten: " . ($item['no_urut'] ?? '-') . "\n" .
            "Nama Konten: " . ($item['nama_konten'] ?? '-') . "\n" .
            "Requester: " . ($item['requester'] ?? '-') . "\n" .
            "Tanggal Selesai: " . formatDateId((string) ($item['tanggal_selesai'] ?? '')) . "\n" .
            "Keterangan: " . ($item['keterangan'] ?? '-') . "\n\n" .
            "Mohon lakukan pengecekan dan pembaruan konten IPTV jika slot tayang masih perlu digunakan.";

        return $mail->send();
    } catch (Throwable $e) {
        error_log('[IPTV Portable] Gagal kirim email expired: ' . $e->getMessage());
        return false;
    }
}

function sendReminderEmail(array $item): bool
{
    if (!defined('MAIL_ENABLED') || MAIL_ENABLED !== true) {
        return false;
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return false;
    }

    require_once $autoload;

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return false;
    }

    try {
        $mailTo = trim((string) MAIL_TO);
        $smtpUsername = trim((string) SMTP_USERNAME);
        $smtpPassword = preg_replace('/\s+/', '', (string) SMTP_PASSWORD);

        if ($mailTo === '' || $smtpUsername === '' || $smtpPassword === '') {
            return false;
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 20;

        if (strtolower((string) SMTP_SECURE) === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($mailTo);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        $mail->Subject = 'Reminder IPTV | Hari Terakhir Tayang | ' . ($item['nama_konten'] ?? '-');
        $mail->Body = '
            <div style="margin:0;padding:24px;background:#eef4fb;font-family:Segoe UI,Arial,sans-serif;color:#0f172a;">
                <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #dbe5f1;border-radius:20px;overflow:hidden;">
                    <div style="padding:24px 28px;background:linear-gradient(135deg,#0f274d 0%,#2563eb 100%);color:#ffffff;">
                        <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;opacity:0.82;font-weight:700;">IPTV Reminder</div>
                        <h2 style="margin:12px 0 8px;font-size:24px;line-height:1.3;">Konten IPTV Memasuki Hari Terakhir Tayang</h2>
                        <p style="margin:0;font-size:14px;line-height:1.7;color:#dbe7ff;">
                            Reminder ini dikirim untuk memberi tahu bahwa konten di bawah sedang berada pada hari terakhir penayangan.
                        </p>
                    </div>
                    <div style="padding:26px 28px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;width:190px;color:#64748b;font-size:13px;font-weight:700;">Nomor Konten</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;font-weight:600;">' . e((string) ($item['no_urut'] ?? '-')) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Nama Konten</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;font-weight:600;">' . e((string) ($item['nama_konten'] ?? '-')) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Requester</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">' . e((string) ($item['requester'] ?? '-')) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Tanggal Selesai</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">' . e(formatDateId((string) ($item['tanggal_selesai'] ?? ''))) . '</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Status Saat Ini</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">
                                    <span style="display:inline-block;padding:6px 12px;border-radius:999px;background:#e7f8ed;color:#15803d;font-weight:700;">' . e(getContentDisplayStatus($item)) . '</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;color:#64748b;font-size:13px;font-weight:700;">Keterangan</td>
                                <td style="padding:12px 0;border-bottom:1px solid #e9eef5;font-size:14px;">' . e((string) ($item['keterangan'] ?? '-')) . '</td>
                            </tr>
                        </table>
                    </div>
                    <div style="padding:18px 28px;background:#f8fbff;border-top:1px solid #e9eef5;color:#64748b;font-size:12px;">
                        Email otomatis dari <strong style="color:#0f172a;">IPTV Content Manager</strong>.
                    </div>
                </div>
            </div>
        ';

        $mail->AltBody =
            "Reminder IPTV - Hari Terakhir Tayang\n\n" .
            "Konten berikut sedang berada pada hari terakhir penayangan.\n\n" .
            "Nomor Konten: " . ($item['no_urut'] ?? '-') . "\n" .
            "Nama Konten: " . ($item['nama_konten'] ?? '-') . "\n" .
            "Requester: " . ($item['requester'] ?? '-') . "\n" .
            "Tanggal Selesai: " . formatDateId((string) ($item['tanggal_selesai'] ?? '')) . "\n" .
            "Status Saat Ini: " . getContentDisplayStatus($item) . "\n" .
            "Keterangan: " . ($item['keterangan'] ?? '-') . "\n\n" .
            "Mohon siapkan perpanjangan, penggantian, atau penonaktifan konten sebelum masa tayang berakhir.";

        return $mail->send();
    } catch (Throwable $e) {
        error_log('[IPTV Portable] Gagal kirim email reminder: ' . $e->getMessage());
        return false;
    }
}

function processReminderContents(bool $sendEmails = true): bool
{
    $today = date('Y-m-d');

    $stmt = db()->prepare("
        SELECT *
        FROM konten_iptv
        WHERE
            tanggal_selesai = :today
            AND reminder_notified = 0
        ORDER BY id ASC
    ");
    $stmt->execute([
        'today' => $today,
    ]);

    $items = $stmt->fetchAll();
    $changed = false;

    foreach ($items as $item) {
        if (isExpired($item)) {
            continue;
        }

        if ((int) ($item['is_active'] ?? 0) !== 1 && !hasStarted($item)) {
            continue;
        }

        $emailSent = $sendEmails ? sendReminderEmail($item) : false;

        if (!$emailSent) {
            continue;
        }

        $update = db()->prepare("
            UPDATE konten_iptv
            SET
                reminder_notified = 1,
                reminder_notified_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        $update->execute([
            'id' => $item['id'],
        ]);

        $changed = true;
    }

    return $changed;
}

function processExpiredContents(bool $sendEmails = true): bool
{
    $stmt = db()->query("
        SELECT *
        FROM konten_iptv
        WHERE
            tanggal_selesai IS NOT NULL
            AND tanggal_selesai <> ''
            AND (is_active = 1 OR email_notified = 0)
        ORDER BY id ASC
    ");

    $items = $stmt->fetchAll();
    $autoDeactivate = defined('AUTO_DEACTIVATE_EXPIRED') ? (bool) AUTO_DEACTIVATE_EXPIRED : true;
    $changed = false;

    foreach ($items as $item) {
        if (!isExpired($item)) {
            continue;
        }

        $emailSent = (int) ($item['email_notified'] ?? 0) === 1;

        if ($sendEmails && !$emailSent) {
            $emailSent = sendExpiryEmail($item);
        }

        $sql = "
            UPDATE konten_iptv
            SET
                updated_at = CURRENT_TIMESTAMP,
                email_notified = CASE
                    WHEN :email_sent = 1 THEN 1
                    ELSE email_notified
                END,
                email_notified_at = CASE
                    WHEN :email_sent = 1 THEN CURRENT_TIMESTAMP
                    ELSE email_notified_at
                END
        ";

        if ($autoDeactivate && (int) ($item['is_active'] ?? 0) === 1) {
            $sql .= ", is_active = 0";
        }

        $sql .= " WHERE id = :id";

        $update = db()->prepare($sql);
        $update->execute([
            'id' => $item['id'],
            'email_sent' => $emailSent ? 1 : 0,
        ]);

        $changed = true;
    }

    return $changed;
}
