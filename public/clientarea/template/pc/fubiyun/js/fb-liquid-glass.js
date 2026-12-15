/* ==========================================================================
   Fubiyun 会员中心 · 液态玻璃折射层
   思路来自 shuding/liquid-glass：用 canvas 生成圆角矩形边缘的位移贴图，
   再通过 SVG feImage + feDisplacementMap 作用到 backdrop-filter 上，
   让玻璃只在边缘产生折射，中间保持清晰；配合 CSS 的磨砂/高光/阴影。
   ========================================================================== */
(function () {
  'use strict';

  if (window.__fbLiquidGlass) return;
  window.__fbLiquidGlass = true;

  /* 顶栏左侧标题：取当前侧栏选中项，独立于折射能力运行 */
  (function headerTitle() {
    function sync() {
      var headerLeft = document.querySelector('.el-header .header-left');
      if (!headerLeft) return;
      var active = document.querySelector('.el-aside .el-menu-item.is-active .aside-menu-text');
      var text = active ? active.textContent.trim() : '';
      /* 产品详情等页面侧栏没有选中项时，用页面标题兜底，避免顶栏只剩「会员中心 /」 */
      if (!text) {
        var raw = (document.title || '').split(/[-_|]/).pop().trim();
        if (raw && raw !== '首页') text = raw;
      }
      var el = headerLeft.querySelector('.fb-header-title');
      if (!el) {
        el = document.createElement('div');
        el.className = 'fb-header-title';
        el.innerHTML = '<small>会员中心</small><span></span>';
        headerLeft.insertBefore(el, headerLeft.firstChild);
      }
      var span = el.querySelector('span');
      if (span && span.textContent !== text) span.textContent = text;
    }

    function boot() {
      sync();
      setTimeout(sync, 300);
      setTimeout(sync, 900);
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', boot);
    } else {
      boot();
    }

    if (window.MutationObserver) {
      new MutationObserver(function () { sync(); }).observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class']
      });
    }
  })();

  /* 顶栏不在此列：元素自身带 backdrop-filter 会成为 fixed 子孙的包含块，
     把顶栏里的弹窗锁在 64px 高度内导致点不动。顶栏的磨砂由 CSS ::before 层负责。 */
  var SELECTORS = [
    '.el-aside'
  ];

  var supportsRefraction = false;
  try {
    supportsRefraction =
      (window.CSS && CSS.supports && CSS.supports('backdrop-filter', 'url(#a)')) ||
      (window.CSS && CSS.supports && CSS.supports('-webkit-backdrop-filter', 'url(#a)'));
  } catch (e) {
    supportsRefraction = false;
  }

  /* 不支持 SVG 折射时保留 CSS 的磨砂玻璃降级 */
  if (!supportsRefraction) return;

  /* 低端设备只保留 CSS 磨砂，避免实时折射拖慢滚动 */
  var lowEnd =
    (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4) ||
    (navigator.deviceMemory && navigator.deviceMemory < 4);
  if (lowEnd) return;

  var NS = 'http://www.w3.org/2000/svg';
  var XLINK = 'http://www.w3.org/1999/xlink';

  var svg = document.createElementNS(NS, 'svg');
  svg.setAttribute('aria-hidden', 'true');
  svg.setAttribute('focusable', 'false');
  svg.style.cssText = 'position:fixed;width:0;height:0;overflow:hidden;pointer-events:none;';
  var defs = document.createElementNS(NS, 'defs');
  svg.appendChild(defs);
  document.documentElement.appendChild(svg);

  var uid = 0;

  function clamp(v, a, b) {
    return Math.max(a, Math.min(b, v));
  }

  function smoothstep(a, b, t) {
    t = clamp((t - a) / (b - a), 0, 1);
    return t * t * (3 - 2 * t);
  }

  function parseRadius(cs, w, h) {
    var raw = (cs.borderTopLeftRadius || '0').split(' ')[0];
    if (raw.indexOf('%') !== -1) {
      return (Math.min(w, h) * parseFloat(raw)) / 100;
    }
    return parseFloat(raw) || 0;
  }

  /* 生成位移贴图：中心 0.5 灰（不位移），边缘沿法线方向偏移 */
  function makeMap(w, h, radius, edgePx, dispPx) {
    var cap = 320;
    var scale = Math.min(1, cap / Math.max(w, h, 1));
    var mw = Math.max(2, Math.round(w * scale));
    var mh = Math.max(2, Math.round(h * scale));
    var r = Math.min(radius * scale, Math.min(mw, mh) / 2);
    var edge = Math.max(2, edgePx * scale);

    var canvas = document.createElement('canvas');
    canvas.width = mw;
    canvas.height = mh;
    var ctx = canvas.getContext('2d');
    var img = ctx.createImageData(mw, mh);
    var halfW = mw / 2;
    var halfH = mh / 2;
    var innerW = Math.max(0, halfW - r);
    var innerH = Math.max(0, halfH - r);

    for (var y = 0; y < mh; y++) {
      for (var x = 0; x < mw; x++) {
        var px = x + 0.5 - halfW;
        var py = y + 0.5 - halfH;

        /* 圆角矩形 SDF：内部为负，边缘为 0 */
        var qx = Math.abs(px) - innerW;
        var qy = Math.abs(py) - innerH;
        var outside = Math.sqrt(
          Math.max(qx, 0) * Math.max(qx, 0) + Math.max(qy, 0) * Math.max(qy, 0)
        );
        var sdf = Math.min(Math.max(qx, qy), 0) + outside - r;

        var t = smoothstep(-edge, 0, sdf);
        var dx = 0;
        var dy = 0;

        if (t > 0) {
          var nx = -px / Math.max(1, halfW);
          var ny = -py / Math.max(1, halfH);
          var len = Math.sqrt(nx * nx + ny * ny) || 1;
          dx = (nx / len) * t * 0.5;
          dy = (ny / len) * t * 0.5;
        }

        var i = (y * mw + x) * 4;
        img.data[i] = clamp(0.5 + dx, 0, 1) * 255;
        img.data[i + 1] = clamp(0.5 + dy, 0, 1) * 255;
        img.data[i + 2] = 0;
        img.data[i + 3] = 255;
      }
    }

    ctx.putImageData(img, 0, 0);
    return { url: canvas.toDataURL('image/png'), disp: dispPx };
  }

  function update(el, rect, cs) {
    var st = el.__fbLiquid;
    if (!st) return;

    var isSmall = rect.width < 260 || rect.height < 90;
    var blur = isSmall ? 5 : 8;
    var disp = isSmall ? 8 : 13;
    var edge = isSmall ? 16 : 24;
    var radius = parseRadius(cs, rect.width, rect.height);
    var map = makeMap(rect.width, rect.height, radius, edge, disp);

    st.feImage.setAttribute('href', map.url);
    st.feImage.setAttributeNS(XLINK, 'xlink:href', map.url);
    st.feImage.setAttribute('width', String(Math.ceil(rect.width)));
    st.feImage.setAttribute('height', String(Math.ceil(rect.height)));
    st.feDisp.setAttribute('scale', String(disp * 2));
    st.filter.setAttribute('width', String(Math.ceil(rect.width)));
    st.filter.setAttribute('height', String(Math.ceil(rect.height)));

    var value = 'url(#' + st.id + ') blur(' + blur + 'px) saturate(180%)';
    el.style.setProperty('backdrop-filter', value);
    el.style.setProperty('-webkit-backdrop-filter', value);
    el.setAttribute('data-fb-glass', 'on');
  }

  function apply(el) {
    if (!el || el.__fbLiquid) return;
    var rect = el.getBoundingClientRect();
    if (rect.width < 24 || rect.height < 24) return;

    var cs = window.getComputedStyle(el);
    if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) return;

    var id = 'fb-lg-' + ++uid;
    var filter = document.createElementNS(NS, 'filter');
    filter.setAttribute('id', id);
    filter.setAttribute('filterUnits', 'userSpaceOnUse');
    filter.setAttribute('color-interpolation-filters', 'sRGB');
    filter.setAttribute('x', '0');
    filter.setAttribute('y', '0');
    filter.setAttribute('width', String(Math.ceil(rect.width)));
    filter.setAttribute('height', String(Math.ceil(rect.height)));

    var feImage = document.createElementNS(NS, 'feImage');
    feImage.setAttribute('result', id + '_map');
    feImage.setAttribute('preserveAspectRatio', 'none');

    var feDisp = document.createElementNS(NS, 'feDisplacementMap');
    feDisp.setAttribute('in', 'SourceGraphic');
    feDisp.setAttribute('in2', id + '_map');
    feDisp.setAttribute('xChannelSelector', 'R');
    feDisp.setAttribute('yChannelSelector', 'G');

    filter.appendChild(feImage);
    filter.appendChild(feDisp);
    defs.appendChild(filter);

    el.__fbLiquid = {
      id: id,
      filter: filter,
      feImage: feImage,
      feDisp: feDisp,
      w: rect.width,
      h: rect.height,
      timer: null
    };

    update(el, rect, cs);

    if (window.ResizeObserver) {
      var ro = new ResizeObserver(function () {
        var r = el.getBoundingClientRect();
        var st = el.__fbLiquid;
        if (!st) return;
        if (Math.abs(r.width - st.w) > 2 || Math.abs(r.height - st.h) > 2) {
          st.w = r.width;
          st.h = r.height;
          clearTimeout(st.timer);
          st.timer = setTimeout(function () {
            update(el, r, window.getComputedStyle(el));
          }, 140);
        }
      });
      ro.observe(el);
      el.__fbLiquid.ro = ro;
    }
  }

  function scan(root) {
    var nodes;
    try {
      nodes = (root || document).querySelectorAll(SELECTORS.join(','));
    } catch (e) {
      return;
    }
    for (var i = 0; i < nodes.length; i++) apply(nodes[i]);
  }

  var scanTimer = null;
  function scheduleScan() {
    clearTimeout(scanTimer);
    scanTimer = setTimeout(function () {
      scan(document);
    }, 160);
  }

  function boot() {
    scan(document);

    if (window.MutationObserver) {
      var mo = new MutationObserver(function (mutations) {
        var relevant = false;
        for (var i = 0; i < mutations.length; i++) {
          var m = mutations[i];
          if (m.type === 'childList' && m.addedNodes.length) {
            relevant = true;
            break;
          }
          if (m.type === 'attributes' && m.target && m.target.nodeType === 1) {
            relevant = true;
            break;
          }
        }
        if (relevant) scheduleScan();
      });
      mo.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['style', 'class']
      });
    }

    /* Vue 渲染完成后再补几次扫描 */
    setTimeout(function () { scan(document); }, 350);
    setTimeout(function () { scan(document); }, 900);
    setTimeout(function () { scan(document); }, 1800);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
