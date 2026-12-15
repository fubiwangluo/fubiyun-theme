# Fubiyun 官网主题

Fubiyun 是面向智简魔方（ZJMF）的官网门户主题，采用轻量、克制的编辑排版风格，包含首页、新闻、公告、关于我们、联系我们、文档中心、解决方案等页面，并提供配套的独立管理控制台与插件。

完整安装、配置和开发说明请查看仓库根目录的 `README.md` 和 `docs/`。

## 目录

- `index.html`：官网首页
- `news.html` / `news-details.html`：新闻（`news.html?type=分类ID` 页内筛选分类；`news-classify.html` 仅保留旧链接跳转）
- `announce.html` / `announce-details.html`：公告
- `about.html`：关于我们
- `contact.html`：联系我们
- `document.html` / `document-result.html`：帮助文档
- `solution.html`：解决方案
- `public/header.html`、`public/footer.html`：公共头尾
- `common/`、`css/`、`js/`：公共样式与脚本
- `assets/`：图标与插画资源
- `controller/`：ZJMF 主题插件与后台配置
- `Library/`：Vue、Axios、Swiper、Vuesax 本地依赖

## 许可

MIT License，详见仓库根目录 `LICENSE`。
