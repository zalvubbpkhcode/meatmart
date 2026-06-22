<?php
/**
 * Shared database helper functions.
 */

/**
 * Ensure a column exists on a table. Adds it via ALTER TABLE if missing.
 *
 * @param mysqli $conn   Database connection
 * @param string $table  Table name
 * @param string $column Column name
 * @param string $definition Column definition (e.g. "VARCHAR(255) NULL")
 */
function ensure_column($conn, $table, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    if (!$check || $check->num_rows === 0) {
        $conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }
}

/**
 * Ensure multiple columns exist on a table.
 *
 * @param mysqli $conn  Database connection
 * @param string $table Table name
 * @param array  $columns Associative array of column_name => definition
 */
function ensure_columns($conn, $table, array $columns) {
    foreach ($columns as $column => $definition) {
        ensure_column($conn, $table, $column, $definition);
    }
}

/**
 * Send a JSON response and exit.
 *
 * @param array $data Response data
 * @param int   $statusCode HTTP status code (default 200)
 */
function json_response(array $data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Require POST method or respond with error JSON.
 */
function require_post_method() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['status' => 'error', 'message' => 'Invalid method'], 405);
    }
}

/**
 * Format a number as Indonesian Rupiah string (without "Rp" prefix).
 *
 * @param float|int $amount
 * @return string e.g. "1.250.000"
 */
function format_rupiah($amount) {
    return number_format($amount, 0, ',', '.');
}

/**
 * Render a payment status badge (Bootstrap).
 *
 * @param int $status_lunas 1 = lunas, 0 = hutang
 * @return string HTML badge
 */
function status_badge($status_lunas) {
    if ($status_lunas == 1) {
        return '<span class="badge bg-success">Lunas</span>';
    }
    return '<span class="badge bg-danger">Hutang</span>';
}
