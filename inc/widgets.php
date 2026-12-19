<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 获取站点统计信息（包含当前登录用户信息）
 * @return array
 */
function get_site_statistics() {
    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();
    
    // 获取当前登录用户对象
    $currentUser = Typecho_Widget::widget('Widget_User');
    
    // 如果用户未登录，获取默认uid=1的用户
    if (!$currentUser->hasLogin()) {
        $defaultUser = $db->fetchRow($db->select()->from('table.users')->where('uid = ?', 1));
        $email = $defaultUser['mail'];
        $nickname = $defaultUser['screenName'];
    } else {
        // 用户已登录，使用当前用户信息
        $email = $currentUser->mail;
        $nickname = $currentUser->screenName;
    }
    
    // 获取用户设置的 Gravatar 镜像
    $cnavatar = Helper::options()->cnavatar ? Helper::options()->cnavatar : 'https://cravatar.cn/avatar/';
    $hash = md5($email);
    $avatar = rtrim($cnavatar, '/') . '/' . $hash . '?s=80&d=identicon';
    
    // 其余统计信息保持不变
    $totalWords = $db->fetchObject($db->select('SUM(LENGTH(text)) AS wordCount')->from('table.contents')->where('type = ?', 'post')->where('status = ?', 'publish'))->wordCount;
    $tagsCount = $db->fetchObject($db->select(array('COUNT(*)' => 'num'))->from('table.metas')->where('type = ?', 'tag'))->num;
    $userCount = $db->fetchObject($db->select(array('COUNT(*)' => 'num'))->from('table.users'))->num;
    $postCount = $db->fetchObject($db->select(array('COUNT(*)' => 'num'))->from('table.contents')->where('type = ?', 'post')->where('status = ?', 'publish'))->num;
    $commentCount = $db->fetchObject($db->select(array('COUNT(*)' => 'num'))->from('table.comments'))->num;
    $totalViews = $db->fetchObject(
        $db->select(array('SUM(views)' => 'viewsum'))->from('table.contents')->where('type = ?', 'post')->where('status = ?', 'publish')
    )->viewsum;
    if ($totalViews === null) $totalViews = 0;
    
    return [
        'nickname' => $nickname, // 昵称
        'avatar' => $avatar, // 头像URL
        'userCount' => $userCount, // 用户总数
        'postCount' => $postCount,// 文章总数
        'commentCount' => $commentCount, // 评论总数
        'totalViews' => $totalViews, // 文章总浏览量
        'tagsCount' => $tagsCount, // 标签总数
        'totalWords' => $totalWords, // 文章总字数
        'isLogin' => $currentUser->hasLogin() // 添加一个是否登录的标志
    ];
}

/**
 * 渲染侧边栏小工具模块（桌面端 #sidebar 与移动端抽屉 #mobile-sidebar 共用，请求内缓存避免重复查询）
 */
