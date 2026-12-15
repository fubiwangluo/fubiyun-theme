<?php
/*
 * 定义权限
 */
return [
    [
        'title'       => 'auth_fubi_console',
        'url'         => '',
        'description' => 'Fubiyun 控制台配置',
        'parent'      => '',
        'child'       => [
            [
                'title'       => 'auth_fubi_console_view',
                'url'         => 'index',
                'auth_rule'   => [
                    'addon\fubi_console\controller\AdminIndexController::getCarousel',
                    'addon\fubi_console\controller\AdminIndexController::saveCarousel',
                    'addon\fubi_console\controller\AdminIndexController::getGrid',
                    'addon\fubi_console\controller\AdminIndexController::saveGrid',
                    'addon\fubi_console\controller\AdminIndexController::saveSeo',
                    'addon\fubi_console\controller\AdminIndexController::getNotice',
                    'addon\fubi_console\controller\AdminIndexController::saveNotice',
                    'addon\fubi_console\controller\AdminIndexController::getSiteSettings',
                    'addon\fubi_console\controller\AdminIndexController::saveSiteSettings',
                    'addon\fubi_console\controller\AdminIndexController::getHonors',
                    'addon\fubi_console\controller\AdminIndexController::saveHonors',
                    'addon\fubi_console\controller\AdminContentController::contentList',
                    'addon\fubi_console\controller\AdminContentController::contentDetail',
                    'addon\fubi_console\controller\AdminContentController::saveContent',
                    'addon\fubi_console\controller\AdminContentController::deleteContent',
                    'addon\fubi_console\controller\AdminContentController::saveType',
                    'addon\fubi_console\controller\AdminContentController::deleteType',
                ],
                'description' => '板块开关、轮播图、六宫格与 SEO 配置',
            ],
        ],
    ],
];
