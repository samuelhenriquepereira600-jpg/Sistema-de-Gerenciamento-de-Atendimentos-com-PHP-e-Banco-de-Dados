<?php
declare(strict_types=1);

function backup_se_necessario(): void
{
    if (!is_dir(BACKUP_DIR) && !@mkdir(BACKUP_DIR, 0775, true)) {
        return;
    }
    $marca = BACKUP_DIR . '/.ultimo';
    if (is_file($marca) && (time() - filemtime($marca)) < BACKUP_INTERVALO) {
        return;
    }
    $lock = fopen(BACKUP_DIR . '/.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        return; 
    }
    clearstatcache();
    if (!is_file($marca) || (time() - filemtime($marca)) >= BACKUP_INTERVALO) {
        try {
            executar_backup();
            touch($marca);
        } catch (Throwable $e) {
            error_log('SGA backup falhou: ' . $e->getMessage());
        }
    }
    flock($lock, LOCK_UN);
    fclose($lock);
}

function executar_backup(): string
{
    $pdo   = db();
    $pasta = BACKUP_DIR . '/' . date('Y-m-d_H-i-s');
    if (!mkdir($pasta, 0775, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de backup.');
    }
    $fh = fopen($pasta . '/' . DB_NAME . '.sql', 'w');
    fwrite($fh, "-- Backup SGA em " . date('d/m/Y H:i:s') . "\n");
    fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

    $tabelas = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tabelas as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n$create;\n\n");
        $rs = $pdo->query("SELECT * FROM `$t`");
        while ($row = $rs->fetch(PDO::FETCH_NUM)) {
            $vals = array_map(
                fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v),
                $row
            );
            fwrite($fh, "INSERT INTO `$t` VALUES (" . implode(',', $vals) . ");\n");
        }
        fwrite($fh, "\n");
    }
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
    return $pasta;
}
