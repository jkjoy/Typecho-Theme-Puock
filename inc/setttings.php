<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
function themeConfig($form)
{   
    themeAutoUpgradeNotice();
    echo '<style>.typecho-page-title h2 {font-weight: 600;color: #737373;}.typecho-page-title h2:before {content: "#";margin-right: 6px;color: #ff6d6d; font-size: 20px;font-weight: 600;}.themeConfig h3 {color: #737373;font-size: 20px;}.themeConfig h3:before {content: "[";margin-right: 5px;color: #ff6d6d;font-size: 25px;}.themeConfig h3:after {content: "]";margin-left: 5px;color: #ff6d6d;font-size: 25px;}.themeConfiginfo{border: 1px solid #ffadad;padding: 20px;margin: -15px 10px 25px 0;background: #ffffff;border-radius: 5px;color: #ff6d6d;}</style>';
    $logoUrl = new Typecho_Widget_Helper_Form_Element_Text('logoUrl', NULL, NULL, _t('<span class="themeConfig"><h3>博客设置</h3></span><div class="themeConfiginfo">全局与视觉外观设置</div>站点 LOGO 地址（日光模式）'), _t('建议比例 500*125 的 PNG 无底色图片，不填写则使用站点标题'));
    $form->addInput($logoUrl);
    $darkLogoUrl = new Typecho_Widget_Helper_Form_Element_Text('darkLogoUrl', NULL, NULL, _t('暗黑模式 LOGO 地址'), _t('暗黑模式下显示的 LOGO 地址，留空则沿用上方站点 LOGO'));
    $form->addInput($darkLogoUrl);
    $logo_loop_light = new Typecho_Widget_Helper_Form_Element_Radio(
        'logo_loop_light',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('LOGO 扫光动画')
    );
    $form->addInput($logo_loop_light);
    $icoUrl = new Typecho_Widget_Helper_Form_Element_Text('icoUrl', NULL, NULL, _t('站点 Favicon 地址'), _t('建议尺寸 32px * 32px，不填写则使用默认图标'));
    $form->addInput($icoUrl);
    $primaryColor = new Typecho_Widget_Helper_Form_Element_Text('primaryColor', NULL, NULL, _t('主题主色调'), _t('留空默认使用 Puock 主题蓝 <code>#1c60f3</code>，可填写任意 HEX/RGB 颜色值'));
    $form->addInput($primaryColor);
    $theme_mode = new Typecho_Widget_Helper_Form_Element_Radio(
        'theme_mode',
        array('auto' => _t('跟随系统'), 'light' => _t('日光模式'), 'dark' => _t('暗黑模式')),
        'auto',
        _t('默认主题模式')
    );
    $form->addInput($theme_mode);
    $theme_dark_palette = new Typecho_Widget_Helper_Form_Element_Radio(
        'theme_dark_palette',
        array('blueblack' => _t('蓝黑（经典）'), 'bootstrap' => _t('纯黑（Bootstrap）')),
        'blueblack',
        _t('暗黑模式配色方案')
    );
    $form->addInput($theme_dark_palette);
    $theme_mode_s = new Typecho_Widget_Helper_Form_Element_Radio(
        'theme_mode_s',
        array('1' => _t('允许'), '0' => _t('关闭')),
        '1',
        _t('允许访客切换主题模式'),
        _t('关闭后隐藏导航栏明暗模式切换按钮')
    );
    $form->addInput($theme_mode_s);
    $nav_blur = new Typecho_Widget_Helper_Form_Element_Radio(
        'nav_blur',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('导航栏毛玻璃效果')
    );
    $form->addInput($nav_blur);
    $site_max_width = new Typecho_Widget_Helper_Form_Element_Text(
        'site_max_width',
        NULL,
        '1240',
        _t('网站最大宽度（px）'),
        _t('默认 <code>1240</code>，有效范围 <code>320</code> - <code>2560</code>，仅影响桌面端内容容器宽度')
    );
    $form->addInput($site_max_width);
    $block_not_tran = new Typecho_Widget_Helper_Form_Element_Text(
        'block_not_tran',
        NULL,
        '100',
        _t('全站区块不透明度（%）'),
        _t('默认 <code>100</code>（范围 <code>10</code> - <code>100</code>），小于 100 时区块将呈半透明毛玻璃效果')
    );
    $form->addInput($block_not_tran);
    $grey = new Typecho_Widget_Helper_Form_Element_Radio(
        'grey',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('全站变灰（哀悼模式）')
    );
    $form->addInput($grey);
    $page_animate = new Typecho_Widget_Helper_Form_Element_Radio(
        'page_animate',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('页面模块载入动画')
    );
    $form->addInput($page_animate);
    $page_ajax_load = new Typecho_Widget_Helper_Form_Element_Radio(
        'page_ajax_load',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('页面无刷新加载（PJAX）'),
        _t('开启后站内链接使用 InstantClick 无刷新加载；如与第三方插件脚本冲突可关闭')
    );
    $form->addInput($page_ajax_load);
    $cn_sc_tc_toggle = new Typecho_Widget_Helper_Form_Element_Radio(
        'cn_sc_tc_toggle',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('简繁体一键切换按钮'),
        _t('开启后导航栏（桌面端与移动端）将显示简繁体切换按钮，内置本地 OpenCC 词库无需外链 CDN')
    );
    $form->addInput($cn_sc_tc_toggle);
    $cn_sc_tc_default = new Typecho_Widget_Helper_Form_Element_Radio(
        'cn_sc_tc_default',
        array('sc' => _t('简体中文'), 'tc' => _t('繁體中文')),
        'sc',
        _t('默认中文字形'),
        _t('设定站点默认以简体或繁体显示；开启上方按钮后访客可随时一键切换')
    );
    $form->addInput($cn_sc_tc_default);
    $open_user_center = new Typecho_Widget_Helper_Form_Element_Radio(
        'open_user_center',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('启用前台用户中心'),
        _t('开启后登录用户可访问 <code>/uc</code> 前台用户中心管理个人资料、密码、文章与评论；关闭则跳转 Typecho 后台')
    );
    $form->addInput($open_user_center);
    $css_code_header = new Typecho_Widget_Helper_Form_Element_Textarea(
        'css_code_header',
        NULL,
        NULL,
        _t('头部自定义全局 CSS 样式'),
        _t('无需填写 <code>&lt;style&gt;</code> 标签，例如：<code>#header{box-shadow:none;}</code>')
    );
    $form->addInput($css_code_header);
    $cnavatar = new Typecho_Widget_Helper_Form_Element_Text('cnavatar', NULL, NULL, _t('Gravatar镜像'), _t('默认使用https://cravatar.cn/avatar/'));
    $form->addInput($cnavatar);
    $sticky = new Typecho_Widget_Helper_Form_Element_Text('sticky', NULL, NULL, _t('<span class="themeConfig"><h3>文章推荐与幻灯公告</h3></span><div class="themeConfiginfo">置顶文章、首页幻灯片与全局滚动公告配置</div>置顶文章'), _t('支持多个置顶文章，填入文章的 cid，多个 cid 以 <code>|</code> 隔开，如：<code>1|2|3</code>，留空则不置顶'));
    $form->addInput($sticky);
    $index_carousel = new Typecho_Widget_Helper_Form_Element_Radio(
        'index_carousel',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('启用首页幻灯片'),
        _t('开启后在首页第一页顶部显示幻灯片轮播图')
    );
    $form->addInput($index_carousel);
    $index_carousel_list = new Typecho_Widget_Helper_Form_Element_Textarea(
        'index_carousel_list',
        NULL,
        NULL,
        _t('自定义幻灯片列表'),
        _t('每行一条，格式：<b>标题|图片地址|指向链接|新标签打开(1/0)|隐藏(1/0)</b>（后三项可选，建议图片比例统一为 2:1）。<br>若此处留空，则自动回退使用下方「轮播图文章 CID」配置')
    );
    $form->addInput($index_carousel_list);
    $slide = new Typecho_Widget_Helper_Form_Element_Text('slide', NULL, NULL, _t('轮播图文章 CID（兜底）'), _t('填入文章的 cid，多个 cid 以 <code>|</code> 隔开，如：<code>1|2|3</code>。当「自定义幻灯片列表」为空时生效'));
    $form->addInput($slide);
    $index_carousel_mousewheel = new Typecho_Widget_Helper_Form_Element_Radio(
        'index_carousel_mousewheel',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('幻灯片鼠标滚轮切换')
    );
    $form->addInput($index_carousel_mousewheel);
    $index_carousel_hide_title = new Typecho_Widget_Helper_Form_Element_Radio(
        'index_carousel_hide_title',
        array('0' => _t('显示'), '1' => _t('隐藏')),
        '0',
        _t('幻灯片标题显示')
    );
    $form->addInput($index_carousel_hide_title);
    $index_carousel_loop = new Typecho_Widget_Helper_Form_Element_Radio(
        'index_carousel_loop',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('幻灯片循环播放')
    );
    $form->addInput($index_carousel_loop);
    $index_carousel_autoplay_speed = new Typecho_Widget_Helper_Form_Element_Text(
        'index_carousel_autoplay_speed',
        NULL,
        '3000',
        _t('幻灯片自动播放速度（毫秒）'),
        _t('默认 <code>3000</code>，填 <code>0</code> 为不自动播放')
    );
    $form->addInput($index_carousel_autoplay_speed);
    $index_carousel_switch_effect = new Typecho_Widget_Helper_Form_Element_Select(
        'index_carousel_switch_effect',
        array(
            ''          => _t('默认（滑动）'),
            'fade'      => _t('淡入淡出 (fade)'),
            'cube'      => _t('立方体 (cube)'),
            'flip'      => _t('快速翻转 (flip)'),
            'coverflow' => _t('覆盖流 (coverflow)'),
            'cards'     => _t('卡片 (cards)'),
        ),
        '',
        _t('幻灯片切换效果')
    );
    $form->addInput($index_carousel_switch_effect);
    $global_notice = new Typecho_Widget_Helper_Form_Element_Radio(
        'global_notice',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('启用全局顶部滚动公告')
    );
    $form->addInput($global_notice);
    $global_notice_autoplay_speed = new Typecho_Widget_Helper_Form_Element_Text(
        'global_notice_autoplay_speed',
        NULL,
        '3000',
        _t('全局公告自动播放速度（毫秒）'),
        _t('默认 <code>3000</code>，填 <code>0</code> 为不自动播放')
    );
    $form->addInput($global_notice_autoplay_speed);
    $gonggao = new Typecho_Widget_Helper_Form_Element_Textarea(
        'gonggao',
        NULL,
        NULL,
        _t('全局公告列表'),
        _t('<b style=color:red>每行一条，格式：</b><b>标题(支持基础HTML)|链接(可空)|图标class(可空)|隐藏(1/0，可空)</b><br>多条公告回车分隔，图标使用 Font Awesome，如：<code>fa-regular fa-bell</code>')
    );
    $form->addInput($gonggao);

    $catHints = '';
    try {
        $db = Typecho_Db::get();
        $catRows = $db->fetchAll(
            $db->select('mid', 'name', 'slug')
                ->from('table.metas')
                ->where('type = ?', 'category')
                ->order('order', Typecho_Db::SORT_ASC)
        );
        if (!empty($catRows)) {
            $pairs = [];
            foreach ($catRows as $cr) {
                $pairs[] = '<code>' . (int)$cr['mid'] . '</code>:' . htmlspecialchars((string)$cr['name'], ENT_QUOTES, 'UTF-8') . '(' . htmlspecialchars((string)$cr['slug'], ENT_QUOTES, 'UTF-8') . ')';
            }
            $catHints = '<br>当前站点分类参考：' . implode('、', $pairs);
        }
    } catch (Throwable $e) {
        $catHints = '';
    }

    $listmodel = new Typecho_Widget_Helper_Form_Element_Radio('listmodel',
    array('0'=> _t('卡片模式'), '1'=> _t('列表模式')),'0', _t('<span class="themeConfig"><h3>个性化与布局设置</h3></span><div class="themeConfiginfo">首页/归档展示风格、加载更多与 CMS 高级配置</div>列表模式'));
    $form->addInput($listmodel);
    $cms_card_columns = new Typecho_Widget_Helper_Form_Element_Select(
        'cms_card_columns',
        array('2' => _t('2 列'), '3' => _t('3 列'), '4' => _t('4 列')),
        '2',
        _t('卡片模式列数'),
        _t('适用于首页及分类/标签/搜索/归档页面的卡片风格；开启侧边栏时桌面端最多显示 2 列，关闭侧边栏时可显示 3 列或 4 列')
    );
    $form->addInput($cms_card_columns);
    $uselogo = new Typecho_Widget_Helper_Form_Element_Radio('uselogo',
    array('0'=> _t('显示文字'), '1'=> _t('显示LOGO')),'1', _t('首页LOGO显示'));
    $form->addInput($uselogo);
    $pageprev = new Typecho_Widget_Helper_Form_Element_Radio('pageprev',
    array('0'=> _t('不显示翻页页码'), '1'=> _t('显示页码')),'0', _t('首页博客模式页码翻页'), _t('博客模式下未开启「加载更多」时生效；归档/分类/标签/搜索页始终自动显示分页'));
    $form->addInput($pageprev);
    $blog_show_load_more = new Typecho_Widget_Helper_Form_Element_Radio(
        'blog_show_load_more',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('博客模式显示「加载更多」按钮'),
        _t('开启后首页底部以无刷新 AJAX「加载更多」按钮替代页码翻页')
    );
    $form->addInput($blog_show_load_more);
    $category_posts_per_page = new Typecho_Widget_Helper_Form_Element_Text(
        'category_posts_per_page',
        NULL,
        '0',
        _t('分类页每页文章数'),
        _t('设置分类归档页面每页显示的文章数量，填 <code>0</code> 使用 Typecho 默认设置')
    );
    $form->addInput($category_posts_per_page);
    $cmsmodel = new Typecho_Widget_Helper_Form_Element_Radio('cmsmodel',
    array('0'=> _t('博客模式'), '1'=> _t('CMS模式')),'0', _t('首页显示模式'));
    $form->addInput($cmsmodel);
    $cms_show_pagination = new Typecho_Widget_Helper_Form_Element_Radio(
        'cms_show_pagination',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('CMS 模式显示分页页码'),
        _t('CMS 模式下未开启「加载更多」时控制是否显示顶部文章列表的页码翻页')
    );
    $form->addInput($cms_show_pagination);
    $cms_show_load_more = new Typecho_Widget_Helper_Form_Element_Radio(
        'cms_show_load_more',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('CMS 模式显示「加载更多」按钮'),
        _t('开启后 CMS 模式顶部最新文章列表底部显示无刷新 AJAX「加载更多」按钮')
    );
    $form->addInput($cms_show_load_more);
    $cms_show_new = new Typecho_Widget_Helper_Form_Element_Radio(
        'cms_show_new',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('CMS 模式显示顶部最新文章')
    );
    $form->addInput($cms_show_new);
    $cms_new_sort = new Typecho_Widget_Helper_Form_Element_Radio(
        'cms_new_sort',
        array('published' => _t('按发布时间'), 'updated' => _t('按更新时间')),
        'published',
        _t('CMS 最新文章排序规则')
    );
    $form->addInput($cms_new_sort);
    $cms_show_new_num = new Typecho_Widget_Helper_Form_Element_Text(
        'cms_show_new_num',
        NULL,
        '6',
        _t('CMS 最新文章每页数量'),
        _t('CMS 模式首页顶部最新文章每次显示数量，默认 <code>6</code>')
    );
    $form->addInput($cms_show_new_num);
    $cms_new_exclude_cats = new Typecho_Widget_Helper_Form_Element_Text(
        'cms_new_exclude_cats',
        NULL,
        NULL,
        _t('CMS 最新文章排除分类'),
        _t('填写需要排除的分类 mid 或缩略名 slug，多个用逗号 <code>,</code> 或 <code>|</code> 分隔，留空则不排除') . $catHints
    );
    $form->addInput($cms_new_exclude_cats);
    $cms_show_four_grid = new Typecho_Widget_Helper_Form_Element_Radio(
        'cms_show_four_grid',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('显示 CMS 首页四宫格'),
        _t('仅在 CMS 布局首页第 1 页显示，位于首页幻灯片下方')
    );
    $form->addInput($cms_show_four_grid);
    $cms_four_grid_list = new Typecho_Widget_Helper_Form_Element_Textarea(
        'cms_four_grid_list',
        NULL,
        NULL,
        _t('CMS 首页四宫格列表'),
        _t('每行一条，格式：<b>标题|图片地址|指向链接|新标签打开(1/0)|隐藏(1/0)</b>（后三项可选，建议四张图片比例一致为 2.5:1，最多显示前 4 个未隐藏且含图片的项目）')
    );
    $form->addInput($cms_four_grid_list);
    $cms_show_2box = new Typecho_Widget_Helper_Form_Element_Radio(
        'cms_show_2box',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('显示 CMS 两栏分类布局')
    );
    $form->addInput($cms_show_2box);
    $cms_show_2box_id = new Typecho_Widget_Helper_Form_Element_Text(
        'cms_show_2box_id',
        NULL,
        NULL,
        _t('CMS 两栏布局分类'),
        _t('填写需要展示的分类 mid 或缩略名 slug，多个用逗号 <code>,</code> 或 <code>|</code> 分隔，按填写顺序展示；留空则展示全部分类') . $catHints
    );
    $form->addInput($cms_show_2box_id);
    $cms_show_2box_num = new Typecho_Widget_Helper_Form_Element_Text(
        'cms_show_2box_num',
        NULL,
        '6',
        _t('CMS 两栏布局每栏文章数'),
        _t('默认 <code>6</code> 篇')
    );
    $form->addInput($cms_show_2box_num);
    $friendlink = new Typecho_Widget_Helper_Form_Element_Radio('friendlink',
    array('0'=> _t('关闭'), '1'=> _t('开启')),
    '0', _t('首页友情链接'), _t('选择"开启"在首页底部显示友情链接（兼容通用 Links 插件、旧版 Puock 插件及下方兜底友链配置）'));
    $form->addInput($friendlink);
    $friendlinks = new Typecho_Widget_Helper_Form_Element_Textarea(
        'friendlinks',
        NULL,
        NULL,
        _t('友情链接（无插件兜底配置）'),
        _t('优先直读数据库 <code>links</code> 表（兼容通用 <code>Links</code> 与旧版 <code>Puock</code> 插件）；无表或无有效记录时使用此处配置。<br><b style=color:red>每行一条，格式：</b><b>名称|网址|图标|描述|邮箱|分类</b>（后四项可选，分类填 <code>home</code> 可指定首页显示）')
    );
    $form->addInput($friendlinks);
    $index_link_sort = new Typecho_Widget_Helper_Form_Element_Text(
        'index_link_sort',
        NULL,
        'home',
        _t('首页友情链接筛选分类'),
        _t('默认 <code>home</code>（若无该分类则自动回退展示全部启用友链）；填 <code>ALL</code> 展示全部分类')
    );
    $form->addInput($index_link_sort);
    $link_page_url = new Typecho_Widget_Helper_Form_Element_Text(
        'link_page_url',
        NULL,
        NULL,
        _t('友情链接独立页地址'),
        _t('选填，填写后将在首页底部友情链接区域右侧显示「更多链接」入口，如：<code>/links.html</code>')
    );
    $form->addInput($link_page_url);
    $moments_per_page = new Typecho_Widget_Helper_Form_Element_Text(
        'moments_per_page',
        NULL,
        '10',
        _t('时光圈 / 瞬间每页条数'),
        _t('默认 <code>10</code> 条')
    );
    $form->addInput($moments_per_page);
    $off_img_viewer = new Typecho_Widget_Helper_Form_Element_Radio('off_img_viewer',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'0', _t('<span class="themeConfig"><h3>文章页与评论设置</h3></span><div class="themeConfiginfo">文章阅读细节、外链跳转与评论安全配置</div>图片灯箱效果'));
    $form->addInput($off_img_viewer);
    $off_code_highlighting = new Typecho_Widget_Helper_Form_Element_Radio('off_code_highlighting',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'0', _t('代码高亮显示'));
    $form->addInput($off_code_highlighting);
    $main_lazy_img = new Typecho_Widget_Helper_Form_Element_Radio('main_lazy_img',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'0', _t('文章图片懒加载'));
    $form->addInput($main_lazy_img);
    $post_content_indent = new Typecho_Widget_Helper_Form_Element_Radio(
        'post_content_indent',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('正文内容首行缩进')
    );
    $form->addInput($post_content_indent);
    $page_link_before_icon = new Typecho_Widget_Helper_Form_Element_Radio(
        'page_link_before_icon',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('正文内容链接前显示图标')
    );
    $form->addInput($page_link_before_icon);
    $link_blank_content = new Typecho_Widget_Helper_Form_Element_Radio(
        'link_blank_content',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('正文外链新标签页打开')
    );
    $form->addInput($link_blank_content);
    $link_go_page = new Typecho_Widget_Helper_Form_Element_Radio(
        'link_go_page',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('正文外链使用站外跳转页'),
        _t('开启后文章/页面/评论正文中的外部链接自动改写为安全跳转页')
    );
    $form->addInput($link_go_page);
    $use_post_menu = new Typecho_Widget_Helper_Form_Element_Radio('use_post_menu',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'1', _t('文章目录生成'), _t('选择开启则在文章页显示文章目录'));
    $form->addInput($use_post_menu);
    $use_post_menu_open = new Typecho_Widget_Helper_Form_Element_Radio(
        'use_post_menu_open',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('文章目录默认展开'),
        _t('开启「文章目录生成」后有效，进入文章页自动展开目录面板')
    );
    $form->addInput($use_post_menu_open);
    $post_read_progress = new Typecho_Widget_Helper_Form_Element_Radio(
        'post_read_progress',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('文章顶部阅读进度条')
    );
    $form->addInput($post_read_progress);
    $hide_post_views = new Typecho_Widget_Helper_Form_Element_Radio(
        'hide_post_views',
        array('0' => _t('显示'), '1' => _t('隐藏')),
        '0',
        _t('隐藏文章浏览量')
    );
    $form->addInput($hide_post_views);
    $post_read_time = new Typecho_Widget_Helper_Form_Element_Radio(
        'post_read_time',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('显示文章字数与预计阅读时间')
    );
    $form->addInput($post_read_time);
    $post_expire_tips_open = new Typecho_Widget_Helper_Form_Element_Radio(
        'post_expire_tips_open',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('文章超过时效提示')
    );
    $form->addInput($post_expire_tips_open);
    $post_expire_tips_day = new Typecho_Widget_Helper_Form_Element_Text(
        'post_expire_tips_day',
        NULL,
        '180',
        _t('时效提示天数阈值'),
        _t('最后更新时间超过该天数时显示时效提醒，默认 <code>180</code> 天')
    );
    $form->addInput($post_expire_tips_day);
    $post_expire_tips = new Typecho_Widget_Helper_Form_Element_Textarea(
        'post_expire_tips',
        NULL,
        '本文最后更新于 {date}，文中所关联的信息可能已发生改变，请知悉！',
        _t('时效提示文案'),
        _t('支持 <code>{date}</code> 占位符代表最后更新时间')
    );
    $form->addInput($post_expire_tips);
    $post_poster_open = new Typecho_Widget_Helper_Form_Element_Radio(
        'post_poster_open',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('文章分享海报生成')
    );
    $form->addInput($post_poster_open);
    $page_copy_right = new Typecho_Widget_Helper_Form_Element_Radio(
        'page_copy_right',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('显示正文底部版权/转载说明')
    );
    $form->addInput($page_copy_right);
    $post_reprint_note = new Typecho_Widget_Helper_Form_Element_Textarea(
        'post_reprint_note',
        NULL,
        '除特殊说明外本站文章皆由CC-4.0协议发布，转载请注明出处。',
        _t('正文转载/版权说明文案')
    );
    $form->addInput($post_reprint_note);
    $page_b_recommend = new Typecho_Widget_Helper_Form_Element_Radio(
        'page_b_recommend',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('显示正文底部相关文章推荐')
    );
    $form->addInput($page_b_recommend);
    $page_b_recommend_num = new Typecho_Widget_Helper_Form_Element_Text(
        'page_b_recommend_num',
        NULL,
        '4',
        _t('相关推荐文章数量'),
        _t('建议填写 4 的倍数，默认 <code>4</code>')
    );
    $form->addInput($page_b_recommend_num);
    $post_foot_qrcode_open = new Typecho_Widget_Helper_Form_Element_Radio(
        'post_foot_qrcode_open',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('文章正文底部二维码')
    );
    $form->addInput($post_foot_qrcode_open);
    $post_foot_qrcode_title = new Typecho_Widget_Helper_Form_Element_Text(
        'post_foot_qrcode_title',
        NULL,
        NULL,
        _t('文章底部二维码标题'),
        _t('如：扫码关注公众号')
    );
    $form->addInput($post_foot_qrcode_title);
    $post_foot_qrcode_img = new Typecho_Widget_Helper_Form_Element_Text(
        'post_foot_qrcode_img',
        NULL,
        NULL,
        _t('文章底部二维码图片地址'),
        _t('建议 1:1 比例图片')
    );
    $form->addInput($post_foot_qrcode_img);
    $close_post_comment = new Typecho_Widget_Helper_Form_Element_Radio(
        'close_post_comment',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('关闭全站评论功能'),
        _t('开启后隐藏全站评论区并拦截新评论提交（时光圈无插件发布除外）')
    );
    $form->addInput($close_post_comment);
    $vd_comment_need_chinese = new Typecho_Widget_Helper_Form_Element_Radio(
        'vd_comment_need_chinese',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('评论必须包含中文字符'),
        _t('开启后提交的评论必须至少包含一个中文汉字，有效拦截全英文垃圾评论（时光圈作者发布除外）')
    );
    $form->addInput($vd_comment_need_chinese);
    $comment_private_enable = new Typecho_Widget_Helper_Form_Element_Radio(
        'comment_private_enable',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('允许评论者勾选「评论仅对作者可见」'),
        _t('开启后评论表单显示「仅作者可见」勾选框；同时文章/页面自定义字段也支持整篇设置「评论仅对作者可见」')
    );
    $form->addInput($comment_private_enable);
    $comment_level = new Typecho_Widget_Helper_Form_Element_Radio(
        'comment_level',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('显示评论等级与博友标识')
    );
    $form->addInput($comment_level);
    $comment_author_link_go = new Typecho_Widget_Helper_Form_Element_Radio(
        'comment_author_link_go',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('评论者网站链接使用跳转页')
    );
    $form->addInput($comment_author_link_go);
    $comment_show_ua = new Typecho_Widget_Helper_Form_Element_Radio(
        'comment_show_ua',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('评论显示系统与浏览器 UA')
    );
    $form->addInput($comment_show_ua);
    $comment_show_ip = new Typecho_Widget_Helper_Form_Element_Radio(
        'comment_show_ip',
        array('1' => _t('显示'), '0' => _t('隐藏')),
        '1',
        _t('评论显示 IP 归属地')
    );
    $form->addInput($comment_show_ip);
    $comment_dont_show_owner_ip = new Typecho_Widget_Helper_Form_Element_Radio(
        'comment_dont_show_owner_ip',
        array('0' => _t('显示'), '1' => _t('不显示')),
        '0',
        _t('不显示站长 IP 归属地')
    );
    $form->addInput($comment_dont_show_owner_ip);
    $go_link_mode = new Typecho_Widget_Helper_Form_Element_Radio(
    'go_link_mode',
    array('path'=> _t('/go/短链接'), 'query'=> _t('/?goto 参数')),'path', _t('站外跳转链接格式'), _t('推荐使用 /go/ 短链接；如环境不支持该路由，可切换为 ?goto 参数'));
    $form->addInput($go_link_mode);
    $go_show_full_url = new Typecho_Widget_Helper_Form_Element_Radio(
    'go_show_full_url',
    array('0'=> _t('显示'), '1'=> _t('隐藏')),'0', _t('跳转页显示完整目标 URL'), _t('仅控制提示页中文本展示，不影响实际跳转地址'));
    $form->addInput($go_show_full_url);
    $rewardAlipayQrUrl = new Typecho_Widget_Helper_Form_Element_Text(
        'rewardAlipayQrUrl',
        NULL,
        NULL,
        _t('支付宝赞赏二维码'),
        _t('填写二维码图片地址（不填则不显示）')
    );
    $form->addInput($rewardAlipayQrUrl);
    $rewardWxQrUrl = new Typecho_Widget_Helper_Form_Element_Text(
        'rewardWxQrUrl',
        NULL,
        NULL,
        _t('微信赞赏二维码'),
        _t('填写二维码图片地址（不填则不显示）')
    );
    $form->addInput($rewardWxQrUrl);
    $dplayer = new Typecho_Widget_Helper_Form_Element_Radio(
        'dplayer',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('启用 DPlayer 播放器支持'),
        _t('开启后将在前台加载 DPlayer，<code>[video]</code> 短代码直链视频会使用 DPlayer 播放（关闭时使用浏览器原生 HTML5 视频播放器）')
    );
    $form->addInput($dplayer);
    $down_tips = new Typecho_Widget_Helper_Form_Element_Textarea(
        'down_tips',
        NULL,
        '本站部分资源来自于网络收集，若侵犯了你的隐私或版权，请及时联系我们删除有关信息。',
        _t('下载短代码声明文案'),
        _t('用于 <code>[download]</code> / <code>[dltable]</code> 短代码中的「下载声明」栏，留空则使用默认声明')
    );
    $form->addInput($down_tips);
    $adlisttop = new Typecho_Widget_Helper_Form_Element_Textarea('adlisttop', NULL, NULL, _t('<span class="themeConfig"><h3>广告管理</h3></span><div class="themeConfiginfo">广告位设置</div>全站公告上方广告位'), _t('支持HTML'));
    $form->addInput($adlisttop);
    $adlistfoot = new Typecho_Widget_Helper_Form_Element_Textarea('adlistfoot', NULL, NULL, _t('全站页脚广告位'), _t('支持HTML'));
    $form->addInput($adlistfoot);
    $articletop = new Typecho_Widget_Helper_Form_Element_Textarea('articletop', NULL, NULL, _t('文章页面标题上方广告位'), _t('支持HTML'));
    $form->addInput($articletop);
    $articlemid = new Typecho_Widget_Helper_Form_Element_Textarea('articlemid', NULL, NULL, _t('文章内容下方广告位'), _t('支持HTML'));
    $form->addInput($articlemid);
    $articlefoot = new Typecho_Widget_Helper_Form_Element_Textarea('articlefoot', NULL, NULL, _t('文章页面评论下方广告位'), _t('支持HTML'));
    $form->addInput($articlefoot);
    $addhead = new Typecho_Widget_Helper_Form_Element_Textarea('addhead', NULL, NULL, _t('<span class="themeConfig"><h3>网站验证</h3></span><div class="themeConfiginfo">若开启无刷新加载，请在标签上加上data-instant属性</div>网站验证代码'), _t('支持html代码'));
    $form->addInput($addhead);
    $tongji = new Typecho_Widget_Helper_Form_Element_Textarea('tongji', NULL, '', _t('<br><span class="themeConfig"><h3>页脚设置</h3></span><div class="themeConfiginfo">所有页面生效设置</div>网站统计代码'), _t('支持HTML'));
    $form->addInput($tongji);
    $footerinfo = new Typecho_Widget_Helper_Form_Element_Textarea('footerinfo', NULL, '<a href="/feed" target="_blank" title="RSS订阅"><i class="fa-solid fa-rss fa-2x"></i></a>
<a href="https://jiong.us/@sun" target="_blank" title="Mastodon"><i class="fa-brands fa-mastodon fa-2x"></i></a>
<a href="https://discord.gg/RUUcPEQKNt" target="_blank" title="Discord"><i class="fa-brands fa-discord fa-2x"></i></a>
<a href="https://t.me/imsunpw" target="_blank" title="Telegram"><i class="fa-brands fa-telegram fa-2x"></i></a>
<a href="mailto:imsunpw@gmail.com" target="_blank" title="Email"><i class="fa-solid fa-envelope fa-2x"></i></a>
<a href="/sitemap.xml" target="_blank" title="Sitemap"><i class="fa-solid fa-sitemap fa-2x"></i></a>', _t('底部关于我们'), _t('支持HTML'));
    $form->addInput($footerinfo);
    $footercopyright = new Typecho_Widget_Helper_Form_Element_Textarea('footercopyright', NULL, '<b>版权所有 转载请注明出处</b>', _t('底部版权信息'), _t('支持HTML'));
    $form->addInput($footercopyright);
    $ICP = new Typecho_Widget_Helper_Form_Element_Text('ICP', NULL, NULL, _t('ICP 备案号'), _t('展示网站备案ICP号'));
    $form->addInput($ICP);
    $showsidebar = new Typecho_Widget_Helper_Form_Element_Radio('showsidebar',
    array('0'=> _t('关闭'), '1'=> _t('显示')),
    '0', _t('<br><span class="themeConfig"><h3>侧边栏设置</h3></span><div class="themeConfiginfo">全局侧边栏、文章页侧边栏与移动端抽屉侧边栏配置</div>全局侧边栏显示'), _t('选择关闭则首页及归档页不显示侧边栏（可配合下方「保留文章页侧边栏」或「移动端抽屉侧边栏」使用）'));
    $form->addInput($showsidebar);
    $keep_single_sidebar = new Typecho_Widget_Helper_Form_Element_Radio(
        'keep_single_sidebar',
        array('0' => _t('关闭'), '1' => _t('开启')),
        '0',
        _t('关闭全局侧边栏时仍保留文章页侧边栏'),
        _t('开启后首页、分类、标签等页面隐藏侧边栏，文章页依然显示（单篇文章仍可用「隐藏侧边栏」字段覆盖）')
    );
    $form->addInput($keep_single_sidebar);
    $mobile_sidebar_enable = new Typecho_Widget_Helper_Form_Element_Radio(
        'mobile_sidebar_enable',
        array('1' => _t('开启'), '0' => _t('关闭')),
        '1',
        _t('启用移动端抽屉侧边栏'),
        _t('开启后在移动端右下角浮动栏显示抽屉侧边栏开关按钮，点击可侧滑展开侧边栏小工具')
    );
    $form->addInput($mobile_sidebar_enable);
    $bgUrl = new Typecho_Widget_Helper_Form_Element_Text('bgUrl', NULL, NULL, _t('自定义背景图片地址'), _t('用于侧边栏个人信息展示的背景图片'));
    $form->addInput($bgUrl);
    $sidebarHotPostsLimit = new Typecho_Widget_Helper_Form_Element_Text(
        'sidebarHotPostsLimit',
        NULL,
        '5',
        _t('侧边栏热评文章数量'),
        _t('不填写则默认显示 5 条')
    );
    $form->addInput($sidebarHotPostsLimit);
    $sidebarHotViewsLimit = new Typecho_Widget_Helper_Form_Element_Text(
        'sidebarHotViewsLimit',
        NULL,
        '5',
        _t('侧边栏热门文章数量'),
        _t('不填写则默认显示 5 条')
    );
    $form->addInput($sidebarHotViewsLimit);
    $sidebarTagsLimit = new Typecho_Widget_Helper_Form_Element_Text(
        'sidebarTagsLimit',
        NULL,
        '50',
        _t('侧边栏热门标签数量'),
        _t('不填写则默认显示 50 条')
    );
    $form->addInput($sidebarTagsLimit);
    $sidebarBlock = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'sidebarBlock',
        [
            'ShowSearch'         => _t('显示搜索框'),
            'ShowAdmin'          => _t('显示作者信息'),
            'ShowRecentPosts'    => _t('显示最新文章'),
            'ShowHotViews'       => _t('显示热门文章'),
            'ShowHotPosts'       => _t('显示热评文章'),
            'ShowRecentComments' => _t('显示最近回复'),
            'ShowTags'           => _t('显示标签云')
        ],
        ['ShowSearch', 'ShowAdmin', 'ShowRecentPosts', 'ShowHotViews', 'ShowHotPosts', 'ShowRecentComments', 'ShowTags'],
        _t('侧边栏显示')
    );
    $form->addInput($sidebarBlock->multiMode());
    if (function_exists('render_theme_backup_section')) {
        render_theme_backup_section();
    }
}

