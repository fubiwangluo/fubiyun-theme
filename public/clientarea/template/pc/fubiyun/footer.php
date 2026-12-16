<!-- =======公共======= -->
<!-- 会员中心视觉重构：最后加载，覆盖各页面/插件模板样式（购物车保留原有皮肤） -->
{if strpos(request()->url(), '/cart/') === false}
<link rel="stylesheet"
    href="/{$template_catalog}/template/{$public_themes}/css/fb-center-last.css?v={:filemtime(IDCSMART_ROOT.'public/clientarea/template/pc/fubiyun/css/fb-center-last.css')}">
<script
    src="/{$template_catalog}/template/{$public_themes}/js/fb-liquid-glass.js?v={:filemtime(IDCSMART_ROOT.'public/clientarea/template/pc/fubiyun/js/fb-liquid-glass.js')}"></script>
{/if}
<!-- 移动端底部导航（官网 + 会员中心共用；购物车商品列表也会加载） -->
<link rel="stylesheet"
    href="/web/fubiyun/common/fb-mobile-nav.css?v={:filemtime(IDCSMART_ROOT.'public/web/fubiyun/common/fb-mobile-nav.css')}">
<script src="/{$template_catalog}/template/{$public_themes}/utils/directive.js"></script>
<script src="/{$template_catalog}/template/{$public_themes}/js/common/axios.min.js"></script>
<script src="/{$template_catalog}/template/{$public_themes}/utils/request.js"></script>
<script src="/{$template_catalog}/template/{$public_themes}/api/common.js?v=20261216v2"></script>
<script src="/{$template_catalog}/template/{$public_themes}/components/preSalesService/preSalesService.js"></script>
<script src="/{$template_catalog}/template/{$themes}/components/coinActive/coinActive.js"></script>
<script src="/{$template_catalog}/template/{$themes}/components/clientLevelDialog/clientLevelDialog.js"></script>
<script src="/{$template_catalog}/template/{$public_themes}/components/asideMenu/asideMenu.js"></script>
<script src="/{$template_catalog}/template/{$public_themes}/components/topMenu/topMenu.js"></script>
<script src="/web/fubiyun/common/fb-mobile-nav.js?v={:filemtime(IDCSMART_ROOT.'public/web/fubiyun/common/fb-mobile-nav.js')}"></script>
</body>

</html>
