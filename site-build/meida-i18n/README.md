# Meida i18n 1.1.1

一次上传 `meida-i18n-1.1.1.zip`（插件版本 **1.1.1**）即可安装 SEO 就绪版。ZIP 根目录为独立的 `meida-i18n-1-1-1/`，入口文件为 `meida-i18n-1-1-1/meida-i18n.php`，不会覆盖线上停用的 1.0.0 目录。

## 本版范围

- 保留现有 15 种语言切换和 URL 前缀路由。
- 首批 SEO 只覆盖英文首页、Products、Projects、About、Contact，以及已发布产品和案例详情。
- 首批 hreflang 只输出已验证的英文 self-reference 与 `x-default`；其他语言页面继续 noindex，暂不声明为可索引替代页。
- Title、Meta Description 与 canonical 通过 WordPress/Yoast filters 接入。
- 插件不会修改 WordPress `blog_public`。全局 noindex 开启时，任何页面都不会被本插件强制设为 index。
- 产品/案例 Meta Description 优先使用 excerpt，其次使用 `mc_summary`；两者都为空时标记为待复核，不编造文案。

## 上传步骤

1. 登录 WordPress 后台，打开“插件 → 安装插件 → 上传插件”。
2. 选择 `site-build/releases/meida-i18n-1.1.1.zip`。
3. 安装后确认后台同时存在停用的旧版和新版 `Meida i18n 1.1.1 SEO-ready`。
4. 只启用 1.1.1；保持“建议搜索引擎不索引本站”不变，清理 Elementor、WordPress 和 SiteGround 缓存。
5. 先验证全站仍为 noindex，再检查英文页 metadata、canonical、H1 和 hreflang。

## 回滚要求

新版采用独立目录，不覆盖线上停用的 1.0.0。若验证失败，立即停用 1.1.1、清缓存并重新抓取；旧版文件仍保留，不需要用本地 1.1.0 冒充线上回滚包。

插件仍注册短码 `[meida_lang_switcher]`，不注册 rewrite rule，不抢占现有 `/zh/`。13 个前缀路由仍为 `zh-hant`、`es`、`ar`、`ru`、`vi`、`id`、`fr`、`de`、`pt`、`ja`、`ko`、`th`、`tr`。
