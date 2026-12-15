<?php
namespace addon\fubi_console\controller;

use app\event\controller\PluginBaseController;
use addon\fubi_console\logic\FubiConsoleLogic;

/**
 * @title Fubiyun 控制台配置（后台）
 */
class AdminIndexController extends PluginBaseController
{
    /**
     * @title 获取首页轮播图与当前官网首页模板
     * @url /{DIR_ADMIN}/v1/fubi_console/carousel
     * @method GET
     */
    public function getCarousel()
    {
        $logic = new FubiConsoleLogic();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => [
                'list' => $logic->carouselList(false),
                'home_template' => $logic->homeTemplate(),
            ],
        ]);
    }

    /**
     * @title 保存首页轮播图与首页模板
     * @url /{DIR_ADMIN}/v1/fubi_console/carousel
     * @method PUT
     * @param array items - desc:[{title,img,img_mobile,url,show}]
     * @param string home_template - desc:fubiyun|fubiyun
     */
    public function saveCarousel()
    {
        $items = $this->request->param('items/a') ?: [];
        $homeTemplate = $this->request->param('home_template', '');
        $logic = new FubiConsoleLogic();
        return json($logic->saveCarousel($items, $homeTemplate));
    }

    /**
     * @title 获取六宫格入口
     * @url /{DIR_ADMIN}/v1/fubi_console/grid
     * @method GET
     */
    public function getGrid()
    {
        $logic = new FubiConsoleLogic();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $logic->gridList(false)],
        ]);
    }

    /**
     * @title 保存六宫格入口
     * @url /{DIR_ADMIN}/v1/fubi_console/grid
     * @method PUT
     * @param array items - desc:[{slot,title,subtitle,url,icon,theme,show}]
     */
    public function saveGrid()
    {
        $items = $this->request->param('items/a') ?: [];
        $logic = new FubiConsoleLogic();
        return json($logic->saveGrid($items));
    }

    /**
     * @title 获取首页公告弹窗
     * @url /{DIR_ADMIN}/v1/fubi_console/notice
     * @method GET
     */
    public function getNotice()
    {
        $logic = new FubiConsoleLogic();
        return json(['status' => 200, 'msg' => 'success', 'data' => $logic->notice()]);
    }

    /**
     * @title 保存首页公告弹窗
     * @url /{DIR_ADMIN}/v1/fubi_console/notice
     * @method POST
     */
    public function saveNotice()
    {
        $logic = new FubiConsoleLogic();
        return json($logic->saveNotice([
            'title' => $this->request->param('title', ''),
            'content' => $this->request->param('content', ''),
            'enabled' => $this->request->param('enabled', 0),
        ]));
    }

    /**
     * @title 保存单页 SEO
     * @url /{DIR_ADMIN}/v1/fubi_console/seo
     * @method PUT
     * @param string page_key - desc:页面标识 validate:required
     * @param string title - desc:SEO标题
     * @param string keywords - desc:SEO关键词
     * @param string description - desc:SEO描述
     */
    public function saveSeo()
    {
        $pageKey = $this->request->param('page_key', '');
        $seo = [
            'title'       => $this->request->param('title', ''),
            'keywords'    => $this->request->param('keywords', ''),
            'description' => $this->request->param('description', ''),
        ];
        $logic = new FubiConsoleLogic();
        return json($logic->saveSeo($pageKey, $seo));
    }

    /**
     * @title 获取网站设置
     * @url /{DIR_ADMIN}/v1/fubi_console/site_settings
     * @method GET
     */
    public function getSiteSettings()
    {
        $logic = new FubiConsoleLogic();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => $logic->siteSettingsAll(),
        ]);
    }

    /**
     * @title 保存网站设置
     * @url /{DIR_ADMIN}/v1/fubi_console/site_settings
     * @method POST
     */
    public function saveSiteSettings()
    {
        $settings = $this->request->param('settings/a') ?: [];
        $logic = new FubiConsoleLogic();
        return json($logic->saveSiteSettings($settings));
    }

    /**
     * @title 获取资质与荣誉
     * @url /{DIR_ADMIN}/v1/fubi_console/honors
     * @method GET
     */
    public function getHonors()
    {
        $logic = new FubiConsoleLogic();
        return json([
            'status' => 200,
            'msg'    => 'success',
            'data'   => ['list' => $logic->honorList(false)],
        ]);
    }

    /**
     * @title 保存资质与荣誉
     * @url /{DIR_ADMIN}/v1/fubi_console/honors
     * @method POST
     */
    public function saveHonors()
    {
        $items = $this->request->param('items/a') ?: [];
        $logic = new FubiConsoleLogic();
        return json($logic->saveHonors($items));
    }
}
