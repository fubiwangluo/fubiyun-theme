# Fubiyun 主题与独立控制台说明文档

> 适用站点：智简魔方 ZJMF 10.7.x  
> 当前站点目录：`/path/to/zjmf`  
> 官网地址：`https://your-domain.com/`  
> 独立控制台：`https://your-domain.com/fubiyun/`  
> 最后整理：2026-12-15

---

## 1. 总览

Fubiyun 由 6 个部分组成：

| 组成 | 目录 | 配置项 |
|---|---|---|
| 官网主题 | `public/web/fubiyun` | `web_theme = fubiyun` |
| 会员中心首页模板 | `public/home/template/pc/fubiyun` | `home_theme = fubiyun` |
| 会员中心通用模板 | `public/clientarea/template/pc/fubiyun` | `clientarea_theme = fubiyun` |
| 产品中心 / 购物车模板 | `public/cart/template/pc/fubiyun` | `cart_theme = fubiyun` |
| Fubiyun 独立控制台前端 | `public/fubiyun` | 访问路径 `/fubiyun/` |
| 控制台后端插件 | `public/plugins/addon/fubi_console` | addon 插件 `FubiConsole` |

另外：

```text
public/upload/    上传的 Logo、Favicon、轮播图、新闻封面、证书等图片
```

当前数据库主题配置：

```sql
SELECT setting, value
FROM idcsmart_configuration
WHERE setting IN ('web_theme','home_theme','clientarea_theme','cart_theme');
```

当前值：

```text
web_theme         = fubiyun
home_theme        = fubiyun
clientarea_theme  = fubiyun
cart_theme        = fubiyun
```

---

## 2. 目录结构

### 2.1 官网主题

```text
/path/to/zjmf/public/web/fubiyun/
```

主要文件：

```text
index.html                  官网首页
news.html                   新闻列表
news-details.html           新闻详情
news-classify.html          新闻分类（旧链接跳转到 news.html?type=分类ID）
about.html                  关于我们
announce.html               公告列表
announce-details.html       公告详情
contact.html                联系我们
solution.html               解决方案
document.html               文档中心
document-result.html        文档搜索结果
header.html                 页面头部资源
footer.html                 页面底部资源
public/header.html          官网顶部导航 + 移动端菜单
public/footer.html          官网页脚
theme.config                主题配置（config-parent-theme: default）
favicon.ico                 官网默认 favicon

common/
  fb-common.js              公共逻辑：导航、产品分组下拉、Logo、Favicon、页面文案
  fb-common.css
  fb-header.css
  fb-footer.css
  fb-mobile-nav.css
  fb-mobile-nav.js
  reset.css

css/
  journal.css               新闻 / 公告 / 关于 / 联系 / 详情页样式
  home-v2.css               首页轮播、六宫格
  home-rack.css             首页机房漫游区域
  news.css                  新闻分类页样式
  page.css                  文档 / 解决方案等页面样式

js/
  fb-sections.js            页面 SEO 应用
  home-v2.js                首页轮播等交互
  home-rack.js              机房漫游 + 首页公告弹窗
  news-pages.js             新闻 / 公告列表和详情
  page.js                   联系我们表单、地址
  fb-page-foot.js           页脚辅助脚本

controller/
  Fubiyun.php               主题插件控制器
  hooks.php                 主题钩子（后台主题设置页、/console/v1/fubiyun/config）
  controller/ContentController.php
  template/admin/content.html

assets/
  news/*.svg                新闻默认封面
  grid-icons/*.svg          六宫格图标
  img/partner/*.svg         合作伙伴 Logo（数据库配置引用）
  font/iconfont.*           字体图标

Library/
  vue / axios / vuesax / swiper 等前端库
```

### 2.2 会员中心首页模板

```text
/path/to/zjmf/public/home/template/pc/fubiyun/
```

```text
home.php                    会员中心首页 /home.htm
js/home.js                  首页逻辑
api/home.js
api/finance.js
css/home.css
```

如果缺少此目录，`/home.htm` 会回落到系统默认会员中心首页。

### 2.3 会员中心通用模板

```text
/path/to/zjmf/public/clientarea/template/pc/fubiyun/
```

主要文件：

