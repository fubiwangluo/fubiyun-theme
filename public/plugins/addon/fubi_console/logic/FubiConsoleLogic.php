<?php
namespace addon\fubi_console\logic;

use think\facade\Db;

/**
 * Fubiyun 控制台配置 / SEO / 内容数据逻辑（fubi_ 前缀自定义表）
 */
class FubiConsoleLogic
{
    /** 首页六宫格入口默认清单 */
    public static function defaultGrid(): array
    {
        return [
            ['slot' => 1, 'title' => '百站公益', 'subtitle' => '免费建站扶持计划', 'url' => '/', 'icon' => '/web/fubiyun/assets/grid-icons/gongyi.svg', 'theme' => 'pink', 'show' => 1],
            ['slot' => 2, 'title' => '推介计划', 'subtitle' => '推荐好友赚取奖励', 'url' => '/', 'icon' => '/web/fubiyun/assets/grid-icons/tuiguang.svg', 'theme' => 'blue', 'show' => 1],
            ['slot' => 3, 'title' => '代理加盟', 'subtitle' => '申请成为区域代理', 'url' => '/', 'icon' => '/web/fubiyun/assets/grid-icons/daili.svg', 'theme' => 'violet', 'show' => 1],
            ['slot' => 4, 'title' => '宝塔面板', 'subtitle' => '服务器管理面板', 'url' => 'https://www.bt.cn/', 'icon' => '/web/fubiyun/assets/grid-icons/baota.svg', 'theme' => 'cyan', 'show' => 1],
            ['slot' => 5, 'title' => '代理IP', 'subtitle' => '全球独享 IP 资源', 'url' => '/', 'icon' => '/web/fubiyun/assets/grid-icons/proxyip.svg', 'theme' => 'orange', 'show' => 1],
            ['slot' => 6, 'title' => '广告位 2', 'subtitle' => '占位广告位，可在控制台替换', 'url' => '', 'icon' => '/web/fubiyun/assets/grid-icons/ad.svg', 'theme' => 'rose', 'show' => 1],
        ];
    }

    /** 首页轮播图默认清单（使用主题自带图片，部署后即可显示） */
    public static function defaultCarousel(): array
    {
        return [
            ['title' => '国内外服务器 低至 9.9', 'img' => '/web/fubiyun/assets/banner/banner-1.png', 'img_mobile' => '', 'url' => '/cart/goodsList.htm', 'sort' => 1, 'show' => 1],
            ['title' => '代理住宅 IP', 'img' => '/web/fubiyun/assets/banner/banner-2.png', 'img_mobile' => '', 'url' => '/cart/goodsList.htm', 'sort' => 2, 'show' => 1],
            ['title' => '百站公益计划服务器', 'img' => '/web/fubiyun/assets/banner/banner-3.png', 'img_mobile' => '', 'url' => '/contact.html', 'sort' => 3, 'show' => 1],
        ];
    }

    /** 官网顶部导航默认清单（theme=fubiyun / language=zh-cn） */
    public static function defaultWebNav(): array
    {
        $now = time();
        return [
            ['theme' => 'fubiyun', 'language' => 'zh-cn', 'parent_id' => 0, 'name' => '首页', 'description' => '', 'file_address' => '/index.html', 'icon' => '', 'show' => 1, 'order' => 0, 'blank' => 0, 'create_time' => $now, 'update_time' => $now],
            ['theme' => 'fubiyun', 'language' => 'zh-cn', 'parent_id' => 0, 'name' => '产品中心', 'description' => '', 'file_address' => '/cart/goodsList.htm', 'icon' => '', 'show' => 1, 'order' => 1, 'blank' => 0, 'create_time' => $now, 'update_time' => $now],
            ['theme' => 'fubiyun', 'language' => 'zh-cn', 'parent_id' => 0, 'name' => '新闻动态', 'description' => '', 'file_address' => '/news.html', 'icon' => '', 'show' => 1, 'order' => 2, 'blank' => 0, 'create_time' => $now, 'update_time' => $now],
            ['theme' => 'fubiyun', 'language' => 'zh-cn', 'parent_id' => 0, 'name' => '关于我们', 'description' => '', 'file_address' => '/about.html', 'icon' => '', 'show' => 1, 'order' => 3, 'blank' => 0, 'create_time' => $now, 'update_time' => $now],
            ['theme' => 'fubiyun', 'language' => 'zh-cn', 'parent_id' => 0, 'name' => '联系我们', 'description' => '', 'file_address' => '/contact.html', 'icon' => '', 'show' => 1, 'order' => 4, 'blank' => 0, 'create_time' => $now, 'update_time' => $now],
        ];
    }

