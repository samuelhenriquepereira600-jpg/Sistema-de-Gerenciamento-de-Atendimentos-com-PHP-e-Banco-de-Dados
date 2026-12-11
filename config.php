<?php
declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_NAME', 'sga');
define('DB_USER', 'root');
define('DB_PASS', '');

define('HOSPITAL',   'Hospital e Maternidade Antonina Aderaldo Castelo');
define('HOSP_END',   'Av. Gal. Afonso Albuquerque Lima, s/n - Cambeba, Fortaleza/CE');
define('HOSP_CNPJ',  '07.954.514/0001-25');
define('EMPRESA',    'Hórus');

define('VALIDAR_DIGITO_CPF', false);

define('SESSAO_TIMEOUT',    300);   
define('BACKUP_INTERVALO',  7200);  
define('BACKUP_DIR',        __DIR__ . '/backups');

date_default_timezone_set('America/Fortaleza');
mb_internal_encoding('UTF-8');
