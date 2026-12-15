(function () {
  'use strict';

  var clock = document.getElementById('fbRtClock');
  if (clock) {
    var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
    var tick = function () {
      var d = new Date();
      clock.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    };
    tick();
    window.setInterval(tick, 1000);
  }

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;

  var temp = document.querySelector('.fb-rt-chip-temp b');
  var ping = document.querySelector('.fb-rt-chip-ping b');
  if (!temp && !ping) return;

  window.setInterval(function () {
    if (temp) temp.textContent = (22.3 + Math.random() * 0.3).toFixed(1) + '°C';
    if (ping) ping.textContent = Math.round(11 + Math.random() * 3) + 'ms';
  }, 4200);
})();

/* 机房监控窗口时钟 */
(function () {
  var camClock = document.getElementById('fbRtCamClock');
  if (!camClock) return;
  var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
  var tick = function () {
    var d = new Date();
    camClock.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
  };
  tick();
  window.setInterval(tick, 1000);
})();

/* 公告弹窗 */
(function () {
  var notice = document.getElementById('fbRtNotice');
  if (!notice) return;

  var hide = document.getElementById('fbRtNoticeHide');
  var time = document.getElementById('fbRtNoticeTime');
  var titleEl = document.getElementById('fbRtNoticeTitle');
  var textEl = document.getElementById('fbRtNoticeText');
  var lastFocus = null;

  function pad(n) { return n < 10 ? '0' + n : '' + n; }
  function todayKey() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }
  function setTime() {
    if (!time) return;
    var d = new Date();
    time.textContent = todayKey() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }
  function canShow() {
    try {
      return window.localStorage.getItem('fbRtNoticeDate') !== todayKey();
    } catch (e) {
      return true;
    }
  }
  function openNotice() {
    lastFocus = document.activeElement;
    var scrollY = window.scrollY || window.pageYOffset || 0;
    setTime();
    notice.classList.add('is-open');
    notice.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    var primary = notice.querySelector('.fb-rt-bulletin-btn.primary');
    if (primary) {
      try { primary.focus({ preventScroll: true }); } catch (e) { primary.focus(); }
    }
    window.scrollTo(0, scrollY);
  }
  function closeNotice() {
    notice.classList.remove('is-open');
    notice.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    try {
      if (hide && hide.checked && window.localStorage) {
        window.localStorage.setItem('fbRtNoticeDate', todayKey());
      } else if (window.localStorage) {
        window.localStorage.removeItem('fbRtNoticeDate');
      }
    } catch (e) {}
    if (lastFocus && lastFocus.focus) {
      try { lastFocus.focus({ preventScroll: true }); } catch (e) { lastFocus.focus(); }
    }
  }

  notice.addEventListener('click', function (event) {
    var target = event.target;
    if (target && target.closest && target.closest('[data-notice-close]')) closeNotice();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && notice.classList.contains('is-open')) closeNotice();
  });

  function homeReady() {
    var grid = document.getElementById('fbV2Grid');
    return !grid || grid.querySelectorAll('.fb-v2-grid-card').length >= 6;
  }
  function tryOpen(tries) {
    if (homeReady() || tries >= 12) {
      openNotice();
    } else {
      window.setTimeout(function () { tryOpen(tries + 1); }, 250);
    }
  }
  function applyNotice(data) {
    if (titleEl && data.title) titleEl.textContent = data.title;
    if (textEl && data.content) textEl.textContent = data.content;
  }

  function loadNotice() {
    return fetch('/console/v1/fubi_console/notice', {
      cache: 'no-store',
      headers: { Accept: 'application/json' }
    }).then(function (res) {
      return res.json();
    }).then(function (json) {
      if (json && Number(json.status) === 200 && json.data) {
        applyNotice(json.data);
        return json.data;
      }
      return null;
    }).catch(function () { return null; });
  }

  var force = /[?&]notice=1/.test(window.location.search);

  function scheduleNotice() {
    loadNotice().then(function (cfg) {
      if (!force && cfg && Number(cfg.enabled) !== 1) return;
      if (!force && !canShow()) return;
      window.setTimeout(function () { tryOpen(0); }, 500);
    });
  }

  if (document.readyState === 'complete') {
    scheduleNotice();
  } else {
    window.addEventListener('load', scheduleNotice);
  }
})();