    /** 建表 + 默认数据（幂等） */
    public static function installTables()
    {
        Db::execute("
            CREATE TABLE IF NOT EXISTS `fubi_seo` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `page_key` varchar(50) NOT NULL DEFAULT '' COMMENT '页面标识',
                `title` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO标题',
                `keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词',
                `description` varchar(500) NOT NULL DEFAULT '' COMMENT 'SEO描述',
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_page_key` (`page_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 官网SEO配置'
        ");

        Db::execute("
            CREATE TABLE IF NOT EXISTS `fubi_carousel` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `title` varchar(255) NOT NULL DEFAULT '' COMMENT '标题',
                `img` varchar(1000) NOT NULL DEFAULT '' COMMENT '电脑端图片地址',
                `img_mobile` varchar(1000) NOT NULL DEFAULT '' COMMENT '手机端图片地址',
                `url` varchar(1000) NOT NULL DEFAULT '' COMMENT '跳转链接',
                `sort` int NOT NULL DEFAULT 0 COMMENT '排序',
                `show` tinyint NOT NULL DEFAULT 1 COMMENT '是否显示 0否 1是',
                `create_time` int NOT NULL DEFAULT 0,
                `update_time` int NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 首页轮播图'
        ");

        // 旧表升级：补充手机端图片字段（已存在时忽略）
        try {
            Db::execute("ALTER TABLE `fubi_carousel` ADD COLUMN `img_mobile` varchar(1000) NOT NULL DEFAULT '' COMMENT '手机端图片地址' AFTER `img`");
        } catch (\Throwable $e) {
        }

        Db::execute("
            CREATE TABLE IF NOT EXISTS `fubi_home_grid` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `slot` tinyint NOT NULL DEFAULT 0 COMMENT '位置 1-6',
                `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
                `subtitle` varchar(200) NOT NULL DEFAULT '' COMMENT '副标题',
                `url` varchar(1000) NOT NULL DEFAULT '' COMMENT '跳转链接',
                `icon` varchar(1000) NOT NULL DEFAULT '' COMMENT '图标地址',
                `theme` varchar(30) NOT NULL DEFAULT 'blue' COMMENT '主题色',
                `show` tinyint NOT NULL DEFAULT 1 COMMENT '是否显示 0否 1是',
                `update_time` int NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_slot` (`slot`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 首页六宫格入口'
        ");

        Db::execute("
            CREATE TABLE IF NOT EXISTS `fubi_honor` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `title` varchar(200) NOT NULL DEFAULT '' COMMENT '证书名称',
                `img` varchar(1000) NOT NULL DEFAULT '' COMMENT '证书图片',
                `sort` int NOT NULL DEFAULT 0,
                `show` tinyint NOT NULL DEFAULT 1,
                `update_time` int NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 资质与荣誉'
        ");

        Db::execute("
            CREATE TABLE IF NOT EXISTS `fubi_site_text` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `setting_key` varchar(64) NOT NULL DEFAULT '' COMMENT '设置标识',
                `value` longtext NOT NULL COMMENT '文案内容',
                `update_time` int NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_setting_key` (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 网站页面文案'
        ");

        Db::execute("
            CREATE TABLE IF NOT EXISTS `fubi_home_notice` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `title` varchar(200) NOT NULL DEFAULT '' COMMENT '公告标题',
                `content` text NOT NULL COMMENT '公告正文',
                `enabled` tinyint NOT NULL DEFAULT 1 COMMENT '是否启用 0否 1是',
                `update_time` int NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 首页公告弹窗'
        ");

        $noticeRow = Db::table('fubi_home_notice')->where('id', 1)->find();
        if (!$noticeRow) {
            Db::table('fubi_home_notice')->insert([
                'id' => 1,
                'title' => '香港 CN2 节点升级完成',
                'content' => '香港 CN2 GIA 线路已完成扩容，晚高峰丢包率进一步降低。本次升级无感知，无需任何操作。',
                'enabled' => 1,
                'update_time' => time(),
            ]);
        }

        $gridCount = Db::table('fubi_home_grid')->count();
        if (!$gridCount) {
            foreach (self::defaultGrid() as $row) {
                Db::table('fubi_home_grid')->insert(array_merge($row, ['update_time' => time()]));
            }
        }

        self::ensureThemeConfig();
        (new self())->ensureDefaults();
    }

    /** 缺省基础数据补齐（幂等，可在插件升级或前台首次读取时自动执行） */
    public function ensureDefaults(): void
    {
        $locked = false;
        try {
            $lockRows = Db::query("SELECT GET_LOCK('fubi_console_seed_defaults', 15) AS l");
            $locked = !empty($lockRows[0]['l']);
        } catch (\Throwable $e) {
            $locked = false;
        }
        try {
            $now = time();
            /* 兼容早期版本：把误用的 SVG 默认轮播图替换为真实 PNG 图 */
            $legacyMap = [
                '/web/fubiyun/assets/banner/banner-1.svg' => '/web/fubiyun/assets/banner/banner-1.png',
                '/web/fubiyun/assets/banner/banner-2.svg' => '/web/fubiyun/assets/banner/banner-2.png',
                '/web/fubiyun/assets/banner/banner-3.svg' => '/web/fubiyun/assets/banner/banner-3.png',
            ];
            $carouselRows = Db::table('fubi_carousel')->select()->toArray();
            foreach ($carouselRows as $carouselRow) {
                $update = [];
                if (!empty($carouselRow['img']) && isset($legacyMap[$carouselRow['img']])) {
                    $update['img'] = $legacyMap[$carouselRow['img']];
                }
                if (!empty($carouselRow['img_mobile']) && isset($legacyMap[$carouselRow['img_mobile']])) {
                    $update['img_mobile'] = $legacyMap[$carouselRow['img_mobile']];
                }
                if ($update) {
                    $update['update_time'] = $now;
                    Db::table('fubi_carousel')->where('id', $carouselRow['id'])->update($update);
                }
            }

            $carouselCount = Db::table('fubi_carousel')->where('img', '<>', '')->count();
            if (!$carouselCount) {
                foreach (self::defaultCarousel() as $row) {
                    Db::table('fubi_carousel')->insert(array_merge($row, [
                        'create_time' => $now,
                        'update_time' => $now,
                    ]));
                }
            }

            $gridRows = Db::table('fubi_home_grid')->order('slot', 'asc')->select()->toArray();
            if (!$gridRows) {
                foreach (self::defaultGrid() as $row) {
                    Db::table('fubi_home_grid')->insert(array_merge($row, ['update_time' => $now]));
                }
            } else {
                $iconMap = [
                    1 => '/web/fubiyun/assets/grid-icons/gongyi.svg',
                    2 => '/web/fubiyun/assets/grid-icons/tuiguang.svg',
                    3 => '/web/fubiyun/assets/grid-icons/daili.svg',
                    4 => '/web/fubiyun/assets/grid-icons/baota.svg',
                    5 => '/web/fubiyun/assets/grid-icons/proxyip.svg',
                    6 => '/web/fubiyun/assets/grid-icons/ad.svg',
                ];
                $seenSlots = [];
                foreach ($gridRows as $row) {
                    $slot = (int) ($row['slot'] ?? 0);
                    if ($slot >= 1 && $slot <= 6) {
                        $seenSlots[$slot] = true;
                    }
                    if ($slot >= 1 && $slot <= 6 && trim((string) ($row['icon'] ?? '')) === '' && isset($iconMap[$slot])) {
                        $update = ['icon' => $iconMap[$slot], 'update_time' => $now];
                        /* 旧版默认占位项补齐为主题默认配置（仅当标题仍为旧默认时） */
                        if ($slot === 5 && trim((string) ($row['title'] ?? '')) === '广告位 1') {
                            $update['title'] = '代理IP';
                            $update['subtitle'] = '全球独享 IP 资源';
                            $update['url'] = '/';
                        }
                        Db::table('fubi_home_grid')->where('slot', $slot)->update($update);
                    }
                }
                foreach (self::defaultGrid() as $row) {
                    if (!isset($seenSlots[(int) $row['slot']])) {
                        Db::table('fubi_home_grid')->insert(array_merge($row, ['update_time' => $now]));
                    }
                }
            }

            $navCount = Db::table('idcsmart_web_nav')
                ->where('theme', 'fubiyun')
                ->where('language', 'zh-cn')
                ->count();
            if (!$navCount) {
                foreach (self::defaultWebNav() as $row) {
                    Db::table('idcsmart_web_nav')->insert($row);
                }
            }

            $this->ensureDefaultContent();
            $this->dedupeDefaultContent();
        } catch (\Throwable $e) {
        } finally {
            if ($locked) {
                try {
                    Db::query("SELECT RELEASE_LOCK('fubi_console_seed_defaults')");
                } catch (\Throwable $e) {
                }
            }
        }
    }

    /** 清理并发初始化可能产生的重复默认数据（只执行一次） */
    private function dedupeDefaultContent(): void
    {
        try {
            $done = Db::table('idcsmart_configuration')->where('setting', 'fubi_default_content_dedupe_v1')->find();
            if ($done) {
                return;
            }
            $file = __DIR__ . '/../data/default_content.json';
            if (!is_file($file)) {
                return;
            }
            $seed = json_decode((string) file_get_contents($file), true);
            if (!is_array($seed)) {
                return;
            }
            $now = time();

            $dedupeTypes = function ($typeTable, $contentTable, $fk) {
                $rows = Db::table($typeTable)->order('id', 'asc')->select()->toArray();
                $keep = [];
                $duplicates = [];
                foreach ($rows as $row) {
                    $name = trim((string) ($row['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    if (!isset($keep[$name])) {
                        $keep[$name] = (int) $row['id'];
                    } else {
                        $duplicates[(int) $row['id']] = $keep[$name];
                    }
                }
                foreach ($duplicates as $dupId => $keepId) {
                    Db::table($contentTable)->where($fk, $dupId)->update([$fk => $keepId]);
                    Db::table($typeTable)->where('id', $dupId)->delete();
                }
            };
            $dedupeTypes('idcsmart_addon_idcsmart_news_type', 'idcsmart_addon_idcsmart_news', 'addon_idcsmart_news_type_id');
            $dedupeTypes('idcsmart_addon_idcsmart_announcement_type', 'idcsmart_addon_idcsmart_announcement', 'addon_idcsmart_announcement_type_id');

            foreach ((array) ($seed['news'] ?? []) as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $rows = Db::table('idcsmart_addon_idcsmart_news')->where('title', $title)->order('id', 'asc')->column('id');
                if (count($rows) > 1) {
                    $extra = array_slice($rows, 1);
                    Db::table('idcsmart_addon_idcsmart_news')->where('id', 'in', $extra)->delete();
                }
            }
            foreach ((array) ($seed['announcements'] ?? []) as $item) {
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $rows = Db::table('idcsmart_addon_idcsmart_announcement')->where('title', $title)->order('id', 'asc')->column('id');
                if (count($rows) > 1) {
                    $extra = array_slice($rows, 1);
                    Db::table('idcsmart_addon_idcsmart_announcement')->where('id', 'in', $extra)->delete();
                }
            }

            $navNames = [];
            foreach (self::defaultWebNav() as $row) {
                $navNames[$row['name']] = true;
            }
            $navRows = Db::table('idcsmart_web_nav')
                ->where('theme', 'fubiyun')
                ->where('language', 'zh-cn')
                ->order('id', 'asc')
                ->select()->toArray();
            $seenNav = [];
            foreach ($navRows as $row) {
                $name = (string) ($row['name'] ?? '');
                if (!isset($navNames[$name])) {
                    continue;
                }
                $key = (int) ($row['parent_id'] ?? 0) . '|' . $name . '|' . (string) ($row['file_address'] ?? '');
                if (isset($seenNav[$key])) {
                    Db::table('idcsmart_web_nav')->where('id', (int) $row['id'])->delete();
                } else {
                    $seenNav[$key] = (int) $row['id'];
                }
            }

            $carouselRows = Db::table('fubi_carousel')->order('id', 'asc')->select()->toArray();
            $seenCarousel = [];
            foreach ($carouselRows as $row) {
                $img = (string) ($row['img'] ?? '');
                if (strpos($img, '/web/fubiyun/assets/banner/') !== 0) {
                    continue;
                }
                $key = $img . '|' . (string) ($row['title'] ?? '');
                if (isset($seenCarousel[$key])) {
                    Db::table('fubi_carousel')->where('id', (int) $row['id'])->delete();
                } else {
                    $seenCarousel[$key] = (int) $row['id'];
                }
            }

            Db::table('idcsmart_configuration')->insert([
                'setting' => 'fubi_default_content_dedupe_v1',
                'value' => '1',
                'description' => 'Fubiyun 默认数据去重完成',
                'create_time' => $now,
                'update_time' => $now,
            ]);
        } catch (\Throwable $e) {
        }
    }

    /** 默认新闻/公告分类与内容（只执行一次，不覆盖已有内容） */
    private function ensureDefaultContent(): void
    {
        try {
            $seeded = Db::table('idcsmart_configuration')->where('setting', 'fubi_default_content_seeded')->find();
            if ($seeded) {
                return;
            }
            $file = __DIR__ . '/../data/default_content.json';
            if (!is_file($file)) {
                return;
            }
            $seed = json_decode((string) file_get_contents($file), true);
            if (!is_array($seed)) {
                return;
            }
            $now = time();

            $ensureTypes = function ($table, $names) use ($now) {
                $map = [];
                foreach (Db::table($table)->select()->toArray() as $row) {
                    $map[(string) $row['name']] = (int) $row['id'];
                }
                foreach ((array) $names as $name) {
                    $name = trim((string) $name);
                    if ($name === '' || isset($map[$name])) {
                        continue;
                    }
                    $id = Db::table($table)->insertGetId([
                        'name' => $name,
                        'admin_id' => 0,
                        'create_time' => $now,
                        'update_time' => $now,
                    ]);
                    $map[$name] = (int) $id;
                }
                return $map;
            };

            $newsTypes = $ensureTypes('idcsmart_addon_idcsmart_news_type', $seed['news_types'] ?? []);
            $announcementTypes = $ensureTypes('idcsmart_addon_idcsmart_announcement_type', $seed['announcement_types'] ?? []);

            foreach ((array) ($seed['news'] ?? []) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '' || Db::table('idcsmart_addon_idcsmart_news')->where('title', $title)->find()) {
                    continue;
                }
                $typeName = (string) ($item['type_name'] ?? '');
                $typeId = $newsTypes[$typeName] ?? 0;
                if (!$typeId) {
                    continue;
                }
                Db::table('idcsmart_addon_idcsmart_news')->insert([
                    'addon_idcsmart_news_type_id' => $typeId,
                    'title' => $title,
                    'content' => (string) ($item['content'] ?? ''),
                    'keywords' => (string) ($item['keywords'] ?? ''),
                    'img' => (string) ($item['img'] ?? ''),
                    'attachment' => '',
                    'hidden' => (int) ($item['hidden'] ?? 0),
                    'read' => (int) ($item['read'] ?? 0),
                    'admin_id' => 0,
                    'create_time' => (int) ($item['create_time'] ?? $now),
                    'update_time' => (int) ($item['update_time'] ?? $now),
                    'cron_release' => 0,
                    'cron_release_time' => 0,
                    'is_top' => (int) ($item['is_top'] ?? 0),
                    'top_time' => (int) ($item['top_time'] ?? 0),
                ]);
            }

            foreach ((array) ($seed['announcements'] ?? []) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '' || Db::table('idcsmart_addon_idcsmart_announcement')->where('title', $title)->find()) {
                    continue;
                }
                $typeName = (string) ($item['type_name'] ?? '');
                $typeId = $announcementTypes[$typeName] ?? 0;
                if (!$typeId) {
                    continue;
                }
                Db::table('idcsmart_addon_idcsmart_announcement')->insert([
                    'addon_idcsmart_announcement_type_id' => $typeId,
                    'title' => $title,
                    'content' => (string) ($item['content'] ?? ''),
                    'keywords' => (string) ($item['keywords'] ?? ''),
                    'img' => (string) ($item['img'] ?? ''),
                    'attachment' => '',
                    'hidden' => (int) ($item['hidden'] ?? 0),
                    'read' => (int) ($item['read'] ?? 0),
                    'admin_id' => 0,
                    'create_time' => (int) ($item['create_time'] ?? $now),
                    'update_time' => (int) ($item['update_time'] ?? $now),
                    'is_top' => (int) ($item['is_top'] ?? 0),
                    'top_time' => (int) ($item['top_time'] ?? 0),
                ]);
            }

            Db::table('idcsmart_configuration')->insert([
                'setting' => 'fubi_default_content_seeded',
                'value' => '1',
                'description' => 'Fubiyun 默认新闻与公告已初始化',
                'create_time' => $now,
                'update_time' => $now,
            ]);
        } catch (\Throwable $e) {
        }
    }

    /** 主题设置初始值：仅在为空或系统默认时切换到 fubiyun */
    private static function ensureThemeConfig(): void
    {
        try {
            $keys = ['web_theme', 'home_theme', 'clientarea_theme', 'cart_theme'];
            $now = time();
            $changed = false;
            foreach ($keys as $key) {
                $row = Db::table('idcsmart_configuration')->where('setting', $key)->find();
                if (!$row) {
                    Db::table('idcsmart_configuration')->insert([
                        'setting' => $key,
                        'value' => 'fubiyun',
                        'description' => '',
                        'create_time' => $now,
                        'update_time' => $now,
                    ]);
                    $changed = true;
                } else {
                    $value = trim((string) $row['value']);
                    if ($value === '' || $value === 'default') {
                        Db::table('idcsmart_configuration')->where('setting', $key)->update([
                            'value' => 'fubiyun',
                            'update_time' => $now,
                        ]);
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                if (class_exists('\\app\\common\\logic\\CacheLogic')) {
                    \app\common\logic\CacheLogic::clearConfigCache();
                } else {
                    idcsmart_cache('system_configuration_all', null);
                }
            }
        } catch (\Throwable $e) {
        }
    }

    /** SEO 配置：{page_key: {title, keywords, description}} */
    public function seoMap(): array
    {
        $rows = Db::table('fubi_seo')->select()->toArray();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['page_key']] = [
                'title'       => $r['title'],
                'keywords'    => $r['keywords'],
                'description' => $r['description'],
            ];
        }
        return $map;
    }

    /** 保存单页 SEO（upsert） */
    public function saveSeo(string $pageKey, array $seo): array
    {
        $pageKey = trim($pageKey);
        if ($pageKey === '') {
            return ['status' => 400, 'msg' => 'page_key 不能为空'];
        }
        $row = [
            'title'       => trim((string) ($seo['title'] ?? '')),
            'keywords'    => trim((string) ($seo['keywords'] ?? '')),
            'description' => trim((string) ($seo['description'] ?? '')),
        ];
        $exist = Db::table('fubi_seo')->where('page_key', $pageKey)->find();
        if ($exist) {
            Db::table('fubi_seo')->where('page_key', $pageKey)->update($row);
        } else {
            Db::table('fubi_seo')->insert(array_merge(['page_key' => $pageKey], $row));
        }
        return ['status' => 200, 'msg' => lang('success_message')];
    }

    /** 首页轮播图列表 */
    public function carouselList(bool $onlyShow = false): array
    {
        $query = Db::table('fubi_carousel')->order('sort', 'asc')->order('id', 'asc');
        if ($onlyShow) {
            $query->where('show', 1);
        }
        return $query->select()->toArray();
    }

    /** 当前官网首页模板：固定 Fubiyun 首页 */
    public function homeTemplate(): string
    {
        return 'fubiyun';
    }

    /**
     * 保存轮播图与首页模板
     * @param array $items [{title,img,url,show}]
     * @param string $homeTemplate 兼容旧参数，固定使用 fubiyun
     */
    public function saveCarousel(array $items, string $homeTemplate = ''): array
    {
        // 官网首页固定 Fubiyun 首页（轮播图 + 六宫格）
        $row = Db::table('idcsmart_configuration')->where('setting', 'web_theme')->find();
        if ($row) {
            if ((string) $row['value'] !== 'fubiyun') {
                Db::table('idcsmart_configuration')->where('setting', 'web_theme')->update([
                    'value' => 'fubiyun',
                    'update_time' => time(),
                ]);
                if (class_exists('\\app\\common\\logic\\CacheLogic')) {
                    \app\common\logic\CacheLogic::clearConfigCache();
                } else {
                    idcsmart_cache('system_configuration_all', null);
                }
            }
        } else {
            Db::table('idcsmart_configuration')->insert([
                'setting' => 'web_theme',
                'value' => 'fubiyun',
                'create_time' => time(),
                'update_time' => time(),
                'description' => '官网主题',
            ]);
        }

        Db::execute('DELETE FROM `fubi_carousel`');
        $sort = 0;
        foreach ($items as $item) {
            $img = trim((string) ($item['img'] ?? ''));
            if ($img === '') {
                continue;
            }
            $sort++;
            Db::table('fubi_carousel')->insert([
                'title' => trim((string) ($item['title'] ?? '')),
                'img' => $img,
                'img_mobile' => trim((string) ($item['img_mobile'] ?? '')),
                'url' => trim((string) ($item['url'] ?? '')),
                'sort' => $sort,
                'show' => isset($item['show']) ? (int) (bool) $item['show'] : 1,
                'create_time' => time(),
                'update_time' => time(),
            ]);
        }

        return ['status' => 200, 'msg' => lang('success_message')];
    }

    /** 六宫格入口列表 */
    public function gridList(bool $onlyShow = false): array
    {
        $query = Db::table('fubi_home_grid')->order('slot', 'asc');
        if ($onlyShow) {
            $query->where('show', 1);
        }
        return $query->select()->toArray();
    }

    /**
     * 保存六宫格入口
     * @param array $items [{slot,title,subtitle,url,icon,theme,show}]
     */
    public function saveGrid(array $items): array
    {
        $allowedThemes = ['pink', 'blue', 'violet', 'cyan', 'orange', 'rose'];
        foreach ($items as $item) {
            $slot = (int) ($item['slot'] ?? 0);
            if ($slot < 1 || $slot > 6) {
                continue;
            }
            $theme = (string) ($item['theme'] ?? 'blue');
            $row = [
                'title' => trim((string) ($item['title'] ?? '')),
                'subtitle' => trim((string) ($item['subtitle'] ?? '')),
                'url' => trim((string) ($item['url'] ?? '')),
                'icon' => trim((string) ($item['icon'] ?? '')),
                'theme' => in_array($theme, $allowedThemes, true) ? $theme : 'blue',
                'show' => isset($item['show']) ? (int) (bool) $item['show'] : 1,
                'update_time' => time(),
            ];
            $exist = Db::table('fubi_home_grid')->where('slot', $slot)->find();
            if ($exist) {
                Db::table('fubi_home_grid')->where('slot', $slot)->update($row);
            } else {
                Db::table('fubi_home_grid')->insert(array_merge(['slot' => $slot], $row));
            }
        }
        return ['status' => 200, 'msg' => lang('success_message')];
    }

    /** 首页公告弹窗 */
    public function notice(): array
    {
        $row = Db::table('fubi_home_notice')->where('id', 1)->find();
        if (!$row) {
            return ['title' => '', 'content' => '', 'enabled' => 0, 'update_time' => 0];
        }
        return [
            'title' => (string) $row['title'],
            'content' => (string) $row['content'],
            'enabled' => (int) $row['enabled'],
            'update_time' => (int) $row['update_time'],
        ];
    }

    /** 保存首页公告弹窗 */
    public function saveNotice(array $data): array
    {
        $row = [
            'title' => trim((string) ($data['title'] ?? '')),
            'content' => (string) ($data['content'] ?? ''),
            'enabled' => !empty($data['enabled']) ? 1 : 0,
            'update_time' => time(),
        ];
        if (Db::table('fubi_home_notice')->where('id', 1)->find()) {
            Db::table('fubi_home_notice')->where('id', 1)->update($row);
        } else {
            $row['id'] = 1;
            Db::table('fubi_home_notice')->insert($row);
        }
        return ['status' => 200, 'msg' => '首页公告已保存'];
    }

    /** 资质与荣誉列表 */
    public function honorList(bool $onlyShow = false): array
    {
        $query = Db::table('fubi_honor')->order('sort', 'asc')->order('id', 'asc');
        if ($onlyShow) {
            $query->where('show', 1);
        }
        return $query->select()->toArray();
    }

    /**
     * 保存资质与荣誉（整组替换）
     * @param array $items [{title,img,show}]
     */
    public function saveHonors(array $items): array
    {
        Db::execute('DELETE FROM `fubi_honor`');
        $sort = 0;
        foreach ($items as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            $img = trim((string) ($item['img'] ?? ''));
            if ($title === '' && $img === '') {
                continue;
            }
            $sort++;
            Db::table('fubi_honor')->insert([
                'title' => $title,
                'img' => $img,
                'sort' => $sort,
                'show' => isset($item['show']) ? (int) (bool) $item['show'] : 1,
                'update_time' => time(),
            ]);
        }
        return ['status' => 200, 'msg' => '资质与荣誉已保存'];
    }

    /** 系统配置项（写入 idcsmart_configuration） */
    public static function systemSettingKeys(): array
    {
        return [
            'official_website_logo',
            'website_name',
            'enterprise_name',
            'enterprise_telephone',
            'enterprise_mailbox',
            'enterprise_qrcode',
            'icp_info',
            'icp_info_link',
            'public_security_network_preparation',
            'public_security_network_preparation_link',
            'telecom_appreciation',
            'copyright_info',
        ];
    }

    /** 页面文案默认值（仅作为控制台表单初始值，前台未保存时保留模板原文） */
    public static function siteTextDefaults(): array
    {
        return [
            'site_favicon'        => '',
            'contact_address'     => '',
            'contact_hero_title'  => '有问题，<br><em>直接说。</em>',
            'contact_hero_desc'   => '售前咨询、技术支持、商务合作。7×24 都有人，不用和机器人绕圈。',
            'about_hero_title'    => '关于<br>伏笔云<em>.</em>',
            'about_hero_desc'     => '一家把服务器、线路和值班室当回事的 IDC 服务商。我们相信，稳定不是一句承诺，而是每天都能被验证的结果。',
            'about_intro_1'       => '我们专注于云计算与 IDC 基础服务领域，依托多地域高等级数据中心与优质骨干网资源，为政府机构、企业集团与开发者提供云服务器、物理裸机、高防 CDN、机柜托管等一站式云上服务。',
            'about_intro_2'       => '我们坚持“客户价值为先”的服务理念，构建了 7×24 小时全天候的技术支持体系与标准化的服务流程，致力于成为最值得信赖的云计算服务伙伴，助力千行百业数字化转型升级。',
            'about_pull'          => '“稳定不是没有故障，<br>而是故障发生时有人醒着。”',
            'news_hero_title'     => '云上观察<span>.</span>',
            'news_hero_desc'      => '线路、产品、机房与人的故事。<br>由伏笔云 NOC 值班组维护，重要变更同步到公告栏。',
            'announce_hero_title' => '系统变更，<br><em>写在这里。</em>',
            'announce_hero_desc'  => '线路维护、产品升级和活动公告。按时间倒序排列，重要变更会同步到用户中心。',
        ];
    }

    /** 控制台读取：系统配置 + 页面文案 */
    public function siteSettingsAll(): array
    {
        $settings = array_fill_keys(self::systemSettingKeys(), '');
        $rows = Db::table('idcsmart_configuration')
            ->whereIn('setting', self::systemSettingKeys())
            ->select()
            ->toArray();
        foreach ($rows as $row) {
            $settings[$row['setting']] = (string) $row['value'];
        }

        $text = self::siteTextDefaults();
        $textRows = Db::table('fubi_site_text')->select()->toArray();
        foreach ($textRows as $row) {
            $key = (string) $row['setting_key'];
            if (array_key_exists($key, $text)) {
                $text[$key] = (string) $row['value'];
            }
        }

        return array_merge($settings, $text);
    }

    /** 前台读取：只返回已保存的页面文案，未保存的继续使用模板原文 */
    public function siteTextPublic(): array
    {
        $defaults = self::siteTextDefaults();
        $out = [];
        foreach (Db::table('fubi_site_text')->select()->toArray() as $row) {
            $key = (string) $row['setting_key'];
            if (array_key_exists($key, $defaults)) {
                $out[$key] = (string) $row['value'];
            }
        }
        $cartFooter = Db::table('idcsmart_configuration')->where('setting', 'cart_footer_content')->find();
        if ($cartFooter) {
            $out['cart_footer_content'] = (string) $cartFooter['value'];
        }
        return $out;
    }

    /** 保存网站设置：系统配置写入 idcsmart_configuration，页面文案写入 fubi_site_text */
    public function saveSiteSettings(array $settings): array
    {
        $systemKeys = array_flip(self::systemSettingKeys());
        $textKeys = self::siteTextDefaults();
        $now = time();
        $configChanged = false;

        foreach ($settings as $key => $value) {
            $key = (string) $key;
            $value = is_scalar($value) ? (string) $value : '';

            if (isset($systemKeys[$key])) {
                $exists = Db::table('idcsmart_configuration')->where('setting', $key)->find();
                if ($exists) {
                    Db::table('idcsmart_configuration')->where('setting', $key)->update([
                        'value' => $value,
                        'update_time' => $now,
                    ]);
                } else {
                    Db::table('idcsmart_configuration')->insert([
                        'setting' => $key,
                        'value' => $value,
                        'description' => '',
                        'create_time' => $now,
                        'update_time' => $now,
                    ]);
                }
                $configChanged = true;
                continue;
            }

            if (array_key_exists($key, $textKeys)) {
                $exists = Db::table('fubi_site_text')->where('setting_key', $key)->find();
                if ($exists) {
                    Db::table('fubi_site_text')->where('setting_key', $key)->update([
                        'value' => $value,
                        'update_time' => $now,
                    ]);
                } else {
                    Db::table('fubi_site_text')->insert([
                        'setting_key' => $key,
                        'value' => $value,
                        'update_time' => $now,
                    ]);
                }
            }
        }

        if ($configChanged) {
            if (class_exists('\app\common\logic\CacheLogic')) {
                \app\common\logic\CacheLogic::clearConfigCache();
            } else {
                idcsmart_cache('system_configuration_all', null);
            }
        }

        return ['status' => 200, 'msg' => '网站设置已保存'];
    }

    /** 前台主题配置（官网 SEO） */
    public function fullConfig(): array
    {
        return [
            'seo' => $this->seoMap(),
        ];
    }
}
