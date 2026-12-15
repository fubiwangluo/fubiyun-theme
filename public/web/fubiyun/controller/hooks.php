<?php
/**
 * Fubiyun 主题 hooks —— AppInit::loadAllHooksFiles 每次请求自动 include：
 * 1) 后台主题设置页追加「页面内容」配置入口（template_tab_list 钩子）
 * 2) 注册前台公开接口 GET /console/v1/fubiyun/config（供主题 JS 读取内容配置）
 */
use think\facade\Event;
use think\facade\Route;

if (!function_exists('fubiyun_theme_tabs')) {
    function fubiyun_theme_tabs($param)
    {
        if (!isset($param['theme']) || $param['theme'] !== 'fubiyun') {
            return [];
        }
        $list = isset($param['list']) && is_array($param['list']) ? $param['list'] : [];
        $list[] = [
            'name'  => 'fubiyun_content',
            'title' => '页面内容',
            'url'   => 'template/fubiyun/content.htm',
        ];
        return ['list' => $list];
    }
}

if (!function_exists('fubiyun_theme_routes')) {
    function fubiyun_theme_routes()
    {
        try {
            Route::get('console/v1/fubiyun/config', "\\template\\fubiyun\\controller\\controller\\ContentController@get_config")
                ->middleware(\app\http\middleware\Check::class)
                ->middleware(\app\http\middleware\ParamFilter::class);
        } catch (\Throwable $e) {
            /* 路由注册阶段异常时静默，主题 JS 会走内置默认配置 */
        }
    }
}

// 注意：必须用闭包。写成字符串时 ThinkPHP 会当类名去实例化，报「类不存在: fubiyun_theme_tabs」，
// 导致后台「主题设置」接口(/{DIR_ADMIN}/v1/configuration/theme)直接 500。
Event::listen('template_tab_list', function ($param) {
    return fubiyun_theme_tabs($param);
});
fubiyun_theme_routes();
