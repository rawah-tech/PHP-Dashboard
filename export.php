<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';
dashboard_require_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}
dashboard_verify_csrf();
require_once __DIR__ . '/export_csv.php';
dashboard_stream_csv($connection, 'transactions.csv', [
    'id', 'terminal_id', 'date', 'tran_amount', 'tran_fee', 'service_name', 'response_status',
]);