```text
header.php                  会员中心公共头部
footer.php                  会员中心公共底部
template.php                通用会员中心模板
login.php                   登录页
regist.php                  注册页
forget.php                  忘记密码页
oauth.php                   授权页
transfer.php                跳转页
account.php                 账户信息
finance.php                 财务 / 订单
product.php / product_list.php
productList.php
security.php / security_log.php
orderDetail.php
404.php / networkErro.php / noPermissions.php

api/
  common.js                 公共配置接口；合并全站 Logo、Favicon
  account.js
  finance.js
  product.js
  ...

components/
  asideMenu/asideMenu.js    会员中心左侧栏 Logo
  topMenu/topMenu.js        移动端抽屉 Logo
  ... 其他组件

js/
  login.js / regist.js / forget.js
  transfer.js               跳转页 Logo
  fb-liquid-glass.js        液态玻璃效果
  ... 其他页面脚本

css/
  login.css                 登录 / 注册 / 忘记密码样式
  fb-center.css             会员中心主样式
  fb-center-last.css        会员中心覆盖样式
  ...

theme/index.js
utils/
lang/
img/
```

### 2.4 产品中心 / 购物车模板

```text
/path/to/zjmf/public/cart/template/pc/fubiyun/
```

```text
goodsList.php               产品中心 / 商品列表
goods.php                   商品详情 / 订购
goods_iframe.php            商品内嵌页
shoppingCar.php             购物车
settlement.php              结算页

js/
  goodsList.js
  goods.js
  shoppingCar.js
  settlement.js

css/
  fb-skin.css
  goodsList.css
  goods.css
  goods_iframe.css
  shoppingCar.css
  settlement.css

api/
  goodsList.js
  product.js
  shopping.js

img/
theme.jpg
```

产品中心访问地址：

```text
/cart/goodsList.htm
```

如果缺少此目录，产品列表会使用系统默认购物车模板。

### 2.5 Fubiyun 独立控制台前端

```text
/path/to/zjmf/public/fubiyun/
```

```text
index.html                  控制台入口
bootstrap.php               返回控制台 API 入口（/fubiyun/api.php?__path=），不暴露后台目录
api.php                     独立控制台 API：直连站点数据库、校验管理员账号密码，不转发 ZJMF 后台接口
favicon.svg                 控制台图标
content.html                新闻 / 公告 / 首页公告管理
carousel.html               首页设置：轮播图 + 六宫格
settings.html               网站设置（Logo、Favicon、页脚、联系、关于、新闻、公告、资质荣誉）

assets/
  index.js                  控制台入口 JS
  router-Wt2KiKiJ.js        控制台路由与菜单
  nav-DXdt-WBo-v2.js        导航管理页面
  seo-iIrziopM-v2.js        SEO 设置页面
  ... 其他内置页面 chunk 和样式
```

说明：`assets/` 是构建后的前端文件，不是源码工程。

### 2.6 控制台后端插件

```text
/path/to/zjmf/public/plugins/addon/fubi_console/
```

```text
FubiConsole.php             插件定义
config.php                  插件配置
auth.php                    后台权限规则
route.php                   路由
lang/zh-cn.php              语言包

controller/
  AdminIndexController.php        后台：首页设置、网站设置、SEO、公告、资质荣誉
  AdminContentController.php      后台：新闻、公告
  clientarea/IndexController.php  前台公开接口：配置、轮播图、公告、网站文案、荣誉

logic/
  FubiConsoleLogic.php            表创建与业务逻辑
```

---

## 3. 独立控制台

### 3.1 入口与菜单

入口：

```text
https://your-domain.com/fubiyun/
```

登录后左侧「前台内容」下包含：

```text
首页设置
购物车提示
导航管理
公告管理
新闻与公告
网站设置
SEO 设置
```

说明：

- 原「主题管理」分组已合并进「前台内容」
- 「Banner 管理」已删除
- 「首页设置」页面不再显示首页模板选择卡片，直接进入轮播图和六宫格

### 3.2 首页设置

文件：`public/fubiyun/carousel.html`  
控制台路由：`#/content/home-v2`

功能：

- 轮播图：上传电脑端/手机端图片、标题、跳转链接、排序、显示/隐藏、删除
- 六宫格入口：1~6 号位置，上传小图标、标题、副标题、跳转链接、主题色、显示/隐藏
- 保存后写入 `fubi_carousel`、`fubi_home_grid`

### 3.3 网站设置

文件：`public/fubiyun/settings.html`  
控制台路由：`#/content/settings`

分类：

#### 基础设置

- 网站 Logo（全站通用）
- 网站 Favicon
- 网站名称
- 企业名称

Logo 规则：

