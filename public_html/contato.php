<?php
/**
 * e4 auditoria médica — recebe o formulário de contato e envia por e-mail.
 * Funciona em hospedagem compartilhada comum (Hostinger, HostGator) com PHP 8.
 *
 * AJUSTE AQUI, uma vez só:
 *   DESTINO   e-mail que recebe as mensagens
 *   REMETENTE e-mail do próprio domínio (crie-o no painel da hospedagem);
 *             remetente de outro domínio costuma cair no spam ou ser recusado.
 */
declare(strict_types=1);

const DESTINO   = 'contato@e4auditoriamedica.com.br';
const REMETENTE = 'contato@e4auditoriamedica.com.br';
const SITE      = 'e4auditoriamedica.com.br';
const INTERVALO_MINIMO = 3;   // segundos entre abrir a página e enviar (robôs enviam na hora)
const LIMITE_POR_HORA  = 5;   // envios por endereço IP por hora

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

$assuntosValidos = ['Formação e calibração de equipe', 'IA na auditoria', 'Auditoria de contas',
    'Pertinência de internação e diárias', 'Parecer técnico', 'Segurança do paciente', 'Outro'];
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

$enviado = @mail(DESTINO, $titulo, $corpo, implode("\r\n", $cabecalhos), '-f' . REMETENTE);

if (!$enviado) {
    responder(false, 'Não foi possível enviar agora. Escreva para ' . DESTINO . ' ou chame no WhatsApp (11) 99811-8803.', 500);
}
responder(true);
