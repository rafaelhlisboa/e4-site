# Site da e4 auditoria médica

Site institucional de https://e4auditoriamedica.com.br. Dono: Rafael Horácio Lisbôa, médico auditor (CRM-SP 268522), que não é programador: faça todo o trabalho técnico e explique o resultado em português, sem pedir que ele edite código.

## Como o site é publicado

- Tudo o que vai ao ar está em `public_html/`. Nada fora dessa pasta é publicado.
- O servidor (HostGator, plano M, cPanel, servidor br422) tem uma cópia deste repositório em `~/repositories/e4-site`. Um cron do cPanel roda `scripts/deploy.sh` a cada 15 minutos: puxa a branch `main` e espelha `public_html/` em `~/public_html`.
- Portanto: commit e push na `main` = site atualizado em até 15 minutos. Não há etapa de build.
- O espelhamento apaga do servidor o que não estiver no repositório (exceto `.well-known`, usada pelo certificado SSL). Qualquer arquivo que precise ficar no ar tem de estar aqui.
- Antes de cada push, confira se o HTML continua válido e se nenhum link aponta para arquivo inexistente.

## Regras técnicas

- HTML, CSS e JavaScript puros, sem frameworks, sem bibliotecas externas e sem recursos de terceiros (fontes, scripts, analytics). As fontes são servidas de `public_html/assets/fonts/`. Isso sustenta a política de privacidade, que diz que o site não usa cookies nem terceiros, e a política de segurança (CSP) do `.htaccess`, que bloqueia qualquer coisa de fora.
- Sem estilo nem script embutido no HTML (`style=""`, `<script>` com código): a CSP bloqueia. O único `<script>` inline permitido é o JSON-LD.
- O servidor guarda CSS e JS em cache por 7 dias. Ao mudar `site.css` ou `site.js`, atualize o `?v=AAAAMMDD` nos links de todas as páginas HTML.
- `.htaccess`: o primeiro bloco ("cPanel-generated handler", PHP 8.4) é do cPanel e não deve ser alterado. O HTTPS e o HSTS já estão ativos.
- `contato.php` recebe o formulário e envia por e-mail para `DESTINO`, com remetente `contato@e4auditoriamedica.com.br` (caixa no Titan). O SPF do domínio já autoriza o servidor. Não guarde senhas nem chaves no repositório.
- Acessibilidade e layout: foco visível, navegação por teclado, rótulos em todos os campos, contraste da marca, página legível de 360 px até desktop.

## Marca e4 (versão 1.1, de 11/12/2026)