- 只设置一次
- 自动同步到官网头部、移动端菜单、会员中心、登录/注册/忘记密码页、跳转页
- 未设置时统一回落到系统默认 Logo（`system_logo`）
- 登录、注册、忘记密码页不再使用写死的 SVG 图标
- 数据库字段：`idcsmart_configuration.official_website_logo`

Favicon 规则：

- 设置项：`site_favicon`，保存在 `fubi_site_text`
- 未设置时使用主题默认 favicon

#### 页脚设置

- ICP 备案号
- ICP 备案链接
- 公安网备号
- 公安网备链接
- 增值电信业务
- 版权信息

保存到 `idcsmart_configuration` 对应系统设置，官网页脚立即更新。

#### 联系我们

- 联系电话
- 联系邮箱
- 公司地址
- 企业微信二维码
- 页面标题
- 页面说明

说明：

- 电话、邮箱、二维码保存到系统配置，同时用于页脚和联系我们页面
- 公司地址、页面标题、页面说明保存到 `fubi_site_text`
- 公司地址在联系我们页面读取

#### 关于我们

- 封面标题
- 封面说明
- 「我们是谁」第一段
- 「我们是谁」第二段
- 值班室引语
- 资质与荣誉

资质与荣誉：

- 添加证书
- 上传证书图片
- 填写证书名称
- 显示/隐藏
- 上移/下移排序
- 删除
- 保存到 `fubi_honor`
- 前台显示在关于页「资质与荣誉」区域

#### 新闻动态

- 新闻页标题
- 新闻页说明

#### 公告页

- 公告页标题
- 公告页说明

页面文案保存到 `fubi_site_text`，前台通过 `data-fb-text` 和公开接口读取。

### 3.4 导航管理

原系统导航管理页面已扩展：

- 一级导航支持上移/下移排序
- 二级导航支持在所属一级导航内排序
- 产品中心可设置展示方式：
  - 下拉菜单：链接写入 `product-menu`，下拉内容自动读取「产品管理 → 产品分组」
  - 按钮跳转：填写跳转地址，默认 `/cart/goodsList.htm`
- 两级导航支持展开/折叠
- 导航数据保存到 `idcsmart_web_nav`

当前产品中心状态：

```text
id = 40
name = 产品中心
file_address = /cart/goodsList.htm
```

### 3.5 新闻与公告

文件：`public/fubiyun/content.html`  
控制台路由：`#/content/news`

包含：

- 新闻管理
- 公告管理
- 首页公告弹窗

新闻和公告数据来自系统插件表：

```text
idcsmart_addon_idcsmart_news
idcsmart_addon_idcsmart_news_type
idcsmart_addon_idcsmart_announcement
idcsmart_addon_idcsmart_announcement_type
```

首页公告保存到：

```text
fubi_home_notice
```

官网首页公告弹窗由：

```text
public/web/fubiyun/js/home-rack.js
```

读取 `/console/v1/fubi_console/notice` 显示。

### 3.6 SEO 设置

文件：`public/fubiyun/assets/seo-iIrziopM-v2.js`  
控制台路由：`#/content/seo`

当前只保留存在的页面：

```text
首页 (index.html)
新闻页 (news.html)
关于我们 (about.html)
```

已移除：

```text
云服务器 (cloud.html)
物理服务器 (dedicated.html)
```

SEO 数据保存到 `fubi_seo`，前台由：

```text
public/web/fubiyun/js/fb-sections.js
```

读取并修改页面 `title`、`keywords`、`description`。

---

## 4. 前端功能说明

### 4.1 官网

- 顶部导航、产品中心下拉、移动端抽屉
- 首页轮播图、六宫格、机房漫游区域
- 首页公告弹窗
- 新闻 / 公告 / 关于 / 联系 / 文档 / 解决方案页面
- 页面文案支持控制台覆盖
- SEO 支持控制台覆盖

### 4.2 会员中心

- 会员中心首页模板：`public/home/template/pc/fubiyun`
- 会员中心通用页面：`public/clientarea/template/pc/fubiyun`
- 登录 / 注册 / 忘记密码页优先显示全站 Logo
- 登录 / 注册 / 忘记密码页已移除硬编码 SVG Logo
- 未设置全站 Logo 时自动使用系统默认 Logo
- Favicon 同步到会员中心页面

### 4.3 产品中心

产品中心有两种进入方式：

```text
下拉菜单：导航链接为 product-menu
按钮跳转：导航链接为 /cart/goodsList.htm
```