function themeFields($layout) {
    $summary = new Typecho_Widget_Helper_Form_Element_Textarea('summary', NULL, NULL, _t('文章摘要'), _t('自定义摘要'));
    $layout->addItem($summary);
    $cover = new Typecho_Widget_Helper_Form_Element_Text('cover', NULL, NULL, _t('文章封面'), _t('自定义文章封面'));
    $layout->addItem($cover);
    $stickyInCategory = new Typecho_Widget_Helper_Form_Element_Radio(
        'sticky_in_category',
        array('0' => _t('否'), '1' => _t('是')),
        '0',
        _t('在所属分类中置顶'),
        _t('开启后该文章将在其所属分类归档页面中置顶显示')
    );
    $layout->addItem($stickyInCategory);
    $hideSide = new Typecho_Widget_Helper_Form_Element_Radio(
        'hide_side',
        array('0' => _t('否'), '1' => _t('是')),
        '0',
        _t('隐藏侧边栏'),
        _t('仅针对当前文章/独立页面隐藏右侧边栏')
    );
    $layout->addItem($hideSide);
    $authorCatComment = new Typecho_Widget_Helper_Form_Element_Radio(
        'author_cat_comment',
        array('0' => _t('否'), '1' => _t('是')),
        '0',
        _t('评论仅对作者可见'),
        _t('开启后本文/本页所有评论正文仅对文章作者与管理员可见，其他访客将看到加密提示')
    );
    $layout->addItem($authorCatComment);
    $originAuthor = new Typecho_Widget_Helper_Form_Element_Text(
        'origin_author',
        NULL,
        NULL,
        _t('文章出处名称'),
        _t('若为转载文章可填写来源名称（配合开启「正文底部版权/转载说明」展示）')
    );
    $layout->addItem($originAuthor);
    $originUrl = new Typecho_Widget_Helper_Form_Element_Text(
        'origin_url',
        NULL,
        NULL,
        _t('文章出处链接'),
        _t('转载文章原文链接（需以 http:// 或 https:// 开头）')
    );
    $layout->addItem($originUrl);
    $pageLinksId = new Typecho_Widget_Helper_Form_Element_Text(
        'page_links_id',
        NULL,
        NULL,
        _t('友情链接筛选分类（仅友链页模板有效）'),
        _t('填写要展示的友链分类名称（sort），多个用逗号 <code>,</code> 或 <code>|</code> 分隔，按填写顺序分组展示；留空则展示全部分类')
    );
    $layout->addItem($pageLinksId);
    $useThemeLinkForward = new Typecho_Widget_Helper_Form_Element_Radio(
        'use_theme_link_forward',
        array('0' => _t('直接跳转'), '1' => _t('使用主题跳转页')),
        '0',
        _t('友链页链接跳转方式（仅友链页模板有效）'),
        _t('选择「使用主题跳转页」后，友链页中的外部链接将通过 /go/ 安全跳转页打开')
    );
    $layout->addItem($useThemeLinkForward);
}
