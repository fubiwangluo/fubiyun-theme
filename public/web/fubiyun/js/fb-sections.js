/**
 * Fubiyun 官网主题联动：首页板块开关/排序 + 页面 SEO
 * 数据来源：/console/v1/fubi_console/config（fubi_console 插件，免登录）
 * 板块标识与 index.html 对应：hero/quick/hot/market/solution/why/partners/base/news/footer
 */
(function () {
  var SECTION_SELECTOR = {
    hero: 'section.fb-hero',
    quick: '.fb-hero-quick',
    hot: 'section.fb-hot',
    market: 'section.fb-market',
    solution: 'section.fb-solution',
    why: 'section.fb-why',
    partners: 'section.fb-partners',
    base: 'section.fb-base',
    news: 'section.fb-news',
    /* 必须指向包裹层：这个板块会被 appendChild 挪到 body 末尾，
       直接指 .fb-footer 会把深色备案条挤到主区上面 */
    footer: '.fb-footer-wrap'
  };

  function pageKey() {
    var m = location.pathname.match(/([A-Za-z_-]+)\.html/i);
    return m ? m[1].toLowerCase() : 'index';
  }

  function applySeo(seo) {
    var conf = seo && seo[pageKey()];
    if (!conf) return;
    if (conf.title) {
      document.title = conf.title;
    }
    if (conf.keywords) {
      var kw = document.querySelector('meta[name="keywords"]');
      if (!kw) {
        kw = document.createElement('meta');
        kw.setAttribute('name', 'keywords');
        document.head.appendChild(kw);
      }
      kw.setAttribute('content', conf.keywords);
    }
    if (conf.description) {
      var de = document.querySelector('meta[name="description"]');
      if (!de) {
        de = document.createElement('meta');
        de.setAttribute('name', 'description');
        document.head.appendChild(de);
      }
      de.setAttribute('content', conf.description);
    }
  }

  function init() {
    fetch('/console/v1/fubi_console/config')
      .then(function (r) {
        return r.json();
      })
      .then(function (j) {
        if (!j || Number(j.status) !== 200 || !j.data) return;
        applySeo(j.data.seo);
      })
      .catch(function () {
        /* 配置不可用时保持主题默认展示 */
      });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
