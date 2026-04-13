<?php
require_once __DIR__ . '/functions.php';

$changed = processScheduledContents();
$changed = processReminderContents() || $changed;
$changed = processExpiredContents() || $changed;

if ($changed) {
    syncSpreadsheetContents();
}

echo 'Expired check selesai pada ' . date('Y-m-d H:i:s') . PHP_EOL;
