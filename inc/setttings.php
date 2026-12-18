<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
function themeConfig($form)
{   
    themeAutoUpgradeNotice();
    echo '<style>.typecho-page-title h2 {font-weight: 600;color: #737373;}.typecho-page-title h2:before {content: "#";margin-right: 6px;color: #ff6d6d; font-size: 20px;font-weight: 600;}.themeConfig h3 {color: #737373;font-size: 20px;}.themeConfig h3:before {content: "[";margin-right: 5px;color: #ff6d6d;font-size: 25px;}.themeConfig h3:after {content: "]";margin-left: 5px;color: #ff6d6d;font-size: 25px;}.themeConfiginfo{border: 1px solid #ffadad;padding: 20px;margin: -15px 10px 25px 0;background: #ffffff;border-radius: 5px;color: #ff6d6d;}</style>';
    $logoUrl = new Typecho_Widget_Helper_Form_Element_Text('logoUrl', NULL, NULL, _t('<span class="themeConfig"><h3>博客设置</h3></span><div class="themeConfiginfo">全局设置</div>站点 LOGO 地址'), _t('建议尺寸 100px * 100px,不填写则使用站点标题'));
    $form->addInput($logoUrl);
    $icoUrl = new Typecho_Widget_Helper_Form_Element_Text('icoUrl', NULL, NULL, _t('站点 Favicon 地址'), _t('建议尺寸 16px * 16px,不填写则使用默认图标'));
    $form->addInput($icoUrl);
    $primaryColor = new Typecho_Widget_Helper_Form_Element_Text('primaryColor', NULL, NULL, _t('主题主色调'), _t('默认浅蓝色 <b style=color:red>#A7E6F4</b> 常见的<a href="https://tool.imsun.org/" target="_blank">颜色选择器</a>'));
    $form->addInput($primaryColor);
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
    $off_img_viewer = new Typecho_Widget_Helper_Form_Element_Radio('off_img_viewer',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'0', _t('<span class="themeConfig"><h3>文章页设置</h3></span><div class="themeConfiginfo">文章页面的相关设置</div>图片灯箱效果'));
    $form->addInput($off_img_viewer);
    $off_code_highlighting = new Typecho_Widget_Helper_Form_Element_Radio('off_code_highlighting',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'0', _t('代码高亮显示'));
    $form->addInput($off_code_highlighting);
    $main_lazy_img = new Typecho_Widget_Helper_Form_Element_Radio('main_lazy_img',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'0', _t('文章图片懒加载'));
    $form->addInput($main_lazy_img);
    $use_post_menu = new Typecho_Widget_Helper_Form_Element_Radio('use_post_menu',
    array('0'=> _t('开启'), '1'=> _t('关闭')),'1', _t('文章目录生成'), _t('选择开启则在文章页显示文章目录'));
    $form->addInput($use_post_menu);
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
    '0', _t('<br><span class="themeConfig"><h3>侧边栏设置</h3></span><div class="themeConfiginfo">如果选择关闭侧边栏则下方的侧边栏显示设置将无效</div>全局侧边栏显示'), _t('选择关闭则侧边栏在所有页面均不显示'));
    $form->addInput($showsidebar);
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
}
