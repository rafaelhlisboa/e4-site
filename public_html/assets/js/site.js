/* e4 auditoria médica — comportamento do site.
   O formulário funciona sem JavaScript (envio comum para contato.php);
   este arquivo só acrescenta validação acessível e envio sem recarregar a página. */
(function () {
  'use strict';

  var ano = document.querySelector('[data-ano]');
  if (ano) ano.textContent = String(new Date().getFullYear());

  var form = document.getElementById('form-contato');
  if (!form) return;

  // Marca o instante em que a página abriu (filtro simples contra robôs no servidor).
  var t = form.querySelector('input[name="t"]');
  if (t) t.value = String(Math.floor(Date.now() / 1000));

  var status = document.getElementById('status');
  var botao = form.querySelector('button[type="submit"]');

  var regras = {
    nome: function (v) { return v.trim().length >= 2 ? '' : 'Informe o seu nome.'; },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? '' : 'Informe um e-mail válido.'; },
    mensagem: function (v) { return v.trim().length >= 10 ? '' : 'Escreva a mensagem (ao menos 10 caracteres).'; },
    aceite: function (_, el) { return el.checked ? '' : 'É preciso concordar para enviarmos a resposta.'; }
  };

  function validar(nome) {
    var el = form.elements[nome];
    var msg = regras[nome](el.value || '', el);
    var alvo = document.getElementById('erro-' + nome);
    if (alvo) alvo.textContent = msg;
    el.setAttribute('aria-invalid', msg ? 'true' : 'false');
    return !msg;
  }

  Object.keys(regras).forEach(function (nome) {
    var el = form.elements[nome];
    el.addEventListener('blur', function () { if (el.getAttribute('aria-invalid') !== null) validar(nome); });
    el.addEventListener('change', function () { validar(nome); });
  });

  function mostrar(tipo, texto) {
    status.hidden = false;
    status.innerHTML = '';
    var q = document.createElement('span');
    q.className = 'quadrado ' + (tipo === 'ok' ? 'quadrado--cheio' : 'quadrado--aberto');
    q.setAttribute('aria-hidden', 'true');
    var p = document.createElement('span');
    p.textContent = texto;
    status.appendChild(q);
    status.appendChild(p);
  }

  form.addEventListener('submit', function (ev) {
    var ok = Object.keys(regras).map(validar).every(Boolean);
    if (!ok) {
      ev.preventDefault();
      var primeiro = form.querySelector('[aria-invalid="true"]');
      if (primeiro) primeiro.focus();
      return;
    }
    if (!window.fetch || !window.FormData) return; // envio comum, sem JavaScript

    ev.preventDefault();
    botao.setAttribute('aria-busy', 'true');
    botao.disabled = true;
    status.hidden = true;

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (res) {
        if (res && res.ok) {
          form.reset();
          if (t) t.value = String(Math.floor(Date.now() / 1000));
          mostrar('ok', 'Mensagem enviada. Respondo em até dois dias úteis.');
        } else {
          mostrar('erro', (res && res.erro) || 'Não foi possível enviar agora. Escreva para contato@e4auditoriamedica.com.br ou chame no WhatsApp (11) 99811-8803.');
        }
      })
      .catch(function () {
        mostrar('erro', 'Sem conexão com o servidor. Escreva para contato@e4auditoriamedica.com.br ou chame no WhatsApp (11) 99811-8803.');
      })
      .then(function () {
        botao.removeAttribute('aria-busy');
        botao.disabled = false;
        status.focus && status.setAttribute('tabindex', '-1');
        status.focus();
      });
  });
})();
