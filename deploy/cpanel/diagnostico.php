<?php

/**
 * Diagnóstico temporário de ambiente (cPanel).
 *
 * ATENÇÃO: arquivo apenas para verificação. Apague-o do servidor logo após o uso.
 *
 * Uso:
 *   1. Envie este arquivo para  <APP>/public/diagnostico.php  (via File Manager);
 *   2. Acesse  https://SEU-SUBDOMINIO/diagnostico.php?t=SPI-DIAG
 *   3. Copie o resultado e APAGUE o arquivo.
 */

const SPI_DIAG_TOKEN = 'SPI-DIAG';

if (($_GET['t'] ?? '') !== SPI_DIAG_TOKEN) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: text/plain; charset=utf-8');

$ext = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'zip', 'gd', 'imagick', 'dom', 'xml', 'curl', 'bcmath', 'intl', 'tokenizer', 'ctype'];

echo "=== Sistema de Protocolo Interno - diagnostico ===\n\n";
echo 'PHP (web)........: '.PHP_VERSION."\n";
echo 'SAPI.............: '.PHP_SAPI."\n";
echo 'PHP_BINARY.......: '.(defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : '(n/d)')."\n";
echo 'upload_max_files.: '.ini_get('upload_max_filesize')."\n";
echo 'post_max_size....: '.ini_get('post_max_size')."\n";
echo 'memory_limit.....: '.ini_get('memory_limit')."\n";
echo 'max_execution....: '.ini_get('max_execution_time')."\n";
echo 'open_basedir.....: '.(ini_get('open_basedir') ?: '(nenhum)')."\n";
echo 'disable_functions: '.(ini_get('disable_functions') ?: '(nenhuma)')."\n";
echo 'proc_open........: '.(function_exists('proc_open') ? 'OK' : 'INDISPONIVEL')."\n";
echo 'exec.............: '.(function_exists('exec') ? 'OK' : 'INDISPONIVEL')."\n";
echo 'shell_exec.......: '.(function_exists('shell_exec') ? 'OK' : 'INDISPONIVEL')."\n\n";

echo "=== Extensoes ===\n";
foreach ($ext as $e) {
    printf("%-12s %s\n", $e, extension_loaded($e) ? 'OK' : 'FALTA');
}

echo "\n=== Possiveis binarios PHP CLI ===\n";
$candidates = array_merge(
    glob('/usr/local/bin/php*') ?: [],
    glob('/usr/bin/php*') ?: [],
    glob('/opt/cpanel/ea-php*/root/usr/bin/php') ?: [],
    glob('/opt/alt/php*/usr/bin/php') ?: []
);

if ($candidates) {
    foreach ($candidates as $binary) {
        printf("%-55s %s\n", $binary, is_executable($binary) ? 'executavel' : '(sem exec)');
    }
} else {
    echo "(nenhum encontrado nos caminhos usuais)\n";
}

echo "\n=== PATH ===\n".(getenv('PATH') ?: '(vazio)')."\n";
