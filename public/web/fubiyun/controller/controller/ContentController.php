<?php
/**
 * Fubiyun 主题内容配置控制器
 * 后台：ANY /{DIR_ADMIN}/v1/template/fubiyun/content/{action}   （CheckAdmin）
 * 前台：GET /console/v1/fubiyun/config                          （游客可访问）
 * 存储：plugin 表 module=template, name=Fubiyun 的 config JSON
 */
namespace template\fubiyun\controller\controller;

use think\facade\Db;

class ContentController
{
    /* 内置默认（与前端 JS 回落一致） */
    public static function defaults()
    {
        return [
            'quick_items' => [
                ['title' => '2025 开年钜惠', 'desc' => '十项高防云服务终身七折优惠', 'icon' => 'gift', 'url' => '/activities.html'],
                ['title' => '注册尊享好礼', 'desc' => '注册送 10 元门店代金券', 'icon' => 'medal', 'url' => '/regist.htm'],
                ['title' => '甄选优品，云上特惠', 'desc' => '香港服务器低至 9.9 元/月', 'icon' => 'card', 'url' => '/cloud.html'],
                ['title' => '前往购物车', 'desc' => '购物车列表', 'icon' => 'cart', 'url' => '/cart/shoppingCar.htm'],
                ['title' => '了解 Fubiyun 云', 'desc' => '专业的云计算服务提供商', 'icon' => 'cloud', 'url' => '/about.html'],
            ],
            'hot_title'    => '畅销推荐 - 稳定高效，守护您的云端安全',
            'hot_sub'      => '基于多年技术积累，提供高性能、高安全的云计算服务，保障企业数据与应用无忧上云。',
            'hot_more_url' => '/cart/goodsList.htm',
            'solutions'    => [],
            'stats'        => [
                'regions' => '170+',
                'zones'   => '34个',
                'cdn'     => '2,800+',
                'az'      => '101个',
            ],
            'gift_url'     => '/activities.html',
            'service_url'  => '',
        ];
    }

    /* plugin 表中的已保存配置 */
    private function saved()
    {
        try {
            $row = Db::name('plugin')->where('name', 'Fubiyun')->where('module', 'template')->find();
            if ($row && !empty($row['config'])) {
                $decoded = json_decode($row['config'], true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
            /* 表不存在等情况返回空 */
        }
        return [];
    }

    private function merged()
    {
        return array_merge(self::defaults(), $this->saved());
    }

    private function pluginRowId()
    {
        $row = Db::name('plugin')->where('name', 'Fubiyun')->where('module', 'template')->value('id');
        return $row ? intval($row) : 0;
    }

    /* 前台公开接口 */
    public function get_config()
    {
        return json(['status' => 200, 'msg' => 'success', 'data' => $this->merged()]);
    }

    /* 后台读取 */
    public function admin_config()
    {
        return json(['status' => 200, 'msg' => 'success', 'data' => $this->merged()]);
    }

    /* 后台保存 */
    public function set_config()
    {
        $input = request()->only([
            'quick_items', 'hot_title', 'hot_sub', 'hot_more_url',
            'solutions', 'stats', 'gift_url', 'service_url',
        ], 'param');

        $config = $this->merged();

        if (isset($input['quick_items']) && is_array($input['quick_items'])) {
            $config['quick_items'] = array_values(array_filter($input['quick_items'], function ($q) {
                return is_array($q) && !empty(trim($q['title'] ?? ''));
            }));
        }
        foreach (['hot_title', 'hot_sub', 'hot_more_url', 'gift_url', 'service_url'] as $key) {
            if (isset($input[$key])) {
                $config[$key] = trim(strval($input[$key]));
            }
        }
        if (isset($input['solutions']) && is_array($input['solutions'])) {
            $config['solutions'] = array_values(array_filter($input['solutions'], function ($s) {
                return is_array($s) && !empty(trim($s['tab'] ?? ''));
            }));
        }
        if (isset($input['stats']) && is_array($input['stats'])) {
            $config['stats'] = array_merge($config['stats'], array_map('strval', $input['stats']));
        }

        $id = $this->pluginRowId();
        if (!$id) {
            return json(['status' => 400, 'msg' => '插件尚未安装，请先到后台「主题设置」刷新一次以安装 Fubiyun 主题插件']);
        }

        Db::name('plugin')->where('id', $id)->update([
            'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
        ]);

        return json(['status' => 200, 'msg' => '保存成功', 'data' => $config]);
    }
}
