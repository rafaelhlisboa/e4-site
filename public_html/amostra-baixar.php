<?php
/**
 * e4 auditoria médica — entrega da amostra grátis (volume 1).
 * Só responde a quem traz o passe assinado que amostra.php emite depois do formulário.
 * Sem passe, ou com passe vencido, leva ao formulário. O PDF fica fora de public_html.
 */
declare(strict_types=1);
require __DIR__ . '/amostra-chave.php';

const NOME_PDF = 'como-auditar-uma-conta-medica-apendicectomia-amostra-e4.pdf';
$pdf = dirname(__DIR__) . '/e4-privado/' . NOME_PDF;
if (!is_file($pdf)) $pdf = __DIR__ . '/amostra/' . NOME_PDF;   // transição, até a cópia privada existir

header('X-Robots-Tag: noindex');
header('Cache-Control: private, no-store');

if (!is_file($pdf) || !is_readable($pdf)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('O arquivo está indisponível no momento. Escreva para contato@e4auditoriamedica.com.br e eu envio o guia.');
}

$passe = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
if (!passeValido($passe)) {
    header('Location: /amostra-gratis.html', true, 303);
    exit;
}

if (isset($_GET['arquivo'])) {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . NOME_PDF . '"');
    header('Content-Length: ' . filesize($pdf));
    readfile($pdf);
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Amostra pronta | e4 auditoria médica</title>
  <meta name="description" content="Download da amostra grátis.">
  <meta name="robots" content="noindex">

  <link rel="icon" href="/favicon.ico" sizes="32x32">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png">
  <link rel="manifest" href="/site.webmanifest">

  <link rel="preload" href="/assets/fonts/source-serif-4.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="/assets/fonts/source-sans-3.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/css/site.css?v=2026122504">
  <script src="/assets/js/site.js?v=20261219" defer></script>
</head>
<body>
  <a class="pular" href="#conteudo">Pular para o conteúdo</a>
  <header class="topo">
    <div class="conteiner">
      <a class="marca" href="/" aria-label="e4 auditoria médica, página inicial">
        <img src="/assets/img/e4-assinatura-descritor-preto.svg?v=20261211" width="136" height="64" alt="e4 auditoria médica">
      </a>
      <nav class="nav" aria-label="Principal">
        <a class="opcional" href="/#formacao">Formação</a>
        <a class="opcional" href="/#auditoria">Auditoria</a>
        <a class="opcional" href="/#responsavel">Quem responde</a>
        <a href="/materiais-tecnicos.html">Materiais técnicos</a>
        <a class="botao" href="/#contato">Contato</a>
      </nav>
    </div>
  </header>
  <main id="conteudo" class="texto">
    <div class="conteiner">
      <p class="rotulo">Amostra grátis</p>
      <h1>O seu guia está pronto.</h1>
      <p>Obrigado. Este é o volume 1 da série <em>Como auditar uma conta médica</em>, Apendicectomia, com os 12 capítulos.</p>
      <p><a class="botao" href="/amostra-baixar.php?arquivo=1&amp;t=<?= $passe ?>">Baixar o PDF do volume 1</a></p>
      <p>O botão funciona por uma hora. Depois disso, basta preencher o formulário de novo.</p>
      <p>Se o método servir para o seu trabalho, os outros volumes estão em <a href="/materiais-tecnicos.html">Materiais técnicos</a>, e o Instagram da e4 é o <a href="https://www.instagram.com/e4auditoriamedica/" rel="noopener" target="_blank">@e4auditoriamedica<span class="visualmente-oculto"> (abre em nova janela)</span></a>.</p>
    </div>
  </main>
  <footer class="rodape">
    <div class="conteiner">
      <div><div class="selos" aria-hidden="true"><img src="/assets/img/e4-selo-brancas-preto.svg" width="32" height="32" alt=""></div></div>
      <div><p><strong>e4 auditoria médica</strong></p><p>São Paulo, SP</p></div>
      <div><p><strong>Responsável técnico</strong></p><p>Rafael Horácio Lisbôa, médico</p><p>CRM-SP 268522 · RQE 1340191 (Auditoria Médica)</p></div>
      <div><nav aria-label="Rodapé"><a href="/privacidade.html">Política de privacidade</a><a href="/#contato">Contato</a></nav><p class="copia">© <span data-ano>2026</span> e4 auditoria médica</p></div>
    </div>
  </footer>
</body>
</html>
