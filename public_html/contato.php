<?php
/**
 * e4 auditoria médica — recebe o formulário de contato e envia por e-mail.
 * Funciona em hospedagem compartilhada comum (Hostinger, HostGator) com PHP 8.
 *
 * AJUSTE AQUI, uma vez só:
 *   DESTINO   e-mail que recebe as mensagens
 *   REMETENTE e-mail do próprio domínio (crie-o no painel da hospedagem);
 *             remetente de outro domínio costuma cair no spam ou ser recusado.
 *
 * Envio: se existir o arquivo SMTP_CONFIG (fora de public_html, nunca no
 * repositório), a mensagem sai autenticada pela conta do Titan (SMTP com SSL).
 * Sem esse arquivo, usa mail() do servidor, que o Titan pode descartar.
 * O arquivo deve conter:
 *   <?php return ['host' => 'smtp.titan.email', 'porta' => 465,
 *                 'usuario' => 'contato@e4auditoriamedica.com.br', 'senha' => '...'];
 */
declare(strict_types=1);

const DESTINO   = 'contato@e4auditoriamedica.com.br';
const REMETENTE = 'contato@e4auditoriamedica.com.br';
const SITE      = 'e4auditoriamedica.com.br';
const INTERVALO_MINIMO = 3;   // segundos entre abrir a página e enviar (robôs enviam na hora)
const LIMITE_POR_HORA  = 5;   // envios por endereço IP por hora
define('SMTP_CONFIG', dirname(__DIR__) . '/e4-smtp.php');
define('LOG_ERROS',   dirname(__DIR__) . '/e4-contato-erros.log');

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$querJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function responder(bool $ok, string $erro = '', int $codigo = 200): never {
    global $querJson;
    http_response_code($codigo);
    if ($querJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'erro' => $erro], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . ($ok ? '/obrigado.html' : '/erro-envio.html'), true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(false, 'Método não permitido.', 405);
}

// Só aceita envio vindo do próprio site.
$origem = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
$hostOrigem = strtolower((string)parse_url($origem, PHP_URL_HOST));
$hostSite   = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if ($origem !== '' && $hostOrigem !== $hostSite) {
    responder(false, 'Origem não autorizada.', 403);
}
// Navegadores sempre informam a origem num envio de formulário; robôs costumam omitir.
// Responde "ok" para não ensinar o robô, mas nada é enviado.
if ($origem === '') responder(true);

function campo(string $nome, int $max): string {
    $v = trim((string)($_POST[$nome] ?? ''));
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace('/[^\P{C}\n]/u', '', $v) ?? '';   // remove caracteres de controle
    return mb_substr($v, 0, $max);
}
function linha(string $v): string {                        // impede injeção de cabeçalho
    return trim(str_replace(["\n", "\r", "%0a", "%0d"], ' ', $v));
}

// Armadilhas contra robôs: campo oculto preenchido ou envio rápido demais.
// Respondem "ok" para não ensinar o robô, mas nada é enviado.
if (campo('site', 200) !== '') responder(true);
$t = (int)($_POST['t'] ?? 0);
if ($t > 0 && (time() - $t) < INTERVALO_MINIMO) responder(true);

$nome        = linha(campo('nome', 120));
$instituicao = linha(campo('instituicao', 160));
$email       = linha(campo('email', 160));
$telefone    = linha(campo('telefone', 30));
$assunto     = linha(campo('assunto', 80));
$mensagem    = campo('mensagem', 4000);
$aceite      = ($_POST['aceite'] ?? '') === '1';

$assuntosValidos = ['Formação e calibração de equipe', 'IA na auditoria', 'Autorização e regulação', 'Auditoria concorrente', 'Auditoria de contas',
    'Pertinência de internação e prorrogação', 'Parecer técnico', 'Segurança do paciente', 'Outro'];
if (!in_array($assunto, $assuntosValidos, true)) $assunto = 'Outro';

if (mb_strlen($nome) < 2)                           responder(false, 'Informe o seu nome.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL))     responder(false, 'Informe um e-mail válido.', 422);
if (mb_strlen($mensagem) < 10)                      responder(false, 'Escreva a mensagem (ao menos 10 caracteres).', 422);
if (!$aceite)                                       responder(false, 'É preciso concordar com a política de privacidade.', 422);

// Limite de envios por IP (arquivo temporário; não guarda conteúdo, só contagem).
$ip  = $_SERVER['REMOTE_ADDR'] ?? '0';
$arq = sys_get_temp_dir() . '/e4-contato-' . hash('sha256', $ip . SITE) . '.json';
$reg = is_file($arq) ? (json_decode((string)file_get_contents($arq), true) ?: []) : [];
$reg = array_values(array_filter($reg, fn($x) => is_int($x) && $x > time() - 3600));
if (count($reg) >= LIMITE_POR_HORA) {
    responder(false, 'Muitos envios em pouco tempo. Tente de novo mais tarde ou escreva para ' . DESTINO . '.', 429);
}
$reg[] = time();
@file_put_contents($arq, json_encode($reg), LOCK_EX);

// De vez em quando, apaga contagens com mais de um dia (de outros endereços).
if (random_int(1, 50) === 1) {
    foreach (glob(sys_get_temp_dir() . '/e4-contato-*.json') ?: [] as $velho) {
        if (@filemtime($velho) < time() - 86400) @unlink($velho);
    }
}

$corpo = "Nova mensagem pelo site " . SITE . "\n\n"
       . "Nome: $nome\n"
       . "Instituição: " . ($instituicao ?: '—') . "\n"
       . "E-mail: $email\n"
       . "Telefone: " . ($telefone ?: '—') . "\n"
       . "Assunto: $assunto\n\n"
       . "Mensagem:\n$mensagem\n\n"
       . "—\nEnviado em " . date('d/m/Y H:i') . " (horário do servidor). Consentimento LGPD registrado no envio.\n";

$titulo = '=?UTF-8?B?' . base64_encode("[site e4] $assunto — $nome") . '?=';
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
    if (!$enviado) registrarErro('mail() recusou o envio');
}

if (!$enviado) {
    responder(false, 'Não foi possível enviar agora. Escreva para ' . DESTINO . ' ou chame no WhatsApp (11) 99811-8803.', 500);
}
responder(true);
