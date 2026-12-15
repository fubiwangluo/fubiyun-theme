<?php
/**
 * Fubiyun 官网主题 — 模板控制器（模板插件）
 * 后台打开「主题设置」时由 TemplateLogic::templateTabList 自动检测并安装为 template 模块插件，
 * 配置内容存储于 plugin 表（module=template, name=Fubiyun）的 config JSON 字段。
 */
namespace template\fubiyun\controller;

use app\common\lib\Plugin;

class Fubiyun extends Plugin
{
    public $info = [
        'name'        => 'Fubiyun',
        'title'       => 'Fubiyun 官网主题',
        'description' => 'Fubiyun 官网主题内容配置（快捷入口/畅销推荐/解决方案/基础设施/悬浮按钮）',
        'author'      => 'Fubiyun',
        'version'     => '1.0.0',
    ];

    public function install()
    {
        return true;
    }

    public function uninstall()
    {
        return true;
    }
}
