<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Somente linha de comando.');
}
require __DIR__ . '/config.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/backup.php';

echo 'Backup criado em: ' . executar_backup() . PHP_EOL;
touch(BACKUP_DIR . '/.ultimo');
