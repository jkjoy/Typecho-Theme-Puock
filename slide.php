<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

if ((string)($this->options->index_carousel ?? '1') === '0') {
    return;
}

$currentPage = function_exists('puock_get_archive_current_page')
    ? puock_get_archive_current_page($this)
    : (method_exists($this, 'getCurrentPage') ? max(1, (int)$this->getCurrentPage()) : 1);
if ($currentPage > 1) {
    return;
}

$slides = puock_parse_media_list_lines($this->options->index_carousel_list ?? '');

// 若未填写自定义幻灯片列表，则回退兼容旧版文章 CID 配置
if (empty($slides)) {
    $slideSetting = trim((string)($this->options->slide ?? ''));
    if ($slideSetting === '') {
        return;
    }

    $slideCids = [];
    foreach (preg_split('/[\s,|，]+/', $slideSetting, -1, PREG_SPLIT_NO_EMPTY) as $cidRaw) {
        $cidRaw = trim((string)$cidRaw);
        if ($cidRaw !== '' && ctype_digit($cidRaw) && (int)$cidRaw > 0) {
            $slideCids[] = (int)$cidRaw;
        }
    }
    $slideCids = array_values(array_unique($slideCids));
    if (empty($slideCids)) {
        return;
    }

    $db = Typecho_Db::get();
    $select = $db->select(
        'table.contents.cid',
        'table.contents.title',
        'table.contents.slug',
        'table.contents.created',
        'table.contents.authorId',
        'table.contents.type',
        'table.contents.status',
        'table.contents.text',
        'table.contents.order',
        'table.contents.template'
    )
    ->from('table.contents')
    ->where('table.contents.type = ?', 'post')
    ->where('table.contents.status = ?', 'publish')
    ->where('(table.contents.password IS NULL OR table.contents.password = ?)', '')
    ->where('table.contents.cid IN (' . implode(',', $slideCids) . ')');

    try {
        $posts = $db->fetchAll($select);
    } catch (Throwable $e) {
        $posts = [];
    }
    if (empty($posts)) {
        return;
    }

    $postsByCid = [];
    foreach ($posts as $post) {
        $postsByCid[(int)$post['cid']] = $post;
    }

    $orderedPosts = [];
    foreach ($slideCids as $cid) {
        if (isset($postsByCid[$cid])) {
            $orderedPosts[] = $postsByCid[$cid];
        }
    }
    if (empty($orderedPosts)) {
        return;
    }

    $enrichedPosts = puock_enrich_post_rows_batch($orderedPosts);
    foreach ($enrichedPosts as $post) {
        $cid = (int)$post['cid'];
        $title = (string)($post['title'] ?? '');
        $permalink = (string)($post['puock_permalink'] ?? '');
        if ($title === '' || $permalink === '') {
            continue;
        }
        $slideFields = $post['puock_fields'] ?? null;
        $slideCoverHtml = (is_object($slideFields) && !empty($slideFields->cover))
            ? ''
            : (function_exists('puock_build_public_html_for_cover') ? puock_build_public_html_for_cover($post, false) : (string)($post['text'] ?? ''));
        $cover = getPostCover($slideCoverHtml, $cid, $slideFields);
        $slides[] = [
            'title' => $title,
            'img'   => $cover,
            'link'  => $permalink,
            'blank' => false,
        ];
    }
}

if (empty($slides)) {
    return;
}

$hideTitle = ((string)($this->options->index_carousel_hide_title ?? '0') === '1');
$swiperArgsJson = puock_get_carousel_swiper_args(count($slides));
?>
<!--轮播图-->
<div id="index-banners" data-swiper="init" data-swiper-class="index-banner-swiper"
    data-swiper-args='<?php echo htmlspecialchars($swiperArgsJson, ENT_QUOTES, 'UTF-8'); ?>'
    class="mb15">
    <div class="swiper index-banner-swiper">
        <div class="swiper-wrapper">
            <?php foreach ($slides as $item):
                $title = (string)($item['title'] ?? '');
                $titleEsc = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                $imgEsc = htmlspecialchars((string)($item['img'] ?? ''), ENT_QUOTES, 'UTF-8');
                $link = trim((string)($item['link'] ?? ''));
                $isBlank = !empty($item['blank']);
                ?>
                <div class="swiper-slide swiper-lazy">
                    <?php if ($link !== ''): ?>
                    <a data-no-instant href="<?php echo htmlspecialchars($link, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $isBlank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                    <?php else: ?>
                    <a data-no-instant href="javascript:void(0);">
                    <?php endif; ?>
                        <img class="w-100" src="<?php echo $imgEsc; ?>" alt="<?php echo $titleEsc; ?>">
                        <?php if (!$hideTitle && $title !== ''): ?>
                        <div class="swiper-title">
                            <div class="swiper-title-text"><?php echo $titleEsc; ?></div>
                        </div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-pagination"></div>
    </div>
</div>
