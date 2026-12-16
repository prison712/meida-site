# Meida SEO Guard 1.0.1

独立 SEO 插件，不依赖也不启用 Meida i18n。

- 不加载 CSS 或 JavaScript。
- 不注册短码、菜单、组件或可见内容。
- 不接管 URL 路由，不执行跳转。
- 不修改 Elementor 页面结构和正文。
- 只处理 Title、Meta Description、canonical、robots 和英文 self/x-default hreflang。
- 为避免主题可能使用 `html[lang]` 选择器影响样式，首版不修改 HTML lang；该问题留待后续可视化回归后处理。
- 不修改 WordPress `blog_public`；全局 noindex 开启时不会强制开放收录。

ZIP 入口为 `meida-seo-guard/meida-seo-guard.php`。验证失败时停用插件并清缓存即可回滚。

1.0.1 移除了手动 Meta Description 兜底输出，因为 Yoast 在全局 noindex 状态下已会输出经过过滤的描述，避免同一描述重复两次。
