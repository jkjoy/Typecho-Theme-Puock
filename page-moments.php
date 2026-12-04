<?php
/**
 * 瞬间页面
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>
<div id="breadcrumb" class="animated fadeInUp">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a class="a-link" href="<?php $this->options->siteUrl(); ?>">首页</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php $this->title() ?></li>
        </ol>
    </nav>
</div>
<div id="page-moments">
    <div class="row">
        <div id="post-main" class="col-lg-8 col-md-12<?php if ($this->options->showsidebar): ?> animated fadeInLeft<?php else:endif; ?>">
            <?php
            $limit = 5;
            $visibility = 'PUBLIC';
            $render = 'markdown';
            $page = 1;
            if (isset($this->request->page)) {
                $page = max(1, (int)$this->request->page);
            }

            $usePuockMoments = function_exists('puock_is_plugin_activated')
                && puock_is_plugin_activated('Puock')
                && class_exists('Puock_Plugin')
                && method_exists('Puock_Plugin', 'momentsOutputPuock');
            $total = 0;
            ?>
            <?php if (!$usePuockMoments && $this->user->hasLogin() && $this->user->pass('contributor', true)): ?>
                <?php if ($this->allow('comment')): ?>
                <div class="p-block mt20 mb20" id="<?php $this->respondId(); ?>">
                    <form method="post" action="<?php $this->commentUrl(); ?>" id="moment-publish-form" data-no-instant role="form">
                        <div class="form-group">
                            <textarea rows="3" name="text" id="moment-text" class="form-control form-control-sm t-sm" placeholder="记录此刻的想法...（支持 Markdown 与图片语法 ![描述](图片地址)）" required></textarea>
                        </div>
                        <div class="p-flex-sbc mt10">
                            <span class="t-sm c-sub">
                                <i class="fa-regular fa-pen-to-square mr-1"></i>以 <?php $this->user->screenName(); ?> 身份发布瞬间
                            </span>
                            <div>
                                <?php Typecho_Widget::widget('Widget_Security')->to($security); ?>
                                <input type="hidden" name="_" value="<?php echo htmlspecialchars($security->getToken($this->request->getRequestUrl()), ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="btn btn-primary btn-ssm">
                                    <i class="fa-regular fa-paper-plane"></i>&nbsp;发布瞬间
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div class="p-block mt20 mb20 c-sub t-sm">
                    <i class="fa fa-circle-info mr-1"></i>当前页面已关闭评论，如需在前台直接发布瞬间，请在后台编辑本独立页面时开启「允许评论」。
                </div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="mt20">
                <?php
                if ($usePuockMoments) {
                    Puock_Plugin::momentsOutputPuock($limit, $page, $visibility, $render);
                    try {
                        $db = Typecho_Db::get();
                        $prefix = $db->getPrefix();
                        $visibilityFilter = strtoupper(trim($visibility));
                        $countSql = $db->select(array('COUNT(*)' => 'num'))
                            ->from($prefix . 'moments')
                            ->where('rowStatus = ?', 'NORMAL');

                        if ($visibilityFilter !== 'ALL') {
                            $visibilityFilter = in_array($visibilityFilter, array('PUBLIC', 'PRIVATE'), true) ? $visibilityFilter : 'PUBLIC';
                            $countSql->where('visibility = ?', $visibilityFilter);
                        }

                        $countRow = $db->fetchObject($countSql);
                        $total = $countRow ? (int)$countRow->num : 0;
                    } catch (Throwable $e) {
                        $total = 0;
                    }
                } else {
                    $momentData = puock_fetch_comment_moments((int)$this->cid, $limit, $page);
                    $total = (int)($momentData['total'] ?? 0);
                    echo puock_render_comment_moments_html($momentData['items'] ?? []);
                }
                ?>
            </div>
            <?php
            if ($limit > 0 && $total > 0) {
                $totalPages = (int)ceil($total / $limit);

                if ($totalPages > 1) {
                    $baseUrl = preg_replace('/\\?.*/', '', $this->permalink);
                    $pageBase = $baseUrl . (strpos($baseUrl, '?') === false ? '?' : '&') . 'page=';
                    $window = 2;
                    $start = max(1, $page - $window);
                    $end = min($totalPages, $page + $window);
                    ?>
                    <div class="mt20 p-flex-s-right">
                        <ul class="pagination comment-ajax-load">
                            <?php if ($page > 1): ?>
                                <li class="prev">
                                    <a href="<?php echo htmlspecialchars($pageBase . ($page - 1), ENT_QUOTES, 'UTF-8'); ?>">&laquo;</a>
                                </li>
                            <?php endif; ?>
                            <?php if ($start > 1): ?>
                                <li>
                                    <a href="<?php echo htmlspecialchars($pageBase . 1, ENT_QUOTES, 'UTF-8'); ?>">1</a>
                                </li>
                                <?php if ($start > 2): ?>
                                    <li><span>...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <?php if ($i === $page): ?>
                                    <li class="cur">
                                        <a href="<?php echo htmlspecialchars($pageBase . $i, ENT_QUOTES, 'UTF-8'); ?>" aria-current="page">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php else: ?>
                                    <li>
                                        <a href="<?php echo htmlspecialchars($pageBase . $i, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($end < $totalPages): ?>
                                <?php if ($end < $totalPages - 1): ?>
                                    <li><span>...</span></li>
                                <?php endif; ?>
                                <li>
                                    <a href="<?php echo htmlspecialchars($pageBase . $totalPages, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo $totalPages; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($page < $totalPages): ?>
                                <li class="next">
                                    <a href="<?php echo htmlspecialchars($pageBase . ($page + 1), ENT_QUOTES, 'UTF-8'); ?>">&raquo;</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <?php
                }
            }
            ?>
        </div>
    <?php if ($this->options->showsidebar): $this->need('sidebar.php'); endif; ?>
    </div>
</div>
<?php $this->need('footer.php'); ?>