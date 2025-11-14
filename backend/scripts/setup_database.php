<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;

try {
    Database::connection();
    echo "Database and tables are ready.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Setup failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
