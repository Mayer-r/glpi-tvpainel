<?php

if (!defined('GLPI_ROOT')) {
    die('Acesso direto não permitido');
}

class PluginTvpainelMenu extends CommonGLPI
{
    public static $rightname = 'ticket';

    public static function getTypeName($nb = 0)
    {
        return 'Painel TV';
    }

    public static function getMenuName()
    {
        return 'Painel TV';
    }

    public static function getIcon()
    {
        return 'ti ti-device-tv';
    }

    public static function canView()
    {
        require_once __DIR__ . '/acesso.php';
        return tvpainel_autorizado();
    }

    public static function getMenuContent()
    {
        if (!static::canView()) {
            return false;
        }
        return [
            'title' => self::getMenuName(),
            'page'  => '/' . Plugin::getWebDir('tvpainel', false) . '/front/index.php',
            'icon'  => self::getIcon(),
        ];
    }
}
