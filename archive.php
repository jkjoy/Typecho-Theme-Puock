<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$pkShowSidebar = !empty($this->options->showsidebar);
$pkIsListMode = !empty($this->options->listmodel);
$pkIsCategory = $this->is('category');
$pkCatCtx = $pkIsCategory ? puock_get_current_category_context($this) : ['current' => null, 'ancestors' => [], 'children' => []];

if ($pkIsCategory && !empty($pkCatCtx['current'])) {
    puock_apply_category_sticky_query($this, $pkCatCtx);
}
puock_preload_views_for_archive($this);
?>
<?php if ($pkIsCategory): ?>
<div class="cat-top-info mb15">
    <?php puock_render_archive_breadcrumb($this, $pkCatCtx); ?>
    <?php if (!empty($pkCatCtx['children'])): ?>
        <div class="mt10 row pl-3 ps-3 child-cat">
            <?php foreach ($pkCatCtx['children'] as $catChild): ?>
                <div class="col-lg-2 col-md-3 col-sm-4 col-6 pl-0 ps-0 text-center">
                    <a href="<?php echo htmlspecialchars((string)$catChild['permalink'], ENT_QUOTES, 'UTF-8'); ?>"
                       class="a-link t-md ta3 p-block pt-2 pb-2 d-inline-block w-100 abhl ww">
                        <span><?php echo htmlspecialchars((string)$catChild['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php else: ?>
    <?php puock_render_archive_breadcrumb($this, $pkCatCtx); ?>
<?php endif; ?>

<div class="row row-cols-1">
<?php if ($pkShowSidebar): ?>
<div class="col-lg-8 col-md-12 animated fadeInLeft">
<div class="animated fadeInLeft">
<?php else: ?>
<div class="col-lg-12 col-md-12">
<div class="box-plr15">
<?php endif; ?>
<div> <!--文章列表-->
<div id="posts">
<?php if ($this->have()): ?>
    <?php if ($pkIsListMode): ?>
        <div class="mr-0 ml-0">
            <?php while ($this->next()):
                $pkPostData = puock_extract_post_item_data($this, $pkIsCategory);
                echo puock_render_post_item_html($pkPostData, true);
            endwhile; ?>
        </div>
    <?php else: ?>
        <?php $this->need('card.php'); ?>
    <?php endif; ?>

    <?php if ($this->getTotalPage() > 1): ?>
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
</div>
</div>
<?php if ($pkShowSidebar): $this->need('sidebar.php'); endif; ?>
</div>
<?php $this->need('footer.php'); ?>
