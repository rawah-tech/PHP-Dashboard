<?php
declare(strict_types=1);
require_once __DIR__ . '/../security.php';
dashboard_require_admin();
require_once __DIR__ . '/../export_csv.php';
dashboard_stream_csv($connection, 'terminals.csv', [
    'id', 'terminal_id', 'active', 'merchant_name', 'market_name', 'location',
], 'terminal');