下拉菜单代码：

```text
public/web/fubiyun/public/header.html
public/web/fubiyun/common/fb-common.js
public/web/fubiyun/common/fb-header.css
```

产品列表 / 购物车 / 结算页面模板：

```text
public/cart/template/pc/fubiyun/
```

产品分组管理：

```text
独立控制台 → 产品管理 → 产品分组
```

数据表：

```text
idcsmart_product_group
```

---

## 5. 后端接口

### 5.1 前台公开接口

```text
GET /console/v1/fubi_console/config
```

返回官网 SEO 配置（`fb-sections.js` 使用）。

```text
GET /console/v1/fubi_console/carousel
GET /console/v1/fubi_console/grid
GET /console/v1/fubi_console/notice
GET /console/v1/fubi_console/site_settings
GET /console/v1/fubi_console/honors
```

### 5.2 独立控制台接口（直连数据库）

浏览器端统一请求：

```text
/fubiyun/api.php?__path=/...
```

`public/fubiyun/api.php` 直接读取站点根目录 `config.php` 的数据库常量（`DATABASE_HOSTNAME`、`DATABASE_PORT`、`DATABASE_NAME`、`DATABASE_USERNAME`、`DATABASE_PASSWORD`），用 PDO 直接读写 MySQL，不调用 ZJMF 后台接口，也不读取 `DIR_ADMIN`。

登录：

```text
POST /login       校验 idcsmart_admin 账号密码（### + md5(md5(AUTHCODE . password))），返回签名令牌
GET  /login_info  当前管理员信息
```

主题与内容接口：

```text
GET  /fubi_console/config
GET/PUT   /fubi_console/carousel
GET/PUT   /fubi_console/grid
PUT       /fubi_console/seo
GET/POST  /fubi_console/notice
GET/POST  /fubi_console/site_settings
GET/POST  /fubi_console/honors
GET/POST/DELETE /fubi_console/content/:kind
GET  /fubi_console/content/:kind/detail
POST/DELETE /fubi_console/content/:kind/type
GET/PUT  /configuration/theme
```

导航、产品、订单、工单等（全部直接读写数据库）：

```text
GET/POST /web_nav            PUT/DELETE /web_nav/:id
PUT      /first_web_nav/order
PUT      /second_web_nav/order
GET/POST/PUT/DELETE /product/group...
GET      /product/group/first
GET      /product/group/second
PUT      /product/group/first/order/:id
PUT      /product/group/order/:id
GET/POST/PUT/DELETE /announcement...
GET      /announcement/type
GET/POST/PUT/DELETE /product...
GET/POST/PUT/DELETE /supplier...
GET      /order              GET /order/:id
PUT      /order/:id/notes    PUT /order/:id/status/paid
GET      /ticket             GET /ticket/:id
GET      /ticket/type        GET /ticket/status
PUT      /ticket/:id/receive PUT /ticket/:id/resolved
POST     /ticket/:id/reply
POST     /upload
```

除 `/login` 与 `/fubi_console/config` 外均需 `Authorization: Bearer <token>`。`bootstrap.php` 只返回 `apiBase: "/fubiyun/api.php?__path="`，不返回任何后台目录信息；浏览器也看不到真实后台路径。

说明：受限于「直连数据库」模式，独立控制台不再主动请求外部上游供应商接口（上游供应商实时商品拉取/同步返回空或提示），模块级高级设置仍需登录 ZJMF 后台。

---

## 6. 数据库

数据库名示例：`Fubi`

### 6.1 Fubiyun 自定义表

| 表 | 说明 |
|---|---|
| `fubi_carousel` | 首页轮播图 |
| `fubi_home_grid` | 首页六宫格入口 |
| `fubi_home_notice` | 首页公告弹窗 |
| `fubi_seo` | 页面 SEO |
| `fubi_site_text` | 页面文案、网站 Favicon |
| `fubi_honor` | 关于我们资质与荣誉 |

### 6.2 使用的系统表

| 表 | 说明 |
|---|---|
| `idcsmart_configuration` | 主题、Logo、电话、邮箱、备案、二维码等 |
| `idcsmart_web_nav` | 官网导航 |
| `idcsmart_product_group` | 产品分组 |
| `idcsmart_addon_idcsmart_news` | 新闻 |
| `idcsmart_addon_idcsmart_news_type` | 新闻分类 |
| `idcsmart_addon_idcsmart_announcement` | 公告 |
| `idcsmart_addon_idcsmart_announcement_type` | 公告分类 |
| `idcsmart_plugin` | `Fubiyun` 与 `FubiConsole` 插件记录 |

