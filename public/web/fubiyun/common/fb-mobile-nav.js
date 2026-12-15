/* ==========================================================================
   Fubiyun 移动端底部导航
   官网主题与会员中心共用；是否显示由 CSS 的 <=750px 媒体查询控制。
   首页 / 产品中心 / 联系我们 / 我的产品
   ========================================================================== */
(function () {
  'use strict';

  if (window.__fbMobileNav) return;
  window.__fbMobileNav = true;

  /* 会员中心布局（含购物车商品列表）。
     不同页面的根 class 不统一（home 是 .template，productList 是 .product），
     所以用布局元素本身判断，而不是依赖根 class。 */
  function isMemberLayout() {
    return !!document.querySelector('.el-aside') ||
      !!document.querySelector('.fb-side') ||
      !!document.querySelector('.el-main');
  }

  /* 官网主题 */
  function isWebsite() {
    return !!document.body && document.body.classList.contains('fb-body');
  }

  function activeKey() {
    var path = location.pathname;

    /* 购物车、官网云服务器/独立服务器页面 → 产品中心 */
    if (/^\/cart\//.test(path) || /^\/(cloud|dedicated)\.html?$/.test(path)) {
      return 'product';
    }

    /* 联系我们 */
    if (/^\/contact\.html?$/.test(path)) {
      return 'contact';
    }

    /* 会员中心所有页面 → 我的产品 */
    if (isMemberLayout()) {
      return 'my';
    }

    /* 官网其余页面 → 首页 */
    return 'home';
  }

  var icons = {
    home: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-4.5v-6h-5v6H5a1 1 0 0 1-1-1v-9.5z"/></svg>',
    product: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.6"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.6"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.6"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.6"/></svg>',
    contact: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v7A2.5 2.5 0 0 1 17.5 16H10l-4.5 4v-4A2.5 2.5 0 0 1 4 13.5v-7z"/><path d="M8 8.5h8M8 11.5h5"/></svg>',
    my: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="6" rx="2"/><rect x="4" y="14" width="16" height="6" rx="2"/><path d="M8 7h.01M8 17h.01"/></svg>'
  };

  var items = [
    { key: 'home', href: '/', label: '首页' },
    { key: 'product', href: '/cart/goodsList.htm', label: '产品中心' },
    { key: 'contact', href: '/contact.html', label: '联系我们' },
    { key: 'my', href: '/productList.htm', label: '我的产品' }
  ];

  function build() {
    /* 登录/注册/找回密码等没有会员布局的页面不显示 */
    if (!isMemberLayout() && !isWebsite()) return;

    /* 购物车结算页自带固定底栏，避免重叠 */
    if (/\/cart\/(shoppingCar|settlement|goods_iframe)\.htm/.test(location.pathname)) return;

    if (document.querySelector('.fb-mobile-nav')) return;

    var nav = document.createElement('nav');
    nav.className = 'fb-mobile-nav';
    nav.setAttribute('aria-label', '移动端导航');
    nav.innerHTML = items.map(function (item) {
      return '<a href="' + item.href + '" data-nav="' + item.key + '">' +
        icons[item.key] + '<span>' + item.label + '</span></a>';
    }).join('');

    document.body.appendChild(nav);
    document.body.classList.add('fb-mobile-nav-on');

    var active = nav.querySelector('[data-nav="' + activeKey() + '"]');
    if (active) active.classList.add('is-active');
  }

  /* 官网在 DOMContentLoaded 就能注入；
     会员中心的 Vue 在 window.onload 才挂载，需要在 load 后再试一次。 */
  function boot() {
    build();
    if (!document.querySelector('.fb-mobile-nav') && document.readyState !== 'complete') {
      window.addEventListener('load', build, { once: true });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
