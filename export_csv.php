<?php
declare(strict_types=1);

/**
 * Controlled CSV streaming. Never export password hashes, banking credentials,
 * full account numbers, card data, personal payment information or working keys.
 */
function dashboard_stream_csv(mysqli $connection, string $file, array $columns, string $table = 'transaction'): void
{
    $allowed = [
        'transaction' => ['id', 'terminal_id', 'date', 'tran_amount', 'tran_fee', 'service_name', 'response_status'],
        'terminal' => ['id', 'terminal_id', 'active', 'merchant_name', 'market_name', 'location'],
    ];
    if (!isset($allowed[$table]) || !$columns || array_diff($columns, $allowed[$table])) {
        http_response_code(400);
        exit('Unsupported export fields.');
    }

    $quotedColumns = array_map(static fn (string $column): string => chr(96) . $column . chr(96), $columns);
    $sql = 'SELECT ' . implode(', ', $quotedColumns) . ' FROM ' . chr(96) . $table . chr(96) . ' ORDER BY id DESC LIMIT 10000';
    $rows = $connection->query($sql);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'wb');
    fputcsv($output, $columns, ',', '"', '');
    while ($row = $rows->fetch_assoc()) {
        $values = [];
        foreach ($columns as $column) {
            $value = (string) ($row[$column] ?? '');
            // Stop spreadsheet programs from executing untrusted cell formulas.
            if (preg_match('/^\s*[=+\-@]/u', $value)) {
                $value = "'" . $value;
            }
            $values[] = $value;
        }
        fputcsv($output, $values, ',', '"', '');
    }
    fclose($output);
    $rows->free();
}
