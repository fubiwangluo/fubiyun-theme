(function () {
  'use strict';

  var CHECK_INTERVAL = 60000;
  var bannerId = 'fbUpdateBanner';
  var lastVersion = '';

  function getToken() {
    try {
      var raw = localStorage.getItem('SOY_token');
      if (!raw) return '';
      var token = JSON.parse(raw);
      return typeof token === 'string' ? token : '';
    } catch (e) {
      return '';
    }
  }

  function apiBase() {
    var cfg = window.__FUBI_CONSOLE__;
    if (cfg && cfg.ok && cfg.apiBase) return cfg.apiBase;
    return '/fubiyun/api.php?__path=';
  }

  function hideBanner() {
    var el = document.getElementById(bannerId);
    if (el) el.parentNode.removeChild(el);
  }

  function dismiss(version) {
    try { sessionStorage.setItem('fubi_update_dismissed_' + version, '1'); } catch (e) {}
    hideBanner();
  }

  function showBanner(version) {
    if (location.hash.indexOf('/theme/update') !== -1) return;
    var dismissed = false;
    try { dismissed = sessionStorage.getItem('fubi_update_dismissed_' + version) === '1'; } catch (e) {}
    if (dismissed) return;
    if (document.getElementById(bannerId)) return;

    var el = document.createElement('div');
    el.id = bannerId;
    el.style.cssText = 'position:fixed;right:24px;bottom:24px;z-index:9999;max-width:360px;padding:16px 18px;border-radius:14px;background:linear-gradient(135deg,#1981ff,#095ff0);color:#fff;box-shadow:0 16px 40px rgba(9,95,240,.35);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;';
    el.innerHTML =
      '<div style="display:flex;align-items:flex-start;gap:12px;">' +
        '<div style="flex:1;min-width:0;">' +
          '<div style="font-size:14px;font-weight:700;line-height:1.4;">发现主题新版本 v' + version + '</div>' +
          '<div style="margin-top:5px;font-size:12px;line-height:1.7;opacity:.9;">Fubiyun 主题有新版本可用，建议立即更新。</div>' +
          '<div style="display:flex;gap:8px;margin-top:12px;">' +
            '<button type="button" data-action="update" style="height:32px;padding:0 14px;border:0;border-radius:8px;background:#fff;color:#095ff0;font-size:12px;font-weight:700;cursor:pointer;">立即更新</button>' +
            '<button type="button" data-action="dismiss" style="height:32px;padding:0 12px;border:1px solid rgba(255,255,255,.5);border-radius:8px;background:transparent;color:#fff;font-size:12px;cursor:pointer;">稍后提醒</button>' +
          '</div>' +
        '</div>' +
        '<button type="button" data-action="close" aria-label="关闭" style="width:24px;height:24px;border:0;border-radius:50%;background:rgba(255,255,255,.2);color:#fff;font-size:16px;line-height:24px;cursor:pointer;flex-shrink:0;">×</button>' +
      '</div>';
    el.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('button[data-action]') : null;
      if (!btn) return;
      var action = btn.getAttribute('data-action');
      if (action === 'update') {
        hideBanner();
        location.hash = '#/theme/update';
      } else if (action === 'dismiss') {
        dismiss(version);
      } else {
        hideBanner();
      }
    });
    document.body.appendChild(el);
  }

  function check() {
    var token = getToken();
    if (!token) {
      hideBanner();
      return;
    }
    fetch(apiBase() + '/fubi_console/update/check', {
      cache: 'no-store',
      headers: {
        Accept: 'application/json',
        Authorization: 'Bearer ' + token
      }
    }).then(function (res) {
      return res.json();
    }).then(function (data) {
      if (!data || Number(data.status) !== 200) return;
      var info = data.data || {};
      if (info.has_update && info.latest) {
        if (lastVersion !== info.latest) {
          lastVersion = info.latest;
          showBanner(info.latest);
        } else if (!document.getElementById(bannerId)) {
          showBanner(info.latest);
        }
      } else {
        lastVersion = '';
        hideBanner();
      }
    }).catch(function () {});
  }

  function boot() {
    var fastChecks = 0;
    function fastLoop() {
      check();
      fastChecks++;
      if (fastChecks < 12) {
        setTimeout(fastLoop, 5000);
      }
    }
    setTimeout(fastLoop, 1200);
    setInterval(check, CHECK_INTERVAL);
    window.addEventListener('hashchange', function () {
      if (location.hash.indexOf('/theme/update') !== -1) {
        hideBanner();
      } else {
        setTimeout(check, 300);
      }
    });
    window.addEventListener('focus', check);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) check();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
