<?php
/**
 * Migration: widen isw_inventory.inventory_variation / inventory_addons to LONGTEXT.
 *
 * Variant groups store every linked product (id, title, image, URL) base64-encoded,
 * which overflows the original VARCHAR(255).
 *
 * CLI only, idempotent: a column is changed only while it is still a VARCHAR.
 * Usage: php lib/resource/database/migrate-inventory-variation-longtext.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__, 3) . '/dbConfig.php';

$connection = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$connection) {
    fwrite(STDERR, "Database connection failed.\n");
    exit(1);
}
mysqli_set_charset($connection, 'utf8mb4');

$table = (defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_') . 'inventory';
$columns = array('inventory_variation', 'inventory_addons');
$failed = false;

foreach ($columns as $column) {
    $res = mysqli_query($connection, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    $info = $res ? mysqli_fetch_assoc($res) : null;
    if (!$info) {
        echo "{$table}.{$column}: missing, skipped\n";
        continue;
    }
    if (stripos((string)$info['Type'], 'varchar') !== 0) {
        echo "{$table}.{$column}: already {$info['Type']}, nothing to do\n";
        continue;
    }
    if (mysqli_query($connection, "ALTER TABLE `{$table}` MODIFY `{$column}` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL")) {
        echo "{$table}.{$column}: {$info['Type']} -> LONGTEXT\n";
    } else {
        error_log('migrate-inventory-variation-longtext: ALTER failed for ' . $column);
        echo "{$table}.{$column}: ALTER failed (see error log)\n";
        $failed = true;
    }
}

exit($failed ? 1 : 0);
