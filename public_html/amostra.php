<?php
/**
 * e4 auditoria médica — formulário da amostra grátis (volume 1).
 * Recebe nome e e-mail, avisa a caixa contato@ no Titan com os dados de quem pediu
 * e leva a pessoa à página de download com um passe assinado, válido por uma hora.
 * Não grava os dados no servidor.
 * Usa a mesma configuração de envio do contato.php (arquivo SMTP_CONFIG fora de public_html).
 */
declare(strict_types=1);
require __DIR__ . '/amostra-chave.php';

const DESTINO   = 'contato@e4auditoriamedica.com.br';
const REMETENTE = 'contato@e4auditoriamedica.com.br';
const SITE      = 'e4auditoriamedica.com.br';
const LIMITE_POR_HORA = 10;   // pedidos por endereço IP por hora
define('SMTP_CONFIG', dirname(__DIR__) . '/e4-smtp.php');
define('LOG_ERROS',   dirname(__DIR__) . '/e4-contato-erros.log');

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

function ir(string $destino, int $codigo = 303): never {
    header('Location: ' . $destino, true, $codigo);
    exit;
}

function entregar(): never {
    $passe = emitirPasse();
    if ($passe === '') registrarErro('amostra: não foi possível criar a chave do passe');
    ir($passe === '' ? '/erro-envio.html' : '/amostra-baixar.php?t=' . $passe);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') ir('/amostra-gratis.html');

// Só aceita envio vindo do próprio site; robôs costumam omitir a origem.
$origem = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
$hostOrigem = strtolower((string)parse_url($origem, PHP_URL_HOST));
$hostSite   = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if ($origem === '' || $hostOrigem !== $hostSite) ir('/amostra-gratis.html');

function campo(string $nome, int $max): string {
    $v = trim((string)($_POST[$nome] ?? ''));
    $v = preg_replace('/[^\P{C}]/u', '', $v) ?? '';
    return trim(str_replace(["\n", "\r", "%0a", "%0d"], ' ', mb_substr($v, 0, $max)));
}

// Armadilha contra robôs: campo oculto preenchido. Volta ao formulário, sem passe.
if (campo('site', 200) !== '') ir('/amostra-gratis.html');

$nome      = campo('nome', 120);
$email     = campo('email', 160);
$atuacao   = campo('atuacao', 60);
$aceite    = ($_POST['aceite'] ?? '') === '1';
$novidades = ($_POST['novidades'] ?? '') === '1';
$validas = ['', 'Médico auditor', 'Enfermeiro auditor', 'Faturamento ou contas hospitalares',
            'Gestão de operadora ou de hospital', 'Estudante', 'Outro'];
if (!in_array($atuacao, $validas, true)) $atuacao = 'Outro';

if (mb_strlen($nome) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$aceite) {
    ir('/amostra-gratis.html#form-amostra');
}

// Limite por IP (arquivo temporário; só contagem, sem dados pessoais).
$ip  = $_SERVER['REMOTE_ADDR'] ?? '0';
$arq = sys_get_temp_dir() . '/e4-amostra-' . hash('sha256', $ip . SITE) . '.json';
$reg = is_file($arq) ? (json_decode((string)file_get_contents($arq), true) ?: []) : [];
$reg = array_values(array_filter($reg, fn($x) => is_int($x) && $x > time() - 3600));
if (count($reg) >= LIMITE_POR_HORA) entregar();
$reg[] = time();
@file_put_contents($arq, json_encode($reg), LOCK_EX);

$corpo = "Pedido de amostra grátis (volume 1, Apendicectomia) pelo site " . SITE . "\n\n"
       . "Nome: $nome\n"
       . "E-mail: $email\n"
       . "Atua como: " . ($atuacao ?: '—') . "\n"
       . "Aceita receber novidades da série: " . ($novidades ? 'sim' : 'não') . "\n\n"
       . "—\nPedido em " . date('d/m/Y H:i') . " (horário do servidor). Consentimento LGPD registrado no envio.\n";

$titulo = '=?UTF-8?B?' . base64_encode("[site e4] Amostra vol. 1 — $nome") . '?=';
$cabecalhos = [
    'From: =?UTF-8?B?' . base64_encode('Site e4 auditoria médica') . '?= <' . REMETENTE . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: e4-site',
];

// Registra só o erro técnico, nunca o conteúdo da mensagem.
function registrarErro(string $msg): void {
    // Limita o log a cerca de 1 MB: ao passar disso, guarda a versão anterior e recomeça.
    if (is_file(LOG_ERROS) && filesize(LOG_ERROS) > 1048576) @rename(LOG_ERROS, LOG_ERROS . '.1');
    @file_put_contents(LOG_ERROS, date('d/m/Y H:i:s') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

// Envio autenticado por SMTP (SSL implícito, AUTH LOGIN), sem bibliotecas externas.
function enviarSmtp(array $cfg, string $para, string $titulo, string $corpo, array $cabecalhos): bool {
    $host  = (string)($cfg['host'] ?? 'smtp.titan.email');
    $porta = (int)($cfg['porta'] ?? 465);
    $usuario = (string)($cfg['usuario'] ?? '');
    $senha   = (string)($cfg['senha'] ?? '');
    if ($usuario === '' || $senha === '') { registrarErro('SMTP: usuário ou senha vazios no arquivo de configuração'); return false; }

    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $s = @stream_socket_client("ssl://$host:$porta", $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) { registrarErro("SMTP: sem conexão com $host:$porta ($errno $errstr)"); return false; }
    stream_set_timeout($s, 20);

    $ler = function () use ($s): string {
        $resp = '';
        while (($l = fgets($s, 1024)) !== false) { $resp .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $resp;
    };
    $cmd = function (?string $linha, array $esperado, string $etapa) use ($s, $ler): bool {
        if ($linha !== null) fwrite($s, $linha . "\r\n");
        $r = $ler();
        if (!in_array((int)substr($r, 0, 3), $esperado, true)) { registrarErro("SMTP $etapa: " . trim($r)); return false; }
        return true;
    };

    $ok = $cmd(null, [220], 'saudação')
       && $cmd('EHLO ' . SITE, [250], 'EHLO')
       && $cmd('AUTH LOGIN', [334], 'AUTH')
       && $cmd(base64_encode($usuario), [334], 'usuário')
       && $cmd(base64_encode($senha), [235], 'senha')
       && $cmd('MAIL FROM:<' . REMETENTE . '>', [250], 'MAIL FROM')
       && $cmd('RCPT TO:<' . $para . '>', [250, 251], 'RCPT TO');
    if ($ok) {
        $dados = "To: <$para>\r\nSubject: $titulo\r\nDate: " . date('r') . "\r\n"
               . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . SITE . ">\r\n"
               . implode("\r\n", $cabecalhos) . "\r\n\r\n"
               . preg_replace('/^\./m', '..', str_replace("\n", "\r\n", $corpo));
        $ok = $cmd('DATA', [354], 'DATA') && $cmd($dados . "\r\n.", [250], 'fim da mensagem');
    }
    fwrite($s, "QUIT\r\n");
    fclose($s);
    return $ok;
}

if (is_file(SMTP_CONFIG)) {
    $cfg = include SMTP_CONFIG;
    $enviado = is_array($cfg) && enviarSmtp($cfg, DESTINO, $titulo, $corpo, $cabecalhos);
} else {
    $enviado = @mail(DESTINO, $titulo, $corpo, implode("\r\n", $cabecalhos), '-f' . REMETENTE);
}
if (!$enviado) registrarErro('amostra: aviso do pedido não foi enviado');

// A pessoa recebe o download mesmo que o aviso falhe.
entregar();
