<?php
use think\facade\Route;

$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$cors = [
    'Access-Control-Allow-Origin'      => $origin,
    'Access-Control-Allow-Credentials' => 'true',
    'Access-Control-Max-Age'           => 600,
];

# 前台（免登录：官网主题读取 SEO、轮播图、公告与页面设置）
Route::group('console/v1', function () {
    Route::get('fubi_console/config', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getConfig")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_config']);
    Route::get('fubi_console/carousel', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getCarousel")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_carousel']);
    Route::get('fubi_console/grid', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getGrid")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_grid']);
    Route::get('fubi_console/notice', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getNotice")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_notice']);
    Route::get('fubi_console/site_settings', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getSiteSettings")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_site_settings']);
    Route::get('fubi_console/honors', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getHonors")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_honors']);
    Route::get('fubi_console/product_groups/first', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getProductGroupsFirst")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_product_groups_first']);
    Route::get('fubi_console/product_groups/second', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getProductGroupsSecond")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_product_groups_second']);
    Route::get('fubi_console/host_ips', "\\addon\\fubi_console\\controller\\clientarea\\IndexController@getHostIps")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'index', '_action' => 'get_host_ips']);
})
    ->allowCrossDomain($cors)
    ->middleware(\app\http\middleware\Check::class)
    ->middleware(\app\http\middleware\ParamFilter::class);

# 后台（管理控制台读写）
Route::group(DIR_ADMIN . '/v1', function () {
    Route::get('fubi_console/carousel', "\\addon\\fubi_console\\controller\\AdminIndexController@getCarousel")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'get_carousel']);
    Route::put('fubi_console/carousel', "\\addon\\fubi_console\\controller\\AdminIndexController@saveCarousel")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'save_carousel']);
    Route::get('fubi_console/grid', "\\addon\\fubi_console\\controller\\AdminIndexController@getGrid")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'get_grid']);
    Route::put('fubi_console/grid', "\\addon\\fubi_console\\controller\\AdminIndexController@saveGrid")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'save_grid']);
    Route::put('fubi_console/seo', "\\addon\\fubi_console\\controller\\AdminIndexController@saveSeo")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'save_seo']);
    Route::get('fubi_console/notice', "\\addon\\fubi_console\\controller\\AdminIndexController@getNotice")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'get_notice']);
    Route::post('fubi_console/notice', "\\addon\\fubi_console\\controller\\AdminIndexController@saveNotice")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'save_notice']);
    Route::get('fubi_console/site_settings', "\\addon\\fubi_console\\controller\\AdminIndexController@getSiteSettings")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'get_site_settings']);
    Route::post('fubi_console/site_settings', "\\addon\\fubi_console\\controller\\AdminIndexController@saveSiteSettings")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'save_site_settings']);
    Route::get('fubi_console/honors', "\\addon\\fubi_console\\controller\\AdminIndexController@getHonors")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'get_honors']);
    Route::post('fubi_console/honors', "\\addon\\fubi_console\\controller\\AdminIndexController@saveHonors")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_index', '_action' => 'save_honors']);
    Route::get('fubi_console/content/:kind/detail', "\\addon\\fubi_console\\controller\\AdminContentController@contentDetail")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_content', '_action' => 'content_detail']);
    Route::get('fubi_console/content/:kind', "\\addon\\fubi_console\\controller\\AdminContentController@contentList")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_content', '_action' => 'content_list']);
    Route::post('fubi_console/content/:kind/type', "\\addon\\fubi_console\\controller\\AdminContentController@saveType")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_content', '_action' => 'save_type']);
    Route::delete('fubi_console/content/:kind/type', "\\addon\\fubi_console\\controller\\AdminContentController@deleteType")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_content', '_action' => 'delete_type']);
    Route::post('fubi_console/content/:kind', "\\addon\\fubi_console\\controller\\AdminContentController@saveContent")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_content', '_action' => 'save_content']);
    Route::delete('fubi_console/content/:kind', "\\addon\\fubi_console\\controller\\AdminContentController@deleteContent")
        ->append(['_plugin' => 'fubi_console', '_controller' => 'admin_content', '_action' => 'delete_content']);
})
    ->allowCrossDomain($cors)
    ->middleware(\app\http\middleware\CheckAdmin::class)
    ->middleware(\app\http\middleware\ParamFilter::class);
