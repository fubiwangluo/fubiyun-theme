<!DOCTYPE html>
<html lang="en" theme="{$clientarea_theme_color}" id="addons_js" addons_js='{:json_encode($addons)}'>

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0, user-scalable=no">
    <title></title>
    <link rel="icon" href="/favicon.ico">
    <!-- 公共 -->
    <script>
        const url = "/{$template_catalog}/template/{$public_themes}/"
        const system_version = "{$system_version}"
        window.__LANG_CONFIG__ = {
            lang_home: "{$lang_home}",
            lang_home_follow_browser: {$lang_home_follow_browser},
            lang_home_open: {$lang_home_open}
        };
    </script>

    <!-- 模板样式 -->
    <link rel="stylesheet" href="/{$template_catalog}/template/{$public_themes}/css/common/reset.css">

    <script src="/{$template_catalog}/template/{$themes}/theme/index.js"></script>

    <link rel="stylesheet" href="/{$template_catalog}/template/{$public_themes}/css/common/common.css">
    <link rel="stylesheet" href="/upload/common/iconfont/iconfont.css">
    <!-- 会员中心皮肤（主题自有，按页面根 class 分块，不影响购物车等其他页面）
         注意：这里必须用 {$public_themes}，不能用 {$themes}
         —— 插件页（工单/资源中心/子账户等）因为没有 pc/fubiyun 模板，{$themes} 会回落成 default，
            皮肤就会 404；{$public_themes} 在所有页面都稳定指向本主题目录（与 reset.css/common.css 一致）。
         版本号用文件修改时间：系统的 ?v= 只会追加到以 .css 结尾的链接上，带查询串的会跳过，
         所以这里自己带版本号不会被覆盖，改完皮肤普通刷新即可生效。 -->
    <link rel="stylesheet"
        href="/{$template_catalog}/template/{$public_themes}/css/fb-center.css?v={:filemtime(IDCSMART_ROOT.'public/clientarea/template/pc/fubiyun/css/fb-center.css')}">


    <script src="/{$template_catalog}/template/{$public_themes}/js/common/vue.js"></script>
    <script src="/{$template_catalog}/template/{$public_themes}/js/common/element.js"></script>


    <script src="/{$template_catalog}/template/{$public_themes}/utils/util.js"></script>
    <script src="/{$template_catalog}/template/{$public_themes}/lang/index.js"></script>
    <script src="/{$template_catalog}/template/{$public_themes}/js/common/common.js"></script>