- Cores: preto, branco e cinzas (`--e4-preto`, `--e4-cinza-texto` #404040, `--e4-cinza-apoio` #767676, `--e4-cinza-linha` #D9D9D9, `--e4-cinza-fundo` #F2F2F2). A única cor é a hematoxilina clara (#E5E5FF), usada como fundo da seção de formação, porque o ensino é a linha colorida da marca. Não introduza outras cores sem o Rafael pedir.
- Tipografia: Source Serif 4 para ler, Source Sans 3 para rótulos e interface; pesos 400 e 600; nenhuma outra família.
- A assinatura da marca (`e4-assinatura-descritor-preto.svg`) fica no cabeçalho com 64 px de altura (136 px de largura), sem cor, sombra ou efeito. Na v1.1 o descritor "auditoria médica" passou a duas linhas (proporção 2,12:1). Os SVG, PNG e JPG ficam em cache por um ano: ao trocar um arquivo de imagem, mude o `?v=AAAAMMDD` no endereço dele em todas as páginas. No rodapé fica só o selo do tabuleiro na visão das brancas (`e4-selo-brancas-preto.svg`), a pedido do Rafael em 11/12/2026; o selo das pretas saiu do rodapé.
- Não desenhe nem altere os logotipos: use os arquivos de `assets/img/`.

## Texto

- Português do Brasil, frases diretas, sem jargão de marketing, sem travessões, sem rótulos em caixa alta acima dos títulos, sem numeração 01/02/03 onde não há sequência.
- Publicidade médica (Resolução CFM 2.336/2023): o nome do responsável técnico com CRM e os RQEs aparecem no site; não prometa resultado, não use superlativos nem depoimentos de clientes.
- Nunca prometa resultado medido por volume de glosa.
- Não cite norma sem a referência completa em Vancouver e sem ter conferido a fonte.

## SEO (revisado em 19/12/2026)

- Cada página indexável tem título de até cerca de 60 caracteres e descrição de até cerca de 155, com os termos do nicho (auditoria de contas médicas, CBHPM, TUSS, glosa, pertinência), canônica, Open Graph e entrada no `sitemap.xml`. Ao mudar uma página, atualize o `lastmod` dela no sitemap.
- Dados estruturados (JSON-LD) só com dados que estão no próprio site: na página inicial, a empresa (ProfessionalService), o responsável técnico com CRM e RQEs e o site; em Materiais técnicos, a série (BookSeries) com os volumes 0 a 31 à venda, cada um com o preço e a garantia de 7 dias. Ao lançar volume novo, mudar preço ou garantia, atualize o JSON-LD junto com o texto visível.
- A imagem principal de cada página (em Materiais técnicos, a capa do volume 0, a primeira da estante) carrega com `fetchpriority="high"`, nunca com `loading="lazy"`.
- JPG e WebP também ficam em cache por um ano: ao trocar uma imagem, mude o `?v=AAAAMMDD` no endereço dela em todas as páginas.
- `public_html/google1b68760e9b12ab84.html` é o arquivo de verificação do Google Search Console (conta Google do Rafael, propriedade https://e4auditoriamedica.com.br/, 19/12/2026). Não apague nem altere: sem ele o site perde a verificação.
- Redes sociais entram no JSON-LD (`sameAs`) só com o endereço que o Rafael passar. Em 19/12/2026 ele pediu o Instagram dele, @dr.rafael.lisboa, ligado ao responsável técnico (nó Person). O perfil da empresa, @e4auditoriamedica (criado em 19/12/2026), fica no nó da e4 (ProfessionalService).

## Pendências e decisões já tomadas

- Botão "Siga a e4 no Instagram" (19/12/2026, forma A escolhida pelo Rafael entre três): botão vazado com ícone em traço, ao lado dos botões da abertura na página inicial e logo abaixo da apresentação em Materiais técnicos. Não leve para o menu nem crie faixa sem pedido.

- Venda só por volume (25/12/2026, pedido do Rafael): os volumes 1 a 31 são vendidos separadamente, a R$ 67,99 cada, e a coleção não é mais vendida. A página `colecao.html` saiu do ar e redireciona para Materiais técnicos, que recebeu o texto dela. Não recoloque a coleção sem pedido.

- Links de compra dos volumes 1 a 31 (25/12/2026, escolha do Rafael): `https://pay.hotmart.com/CÓDIGO?checkoutMode=10`, no botão e no JSON-LD. Só esse endereço abre a página de pagamento com as três ofertas adicionais de R$ 47,99; o link simples e o `go.hotmart.com` abrem a página sem elas. O volume 0 não tem oferta adicional e segue com `go.hotmart.com`.
- Volume 0, Princípios (25/12/2026, pedido do Rafael): fica antes do volume 1 na estante, a R$ 124,99, com descrição própria. Não tem o Extra do 8º dia; por isso a seção da entrega fala só dos volumes 1 a 31.

- O exemplo de caso clínico foi retirado a pedido do Rafael; não recoloque sem pedido.
- O tabuleiro da marca foi testado e retirado da abertura a pedido dele.
- Amostra grátis do volume 1 (19/12/2026, pedido do Rafael): `amostra-gratis.html` pede nome e e-mail (área de atuação e aceite de novidades opcionais); `amostra.php` avisa contato@ pelo Titan, sem guardar dados no servidor, e leva a `amostra-baixar.php` (noindex). Portão (26/12/2026, pedido do Rafael): o PDF só sai por `amostra-baixar.php`, com passe assinado que vale uma hora e que só `amostra.php` emite, depois dos dados preenchidos. O PDF fica no servidor em `~/e4-privado/`, fora de `public_html`, copiado pelo `scripts/deploy.sh`; a chave do passe nasce no servidor (`~/e4-amostra-chave.txt`). Os endereços antigos (`amostra/` e `amostra-obrigado.html`) redirecionam para o formulário. Nunca ponha o PDF de volta neste repositório, que é público: versão nova do guia entra pelo cPanel em `~/e4-privado/`, com o mesmo nome. A política de privacidade cita esse formulário: mantenha as duas em acordo.
- Estante com dois botões por volume (25/12/2026, pedido do Rafael): "Saiba mais" leva a `guias/TEMA.html`; "Comprar agora", ao Hotmart. Cada página de `guias/` traz a conta que abre o guia, três códigos comentados com o texto literal do livro e a página de origem, em visual de papel rasgado (classe `recortes--rasgado`, escolha do Rafael), o que vem no volume e o link para a amostra grátis do volume 1. Se o texto do guia mudar, atualize os trechos da página. Volume novo precisa de cartão na estante, página em `guias/`, JSON-LD e entrada no sitemap.
- Volume 28 com título por extenso (25/12/2026, escolha do Rafael): "Implante transcateter de prótese valvar aórtica", no lugar de "TAVI". A página é `guias/implante-transcateter-de-protese-valvar-aortica.html`; `guias/tavi.html` redireciona para ela pelo `.htaccess`. Nenhum volume leva só a sigla como título.
