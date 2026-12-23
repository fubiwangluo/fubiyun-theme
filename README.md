# Fubiyun 主题

Fubiyun 是一套面向 **智简魔方（ZJMF 10.7.x）** 的开源主题套件，整合官网主题、会员中心皮肤、产品中心 / 购物车模板与独立管理控制台，开箱即可获得统一、完整的品牌体验。

整体设计轻量克制，融合编辑排版与液态玻璃视觉语言：官网覆盖首页、新闻动态、公告、关于我们、联系我们、文档中心、解决方案等页面；会员中心与产品中心保持一致视觉；独立控制台支持首页轮播图、六宫格入口、网站设置、全站 Logo / Favicon、页脚备案、联系方式、资质荣誉、新闻公告弹窗与 SEO 等配置，并采用直连数据库的登录方式，部署简单、无需暴露魔方后台路径。

QQ：2682281633 qq群聊：1140283537

> 本项目不包含智简魔方（ZJMF）本体，仅包含主题、皮肤、控制台前端页面与配套插件。使用前请自行安装 ZJMF v10（开源版，允许商用与改版）。

![Fubiyun 官网主题预览](public/web/fubiyun/theme.jpg)

## 页面截图

### 官网页面

| 首页 | 新闻动态 | 新闻详情 |
|---|---|---|
| ![首页](docs/screenshots/home.jpg) | ![新闻动态](docs/screenshots/news.jpg) | ![新闻详情](docs/screenshots/news-detail.jpg) |
| **公告列表** | **公告详情** | **关于我们** |
| ![公告列表](docs/screenshots/announcement.jpg) | ![公告详情](docs/screenshots/announcement-detail.jpg) | ![关于我们](docs/screenshots/about.jpg) |
| **联系我们** | **文档中心** | **解决方案** |
| ![联系我们](docs/screenshots/contact.jpg) | ![文档中心](docs/screenshots/document.jpg) | ![解决方案](docs/screenshots/solution.jpg) |
| **移动端首页** |  |  |
| ![移动端首页](docs/screenshots/mobile-home.jpg) |  |  |

### 会员中心与产品中心

| 会员登录 | 会员注册 | 忘记密码 |
|---|---|---|
| ![会员登录](docs/screenshots/login.jpg) | ![会员注册](docs/screenshots/register.jpg) | ![忘记密码](docs/screenshots/forget.jpg) |
| **会员中心** | **产品中心** |  |
| ![会员中心](docs/screenshots/member-center.jpg) | ![产品中心](docs/screenshots/cart.jpg) |  |

### 独立管理控制台

| 控制台登录 | 控制中心 | 网站设置 |
|---|---|---|
| ![控制台登录](docs/screenshots/console-login.jpg) | ![控制中心](docs/screenshots/console-dashboard.jpg) | ![网站设置](docs/screenshots/console-settings.jpg) |
| **首页设置** | **新闻与公告** | **首页公告弹窗** |
| ![首页设置](docs/screenshots/console-home.jpg) | ![新闻与公告](docs/screenshots/console-news.jpg) | ![首页公告弹窗](docs/screenshots/console-notice.jpg) |

## 功能特性

### 官网主题 `public/web/fubiyun`

- 首页：轮播图 + 六宫格入口 + 机房漫游区块
- 新闻：列表、分类、详情
- 公告：列表、详情
- 关于我们：品牌介绍、服务保障、机房地图、资质与荣誉
- 联系我们：电话、邮箱、地址、企业微信二维码、咨询表单
- 文档中心、解决方案、搜索页
- 顶部导航 + 产品中心下拉菜单（数据来自系统产品分组）
- 移动端抽屉菜单
- 首页公告弹窗
- 页面 SEO 可配置
- 页面文案可配置
- 全站 Logo / Favicon 统一配置

### 会员中心皮肤 `public/clientarea/template/pc/fubiyun`

- 登录、注册、忘记密码、OAuth 授权页
- 会员中心首页 `public/home/template/pc/fubiyun`
- 账户、财务、订单、产品、安全、工单等页面
- 液态玻璃视觉：`css/fb-center-last.css` + `js/fb-liquid-glass.js`
- 全站统一 Logo / Favicon
- 登录、注册、忘记密码页 Logo 可由控制台统一配置

### 产品中心 / 购物车 `public/cart/template/pc/fubiyun`

- 商品列表 `/cart/goodsList.htm`
- 商品详情 / 订购页
- 购物车
- 结算页

### 独立管理控制台 `public/fubiyun`

- **首页设置**：轮播图、六宫格入口
- **网站设置**：基础设置（网站 Logo、Favicon、网站名称、企业名称）、页脚设置、联系我们、关于我们（含资质与荣誉）、新闻动态、公告页
- **导航管理**：支持一/二级导航排序，产品中心支持「下拉菜单 / 按钮跳转」
- **新闻与公告**：新闻、公告、首页公告弹窗
- **SEO 设置**：首页、新闻页、关于我们
- 控制台页面以 iframe 形式嵌入控制台框架，保持统一外壳
- **主题在线升级**：控制台自动检测 GitHub 最新版本，发现新版本时提示更新，并显示下载/解压/写入进度
- 首次安装或升级插件自动补齐默认导航、首页轮播图、六宫格图标、首页公告弹窗、新闻/公告分类与默认新闻/公告内容