### 6.3 主题 / 网站设置项

```text
web_theme         官网主题
home_theme        会员中心首页模板
clientarea_theme  会员中心通用模板
cart_theme        产品中心 / 购物车模板
```

网站信息配置：

```text
official_website_logo
website_name
enterprise_name
enterprise_telephone
enterprise_mailbox
enterprise_qrcode
icp_info
icp_info_link
public_security_network_preparation
public_security_network_preparation_link
telecom_appreciation
copyright_info
```

---

## 7. 安装部署步骤

### 7.1 环境要求

- ZJMF 10.7.x
- PHP 7.4
- MySQL 5.7+
- Nginx，站点根目录指向 `public`
- PHP 扩展：`pdo_mysql`、`mbstring`、`curl`、`json`、`openssl`、`fileinfo`
- 系统插件：
  - `IdcsmartNews`
  - `IdcsmartAnnouncement`
  - `IdcsmartTicket`

### 7.2 复制文件

需要复制 6 个目录：

```bash
SITE=/path/to/zjmf

cp -a 源目录/web/fubiyun                       $SITE/public/web/
cp -a 源目录/home/template/pc/fubiyun           $SITE/public/home/template/pc/
cp -a 源目录/clientarea/template/pc/fubiyun     $SITE/public/clientarea/template/pc/
cp -a 源目录/cart/template/pc/fubiyun           $SITE/public/cart/template/pc/
cp -a 源目录/fubiyun                            $SITE/public/
cp -a 源目录/plugins/addon/fubi_console         $SITE/public/plugins/addon/
```

同时复制上传目录：

```bash
cp -a 源目录/upload $SITE/public/
```

### 7.3 设置权限

假设运行用户为 `www`：

```bash
chown -R www:www $SITE/public/web/fubiyun
chown -R www:www $SITE/public/home/template/pc/fubiyun
chown -R www:www $SITE/public/clientarea/template/pc/fubiyun
chown -R www:www $SITE/public/cart/template/pc/fubiyun
chown -R www:www $SITE/public/fubiyun
chown -R www:www $SITE/public/plugins/addon/fubi_console
chown -R www:www $SITE/public/upload
chown -R www:www $SITE/public/runtime
```

### 7.4 数据库

全新安装：

- 复制文件后到后台安装 `FubiConsole` 插件
- 插件 `install()` 会自动创建 6 张 `fubi_` 表并写入默认六宫格/公告

迁移当前数据：

导出并导入：

```text
fubi_carousel
fubi_home_grid
fubi_home_notice
fubi_seo
fubi_site_text
fubi_honor
```

需要迁移新闻和公告时再导入：

```text
idcsmart_addon_idcsmart_news
idcsmart_addon_idcsmart_news_type
idcsmart_addon_idcsmart_announcement
idcsmart_addon_idcsmart_announcement_type
```

### 7.5 设置主题配置

```sql
UPDATE idcsmart_configuration
SET value = 'fubiyun'
WHERE setting IN ('web_theme','home_theme','clientarea_theme','cart_theme');
```

### 7.6 安装插件

后台：

```text
应用 → 应用列表 → Fubiyun 控制台配置 → 安装 / 启用
```

对应插件：

```text
FubiConsole（addon）
Fubiyun（template）
```

说明：

- `FubiConsole` 提供 `fubi_*` 数据表与前台公开接口（`/console/v1/fubi_console/*`），因此会显示在后台「应用列表」里；独立控制台本身直连数据库，不依赖插件后台接口
- `Fubiyun` 是官网主题插件（template）
- 独立控制台前端 `/fubiyun/` 本身是静态 SPA，不在插件列表中

### 7.7 Nginx 配置

站点根目录：

```nginx
root /path/to/zjmf/public;
```

建议增加控制台不缓存规则：

```nginx
location = /product-menu {
    return 302 /cart/goodsList.htm;
}

location = /fubiyun/index.html {
    add_header Cache-Control "no-store, no-cache, must-revalidate";
}

location = /fubiyun/assets/index.js {
    add_header Cache-Control "no-store, no-cache, must-revalidate";
}

location ^~ /fubiyun/assets/ {
    add_header Cache-Control "no-store, no-cache, must-revalidate";
}

location ~* ^/fubiyun/.*\.html$ {
    add_header Cache-Control "no-store, no-cache, must-revalidate";
}

location = /fubiyun/ {
    add_header Cache-Control "no-store, no-cache, must-revalidate";
}

location / {
    if (!-e $request_filename) {
        rewrite ^(.*)$ /index.php?s=$1 last;
        break;
    }
}
```

