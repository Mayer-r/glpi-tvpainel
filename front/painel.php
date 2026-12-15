<?php

include('../../../inc/includes.php');
require_once __DIR__ . '/../inc/acesso.php';

Session::checkLoginUser();

if (!tvpainel_autorizado()) {
    Html::displayRightError();
}

$cfg     = tvpainel_config();
$refresh = max(5, (int)$cfg['refresh_segundos']);
$piscar  = max(0, (int)($cfg['piscar_segundos'] ?? 60));
$titulo  = htmlspecialchars($cfg['titulo'] ?? 'Central de Chamados', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $titulo ?></title>
<style>
  :root {
    --bg: #0e1116;
    --texto: #e9edf2;
    --suave: #8b95a3;
    --verde: #2fbf71;   --verde-bg: #12301f;
    --laranja: #f2a93b; --laranja-bg: #33260f;
    --vermelho: #f0604d; --vermelho-bg: #351813;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; }
  body {
    background: var(--bg);
    color: var(--texto);
    font-family: "Segoe UI", Inter, Roboto, Arial, sans-serif;
    display: flex; flex-direction: column;
    padding: 2.5vh 2.5vw;
    gap: 2.5vh;
    overflow: hidden;
    cursor: none;
  }

  header { display: flex; justify-content: space-between; align-items: center; }
  header h1 { font-size: 4.2vh; font-weight: 600; letter-spacing: .02em; }
  .relogio { text-align: right; }
  .relogio .hora { font-size: 5vh; font-weight: 600; font-variant-numeric: tabular-nums; }
  .relogio .data { font-size: 2.2vh; color: var(--suave); }

  main { flex: 1; display: grid; grid-template-columns: repeat(3, 1fr); gap: 2vw; min-height: 0; }

  .card {
    border-radius: 2vh;
    padding: 4vh 2.5vw;
    display: flex; flex-direction: column; justify-content: space-between;
    border: 3px solid transparent;
    position: relative;
    transition: transform .3s ease;
  }
  .card .rotulo { font-size: 4vh; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; line-height: 1.15; }
  .card .numero {
    font-size: min(30vh, 15vw);
    font-weight: 700;
    line-height: 1;
    font-variant-numeric: tabular-nums;
    transition: opacity .25s ease;
  }
  .card .detalhe { font-size: 2.4vh; color: var(--suave); }

  .novos       { background: var(--verde-bg);    border-color: var(--verde); }
  .novos .rotulo, .novos .numero { color: var(--verde); }
  .atendimento { background: var(--laranja-bg);  border-color: var(--laranja); }
  .atendimento .rotulo, .atendimento .numero { color: var(--laranja); }
  .problemas   { background: var(--vermelho-bg); border-color: var(--vermelho); }
  .problemas .rotulo, .problemas .numero { color: var(--vermelho); }

  .card.mudou { animation: pulso 1.2s ease-out infinite; }
  @keyframes pulso {
    0%   { box-shadow: 0 0 0 0 currentColor; transform: scale(1.02); }
    100% { box-shadow: 0 0 0 3vh transparent; transform: scale(1); }
  }
  .novos.mudou { color: var(--verde); }
  .atendimento.mudou { color: var(--laranja); }
  .problemas.mudou { color: var(--vermelho); }

  footer { display: flex; align-items: center; gap: 1.5vw; font-size: 2.2vh; color: var(--suave); }
  .ponto { width: 1.6vh; height: 1.6vh; border-radius: 50%; background: var(--verde); flex: none; }
  .erro .ponto { background: var(--vermelho); }
  .erro #status { color: var(--vermelho); }
  .barra { flex: 1; height: .6vh; background: #1e242c; border-radius: 1vh; overflow: hidden; }
  .barra span { display: block; height: 100%; width: 0; background: #3a4552; }
</style>
</head>
<body>
  <header>
    <h1><?= $titulo ?></h1>
    <div class="relogio">
      <div class="hora" id="hora">--:--</div>
      <div class="data" id="data"></div>
    </div>
  </header>

  <main>
    <section class="card novos" id="card-novos">
      <div class="rotulo">Chamados<br>novos</div>
      <div class="numero" id="novos">–</div>
      <div class="detalhe">Aguardando atendimento</div>
    </section>
    <section class="card atendimento" id="card-atendimento">
      <div class="rotulo">Chamados em<br>atendimento</div>
      <div class="numero" id="atendimento">–</div>
      <div class="detalhe">Em andamento</div>
    </section>
    <section class="card problemas" id="card-problemas">
      <div class="rotulo">Monitoramento</div>
      <div class="numero" id="problemas">–</div>
      <div class="detalhe">Alertas ativos no monitoramento</div>
    </section>
  </main>

  <footer id="rodape">
    <div class="ponto"></div>
    <div id="status">Carregando…</div>
    <div>v<?= PLUGIN_TVPAINEL_VERSION ?></div>
    <div class="barra"><span id="barra"></span></div>
  </footer>

<script>
(function () {
  const REFRESH_MS = <?= $refresh ?> * 1000;
  const PISCAR_MS = <?= $piscar ?> * 1000;
  const timersPiscar = {};
  const URL = '../ajax/contadores.php';
  const CAMPOS = ['novos', 'atendimento', 'problemas'];
  const atuais = {};
  let ultimoSucesso = null;

  const fmtHora = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  const fmtData = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });

  function relogio() {
    const agora = new Date();
    document.getElementById('hora').textContent = fmtHora.format(agora).slice(0, 5);
    const d = fmtData.format(agora);
    document.getElementById('data').textContent = d.charAt(0).toUpperCase() + d.slice(1);
  }

  function animarBarra() {
    const b = document.getElementById('barra');
    b.style.transition = 'none';
    b.style.width = '0';
    void b.offsetWidth;
    b.style.transition = 'width ' + REFRESH_MS + 'ms linear';
    b.style.width = '100%';
  }

  function aplicar(dados) {
    CAMPOS.forEach(function (c) {
      const valor = Number(dados[c]);
      const el = document.getElementById(c);
      const card = document.getElementById('card-' + c);
      if (atuais[c] !== undefined && atuais[c] !== valor) {
        card.classList.remove('mudou');
        void card.offsetWidth;
        card.classList.add('mudou');
        clearTimeout(timersPiscar[c]);
        timersPiscar[c] = setTimeout(function () { card.classList.remove('mudou'); }, PISCAR_MS);
      }
      atuais[c] = valor;
      el.textContent = valor.toLocaleString('pt-BR');
    });
  }

  async function atualizar() {
    const rodape = document.getElementById('rodape');
    const status = document.getElementById('status');
    try {
      const resp = await fetch(URL, { cache: 'no-store', credentials: 'same-origin' });
      if (resp.status === 401 || resp.status === 403) { location.reload(); return; }
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const dados = await resp.json();
      if (dados.erro) throw new Error(dados.erro);
      aplicar(dados);
      ultimoSucesso = new Date();
      rodape.classList.remove('erro');
      status.textContent = 'Atualizado às ' + fmtHora.format(ultimoSucesso);
    } catch (e) {
      rodape.classList.add('erro');
      status.textContent = 'Sem conexão com o GLPI (' + e.message + ')' +
        (ultimoSucesso ? ' - exibindo dados de ' + fmtHora.format(ultimoSucesso) : '');
    }
    animarBarra();
  }

  relogio();
  setInterval(relogio, 1000);
  atualizar();
  setInterval(atualizar, REFRESH_MS);

  setTimeout(function () { location.reload(); }, 6 * 60 * 60 * 1000);
})();
</script>
</body>
</html>
