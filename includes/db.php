<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => true,  
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<p style="font-family:Arial">Erro ao conectar ao banco de dados. '
                . 'Verifique o <b>config.php</b> e se o script <b>sql/schema.sql</b> foi importado.</p>');
        }
    }
    return $pdo;
}
