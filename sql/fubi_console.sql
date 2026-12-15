-- Fubiyun 控制台插件数据表
-- 适用：智简魔方 ZJMF 10.7.x
-- 说明：正常情况下安装 FubiConsole 插件时会自动建表并写入默认数据；
--       本文件用于手动安装或恢复表结构。

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `fubi_seo` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `page_key` varchar(50) NOT NULL DEFAULT '' COMMENT '页面标识',
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO标题',
  `keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词',
  `description` varchar(500) NOT NULL DEFAULT '' COMMENT 'SEO描述',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_page_key` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 官网SEO配置';

CREATE TABLE IF NOT EXISTS `fubi_carousel` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT '标题',
  `img` varchar(1000) NOT NULL DEFAULT '' COMMENT '电脑端图片地址',
  `img_mobile` varchar(1000) NOT NULL DEFAULT '' COMMENT '手机端图片地址',
  `url` varchar(1000) NOT NULL DEFAULT '' COMMENT '跳转链接',
  `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `show` tinyint(4) NOT NULL DEFAULT '1' COMMENT '是否显示 0否 1是',
  `create_time` int(11) NOT NULL DEFAULT '0',
  `update_time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 首页轮播图';

CREATE TABLE IF NOT EXISTS `fubi_home_grid` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slot` tinyint(4) NOT NULL DEFAULT '0' COMMENT '位置 1-6',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `subtitle` varchar(200) NOT NULL DEFAULT '' COMMENT '副标题',
  `url` varchar(1000) NOT NULL DEFAULT '' COMMENT '跳转链接',
  `icon` varchar(1000) NOT NULL DEFAULT '' COMMENT '图标地址',
  `theme` varchar(30) NOT NULL DEFAULT 'blue' COMMENT '主题色',
  `show` tinyint(4) NOT NULL DEFAULT '1' COMMENT '是否显示 0否 1是',
  `update_time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slot` (`slot`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 首页六宫格入口';

CREATE TABLE IF NOT EXISTS `fubi_honor` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT '证书名称',
  `img` varchar(1000) NOT NULL DEFAULT '' COMMENT '证书图片',
  `sort` int(11) NOT NULL DEFAULT '0',
  `show` tinyint(4) NOT NULL DEFAULT '1',
  `update_time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 资质与荣誉';

CREATE TABLE IF NOT EXISTS `fubi_site_text` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(64) NOT NULL DEFAULT '' COMMENT '设置标识',
  `value` longtext NOT NULL COMMENT '文案内容',
  `update_time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 网站页面文案';

CREATE TABLE IF NOT EXISTS `fubi_home_notice` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT '公告标题',
  `content` text NOT NULL COMMENT '公告正文',
  `enabled` tinyint(4) NOT NULL DEFAULT '1' COMMENT '是否启用 0否 1是',
  `update_time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Fubiyun 首页公告弹窗';

-- 默认首页公告弹窗
INSERT INTO `fubi_home_notice` (`id`, `title`, `content`, `enabled`, `update_time`)
VALUES (1, '香港 CN2 节点升级完成', '香港 CN2 GIA 线路已完成扩容，晚高峰丢包率进一步降低。本次升级无感知，无需任何操作。', 1, UNIX_TIMESTAMP())
ON DUPLICATE KEY UPDATE `id` = `id`;

-- 默认首页轮播图
INSERT INTO `fubi_carousel` (`title`, `img`, `img_mobile`, `url`, `sort`, `show`, `create_time`, `update_time`)
SELECT * FROM (
  SELECT '国内外服务器 低至 9.9' AS `title`, '/web/fubiyun/assets/banner/banner-1.png' AS `img`, '' AS `img_mobile`, '/cart/goodsList.htm' AS `url`, 1 AS `sort`, 1 AS `show`, UNIX_TIMESTAMP() AS `create_time`, UNIX_TIMESTAMP() AS `update_time`
  UNION ALL SELECT '代理住宅 IP', '/web/fubiyun/assets/banner/banner-2.png', '', '/cart/goodsList.htm', 2, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
  UNION ALL SELECT '百站公益计划服务器', '/web/fubiyun/assets/banner/banner-3.png', '', '/contact.html', 3, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
) t
WHERE NOT EXISTS (SELECT 1 FROM `fubi_carousel`);

