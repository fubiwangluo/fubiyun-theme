<?php
namespace addon\fubi_console;

use app\common\lib\Plugin;
use addon\fubi_console\logic\FubiConsoleLogic;

/**
 * Fubiyun 控制台/主题配置插件
 * 提供 fubi_ 前缀自定义表：官网 SEO、首页轮播图、六宫格、公告弹窗、网站设置与资质荣誉
 */
class FubiConsole extends Plugin
{
    /** 不在会员中心导航展示 */
    public $noNav = true;

    public $info = [
        'name'        => 'FubiConsole',
        'title'       => 'Fubiyun 控制台配置',
        'description' => 'Fubiyun 管理控制台与官网主题的板块开关、SEO、首页轮播图配置（fubi_ 表）',
        'author'      => 'Fubiyun',
        'version'     => '1.2.0',
    ];

    public function install()
    {
        FubiConsoleLogic::installTables();
        return true;
    }

    public function upgrade()
    {
        FubiConsoleLogic::installTables();
        return true;
    }

    public function uninstall()
    {
        return true;
    }
}
