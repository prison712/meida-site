# 美达独立站工作仓

美达家具独立站（[meida-furniture.com](https://meida-furniture.com/)）本地素材、建站脚本与交付文档。

## 目录一览

| 目录 | 用途 |
|---|---|
| `素材/` | **正式素材库**：产品、工厂、品牌美工、视频、建站精选 |
| `品牌资料/` | 画册 PPT/PDF、社媒运营资料等非网页即时素材 |
| `site-build/` | WordPress/Elementor 建站脚本、模板 JSON、插件与可用资源 |
| `docs/` | 发布说明、子页交付、设计规格与实现计划 |
| `meida-offline-project/` | 线上下载的离线站点快照（预览用） |
| `output/` | AI/脚本生成的候选图（含已否决稿） |
| `scripts/` | 根级辅助脚本 |
| `素材整理与选图/` | 本地选图画廊与清单（打开 `index.html`） |

## 线上结构（摘要）

详见 `docs/cpt-published.md`。

- 首页 / 产品目录 / 案例目录
- CPT：`meida_product`（约 50）、`meida_case`（约 16）
- 共享 Elementor 模板：头 473、尾 474、产品详情 475、案例详情 476
- 插件源码：`site-build/meida-catalog/`

## 找图建议

1. 优先用 `素材/建站精选/`（已按产品线与场景分好类）
2. 原始工厂航拍/装柜：`素材/工厂与装柜/`
3. Logo 与品牌图：`素材/品牌美工/`
4. 批量挑选：打开 `素材整理与选图/index.html`

## 整理说明（2026-11-12）

已按方案 B 完成归档：合并重复素材目录、根目录散落文件归入 `品牌资料/`，`site-build` 内备份/QA/Chrome 配置移入 `_archive/`。  
已删除经哈希确认的重复副本与无用缓存（约 138MB+），详见 `docs/path-migration-2026-11-12.md`。
