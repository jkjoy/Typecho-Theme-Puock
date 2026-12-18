<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

if ((string)($this->options->cms_show_2box ?? '1') === '0') {
    return;
}

$cms2BoxNum = (int)($this->options->cms_show_2box_num ?? 6);
if ($cms2BoxNum <= 0) {
    $cms2BoxNum = 6;
}

$selectedMids = puock_parse_category_identifiers($this->options->cms_show_2box_id ?? '');
$allCategories = [];
$categoriesByMid = [];

$this->widget('Widget_Metas_Category_List')->to($categories);
while ($categories->next()) {
    $item = [
        'mid'       => (int)$categories->mid,
        'name'      => (string)$categories->name,
        'permalink' => (string)$categories->permalink,
    ];
    $allCategories[] = $item;
    $categoriesByMid[$item['mid']] = $item;
}

$displayCategories = [];
if (!empty($selectedMids)) {
    foreach ($selectedMids as $mid) {
        if (isset($categoriesByMid[$mid])) {
            $displayCategories[] = $categoriesByMid[$mid];
        }
    }
} else {
    $displayCategories = $allCategories;
}

if (empty($displayCategories)) {
    return;
}

$loadSvg = htmlspecialchars((string)$this->options->themeUrl . '/assets/img/load.svg', ENT_QUOTES, 'UTF-8');
?>
<div class="row row-cols-1 animated fadeInUp" id="magazines">
<?php foreach ($displayCategories as $catItem):
    $catMid = (int)$catItem['mid'];
    $catNameEsc = htmlspecialchars((string)$catItem['name'], ENT_QUOTES, 'UTF-8');
    $catLinkEsc = htmlspecialchars((string)$catItem['permalink'], ENT_QUOTES, 'UTF-8');
?>
<div class="col-md-6 pr-0 magazine">
    <div class="p-block">
        <div>
            <span class="t-lg puock-text pb-2 d-inline-block border-bottom border-primary">
                <a class="ta3 a-link" href="<?php echo $catLinkEsc; ?>">
                    <i class="fa fa-layer-group"></i>&nbsp;<?php echo $catNameEsc; ?>
                </a>
            </span>
        </div>
        <?php
        $this->widget('Widget_Archive@cms_category_' . $catMid, 'pageSize=' . $cms2BoxNum . '&type=category', 'mid=' . $catMid)->to($posts);
        if ($posts->have()):
            $postCount = 0;
            while ($posts->next()):
                $postCount++;
                $postTitleEsc = htmlspecialchars((string)$posts->title, ENT_QUOTES, 'UTF-8');
                $postPermalinkEsc = htmlspecialchars((string)$posts->permalink, ENT_QUOTES, 'UTF-8');
                if ($postCount === 1):
                    $postFields = function_exists('puock_get_item_fields') ? puock_get_item_fields($posts) : null;
                    $hasCustomCover = is_object($postFields) && !empty($postFields->cover);
                    $postCoverSource = (!empty($posts->hidden) || $hasCustomCover)
                        ? ''
                        : (function_exists('puock_build_public_html_for_cover') ? puock_build_public_html_for_cover($posts, false) : (string)($posts->text ?? ''));
                    $coverImage = getPostThumb($postCoverSource, $posts->cid, $postFields, 240, 160, 1, 85);
                    $coverEsc = htmlspecialchars((string)$coverImage, ENT_QUOTES, 'UTF-8');
                    $excerptText = '';
                    if (empty($posts->hidden) && is_object($postFields) && !empty($postFields->summary)) {
                        $rawSummary = (string)$postFields->summary;
                        if (function_exists('puock_strip_hidden_shortcodes')) {
                            $rawSummary = puock_strip_hidden_shortcodes($rawSummary);
                        }
                        $excerptText = trim(strip_tags($rawSummary));
                    } else {
                        ob_start();
                        $posts->excerpt(200, '...');
                        $excerptText = trim(strip_tags(ob_get_clean()));
                    }
        ?>
        <div class="mtb10 magazine-media-item">
            <a class="img ww" href="<?php echo $postPermalinkEsc; ?>">
                <img alt="<?php echo $postTitleEsc; ?>"
                     title="<?php echo $postTitleEsc; ?>"
                     src="<?php echo $loadSvg; ?>"
                     data-src="<?php echo $coverEsc; ?>"
                     class="lazy w-100 round-3"
                     height="80"
                     width="120" />
            </a>
            <div class="t-line-1">
                <h2 class="t-lg t-line-1">
                    <a class="a-link" title="<?php echo $postTitleEsc; ?>" href="<?php echo $postPermalinkEsc; ?>">
                        <?php echo $postTitleEsc; ?>
                    </a>
                </h2>
                <div class="t-md c-sub text-2line"><?php echo htmlspecialchars($excerptText, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>
        <?php else: ?>
        <div class="media-link media-row-2">
            <div class="t-lg t-line-1 row">
                <div class="col-lg-9 col-12 text-nowrap text-truncate">
                    <i class="fa fa-angle-right t-sm c-sub mr-1"></i>
                    <a class="a-link t-w-400 t-md" title="<?php echo $postTitleEsc; ?>" href="<?php echo $postPermalinkEsc; ?>"><?php echo $postTitleEsc; ?></a>
                </div>
                <div class="col-lg-3 text-end d-none d-lg-block">
                    <span class="c-sub t-sm"><?php $posts->date(); ?></span>
                </div>
            </div>
        </div>
        <?php endif;
            endwhile;
        else: ?>
            <p class="mt10 c-sub t-sm">该分类下暂无文章。</p>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
