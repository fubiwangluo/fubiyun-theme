/* =============================================================
 * Fubiyun theme — shared runtime
 * Vue 2 + axios; loaded on every page before page scripts.
 * ============================================================= */
(function (window, document) {
  'use strict';

  var FB = window.FB = window.FB || {};

  /* ---------- http ---------- */
  FB.http = axios.create();
  FB.http.interceptors.request.use(function (config) {
    if (localStorage.jwt) {
      config.headers = config.headers || {};
      config.headers.Authorization = 'Bearer ' + localStorage.jwt;
    }
    return config;
  });

  /* ---------- helpers ---------- */
  FB.formatTime = function (ts) {
    if (!ts) return '';
    var d = new Date(ts * 1000);
    var m = d.getMonth() + 1;
    var day = d.getDate();
    return d.getFullYear() + '-' + (m < 10 ? '0' + m : m) + '-' + (day < 10 ? '0' + day : day);
  };

  FB.go = function (url) {
    /* 登录/注册/找回密码页不记录回跳地址，登录成功后默认进入会员中心 */
    if (!/(^|\/)(login|regist|forget)\.htm/.test(url)) {
      sessionStorage.redirectUrl = location.href;
    }
    location.href = url;
  };

  /* 导航名称支持「云服务器[HOT]」语法 → 剥离 + 角标 */
  FB.parseNav = function (list) {
    function walk(items) {
      (items || []).forEach(function (item) {
        var name = (item.name || '').trim();
        var m = name.match(/^(.*?)\s*[\[【]\s*(HOT|hot|Hot)\s*[\]】]$/);
        if (m) {
          item._name = m[1];
          item._hot = true;
        } else {
          item._name = name;
          item._hot = false;
        }
        if (item.children && item.children.length) walk(item.children);
      });
      return items;
    }
    return walk(list || []);
  };


  /* 产品中心下拉：拉取魔方一/二级分组（一级=侧栏，二级=右侧卡片）
     注意：二级接口的参数名是 id（一级分组ID），不是 fpg_id */
  FB.loadProductGroups = function () {
    return FB.http.get('/console/v1/fubi_console/product_groups/first').then(function (r1) {
      var first = (r1.data.data && r1.data.data.list) || [];
      return Promise.all(first.map(function (f) {
        return FB.http.get('/console/v1/fubi_console/product_groups/second', { params: { id: f.id } }).then(function (r2) {
          var secs = (r2.data.data && r2.data.data.list) || [];
          return {
            id: f.id,
            name: f.name,
            type: f.type || '',
            description: f.description || '',
            file_address: '/cart/goodsList.htm?fpg_id=' + f.id,
            children: secs.map(function (s2) {
              return {
                id: s2.id,
                name: s2.name,
                type: s2.type || '',
                description: s2.description || '',
                file_address: '/cart/goodsList.htm?fpg_id=' + f.id + '&spg_id=' + s2.id
              };
            })
          };
        });
      }));
    });
  };

  /* /console/v1/common — 每次页面加载重新获取，确保控制台修改的联系方式/备案/Logo 立即生效 */
  FB.getCommon = function (force) {
    if (!force && FB._commonPromise) return FB._commonPromise;
    FB._commonPromise = FB.http.get('/console/v1/common', { params: { _t: Date.now() } }).then(function (res) {
      if (res.data && res.data.status === 200) {
        return res.data.data || {};
      }
      return {};
    }).catch(function () { return {}; });
    return FB._commonPromise;
  };

  /* 网站页面文案（联系我们/关于我们/新闻/公告） */
  FB.getSiteText = function (force) {
    if (!force && FB._siteTextPromise) return FB._siteTextPromise;
    FB._siteTextPromise = FB.http.get('/console/v1/fubi_console/site_settings', {
      params: { _t: Date.now() },
      timeout: 5000
    }).then(function (res) {
      return (res.data && res.data.status === 200) ? (res.data.data || {}) : {};
    }).catch(function () { return {}; });
    return FB._siteTextPromise;
  };

  /* 把控制台填写的页面文案应用到带 data-fb-text 的元素，并同步 Favicon */
  FB.applySiteText = function () {
    return FB.getSiteText().then(function (map) {
      var els = document.querySelectorAll('[data-fb-text]');
      for (var i = 0; i < els.length; i++) {
        var key = els[i].getAttribute('data-fb-text');
        if (Object.prototype.hasOwnProperty.call(map, key) && map[key] !== '') {
          els[i].innerHTML = map[key];
        }
      }
      if (map.site_favicon) {
        var links = document.querySelectorAll('link[rel="icon"],link[rel="shortcut icon"]');
        if (links.length) {
          for (var j = 0; j < links.length; j++) links[j].setAttribute('href', map.site_favicon);
        } else {
          var link = document.createElement('link');
          link.rel = 'icon';
          link.href = map.site_favicon;
          document.head.appendChild(link);
        }
      }
    });
  };

  /* 主题内容配置（后台「页面内容」面板写入 plugin 表；未安装时使用内置默认） */
  FB.getConfig = function () {
    if (FB._configPromise) return FB._configPromise;
    FB._configPromise = FB.http.get('/console/v1/fubiyun/config', { timeout: 5000 }).then(function (res) {
      if (res.data && res.data.status === 200 && res.data.data) {
        FB.config = res.data.data;
      } else {
        FB.config = {};
      }
      return FB.config;
    }).catch(function () {
      FB.config = {};
      return FB.config;
    });
    return FB._configPromise;
  };

  FB.getAccount = function () {
    return FB.http.get('/console/v1/account').then(function (res) {
      return (res.data && res.data.status === 200) ? (res.data.data && res.data.data.account) : null;
    }).catch(function () { return null; });
  };

  FB.getCertification = function () {
    return FB.http.get('/console/v1/certification/info').then(function (res) {
      return (res.data && res.data.status === 200) ? !!(res.data.data && res.data.data.is_certification) : null;
    }).catch(function () { return null; });
  };

  /* 品牌图：官网 Logo 未设置时回落系统默认 Logo */
  FB.fillLogo = function () {
    var imgs = document.querySelectorAll('.fb-logo img');
    FB.getCommon().then(function (data) {
      var t = document.querySelector('.fb-logo-text');
      if (t && data.website_name) t.textContent = data.website_name;
      var logo = data.official_website_logo || data.system_logo || '';
      if (logo) {
        for (var i = 0; i < imgs.length; i++) {
          imgs[i].src = logo;
          imgs[i].style.display = '';
        }
        if (t) t.style.display = 'none';
      } else {
        for (var j = 0; j < imgs.length; j++) imgs[j].style.display = 'none';
        if (t) t.style.display = 'inline';
      }
    });
  };

  /* ---------- fallback nav（后台未配置导航时） ---------- */
  FB.FALLBACK_NAV = []; // 导航项由控制台「前台内容-导航管理」统一维护，不再写死

  /* 头像底色（按用户名稳定生成） */
  FB.avatarColor = function (name) {
    var hues = [218, 226, 244, 262, 199, 158, 174, 28];
    var n = 0;
    for (var i = 0; i < (name || '').length; i++) n = (n + name.charCodeAt(i)) % 997;
    return 'hsl(' + hues[n % hues.length] + ', 82%, 58%)';
  };

  /* ---------- header vue app ---------- */
  function initHeader() {
    var el = document.getElementById('fbHeader');
    if (!el || !window.Vue) return;

    if (window.Vuesax) Vue.use(Vuesax);

    var rawNav = (window.FB_NAV && window.FB_NAV.length) ? window.FB_NAV : FB.FALLBACK_NAV;
    var current = location.pathname.split('/').pop() || 'index.html';

    var app = new Vue({
      el: el,
      data: {
        collapsed: false,
        navItems: FB.parseNav(rawNav),
        openIndex: -1,
        megaCat: 0,
        drawer: false,
        drawerGroup: -1,
        langOpen: false,
        logged: false,
        username: '',
        firstName: '',
        avatarBg: '#2769ff',
        certified: null,
        userMenu: false
      },
      computed: {
        consoleUrl: function () { return this.logged ? '/home.htm' : '/login.htm'; }
      },
      methods: {
        hasChildren: function (item) {
          return !!(item.children && item.children.length);
        },
        hoverNav: function (item, i) {
          this.megaCat = 0;
          this.openIndex = this.hasChildren(item) ? i : -1;
        },
        leaveNav: function () {
          this.openIndex = -1;
        },
        isActive: function (item) {
          if (!item.file_address) return false;
          var target = String(item.file_address).split('/').pop();
          return target === current || (current === 'index.html' && target === '');
        },
        navClick: function (item, i, e) {
          if (!item.productMenu && String(item.file_address || '').indexOf('product-menu') === -1) return;
          e.preventDefault();
          this.megaCat = 0;
          this.openIndex = i;
        },
        /* 产品中心下拉：当前选中的一级分组、以及它下面的二级分组 */
        megaActive: function (item) {
          var list = (item && item.children) || [];
          return list[this.megaCat] || list[0] || null;
        },
        megaCards: function (item) {
          var cat = this.megaActive(item);
          return (cat && cat.children) || [];
        },
        /* 分组名前缀直接在分组名里维护（如「活动 | 新客专享专区」），
           这里按第一个「|」拆开，用于分色显示；没写竖线就整串当名称 */
        groupParts: function (item) {
          var s = String((item && (item._name || item.name)) || '');
          var i = s.indexOf('|');
          if (i === -1) return { p: '', n: s };
          return { p: s.slice(0, i).trim(), n: s.slice(i + 1).trim() };
        },
        toggleGroup: function (i) { this.drawerGroup = this.drawerGroup === i ? -1 : i; },
        /* 抽屉项：有子级则展开，否则跳转 */
        drawerNav: function (item, i) {
          if (this.hasChildren(item)) { this.toggleGroup(i); return; }
          if (item.file_address) location.href = item.file_address;
        },
        toggleUserMenu: function () { this.userMenu = !this.userMenu; },
        setLang: function (lang) {
          document.cookie = 'think_lang=' + lang + ';path=/';
          location.reload();
        },
        login: function () { FB.go('/login.htm'); },
        regist: function () { FB.go('/regist.htm'); },
        account: function () { location.href = '/account.htm'; },
        finance: function () { location.href = '/finance.htm'; },
        cart: function () { location.href = '/cart/shoppingCar.htm'; },
        ticket: function () { location.href = '/plugin/27/ticket.htm'; },
        logout: function () {
          localStorage.removeItem('jwt');
          sessionStorage.removeItem('fb_account');
          location.reload();
        }
      },
      mounted: function () {
        var self = this;

        /* 产品中心：拉取魔方产品一二级分组，填充 mega 下拉 */
        this.navItems.forEach(function (item) {
          if ((item.file_address || '').indexOf('product-menu') === -1) return;
          item.productMenu = true;
          FB.loadProductGroups().then(function (children) {
            if (!children.length) return;
            FB.parseNav(children);
            self.$set(item, 'children', children);
          });
        });

        window.addEventListener('scroll', function () {
          el.classList.toggle('is-scrolled', window.scrollY > 10);
        }, { passive: true });
        document.addEventListener('click', function (e) {
          if (!el.contains(e.target)) { self.userMenu = false; self.langOpen = false; }
        });
        var topBtn = document.querySelector('[data-fb-top]');
        if (topBtn) topBtn.addEventListener('click', function () {
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        if (localStorage.jwt) {
          FB.getAccount().then(function (acc) {
            if (acc) {
              self.logged = true;
              self.username = acc.username;
              self.firstName = /^[a-zA-Z]+$/.test(acc.username.substring(0, 1))
                ? acc.username.substring(0, 1).toUpperCase()
                : acc.username.substring(0, 1);
              self.avatarBg = FB.avatarColor(acc.username);
              sessionStorage.fb_account = JSON.stringify(acc);
            } else {
              localStorage.removeItem('jwt');
            }
          });
          FB.getCertification().then(function (ok) { self.certified = ok; });
        }
      }
    });
  }

  /* ---------- footer / floaters behaviors ---------- */
  function initFooter() {
    var linkTerms = document.getElementById('terms_service_url');
    var linkPrivacy = document.getElementById('terms_privacy_url');
    var needFill = document.getElementById('enterprise_fill');

    FB.getCommon().then(function (data) {
      if (linkTerms) linkTerms.href = data.terms_service_url || 'javascript:;';
      if (linkPrivacy) linkPrivacy.href = data.terms_privacy_url || 'javascript:;';
      if (needFill) {
        needFill.innerHTML =
          '<div class="row"><b>企业名称：</b>' + (data.enterprise_name || '-') + '</div>' +
          '<div class="row"><b>联系电话：</b>' + (data.enterprise_telephone || '-') + '</div>' +
          '<div class="row"><b>联系邮箱：</b>' + (data.enterprise_mailbox || '-') + '</div>' +
          (data.enterprise_qrcode ? '<div class="qr"><img src="' + data.enterprise_qrcode + '" alt="qr"></div>' : '');
      }
      var tel = document.querySelectorAll('.fb-contact-tel');
      for (var i = 0; i < tel.length; i++) tel[i].textContent = data.enterprise_telephone || '';
      /* 悬浮客服钮：后台配置了二维码则直接打开 */
      var lsBtn = document.querySelector('.fb-float-btn--service[data-server-url]');
      if (lsBtn && data.enterprise_qrcode) lsBtn.setAttribute('data-server-url', data.enterprise_qrcode);
    });

    /* 在线客服 / 礼包 弹层与跳转 */
    document.addEventListener('click', function (e) {
      var gift = e.target.closest ? e.target.closest('[data-fb-gift]') : null;
      if (gift) {
        var giftLink = (FB.config && FB.config.gift_url) || '/activities.html';
        if (giftLink && giftLink !== 'javascript:;') location.href = giftLink;
        return;
      }
      var item = e.target.closest ? e.target.closest('[data-server-url]') : null;
      if (item) {
        /* 主题配置优先，其次系统「官网设置」的客服二维码 */
        var url = (FB.config && FB.config.service_url) || item.getAttribute('data-server-url');
        if (url) window.open(url);
      }
    });
  }

  /* ---------- boot ---------- */
  function boot() {
    initHeader();
    initFooter();
    FB.fillLogo();
    FB.applySiteText();
    FB.getConfig();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window, document);