### 后端插件 `public/plugins/addon/fubi_console`

- 插件名：`FubiConsole`
- 自动创建并维护 6 张 `fubi_*` 数据表
- 提供前台公开接口（`/console/v1/fubi_console/*`）与数据表；控制台直连数据库，不依赖插件后台接口

## 环境要求

- 智简魔方 ZJMF 10.7.x
- PHP 7.4
- MySQL 5.7+
- Nginx（站点根目录指向 `public`）
- PHP 扩展：`pdo_mysql`、`mbstring`、`curl`、`json`、`openssl`、`fileinfo`
- 建议安装的 ZJMF 官方插件：
  - `IdcsmartNews` 新闻中心
  - `IdcsmartAnnouncement` 公告中心
  - `IdcsmartTicket` 用户工单

## 目录结构

```text
fubiyun-theme/
├── LICENSE
├── README.md
├── NOTICE.md
├── docs/
│   ├── FUBIYUN_THEME.md          完整技术说明
│   └── screenshots/              页面与功能截图
├── sql/
│   └── fubi_console.sql          fubi_* 表结构与默认数据
└── public/                       对应 ZJMF 站点 public/ 目录
    ├── web/fubiyun/              官网主题
    ├── home/template/pc/fubiyun/ 会员中心首页模板
    ├── clientarea/template/pc/fubiyun/ 会员中心通用模板
    ├── cart/template/pc/fubiyun/ 产品中心 / 购物车模板
    ├── fubiyun/                  独立控制台前端
    └── plugins/addon/fubi_console/ 控制台后端插件
```

## 安装步骤

### 1. 复制文件

把仓库里的 `public/` 目录合并复制到 ZJMF 站点的 `public/` 目录下：

```bash
SITE=/path/to/zjmf

cp -a public/web/fubiyun                       $SITE/public/web/
cp -a public/home/template/pc/fubiyun           $SITE/public/home/template/pc/
cp -a public/clientarea/template/pc/fubiyun     $SITE/public/clientarea/template/pc/
cp -a public/cart/template/pc/fubiyun           $SITE/public/cart/template/pc/
cp -a public/fubiyun                            $SITE/public/
cp -a public/plugins/addon/fubi_console         $SITE/public/plugins/addon/
```

上传图片默认保存到：

```text
public/upload/common/default/
```

### 2. 设置权限

假设 PHP-FPM / Nginx 运行用户为 `www`：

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

### 3. 安装并启用插件

登录 ZJMF 后台：

**应用 → 应用列表 → Fubiyun 控制台配置 → 安装 / 启用**

插件安装时会自动创建以下数据表：

```text
fubi_carousel
fubi_home_grid
fubi_home_notice
fubi_seo
fubi_site_text
fubi_honor
```

也可以手动导入 `sql/fubi_console.sql`（已包含建表语句和默认数据）。

### 4. 启用主题

在后台主题设置中选择 `Fubiyun`，或直接修改数据库配置：

```sql
UPDATE idcsmart_configuration
SET value = 'fubiyun'
WHERE setting IN ('web_theme','home_theme','clientarea_theme','cart_theme');
```

对应关系：

| 配置项 | 作用 |
|---|---|
| `web_theme` | 官网主题 |
| `home_theme` | 会员中心首页模板 |
| `clientarea_theme` | 会员中心通用模板 |
| `cart_theme` | 产品中心 / 购物车模板 |

### 5. Nginx 配置

站点根目录指向 ZJMF 的 `public`，使用宝塔默认 Nginx 配置即可，无需额外添加规则。

### 6. 初始化控制台

独立控制台访问路径固定为：

```text
https://your-domain.com/fubiyun/
```

控制台不依赖 ZJMF 后台接口，也不暴露真实后台路径：

- 浏览器只请求 `/fubiyun/api.php?__path=...`
- `public/fubiyun/api.php` 直接读取站点根目录 `config.php` 中的数据库配置（`DATABASE_*`），通过 PDO 连接 MySQL
- 登录直接校验 `idcsmart_admin` 表中的管理员账号密码（使用与 ZJMF 相同的 `AUTHCODE` 哈希规则），签发带签名的令牌
- 主题、内容、导航、产品分组、订单、工单等数据统一由 `api.php` 直接读写数据库，不再转发 `/{DIR_ADMIN}/v1/...`
- `public/fubiyun/bootstrap.php` 只返回 `apiBase: "/fubiyun/api.php?__path="`
- 不需要知道或配置 `DIR_ADMIN`，每次重新安装 ZJMF、随机生成不同后台目录时无需修改任何主题配置，浏览器也看不到真实后台目录

> 说明：浏览器无法直接连接 MySQL，因此由同目录下的 `api.php` 作为极薄的 PHP + PDO 数据层（无框架、无后台转发）。要求 PHP 已安装 `pdo_mysql` 扩展，数据库账号有 `idcsmart_*` / `fubi_*` 表读写权限。

