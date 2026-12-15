<?php

include('../../../inc/includes.php');
require_once __DIR__ . '/../inc/acesso.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!tvpainel_autorizado()) {
    http_response_code(403);
    echo json_encode(['erro' => 'Acesso negado']);
    exit;
}

global $DB;

$cfg       = tvpainel_config();
$entidades = tvpainel_entidades();

$contar = function (string $tabela, array $where) use ($DB, $entidades): int {
    $where['is_deleted'] = 0;
    if (!empty($entidades)) {
        $where['entities_id'] = $entidades;
    }
    $linha = $DB->request([
        'COUNT' => 'cpt',
        'FROM'  => $tabela,
        'WHERE' => $where,
    ])->current();
    return (int)($linha['cpt'] ?? 0);
};

try {
    $statusNovo       = array_map('intval', $cfg['status_novo']);
    $statusFinalizado = array_map('intval', $cfg['status_finalizado']);
    $probFechados     = array_map('intval', $cfg['problemas_status_fechados']);

    $whereProblemas = empty($probFechados) ? [] : ['NOT' => ['status' => $probFechados]];

    echo json_encode([
        'novos'       => $contar('glpi_tickets', ['status' => $statusNovo]),
        'atendimento' => $contar('glpi_tickets', [
            'NOT' => ['status' => array_merge($statusNovo, $statusFinalizado)],
        ]),
        'problemas'   => $contar('glpi_problems', $whereProblemas),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Falha ao consultar o banco']);
}
