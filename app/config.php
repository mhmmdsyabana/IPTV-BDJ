<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Makassar');

// App
const APP_NAME = 'IPTV Content Manager';
const APP_VERSION = '1.0.0';

// Login hardcoded
const APP_USERNAME = 'admin';
const APP_PASSWORD = 'iptv123';

// Database
const DB_PATH = __DIR__ . '/../data/iptv.db';

// Expired handling
const AUTO_DEACTIVATE_EXPIRED = true;
const EXPIRE_IS_INCLUSIVE = false; // false = expired jika hari ini > tanggal_selesai

// Email notification (Gmail SMTP)
// GUNAKAN APP PASSWORD GMAIL, BUKAN PASSWORD LOGIN BIASA
const MAIL_ENABLED = true;
const MAIL_TO = 'mhmmdsyabana10@gmail.com';
const SMTP_HOST = 'smtp.gmail.com';
const SMTP_PORT = 587;
const SMTP_USERNAME = 'nxssentinel1@gmail.com';
const SMTP_PASSWORD = 'eklx zlrs frva zokb';
const SMTP_FROM = 'nxssentinel1@gmail.com';
const SMTP_FROM_NAME = 'IPTV Notifier';
const SMTP_SECURE = 'tls'; // tls / ssl

// Google Spreadsheet sync
const SPREADSHEET_ID = '1uCfXTtPTvtcCk96GMSCm0Qu8lec2q6dBNm_5UXLKWF4';
const SPREADSHEET_SHEET_NAME = 'Daftar Konten IPTV';
const SPREADSHEET_SYNC_ENABLED = true;
const GOOGLE_SERVICE_ACCOUNT_FILE = __DIR__ . '/../data/google-service-account.json';
const GOOGLE_API_VERIFY_SSL = false;

function app_url(string $path = ''): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    if ($base === '.' || $base === '/') {
        $base = '';
    }

    return $base . '/' . ltrim($path, '/');
}
