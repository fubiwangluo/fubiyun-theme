/* Fubiyun — 页脚兜底数据 + 占位值清理
 *
 * 两件事：
 * 1) 服务端没渲染出数据时（$data.config 缺失），用 /console/v1/common 的公共配置补齐；
 * 2) 后台还没填的占位值（形如「ICP信息:XXXXXXX」）一律不展示，
 *    免得访客在页脚看到一串 X。后台填了真值就会自动出现。
 */
(function () {
  'use strict';
  if (!window.FB) return;

  /* 空值 / 占位值（含连续 3 个以上 x）视为未填写 */
  function real(v) {
    var s = v == null ? '' : String(v).trim();
    if (!s) return '';
    if (/x{3,}/i.test(s)) return '';
    return s;
  }

  function esc(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /* 清理服务端已经渲染出来的占位内容 */
  function pruneServerRendered() {
    var rows = document.querySelectorAll('.fb-footer-contact .row');
    Array.prototype.forEach.call(rows, function (row) {
      var span = row.querySelector('span');
      if (span && !real(span.textContent)) row.style.display = 'none';
    });

    var bar = document.querySelector('.fb-footer-record');
    if (!bar) return;
    var nodes = bar.querySelectorAll('.rec-left > *, .rec-right');
    var visible = 0;
    Array.prototype.forEach.call(nodes, function (el) {
      if (real(el.textContent)) {
        visible++;
      } else {
        el.style.display = 'none';
      }
    });
    /* 整条都是占位值就整条隐藏，别留一条空黑条 */
    if (!visible) bar.style.display = 'none';
  }

  FB.getCommon().then(function (data) {
    if (!data) return;

    /* 友情链接回落 */
    var linkBox = document.getElementById('footerLink');
    if (linkBox && data.friendly_link && data.friendly_link.length) {
      linkBox.style.display = 'block';
      data.friendly_link.forEach(function (item) {
        var a = document.createElement('a');
        a.href = item.url;
        a.target = '_blank';
        a.rel = 'nofollow';
        a.textContent = item.name;
        linkBox.appendChild(a);
      });
    }

    /* 联系方式回落 */
    var fill = document.getElementById('enterprise_fill');
    if (fill) {
      var rows = [
        ['企业名称', real(data.enterprise_name)],
        ['联系电话', real(data.enterprise_telephone)],
        ['联系邮箱', real(data.enterprise_mailbox)]
      ].filter(function (r) {
        return r[1];
      });
      fill.innerHTML = rows
        .map(function (r) {
          return '<div class="row"><b>' + r[0] + '</b><span>' + esc(r[1]) + '</span></div>';
        })
        .join('');
      if (real(data.enterprise_qrcode)) {
        fill.insertAdjacentHTML(
          'afterend',
          '<div class="qr"><img src="' + esc(data.enterprise_qrcode) + '" alt="二维码"></div>'
        );
      }
    }

    /* 备案 / 版权回落 */
    var record = document.getElementById('footerRecord');
    if (record) {
      var icp = real(data.icp_info);
      var police = real(data.public_security_network_preparation);
      var telecom = real(data.telecom_appreciation);
      record.innerHTML =
        (icp
          ? '<a href="' +
            esc(data.icp_info_link || 'javascript:;') +
            '" target="_blank" rel="nofollow">' +
            esc(icp) +
            '</a>'
          : '') +
        (police
          ? '<a href="' +
            esc(data.public_security_network_preparation_link || 'javascript:;') +
            '" target="_blank" rel="nofollow">' +
            esc(police) +
            '</a>'
          : '') +
        (telecom ? '<span>' + esc(telecom) + '</span>' : '');
    }
    var copyright = document.getElementById('copyright_info');
    if (copyright) copyright.textContent = real(data.copyright_info);

    pruneServerRendered();
  });

  /* 服务端已渲染的情况也要过一次清理 */
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', pruneServerRendered);
  } else {
    pruneServerRendered();
  }
})();
