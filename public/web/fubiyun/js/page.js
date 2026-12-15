/* =============================================================
 * Fubiyun — inner pages (about / contact / document / result)
 * ============================================================= */
(function () {
  'use strict';
  if (!window.Vue) return;
  Vue.use(Vuesax);

  function q(id) { return document.getElementById(id); }

  /* 联系我们：企业信息填充 + 方案咨询表单 */
  function initContact() {
    var el = q('fbContactApp');
    if (!el) return;
    new Vue({
      el: el,
      data: {
        enterprise_name: '',
        telephone: '',
        mailbox: '',
        qrcode: '',
        address: '',
        form: {
          contact: '',
          company: '',
          phone: '',
          email: '',
          type: '售前咨询',
          matter: ''
        },
        submitting: false,
        submitted: false,
        errorMsg: ''
      },
      mounted: function () {
        var self = this;
        Promise.all([FB.getCommon(), FB.getSiteText()]).then(function (res) {
          var d = res[0] || {};
          var text = res[1] || {};
          self.enterprise_name = d.enterprise_name || '';
          self.telephone = d.enterprise_telephone || '';
          self.mailbox = d.enterprise_mailbox || '';
          self.qrcode = d.enterprise_qrcode || '';
          self.address = text.contact_address || d.enterprise_address || '';
        });
      },
      methods: {
        submitConsult: function () {
          var self = this;
          var f = self.form;
          self.errorMsg = '';
          if (!f.contact) { self.errorMsg = '请填写您的姓名'; return; }
          if (!f.phone && !f.email) { self.errorMsg = '请填写手机号码或电子邮箱，方便我们与您联系'; return; }
          if (f.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email)) { self.errorMsg = '电子邮箱格式不正确'; return; }
          if (!f.matter) { self.errorMsg = '请填写咨询内容'; return; }
          if (f.matter.length > 1000) { self.errorMsg = '咨询内容不能超过 1000 个字'; return; }
          self.submitting = true;
          FB.http.post('/console/v1/consult', {
            contact: f.contact,
            company: f.company,
            phone: f.phone,
            email: f.email,
            matter: '【' + f.type + '】' + f.matter
          }).then(function (res) {
            self.submitting = false;
            if (res.data && res.data.status === 200) {
              self.submitted = true;
            } else {
              var msg = res.data && res.data.msg;
              self.errorMsg = (typeof msg === 'string' && msg) ? msg : '提交失败，请检查填写内容后重试';
            }
          }).catch(function () {
            self.submitting = false;
            self.errorMsg = '网络异常，请稍后重试';
          });
        },
        resetForm: function () {
          this.form = { contact: '', company: '', phone: '', email: '', type: '售前咨询', matter: '' };
          this.submitted = false;
          this.errorMsg = '';
        }
      }
    });
  }

  /* 文档中心 */
  function initDocument() {
    var el = q('fbDocumentApp');
    if (!el) return;
    new Vue({
      el: el,
      data: { groups: [], loading: true },
      methods: {
        docLink: function (h) { return '/plugin/26/helpTotal.htm?id=' + h.id; }
      },
      mounted: function () {
        var self = this;
        FB.http.get('/console/v1/help').then(function (res) {
          if (res.data.status === 200) self.groups = res.data.data.list || [];
          self.loading = false;
        }).catch(function () { self.loading = false; });
      }
    });
  }

  /* 文档搜索结果 */
  function initDocResult() {
    var el = q('fbDocResult');
    if (!el) return;
    var kw = '';
    location.search.replace(/^\?/, '').split('&').forEach(function (kv) {
      var p = kv.split('=');
      if (p[0] === 'search') kw = decodeURIComponent(p[1] || '');
    });
    new Vue({
      el: el,
      data: { keywords: kw, items: [], loading: true },
      mounted: function () {
        var self = this;
        if (!self.keywords) { self.loading = false; return; }
        FB.http.get('/console/v1/help', { params: { keywords: self.keywords } }).then(function (res) {
          if (res.data.status === 200) self.items = res.data.data.list || [];
          self.loading = false;
        }).catch(function () { self.loading = false; });
      }
    });
  }

  /* 文档搜索框跳转 */
  function initSearch() {
    var box = document.getElementById('fbDocSearch');
    if (!box) return;
    var input = box.querySelector('input');
    var btn = box.querySelector('.fb-btn');
    function go() {
      var v = (input.value || '').trim();
      if (v) location.href = '/document-result.html?search=' + encodeURIComponent(v);
    }
    btn.addEventListener('click', go);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') go(); });
  }

  function boot() {
    initContact();
    initDocument();
    initDocResult();
    initSearch();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