执行：

```bash
nginx -t
nginx -s reload
```

### 7.8 初始化控制台

进入：

```text
/fubiyun/
```

依次检查：

1. 前台内容 → 导航管理
2. 前台内容 → 首页设置
3. 前台内容 → 网站设置
4. 前台内容 → 新闻与公告
5. 前台内容 → SEO 设置
6. 产品管理 → 产品分组

建议导航：

```text
首页        /index.html
产品中心    /cart/goodsList.htm 或 product-menu
新闻动态    /news.html
关于我们    /about.html
联系我们    /contact.html
```

### 7.9 清理缓存并验证

后台清理系统缓存，然后浏览器强制刷新。

验证：

```text
/               官网首页
/news.html      新闻列表
/about.html     关于我们
/contact.html   联系我们
/announce.html  公告列表
/login.htm      登录页
/regist.htm     注册页
/cart/goodsList.htm  产品中心
/home.htm       会员中心首页
/fubiyun/       独立控制台
```

---

## 8. 常见维护

### 8.1 修改 Logo / Favicon

控制台：

```text
前台内容 → 网站设置 → 基础设置
```

- 网站 Logo：全站统一 Logo
- 网站 Favicon：浏览器标签页图标

### 8.2 修改联系电话 / 邮箱 / 备案号 / 版权

控制台：

```text
前台内容 → 网站设置 → 联系我们 / 页脚设置
```

### 8.3 修改首页轮播图 / 六宫格

```text
前台内容 → 首页设置
```

### 8.4 修改导航

```text
前台内容 → 导航管理
```

- 支持上下排序
- 产品中心支持下拉菜单 / 按钮跳转切换

### 8.5 修改新闻 / 公告 / 首页公告

```text
前台内容 → 新闻与公告
```

### 8.6 修改 SEO

```text
前台内容 → SEO 设置
```

### 8.7 修改关于我们 / 资质荣誉

```text
前台内容 → 网站设置 → 关于我们
```

### 8.8 控制台页面不更新

- 清后台缓存
- 关闭整个控制台标签页重新打开
- 浏览器强制刷新 `Ctrl+F5`
- 确认 Nginx 已配置 `/fubiyun/` 不缓存

### 8.9 备份

建议定期备份：

```text
public/web/fubiyun
public/home/template/pc/fubiyun
public/clientarea/template/pc/fubiyun
public/cart/template/pc/fubiyun
public/fubiyun
public/plugins/addon/fubi_console
public/upload
数据库中的 fubi_* 表与系统配置
```

---

## 9. 已清理的旧内容

为避免残留，以下内容已删除或清理：

- 独立控制台「Banner 管理」入口及旧页面
- 独立控制台旧「主题管理」分组（已合并到前台内容）
- 首页模板选择卡片
- 独立控制台旧 `nav-DXdt-WBo.js`、`seo-iIrziopM.js`
- 旧 `content-news.js`、`section-CdmZ4Of9.js`、`banner-Dd3JhmbF.js`
- 旧首页板块开关表 `fubi_home_section` 及相关接口
- 旧产品菜单表 `fubi_product_menu` 及相关代码
- 插件内重复的旧导航接口
- `dedicated.html`、`css/product.css`、`js/product-page.js` 及页脚物理裸机兜底链接
- 主题内未使用的旧 CSS / JS / 旧首页 SVG 图片

说明：

- Fubiyun 的 `dedicated.html` 已删除
- 直接访问 `/dedicated.html` 会落到系统默认主题页面，不再是 Fubiyun 页面

---

## 10. 注意事项

1. 修改 `public/fubiyun/assets/` 是直接改构建后的文件，修改后需要清浏览器缓存。
2. 控制台修改网站设置后，前台刷新即可生效；部分内容通过公开接口实时读取。
3. 产品中心下拉内容来自 `产品管理 → 产品分组`，不要在别处重复维护分组。
4. 全站 Logo 只维护一处，未设置时自动回落系统默认 Logo。
5. `FubiConsole` 在后台「应用列表」显示属于插件机制，不是重复安装。
6. 迁移或升级前，先备份 6 个目录、`public/upload` 和数据库。
