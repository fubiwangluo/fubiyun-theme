/* ==========================================================================
   Fubiyun 首页轮播
   数据来源：GET /console/v1/fubi_console/carousel（fubi_console 插件，免登录）
   ========================================================================== */
(function () {
  'use strict';

  var root = document.getElementById('fbV2Swiper');
  if (!root) return;

  var wrap = document.getElementById('fbV2Slides');
  var loading = document.getElementById('fbV2Loading');
  var empty = document.getElementById('fbV2Empty');
  var emptyText = document.getElementById('fbV2EmptyText');
  var pagination = document.getElementById('fbV2Pagination');
  var reduceMotion = window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  function isSafeUrl(url) {
    var u = String(url || '').trim();
    if (!u) return false;
    if (/^(javascript|data|vbscript):/i.test(u)) return false;
    return true;
  }

  function showEmpty(message) {
    if (loading) loading.hidden = true;
    if (!empty) return;
    if (message && emptyText) emptyText.textContent = message;
    empty.hidden = false;
  }

  function render(list) {
    var isMobile = !!(window.matchMedia && window.matchMedia('(max-width: 750px)').matches);
    var items = (Array.isArray(list) ? list : []).filter(function (item) {
      return item && (String(item.img || '').trim() !== '' || String(item.img_mobile || '').trim() !== '');
    });

    if (!items.length) {
      showEmpty();
      return;
    }

    wrap.innerHTML = items.map(function (item, index) {
      var title = String(item.title || '').trim();
      var alt = esc(title || ('轮播图 ' + (index + 1)));
      var src = isMobile && String(item.img_mobile || '').trim() !== ''
        ? item.img_mobile
        : item.img;
      var img = '<img src="' + esc(src) + '" alt="' + alt + '"' +
        (index === 0 ? ' fetchpriority="high"' : ' loading="lazy"') +
        ' decoding="async" draggable="false">';

      if (isSafeUrl(item.url)) {
        return '<a class="swiper-slide fb-v2-slide" href="' + esc(item.url) + '">' + img + '</a>';
      }
      return '<div class="swiper-slide fb-v2-slide">' + img + '</div>';
    }).join('');

    if (loading) loading.hidden = true;
    if (empty) empty.hidden = true;

    if (!window.Swiper) {
      /* Swiper 未加载时至少显示第一张，不影响内容可读 */
      var first = wrap.querySelector('.fb-v2-slide');
      if (first) first.style.display = 'block';
      return;
    }

    /* eslint-disable no-new */
    new window.Swiper(root, {
      loop: items.length > 1,
      speed: reduceMotion ? 0 : 760,
      effect: 'slide',
      grabCursor: true,
      watchOverflow: true,
      keyboard: { enabled: true },
      a11y: { enabled: true, prevSlideMessage: '上一张', nextSlideMessage: '下一张' },
      pagination: {
        el: pagination,
        clickable: true,
        bulletElement: 'span'
      },
      navigation: {
        nextEl: root.querySelector('.fb-v2-next'),
        prevEl: root.querySelector('.fb-v2-prev'),
        disabledClass: 'is-disabled'
      },
      autoplay: items.length > 1 && !reduceMotion ? {
        delay: 5200,
        disableOnInteraction: false,
        pauseOnMouseEnter: true
      } : false
    });
  }

  /* ---------- 六宫格入口 ---------- */
  var GRID_ICONS = {
    1: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20s-7-4.3-9-8.6A4.8 4.8 0 0 1 12 7a4.8 4.8 0 0 1 9 4.4C19 15.7 12 20 12 20z"/></svg>',
    2: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M14 8a5 5 0 0 1 0 8"/></svg>',
    3: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
    4: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/></svg>',
    5: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="M21 15l-5-5L5 20"/></svg>',
    6: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="M21 15l-5-5L5 20"/></svg>'
  };

  function renderGrid(list) {
    var box = document.getElementById('fbV2Grid');
    if (!box) return;

    var items = (Array.isArray(list) ? list : []).filter(function (item) {
      return item && String(item.title || '').trim() !== '';
    });
    if (!items.length) {
      box.hidden = true;
      return;
    }

    box.innerHTML = items.map(function (item) {
      var url = String(item.url || '').trim();
      var tag = url ? 'a' : 'div';
      var attrs = url
        ? ' href="' + esc(url) + '"' + (/^https?:\/\//i.test(url) ? ' target="_blank" rel="noopener"' : '')
        : '';
      var theme = /^(pink|blue|violet|cyan|orange|rose)$/.test(item.theme) ? item.theme : 'blue';
      /* 左侧小图标 + 右侧标题/介绍 */
      var iconUrl = String(item.icon || '').trim();
      var iconHtml = '<span class="fb-v2-grid-ico" aria-hidden="true">' +
        (iconUrl ? '<img src="' + esc(iconUrl) + '" alt="">' : (GRID_ICONS[Number(item.slot)] || GRID_ICONS[1])) +
        '</span>';

      return '<' + tag + ' class="fb-v2-grid-card theme-' + theme + '"' + attrs + '>' +
        iconHtml +
        '<span class="fb-v2-grid-text"><b>' + esc(item.title) + '</b><em>' + esc(item.subtitle || '') + '</em></span>' +
        '</' + tag + '>';
    }).join('');

    box.hidden = false;
  }

  function loadGrid() {
    var box = document.getElementById('fbV2Grid');
    if (!box) return;
    fetch('/console/v1/fubi_console/grid', {
      cache: 'no-store',
      headers: { Accept: 'application/json' }
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (!json || Number(json.status) !== 200) throw new Error('加载失败');
        renderGrid(json.data && json.data.list);
      })
      .catch(function () {
        box.hidden = true;
      });
  }

  function load() {
    fetch('/console/v1/fubi_console/carousel', {
      cache: 'no-store',
      headers: { Accept: 'application/json' }
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (!json || Number(json.status) !== 200) {
          throw new Error((json && json.msg) || '加载失败');
        }
        render(json.data && json.data.list);
      })
      .catch(function () {
        showEmpty('轮播图加载失败，请稍后刷新重试。');
      });
  }

  function boot() {
    load();
    loadGrid();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
