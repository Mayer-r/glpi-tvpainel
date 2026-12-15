<?php

include('../../../inc/includes.php');
require_once __DIR__ . '/../inc/acesso.php';

Session::checkLoginUser();
if (!tvpainel_autorizado()) {
    Html::displayRightError();
}

global $CFG_GLPI;

Html::header('Painel TV', $_SERVER['PHP_SELF'], 'helpdesk', 'PluginTvpainelMenu');

$cfg        = tvpainel_config();
$urlPainel  = Plugin::getWebDir('tvpainel', true) . '/front/painel.php';
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

echo '<div class="card"><div class="card-body">';
echo '<h2 class="card-title mb-3"><i class="ti ti-device-tv me-2"></i>Painel TV - Chamados</h2>';
echo '<p>Painel em tela cheia com Chamados novos, Chamados em atendimento e Monitoramento, atualizado a cada '
    . (int)$cfg['refresh_segundos'] . ' segundos.</p>';
echo '<a class="btn btn-primary mb-4" href="' . $e($urlPainel) . '" target="_blank">'
    . '<i class="ti ti-external-link me-1"></i>Abrir painel</a>';

echo '<p class="text-muted">Na TV, faça login no GLPI com um usuário e marque "Lembrar de mim"; '
    . 'depois abra o painel. O painel continua aberto enquanto a sessão estiver ativa.</p>';
echo '</div></div>';

Html::footer();
