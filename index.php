<?php
/**
 *  一款功能齐全的简洁优雅的 Typecho 主题
 *  部分功能需要配合插件使用，详情请查看主题文档
 * 主题文档：https://www.imsun.org/puock-docs/
 * @package  Puock  
 * @author 老孙博客
 * @version 1.5.7
 * @link http://www.imsun.org
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$this->need('sticky.php');

$pkHomeRes = $GLOBALS['puock_home_query_result'] ?? [
    'page'        => puock_get_archive_current_page($this),
    'total_pages' => method_exists($this, 'getTotalPage') ? (int)$this->getTotalPage() : 1,
    'has_more'    => false,
    'config'      => puock_get_home_query_config(),
];
$pkHomeCfg = $pkHomeRes['config'];
$pkShowSidebar = !empty($this->options->showsidebar);
$pkIsListMode = !empty($this->options->listmodel);
?>
<div class="row row-cols-1">
<?php if ($pkShowSidebar): ?>
<div class="col-lg-8 col-md-12 animated fadeInLeft">
<div class="animated fadeInLeft">
<?php else: ?>
<div class="col-lg-12 col-md-12">
<div class="box-plr15">
<?php endif; ?>
<?php $this->need('slide.php'); ?>
<?php puock_render_cms_four_grid($this); ?>
<?php if (!empty($pkHomeCfg['cms_show_new'])): ?>
<div> <!--文章列表-->
<div id="posts">
<?php if ($this->have()): ?>
    <?php if ($pkIsListMode): ?>
        <div class="mr-0 ml-0">
            <?php while ($this->next()):
                $pkPostData = puock_extract_post_item_data($this, false);
                echo puock_render_post_item_html($pkPostData, true);
            endwhile; ?>
        </div>
    <?php else: ?>
        <?php $this->need('card.php'); ?>
    <?php endif; ?>

    <?php if (!empty($pkHomeCfg['show_load_more'])): ?>
        <?php if (!empty($pkHomeRes['has_more'])): ?>
            <div class="text-center mt20 mb20">
                <button type="button"
                        id="load-more-btn"
                        class="btn btn-sm btn-outline-primary"
                        data-paged="<?php echo (int)$pkHomeRes['page']; ?>"
                        data-url="<?php echo htmlspecialchars((string)$this->options->siteUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="fa fa-plus"></i> 加载更多
                </button>
            </div>
        <?php endif; ?>
    <?php elseif (!empty($pkHomeCfg['show_pagination']) && $pkHomeRes['total_pages'] > 1): ?>
        <div class="mt20 p-flex-s-right">
            <?php $this->pageNav('&laquo;', '&raquo;', 1, '...', array(
                'wrapTag'      => 'ul',
                'wrapClass'    => 'pagination comment-ajax-load',
                'itemTag'      => 'li',
                'textTag'      => 'span',
                'currentClass' => 'cur',
                'prevClass'    => 'prev',
                'nextClass'    => 'next',
            )); ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php puock_render_content_none($this); ?>
<?php endif; ?>
</div>
</div>
<?php endif; ?>
</div>
</div>
<?php if ($pkShowSidebar): $this->need('sidebar.php'); endif; ?>
</div>
<?php $this->need('footer.php'); ?>
