<?php
namespace addon\fubi_console\controller\clientarea;

use addon\fubi_console\logic\FubiConsoleLogic;

/**
 * @title Fubiyun 控制台配置（前台，免登录）
 */
class IndexController
{
    /**
     * @title 获取板块开关与 SEO 配置
     * @url /console/v1/fubi_console/config
     * @method GET
     */
    public function getConfig()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->fullConfig(),
        ]);
    }

    /**
     * @title 获取前台展示的轮播图
     * @url /console/v1/fubi_console/carousel
     * @method GET
     */
    public function getCarousel()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        $list = array_map(function ($item) {
            return [
                'id'    => (int) $item['id'],
                'title' => (string) $item['title'],
                'img'   => (string) $item['img'],
                'img_mobile' => (string) ($item['img_mobile'] ?? ''),
                'url'   => (string) $item['url'],
                'sort'  => (int) $item['sort'],
            ];
        }, $logic->carouselList(true));

        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $list],
        ]);
    }

    /**
     * @title 获取首页公告弹窗
     * @url /console/v1/fubi_console/notice
     * @method GET
     */
    public function getNotice()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->notice(),
        ]);
    }

    /**
     * @title 获取前台六宫格入口
     * @url /console/v1/fubi_console/grid
     * @method GET
     */
    public function getGrid()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        $list = array_map(function ($item) {
            return [
                'slot' => (int) $item['slot'],
                'title' => (string) $item['title'],
                'subtitle' => (string) $item['subtitle'],
                'url' => (string) $item['url'],
                'icon' => (string) $item['icon'],
                'theme' => (string) $item['theme'],
            ];
        }, $logic->gridList(true));

        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $list],
        ]);
    }

    /**
     * @title 获取前台页面文案
     * @url /console/v1/fubi_console/site_settings
     * @method GET
     */
    public function getSiteSettings()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->siteTextPublic(),
        ]);
    }

    /**
     * @title 获取前台资质与荣誉
     * @url /console/v1/fubi_console/honors
     * @method GET
     */
    public function getHonors()
    {
        $logic = new FubiConsoleLogic();
        $logic->ensureDefaults();
        $list = array_map(function ($item) {
            return [
                'id'    => (int) $item['id'],
                'title' => (string) $item['title'],
                'img'   => (string) $item['img'],
            ];
        }, $logic->honorList(true));
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $list],
        ]);
    }
}
