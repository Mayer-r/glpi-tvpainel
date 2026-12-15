<?php
define('PLUGIN_TVPAINEL_VERSION', '1.0.6');

function plugin_init_tvpainel()
{
    global $PLUGIN_HOOKS;
    $PLUGIN_HOOKS['csrf_compliant']['tvpainel'] = true;

    require_once __DIR__ . '/inc/acesso.php';
    if (tvpainel_autorizado()) {
        $PLUGIN_HOOKS['menu_toadd']['tvpainel'] = ['helpdesk' => 'PluginTvpainelMenu'];
    }
}

function plugin_version_tvpainel()
{
    return [
        'name'         => 'Painel TV - Chamados',
        'version'      => PLUGIN_TVPAINEL_VERSION,
        'author'       => 'Rodrigo Mayer',
        'license'      => 'GPLv2+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => [
                'min' => '10.0.0',
                'max' => '10.0.99',
            ],
        ],
    ];
}

function plugin_tvpainel_check_prerequisites()
{
    return true;
}

function plugin_tvpainel_check_config($verbose = false)
{
    return true;
}