使用 ZJMF 后台管理员账号（`idcsmart_admin.name` 或邮箱）和密码登录，然后配置：

1. **前台内容 → 导航管理**
   - 首页 `/index.html`
   - 产品中心 `/cart/goodsList.htm` 或 `product-menu`
   - 新闻动态 `/news.html`
   - 关于我们 `/about.html`
   - 联系我们 `/contact.html`
2. **前台内容 → 首页设置**：轮播图、六宫格
3. **前台内容 → 网站设置**：Logo、Favicon、页脚、联系方式、关于我们、资质荣誉
4. **前台内容 → 新闻与公告**：新闻、公告、首页公告弹窗
5. **前台内容 → SEO 设置**：首页、新闻页、关于我们
6. **产品管理 → 产品分组**：维护产品分组

## 数据表

| 表 | 说明 |
|---|---|
| `fubi_carousel` | 首页轮播图 |
| `fubi_home_grid` | 首页六宫格入口 |
| `fubi_home_notice` | 首页公告弹窗 |
| `fubi_seo` | 页面 SEO |
| `fubi_site_text` | 页面文案、网站 Favicon |
| `fubi_honor` | 资质与荣誉 |

系统配置复用 `idcsmart_configuration`，导航复用 `idcsmart_web_nav`，产品分组复用 `idcsmart_product_group`，新闻/公告复用系统插件表。

## 控制台页面

| 页面 | 文件 | 路由 |
|---|---|---|
| 新闻与公告 | `public/fubiyun/content.html` | `#/content/news` |
| 首页设置 | `public/fubiyun/carousel.html` | `#/content/home-v2` |
| 网站设置 | `public/fubiyun/settings.html` | `#/content/settings` |

控制台入口文件 `public/fubiyun/index.html` 与 `assets/` 是独立控制台外壳。页面通过 `?embed=1` 隐藏自带顶栏，嵌入控制台 iframe 显示。

## 接口说明

### 前台公开接口

```text
GET /console/v1/fubi_console/config
GET /console/v1/fubi_console/carousel
GET /console/v1/fubi_console/grid
GET /console/v1/fubi_console/notice
GET /console/v1/fubi_console/site_settings
GET /console/v1/fubi_console/honors
```

### 控制台接口（直连数据库）

浏览器统一请求：

```text
/fubiyun/api.php?__path=/...
```

`api.php` 直接连接 MySQL，不使用 ZJMF 后台接口、不需要 `DIR_ADMIN`。主要路由：

```text
POST /login                    管理员账号密码登录（校验 idcsmart_admin）
GET  /login_info               当前登录管理员
GET/PUT   /fubi_console/carousel
GET/PUT   /fubi_console/grid
GET/PUT   /fubi_console/seo
GET/POST  /fubi_console/notice
GET/POST  /fubi_console/site_settings
GET/POST  /fubi_console/honors
GET/POST/DELETE /fubi_console/content/:kind
GET  /fubi_console/content/:kind/detail
POST/DELETE /fubi_console/content/:kind/type
GET/PUT  /configuration/theme  购物车顶部/底部提示等主题配置
GET/POST /web_nav              导航管理
PUT      /web_nav/:id
DELETE   /web_nav/:id
PUT      /first_web_nav/order
PUT      /second_web_nav/order
GET/POST/PUT/DELETE /product/group...  产品分组
GET/POST/PUT/DELETE /announcement...   公告管理
GET/PUT  /order...             订单查询、备注、标记已支付
GET/PUT/POST /ticket...        工单查询、接单、解决、回复
GET/POST/PUT/DELETE /product... 商品基础信息
GET/POST/PUT/DELETE /supplier... 供应商本地信息
POST /upload                   图片上传到 public/upload/common/default/
```

`/fubi_console/config` 为公开只读 SEO 配置接口；其余接口均需登录令牌。插件仍保留 `/console/v1/fubi_console/*` 公开接口供官网、会员中心与购物车模板读取前台展示数据。

## 文档

- 完整技术说明：[docs/FUBIYUN_THEME.md](docs/FUBIYUN_THEME.md)
- 页面截图目录：[docs/screenshots/](docs/screenshots/)

## 第三方组件

本项目内置或使用了以下第三方组件/素材，详见 [NOTICE.md](NOTICE.md)：

- Vue 2.6.10（MIT）
- Axios 0.27.2（MIT）
- Swiper 8.4.6（MIT）
- Vuesax 4.0.1-alpha.24（MIT）
- Element UI（MIT）
- 其他图标、字体与插画素材见 NOTICE

## 许可证

本项目基于 [MIT License](LICENSE) 开源。

## 说明

- 本项目面向智简魔方 ZJMF v10（开源版，允许商用与改版），需配合已安装的 ZJMF 使用。
- 智简魔方 ZJMF 本体不在本仓库内，遵循 ZJMF 自身开源许可；`public/fubiyun/assets/` 控制台外壳与派生模板用于与 ZJMF v10 配套使用。
- 第三方组件与素材遵循各自许可，详见 `NOTICE.md`。
