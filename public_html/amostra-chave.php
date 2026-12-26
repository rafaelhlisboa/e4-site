<?php
/**
 * e4 auditoria médica — passe de download da amostra grátis (volume 1).
 * Usado por amostra.php (emite o passe) e amostra-baixar.php (confere o passe).
 * A chave de assinatura é criada no servidor, fora de public_html, e nunca vai para o repositório.
 */
declare(strict_types=1);

if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) { http_response_code(404); exit; }

const PASSE_VALIDADE = 3600;   // segundos
define('ARQ_CHAVE', dirname(__DIR__) . '/e4-amostra-chave.txt');

function chaveAmostra(): string {
    $ler = fn(): string => is_file(ARQ_CHAVE) ? trim((string)@file_get_contents(ARQ_CHAVE)) : '';
    $k = $ler();
    if (strlen($k) === 64) return $k;
    // Grava num temporário e só então publica com link(), que falha se outro pedido chegou antes.
    $tmp = ARQ_CHAVE . '.' . bin2hex(random_bytes(6));
    if (@file_put_contents($tmp, bin2hex(random_bytes(32))) === false) return '';
    @chmod($tmp, 0600);
    if (!@link($tmp, ARQ_CHAVE) && strlen($ler()) !== 64) @rename($tmp, ARQ_CHAVE);
    @unlink($tmp);
    $k = $ler();
    return strlen($k) === 64 ? $k : '';
}

function emitirPasse(): string {
    $k = chaveAmostra();
    if ($k === '') return '';
    $ate = (string)(time() + PASSE_VALIDADE);
    return $ate . '.' . hash_hmac('sha256', 'amostra-vol-01|' . $ate, $k);
}

function passeValido(string $passe): bool {
    if (!preg_match('/^(\d{10})\.([0-9a-f]{64})$/D', $passe, $m) || (int)$m[1] < time()) return false;
    $k = chaveAmostra();
    return $k !== '' && hash_equals(hash_hmac('sha256', 'amostra-vol-01|' . $m[1], $k), $m[2]);
}
