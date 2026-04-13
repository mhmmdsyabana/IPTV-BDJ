<?php
require_once __DIR__ . '/../app/auth.php';
require_auth();

header('Location: ' . app_url('dashboard.php?open_modal=1'));
exit;