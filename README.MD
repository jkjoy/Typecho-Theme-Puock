## 说明

### 主题介绍

源主题为`wordpress`主题`puock`,现移植到`Typecho`平台。

### 主题预览

![主题预览](/screenshot.png)

### 使用说明

1. 将主题文件夹放入`Typecho`的`usr/themes`目录下。

2. 在后台管理界面启用该主题。

3. 根据需要自定义主题设置。

4. 主题已去除对专属插件的强依赖，开箱即用并保持平滑兼容：
   - **友情链接**：优先直读数据库 `links` 表（同时兼容社区通用 `Links` 插件与旧版 [Puock Plugin](https://github.com/jkjoy/typecho-plugin-puock) 数据），未安装插件或无数据表时可直接在主题设置「友情链接（无插件兜底配置）」中按行填写。
   - **瞬间页面（`page-moments.php`）**：若已启用旧版 `Puock` 插件则继续调用插件渲染；未启用时自动使用该独立页面的博主评论作为瞬间动态展示（登录博主可直接在前台快捷发布）。

## 鸣谢

感谢原作者Licoy `puock` 主题的贡献与分享。
主题地址:
[Puock Theme](https://github.com/Licoy/wordpress-theme-puock)
感谢`Typecho`开源社区及所有贡献者。