function puock_render_sidebar_widgets($archive): void
{
    static $cachedHtml = null;
    if ($cachedHtml !== null) {
        echo $cachedHtml;
        return;
    }

    $options = Helper::options();
    $sidebarBlock = $options->sidebarBlock;
    if (!is_array($sidebarBlock)) {
        $sidebarBlock = ['ShowSearch', 'ShowAdmin', 'ShowRecentPosts', 'ShowHotViews', 'ShowHotPosts', 'ShowRecentComments', 'ShowTags'];
    }
    $isCommentClosed = function_exists('puock_is_comment_closed_globally') && puock_is_comment_closed_globally();

    ob_start();
    if (in_array('ShowSearch', $sidebarBlock, true)): ?>
        <div class="p-block">
            <div>
                <span class="t-lg border-bottom border-primary puock-text pb-2">
                    <i class="fa fa-search mr-1"></i>文章搜索
                </span>
            </div>
            <div class="mt20">
                <form class="global-search-form" action="<?php $options->siteUrl(); ?>" method="get">
                    <div class="input-group">
                        <input type="text" name="s" class="form-control t-md" placeholder="输入关键字回车搜索">
                    </div>
                </form>
            </div>
        </div>
    <?php endif;

    if (in_array('ShowAdmin', $sidebarBlock, true)):
        $stats = get_site_statistics();
        $pkSidebarBgRaw = !empty($options->bgUrl) ? (string)$options->bgUrl : '';
        $pkSidebarBgSafe = ($pkSidebarBgRaw !== '' && (!function_exists('puock_is_safe_download_url') || puock_is_safe_download_url($pkSidebarBgRaw)))
            ? $pkSidebarBgRaw
            : $options->themeUrl . '/assets/img/cover.png';
        ?>
        <div class="widget-puock-author widget">
            <div class="header" style="background-image: url('<?php echo htmlspecialchars((string)$pkSidebarBgSafe, ENT_QUOTES, 'UTF-8'); ?>')">
                <img src='<?php $options->themeUrl('assets/img/load.svg'); ?>' class='lazy avatar' data-src='<?php echo htmlspecialchars((string)$stats['avatar'], ENT_QUOTES, 'UTF-8'); ?>' alt='<?php echo htmlspecialchars((string)$stats['nickname'], ENT_QUOTES, 'UTF-8'); ?>' title='<?php echo htmlspecialchars((string)$stats['nickname'], ENT_QUOTES, 'UTF-8'); ?>' />
            </div>
            <div class="content t-md puock-text">
                <div class="text-center p-2">
                    <div class="t-lg"><?php echo htmlspecialchars((string)$stats['nickname'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="mt10 t-sm"><?php $options->description(); ?></div>
                </div>
                <div class="row mt10">
                    <div class="col-3 text-center">
                        <div class="c-sub t-sm">用户数</div>
                        <div><?php echo (int)$stats['userCount']; ?></div>
                    </div>
                    <div class="col-3 text-center">
                        <div class="c-sub t-sm">文章数</div>
                        <div><?php echo (int)$stats['postCount']; ?></div>
                    </div>
                    <div class="col-3 text-center">
                        <div class="c-sub t-sm">评论数</div>
                        <div><?php echo (int)$stats['commentCount']; ?></div>
                    </div>
                    <div class="col-3 text-center">
                        <div class="c-sub t-sm">阅读量</div>
                        <div><?php echo (int)$stats['totalViews']; ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif;

    if (in_array('ShowRecentPosts', $sidebarBlock, true)): ?>
        <div class="pk-widget p-block">
            <div>
                <span class="t-lg border-bottom border-primary puock-text pb-2">
                    <i class="fa fa-chart-simple mr-1"></i>最新文章
                </span>
            </div>
            <div class="mt20">
                <?php \Widget\Contents\Post\Recent::alloc()->parse('<div class="media-link mt20"><h2 class="t-lg t-line-1" title="{title}"><i class="fa fa-angle-right t-sm c-sub mr-1"></i> <a class="a-link t-w-400 t-md" title="{title}" href="{permalink}">{title}</a> </h2></div>'); ?>
            </div>
        </div>
    <?php endif;

    if (in_array('ShowHotViews', $sidebarBlock, true)):
        $hotViewsLimit = (int)($options->sidebarHotViewsLimit ?? 0);
        if ($hotViewsLimit <= 0) {
            $hotViewsLimit = 5;
        }
        $db = Typecho_Db::get();
        $hotViewPosts = [];
        try {
            $hotViewPosts = $db->fetchAll(
                $db->select(
                    'table.contents.cid',
                    'table.contents.title',
                    'table.contents.slug',
                    'table.contents.created',
                    'table.contents.authorId',
                    'table.contents.type',
                    'table.contents.status',
                    'table.contents.views',
                    'table.contents.order',
                    'table.contents.template'
                )
                    ->from('table.contents')
                    ->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status = ?', 'publish')
                    ->where('table.contents.password IS NULL')
                    ->order('table.contents.views', Typecho_Db::SORT_DESC)
                    ->limit($hotViewsLimit)
            );
        } catch (Throwable $e) {
            $hotViewPosts = [];
        }
        if (!empty($hotViewPosts)): ?>
            <div class="pk-widget p-block">
                <div>
                    <span class="t-lg border-bottom border-primary puock-text pb-2">
                        <i class="fa-regular fa-eye"></i> 热门文章
                    </span>
                </div>
                <div class="mt20">
                    <?php foreach ($hotViewPosts as $post):
                        $permalink = function_exists('puock_build_post_permalink')
                            ? puock_build_post_permalink($post)
                            : Typecho_Router::url('post', $post, $options->index);
                        if (empty($post['title']) || empty($permalink)) {
                            continue;
                        }
                        ?>
                        <div class="media-link mt20">
                            <h2 class="t-lg t-line-1" title="<?php echo htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="fa fa-angle-right t-sm c-sub mr-1"></i>
                                <a class="a-link t-w-400 t-md"
                                   title="<?php echo htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                   href="<?php echo htmlspecialchars((string)$permalink, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </h2>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif;
    endif;

    if (in_array('ShowHotPosts', $sidebarBlock, true)):
        $hotPostsLimit = (int)($options->sidebarHotPostsLimit ?? 0);
        if ($hotPostsLimit <= 0) {
            $hotPostsLimit = 5;
        }
        $db = Typecho_Db::get();
        $hotPosts = [];
        try {
            $hotPosts = $db->fetchAll(
                $db->select(
                    'table.contents.cid',
                    'table.contents.title',
                    'table.contents.slug',
                    'table.contents.created',
                    'table.contents.authorId',
                    'table.contents.type',
                    'table.contents.status',
                    'table.contents.commentsNum',
                    'table.contents.order',
                    'table.contents.template'
                )
                    ->from('table.contents')
                    ->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status = ?', 'publish')
                    ->where('table.contents.password IS NULL')
                    ->order('table.contents.commentsNum', Typecho_Db::SORT_DESC)
                    ->limit($hotPostsLimit)
            );
        } catch (Throwable $e) {
            $hotPosts = [];
        }
        if (!empty($hotPosts)): ?>
            <div class="pk-widget p-block">
                <div>
                    <span class="t-lg border-bottom border-primary puock-text pb-2">
                        <i class="fa-solid fa-fire"></i> 热评文章
                    </span>
                </div>
                <div class="mt20">
                    <?php foreach ($hotPosts as $post):
                        $permalink = function_exists('puock_build_post_permalink')
                            ? puock_build_post_permalink($post)
                            : Typecho_Router::url('post', $post, $options->index);
                        if (empty($post['title']) || empty($permalink)) {
                            continue;
                        }
                        ?>
                        <div class="media-link mt20">
                            <h2 class="t-lg t-line-1" title="<?php echo htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="fa fa-angle-right t-sm c-sub mr-1"></i>
                                <a class="a-link t-w-400 t-md"
                                   title="<?php echo htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                   href="<?php echo htmlspecialchars((string)$permalink, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </h2>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif;
    endif;

    if (!$isCommentClosed && in_array('ShowRecentComments', $sidebarBlock, true)): ?>
        <div class="pk-widget p-block">
            <div>
                <span class="t-lg border-bottom border-primary puock-text pb-2">
                    <i class="fa fa-comment mr-1"></i>最新评论
                </span>
            </div>
            <div class="mt20">
                <div class="min-comments t-md">
                    <?php
                    \Widget\Comments\Recent::alloc(['ignoreAuthor' => true])->to($recentComments);
                    while ($recentComments->next()):
                        if (empty($recentComments->parentContent) || !is_array($recentComments->parentContent)) {
                            continue;
                        }
                        $isLocked = function_exists('puock_is_comment_author_only')
                            && puock_is_comment_author_only($recentComments)
                            && (!function_exists('puock_can_view_comment') || !puock_can_view_comment($recentComments));
                        ?>
                        <div class="comment t-md t-line-1">
                            <?php echo $recentComments->gravatar('40', ''); ?>
                            <a class="puock-link" href="<?php $recentComments->permalink(); ?>">
                                <span class="ta3 link-hover"><?php $recentComments->author(false); ?></span>
                            </a>
                            <?php if ($isLocked): ?>
                                <span class="c-sub t-w-400"><i class="fa fa-lock me-1"></i>评论仅对作者可见</span>
                            <?php else: ?>
                                <span class="c-sub t-w-400"><?php $recentComments->excerpt(35, '...'); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    <?php endif;

    if (in_array('ShowTags', $sidebarBlock, true)):
        $tagsLimit = (int)($options->sidebarTagsLimit ?? 0);
        if ($tagsLimit <= 0) {
            $tagsLimit = 50;
        }
        $tags = \Widget\Metas\Tag\Cloud::alloc('sort=count&desc=1&limit=' . $tagsLimit);
        if ($tags->have()):
            $colors = ['bg-primary', 'bg-secondary', 'bg-success', 'bg-danger', 'bg-warning', 'bg-info'];
            $tagIdx = 0;
            ?>
            <div class="pk-widget p-block">
                <div>
                    <span class="t-lg border-bottom border-primary puock-text pb-2">
                        <i class="fa fa-tag mr-1"></i>标签云
                    </span>
                </div>
                <div class="mt20">
                    <div class="widget-puock-tag-cloud">
                        <?php while ($tags->next()): ?>
                            <a href="<?php $tags->permalink(); ?>" title="<?php $tags->name(); ?>"
                               class="badge <?php echo $colors[$tagIdx++ % count($colors)]; ?> ahfff">
                                <?php $tags->name(); ?>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        <?php endif;
    endif;

    $cachedHtml = (string)ob_get_clean();
    echo $cachedHtml;
}