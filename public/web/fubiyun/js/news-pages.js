/* =============================================================
 * Fubiyun — news & announcement pages
 * mounts whichever app exists on the current page
 * ============================================================= */
(function () {
  'use strict';
  if (!window.Vue) return;
  Vue.use(Vuesax);

  function q(id) { return document.getElementById(id); }
  function urlParam(name) {
    var m = location.search.match(new RegExp('[?&]' + name + '=([^&]+)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  /* news 列表（首页式布局：头条 + 列表 + 分类区块） */
  function newsIndex() {
    var el = q('fbNewsIndex');
    if (!el) return;
    new Vue({
      el: el,
      data: { feature: null, list: [], sections: [], types: [], loading: true },
      methods: {
        time: function (t) { return FB.formatTime(t); }
      },
      mounted: function () {
        var self = this;
        FB.http.get('/console/v1/news/type').then(function (res) {
          var types = (res.data.status === 200 && res.data.data.list) || [];
          self.types = types;
          if (!types.length) { self.loading = false; return; }
          var jobs = types.map(function (t, idx) {
            return FB.http.get('/console/v1/news', {
              params: { addon_idcsmart_news_type_id: t.id, page: 1, limit: idx === 0 ? 6 : 3 }
            }).then(function (r) {
              var list = (r.data.status === 200 && r.data.data.list) || [];
              list.forEach(function (item) { item._type = t.name; });
              return { type: t, list: list };
            });
          });
          Promise.all(jobs).then(function (groups) {
            var first = groups[0] || { list: [] };
            self.feature = first.list[0] || null;
            self.list = first.list.slice(1).sort(function (a, b) { return b.create_time - a.create_time; });
            self.sections = groups.slice(1).filter(function (g) { return g.list.length; }).map(function (g) {
              g.list = g.list.slice().sort(function (a, b) { return b.create_time - a.create_time; });
              return g;
            });
            self.loading = false;
          });
        }).catch(function () { self.loading = false; });
      }
    });
  }

  /* 新闻详情 */
  function newsDetail() {
    var el = q('fbNewsDetail');
    if (!el) return;
    new Vue({
      el: el,
      data: { news: null, related: [], loading: true },
      methods: { time: function (t) { return FB.formatTime(t); } },
      mounted: function () {
        var self = this;
        var id = urlParam('id');
        if (!id) { self.loading = false; return; }
        FB.http.get('/console/v1/news/' + id).then(function (res) {
          if (res.data.status === 200) self.news = (res.data.data && res.data.data.news) || {};
          document.title = (self.news.title || '新闻详情') + '-Fubiyun';
          return FB.http.get('/console/v1/news', { params: { page: 1, limit: 6 } });
        }).then(function (res) {
          if (res && res.data.status === 200) {
            self.related = (res.data.data.list || []).filter(function (n) { return String(n.id) !== String(id); }).slice(0, 5);
          }
          self.loading = false;
        }).catch(function () { self.loading = false; });
      }
    });
  }

  /* 公告列表（分类筛选 + 分页） */
  function announceList() {
    var el = q('fbAnnounceList');
    if (!el) return;
    new Vue({
      el: el,
      data: { types: [], active: '', items: [], count: 0, page: 1, limit: 10, loading: true },
      computed: {
        totalPages: function () { return Math.max(1, Math.ceil(this.count / this.limit)); },
        pages: function () {
          var arr = [], s = Math.max(1, this.page - 2), e = Math.min(this.totalPages, s + 4);
          for (var i = s; i <= e; i++) arr.push(i);
          return arr;
        }
      },
      methods: {
        time: function (t) { return FB.formatTime(t); },
        day: function (t) {
          var d = new Date(t * 1000);
          return d.getDate() < 10 ? '0' + d.getDate() : '' + d.getDate();
        },
        month: function (t) {
          var d = new Date(t * 1000);
          return (d.getMonth() + 1) + '月';
        },
        pickType: function (id) {
          this.active = id;
          this.page = 1;
          this.fetch();
        },
        go: function (p) {
          if (p < 1 || p > this.totalPages || p === this.page) return;
          this.page = p;
          this.fetch();
        },
        fetch: function () {
          var self = this;
          self.loading = true;
          var params = { page: self.page, limit: self.limit };
          if (self.active !== '') params.addon_idcsmart_announcement_type_id = self.active;
          FB.http.get('/console/v1/announcement', { params: params }).then(function (res) {
            if (res.data.status === 200) {
              self.items = (res.data.data.list || []).slice().sort(function (a, b) { return b.create_time - a.create_time; });
              self.count = res.data.data.count || 0;
            }
            self.loading = false;
          }).catch(function () { self.loading = false; });
        }
      },
      mounted: function () {
        var self = this;
        FB.http.get('/console/v1/announcement/type').then(function (res) {
          if (res.data.status === 200) self.types = res.data.data.list || [];
          self.fetch();
        }).catch(function () { self.fetch(); });
      }
    });
  }

  /* 公告详情 */
  function announceDetail() {
    var el = q('fbAnnounceDetail');
    if (!el) return;
    new Vue({
      el: el,
      data: { item: null, loading: true },
      methods: { time: function (t) { return FB.formatTime(t); } },
      mounted: function () {
        var self = this;
        var id = urlParam('id');
        if (!id) { self.loading = false; return; }
        FB.http.get('/console/v1/announcement/' + id).then(function (res) {
          if (res.data.status === 200) self.item = (res.data.data && res.data.data.announcement) || {};
          document.title = (self.item.title || '公告详情') + '-Fubiyun';
          self.loading = false;
        }).catch(function () { self.loading = false; });
      }
    });
  }

  /* 新闻分类页（筛选 + 分页） */
  function newsClassify() {
    var el = q('fbNewsClassify');
    if (!el) return;
    var initId = urlParam('id');
    new Vue({
      el: el,
      data: { types: [], active: initId || '', title: urlParam('title') || '全部资讯', items: [], count: 0, page: 1, limit: 10, loading: true },
      computed: {
        totalPages: function () { return Math.max(1, Math.ceil(this.count / this.limit)); },
        pages: function () {
          var arr = [], s = Math.max(1, this.page - 2), e = Math.min(this.totalPages, s + 4);
          for (var i = s; i <= e; i++) arr.push(i);
          return arr;
        }
      },
      methods: {
        time: function (t) { return FB.formatTime(t); },
        pickType: function (t) {
          this.active = t ? t.id : '';
          this.title = t ? t.name : '全部资讯';
          this.page = 1;
          this.fetch();
        },
        go: function (p) {
          if (p < 1 || p > this.totalPages || p === this.page) return;
          this.page = p;
          this.fetch();
        },
        fetch: function () {
          var self = this;
          self.loading = true;
          var params = { page: self.page, limit: self.limit };
          if (self.active !== '') params.addon_idcsmart_news_type_id = self.active;
          FB.http.get('/console/v1/news', { params: params }).then(function (res) {
            if (res.data.status === 200) {
              self.items = res.data.data.list || [];
              self.count = res.data.data.count || 0;
            }
            self.loading = false;
          }).catch(function () { self.loading = false; });
        }
      },
      mounted: function () {
        var self = this;
        FB.http.get('/console/v1/news/type').then(function (res) {
          if (res.data.status === 200) self.types = res.data.data.list || [];
          self.fetch();
        }).catch(function () { self.fetch(); });
      }
    });
  }

  function boot() {
    newsIndex();
    newsDetail();
    announceList();
    announceDetail();
    newsClassify();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
