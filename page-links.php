<?php 
/**
 * 友情链接
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$pkLinkFields = function_exists('puock_get_item_fields') ? puock_get_item_fields($this) : null;
$pkSortFilter = is_object($pkLinkFields) ? trim((string)($pkLinkFields->page_links_id ?? '')) : '';
$pkUseLinkForward = is_object($pkLinkFields) && (string)($pkLinkFields->use_theme_link_forward ?? '0') === '1';

ob_start();
$this->title();
$pkPageTitle = trim(ob_get_clean());

$pkLinkGroups = function_exists('puock_get_grouped_friend_links')
    ? puock_get_grouped_friend_links($pkSortFilter, $pkPageTitle !== '' ? $pkPageTitle : '友情链接', 64)
    : [];
$pkLoadSvg = htmlspecialchars((string)$this->options->themeUrl . '/assets/img/load.svg', ENT_QUOTES, 'UTF-8');

ob_start();
$this->content();
$pkPageBody = trim(parse_shortcodes(ob_get_clean(), $this));
?>
<div id="breadcrumb" class="<?php echo puock_box_anim_class('animated fadeInUp'); ?>">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a class="a-link" href="<?php $this->options->siteUrl(); ?>">首页</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php $this->title(); ?></li>
        </ol>
    </nav>
</div>    
<div id="page-links">
    <div id="page" class="row row-cols-1">
        <div id="posts" class="col-12 <?php echo puock_box_anim_class('animated fadeInLeft'); ?>">
            <?php if ($pkPageBody !== ''): ?>
            <div class="mb20 p-block puock-text <?php echo puock_entry_content_class(); ?>">
                <?php echo $pkPageBody; ?>
            </div>
            <?php endif; ?>
            <div class="puock-text no-style">
                <?php if (!empty($pkLinkGroups)): ?>
                    <?php foreach ($pkLinkGroups as $group): ?>
                    <div class="p-block links-main" id="page-links-<?php echo htmlspecialchars((string)$group['id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <h6><?php echo htmlspecialchars((string)$group['name'], ENT_QUOTES, 'UTF-8'); ?></h6>
                        <div class="links-main-box row t-sm">
                            <?php foreach ($group['links'] as $link):
                                $href = (string)($link['url'] ?? '');
                                if ($pkUseLinkForward && function_exists('puock_is_external_url') && function_exists('puock_go_build_url') && puock_is_external_url($href)) {
                                    $href = puock_go_build_url($href);
                                }
                                $nameEsc = htmlspecialchars((string)($link['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $hrefEsc = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
                                $imgEsc = htmlspecialchars((string)($link['image'] ?? ''), ENT_QUOTES, 'UTF-8');
                                $rawDesc = trim((string)($link['description'] ?? ''));
                                $descEsc = htmlspecialchars($rawDesc !== '' ? $rawDesc : '暂无介绍', ENT_QUOTES, 'UTF-8');
                                $tooltipEsc = htmlspecialchars($rawDesc !== '' ? $rawDesc : (string)($link['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                                ?>
                                <a class="link-item a-link col-lg-3 col-md-4 col-sm-6 col-6"
                                   href="<?php echo $hrefEsc; ?>"
                                   target="_blank"
                                   rel="me noopener noreferrer"
                                   title="<?php echo $tooltipEsc; ?>"
                                   data-bs-toggle="tooltip">
                                    <div class="clearfix puock-bg">
                                        <img src="<?php echo $pkLoadSvg; ?>"
                                             class="lazy md-avatar"
                                             data-src="<?php echo $imgEsc; ?>"
                                             alt="<?php echo $nameEsc; ?>">
                                        <div class="info">
                                            <p class="ms-1 text-nowrap text-truncate"><?php echo $nameEsc; ?></p>
                                            <p class="c-sub ms-1 text-nowrap text-truncate"><?php echo $descEsc; ?></p>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-block links-main">
                        <h6><?php $this->title(); ?></h6>
                        <div class="c-sub t-sm">暂无友情链接，可在友情链接插件或主题设置中添加。</div>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (!puock_is_comment_closed_globally() && $this->allow('comment')): $this->need('comments.php'); endif; ?>
        </div>
    </div>
</div>
<?php $this->need('footer.php'); ?>