-- 默认六宫格入口
INSERT IGNORE INTO `fubi_home_grid` (`slot`, `title`, `subtitle`, `url`, `icon`, `theme`, `show`, `update_time`) VALUES
(1, '百站公益', '免费建站扶持计划', '/', '/web/fubiyun/assets/grid-icons/gongyi.svg', 'pink', 1, UNIX_TIMESTAMP()),
(2, '推介计划', '推荐好友赚取奖励', '/', '/web/fubiyun/assets/grid-icons/tuiguang.svg', 'blue', 1, UNIX_TIMESTAMP()),
(3, '代理加盟', '申请成为区域代理', '/', '/web/fubiyun/assets/grid-icons/daili.svg', 'violet', 1, UNIX_TIMESTAMP()),
(4, '宝塔面板', '服务器管理面板', 'https://www.bt.cn/', '/web/fubiyun/assets/grid-icons/baota.svg', 'cyan', 1, UNIX_TIMESTAMP()),
(5, '代理IP', '全球独享 IP 资源', '/', '/web/fubiyun/assets/grid-icons/proxyip.svg', 'orange', 1, UNIX_TIMESTAMP()),
(6, '广告位 2', '占位广告位，可在控制台替换', '', '/web/fubiyun/assets/grid-icons/ad.svg', 'rose', 1, UNIX_TIMESTAMP());

-- 默认官网导航（仅当主题 fubiyun 尚无导航时写入）
INSERT INTO `idcsmart_web_nav` (`theme`, `parent_id`, `name`, `description`, `file_address`, `icon`, `show`, `order`, `create_time`, `update_time`, `blank`, `language`)
SELECT 'fubiyun', 0, '首页', '', '/index.html', '', 1, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'zh-cn' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `idcsmart_web_nav` WHERE `theme`='fubiyun' AND `language`='zh-cn' AND `name`='首页');
INSERT INTO `idcsmart_web_nav` (`theme`, `parent_id`, `name`, `description`, `file_address`, `icon`, `show`, `order`, `create_time`, `update_time`, `blank`, `language`)
SELECT 'fubiyun', 0, '产品中心', '', '/cart/goodsList.htm', '', 1, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'zh-cn' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `idcsmart_web_nav` WHERE `theme`='fubiyun' AND `language`='zh-cn' AND `name`='产品中心');
INSERT INTO `idcsmart_web_nav` (`theme`, `parent_id`, `name`, `description`, `file_address`, `icon`, `show`, `order`, `create_time`, `update_time`, `blank`, `language`)
SELECT 'fubiyun', 0, '新闻动态', '', '/news.html', '', 1, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'zh-cn' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `idcsmart_web_nav` WHERE `theme`='fubiyun' AND `language`='zh-cn' AND `name`='新闻动态');
INSERT INTO `idcsmart_web_nav` (`theme`, `parent_id`, `name`, `description`, `file_address`, `icon`, `show`, `order`, `create_time`, `update_time`, `blank`, `language`)
SELECT 'fubiyun', 0, '关于我们', '', '/about.html', '', 1, 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'zh-cn' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `idcsmart_web_nav` WHERE `theme`='fubiyun' AND `language`='zh-cn' AND `name`='关于我们');
INSERT INTO `idcsmart_web_nav` (`theme`, `parent_id`, `name`, `description`, `file_address`, `icon`, `show`, `order`, `create_time`, `update_time`, `blank`, `language`)
SELECT 'fubiyun', 0, '联系我们', '', '/contact.html', '', 1, 4, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'zh-cn' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `idcsmart_web_nav` WHERE `theme`='fubiyun' AND `language`='zh-cn' AND `name`='联系我们');
