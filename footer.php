<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
if ($this->is('index') && empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])):
if ($this->options->cmsmodel && (string)($this->options->cms_show_2box ?? '1') !== '0'):
$this->need('cms.php');
endif;
if ($this->options->friendlink):
$pkHomeLinkSort = puock_opt_str('index_link_sort', 'home');
$pkLinkPageUrl = trim((string)($this->options->link_page_url ?? ''));
if ($pkLinkPageUrl !== '' && function_exists('puock_sanitize_link_url')) {
    $pkLinkPageUrl = puock_sanitize_link_url($pkLinkPageUrl, true);
}
?>
<div class="p-block index-links">
<div class="p-flex-sbc">
<span class="t-lg puock-text pb-2 d-inline-block border-bottom border-primary">
<i class="fa fa-link"></i> 友情链接
</span>
<?php if ($pkLinkPageUrl !== ''): ?>
<a class="c-sub-a t-sm" href="<?php echo htmlspecialchars($pkLinkPageUrl, ENT_QUOTES, 'UTF-8'); ?>">更多链接 <i class="fa fa-angle-right"></i></a>
<?php endif; ?>
</div>
<div class="mt20 t-md index-links-box"> 
<?php
$pkHomeLinksHtml = puock_output_friend_links(
    '<a class="badge links-item" href="{url}" target="_blank" title="{title}" rel="nofollow noopener">{name}</a>',
    0,
    $pkHomeLinkSort,
    32,
    'HTML'
);
echo $pkHomeLinksHtml !== '' ? $pkHomeLinksHtml : '<span class="c-sub t-sm">暂无友情链接</span>';
?>
</div>
</div>
<?php endif;endif; ?>
 <!--全局下方-->
<?php if($this->options->adlistfoot): ?>
<div class="puock-text p-block t-md ad-global-bottom"><?php $this->options->adlistfoot(); ?></div>
<?php endif; ?>
</main>
<?php
$pkMobileSidebarEnable = puock_opt_bool('mobile_sidebar_enable', puock_opt_bool('showsidebar', false));
$pkScTcToggle = puock_opt_bool('cn_sc_tc_toggle', false);
$pkScTcDefault = strtolower(trim(puock_opt_str('cn_sc_tc_default', 'sc')));
if (!in_array($pkScTcDefault, ['sc', 'tc'], true)) {
    $pkScTcDefault = 'sc';
}
$pkNeedOpenCC = $pkScTcToggle || $pkScTcDefault === 'tc';
?>
<div id="post-menus" class="post-menus-box"> 
    <div id="post-menu-state" class="post-menu-toggle" title="打开或关闭文章目录"> 
        <i class="puock-text ta3 fa fa-bars"></i> 
    </div> 
    <div id="post-menu-content" class="animated slideInRight mini-scroll"> 
        <div id="post-menu-head"> </div> 
        <div id="post-menu-content-items">
        </div> 
    </div>
</div>
<div id="rb-float-actions"> 
    <?php if ($this->is('post') && !puock_is_comment_closed_globally() && empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])): ?>
    <div data-to-area="#comments" class="p-block" title="直达评论"><i class="fa-regular fa-comments puock-text"></i></div>
    <?php endif; ?>
    <?php if ($pkMobileSidebarEnable): ?>
    <div id="mobile-sidebar-toggle" class="p-block d-lg-none" title="侧边栏" role="button" tabindex="0" aria-label="展开移动端侧边栏"><i class="fa-solid fa-bars-progress puock-text"></i></div>
    <?php endif; ?>
    <div data-to="top" class="p-block" title="返回顶部"><i class="fa fa-arrow-up puock-text"></i></div>
    <div data-to="bottom" class="p-block" title="直达底部"><i class="fa fa-arrow-down puock-text"></i></div>
</div>
<footer id="footer">
    <div class="container">
        <div class="row row-cols-md-1">
            <?php if($this->options->footerinfo): ?>
            <div class="col-md-6">
                <div>
                    <span class="t-md pb-2 d-inline-block border-bottom border-primary"><i class="fa-regular fa-bell"></i> 联系我们</span>
                </div>
                <p class="mt20 t-md">
                    <?php $this->options->footerinfo(); ?>
                </p>
            </div>
            <?php endif; ?>
            <?php if($this->options->footercopyright): ?>
            <div class="col-md-6">
                <div>
                    <span class="t-md pb-2 d-inline-block border-bottom border-primary"><i class="fa-regular fa-copyright"></i> 版权说明</span>
                </div>
                <p class="mt20 t-md">
                    <?php $this->options->footercopyright(); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="mt20 text-center t-md">
        <div class="info"> 
            <p><?php $this->options->tongji(); ?></p>
            <a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow" title="备案信息"><?php $this->options->ICP(); ?></a>
                &copy; <?php echo date('Y'); ?> <?php $this->options->title(); ?>
            <div class="fs12 mt10 c-sub"> 
                <span>  &nbsp;Theme by 
                    <a target="_blank" class="c-sub" title="Puock v<?php echo get_theme_version(); ?>" href="https://github.com/jkjoy/typecho-theme-puock">Puock</a> 
                </span> 
                <span>  &nbsp;Powered by 
                    <a target="_blank" class="c-sub" title="Typecho" href="https://typecho.org">Typecho</a> 
                    <p class="hidden"><a target="_blank" class="c-sub" title="老孙博客" href="https://imsun.org">老孙博客</a>制作</p>
                </span>
            </div>
        </div>
    </div>
</footer>
</div>
<?php if ($pkMobileSidebarEnable): ?>
<!-- 移动端抽屉侧边栏 -->
<div id="mobile-sidebar" class="mobile-sidebar" aria-hidden="true">
    <div class="mobile-sidebar-content">
        <div class="mobile-sidebar-header">
            <h3 class="mobile-sidebar-title"><?php $this->options->title(); ?></h3>
            <div id="mobile-sidebar-close" class="mobile-sidebar-close" role="button" tabindex="0" aria-label="关闭侧边栏">
                <i class="fa-solid fa-circle-xmark puock-text"></i>
            </div>
        </div>
        <div class="mobile-sidebar-body">
            <?php if (function_exists('puock_render_sidebar_widgets')): puock_render_sidebar_widgets($this); endif; ?>
        </div>
    </div>
</div>
<div id="mobile-sidebar-overlay" class="mobile-sidebar-overlay"></div>
<?php endif; ?>
<div id="gt-validate-box"></div>
    <script data-instant>
        var puock_metas = {
            "home": <?php echo json_encode((string)$this->options->siteUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            "use_post_menu": <?php echo $this->options->use_post_menu === '0' ? 'true' : 'false'; ?>,
            "use_post_menu_open": <?php echo puock_opt_bool('use_post_menu_open', false) ? 'true' : 'false'; ?>,
            "is_single": <?php echo ($this->is('post') && empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])) ? 'true' : 'false'; ?>,
            "is_pjax": <?php echo puock_opt_bool('page_ajax_load', true) ? 'true' : 'false'; ?>,
            "main_lazy_img": <?php echo $this->options->main_lazy_img === '0' ? 'true' : 'false'; ?>,
            "link_blank_open": <?php echo puock_opt_bool('link_blank_content', true) ? 'true' : 'false'; ?>,
            "theme_mode": <?php echo json_encode(puock_get_theme_mode()); ?>,
            "mode_switch": <?php echo puock_opt_bool('theme_mode_s', true) ? 'true' : 'false'; ?>,
            "off_img_viewer": <?php echo $this->options->off_img_viewer === '1' ? 'true' : 'false'; ?>,
            "off_code_highlighting": <?php echo $this->options->off_code_highlighting === '1' ? 'true' : 'false'; ?>,
            "dplayer": <?php echo ((string)($this->options->dplayer ?? '0') === '1') ? 'true' : 'false'; ?>,
            "mobile_sidebar_enable": <?php echo $pkMobileSidebarEnable ? 'true' : 'false'; ?>,
            "cn_sc_tc_toggle": <?php echo $pkScTcToggle ? 'true' : 'false'; ?>,
            "cn_sc_tc_default": <?php echo json_encode($pkScTcDefault); ?>,
            "vd_comment_need_chinese": <?php echo puock_opt_bool('vd_comment_need_chinese', false) ? 'true' : 'false'; ?>
        };
    </script>
    <?php $pkVerFooter = htmlspecialchars((string)get_theme_version(), ENT_QUOTES, 'UTF-8'); ?>
    <script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/js/libs.min.js'); ?>?ver=<?php echo $pkVerFooter; ?>" id="puock-libs-js"></script>
    <?php if ((string)($this->options->dplayer ?? '0') === '1'): ?>
    <script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/dplayer/DPlayer.min.js'); ?>?ver=<?php echo $pkVerFooter; ?>" id="puock-dplayer-js"></script>
    <?php endif; ?>
    <?php if ($pkNeedOpenCC): ?>
    <script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/js/opencc-cn2t.js'); ?>?ver=<?php echo $pkVerFooter; ?>" id="puock-opencc-js"></script>
    <?php endif; ?>
    <script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/layer/layer.js'); ?>?ver=<?php echo $pkVerFooter; ?>" id="puock-layer-js"></script>
	<script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/js/spark-md5.min.js'); ?>?ver=<?php echo $pkVerFooter; ?>" id="puock-spark-md5-js"></script>
	<script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/js/html2canvas.min.js'); ?>?ver=<?php echo $pkVerFooter; ?>" id="puock-html2canvas-js"></script>
	<script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/js/qrcode.min.js'); ?>?t=<?php echo $pkVerFooter; ?>" id="puock-qrcode-js"></script>
	<script type="text/javascript" data-no-instant src="<?php $this->options->themeUrl('assets/js/puock.js'); ?>?t=<?php echo $pkVerFooter; ?>" id="puock-js"></script>
	    <?php
	    $pkNoticeRaw = \Typecho\Cookie::get('__typecho_notice');
	    $pkNoticeType = \Typecho\Cookie::get('__typecho_notice_type') ?: 'notice';
	    $pkNotices = [];
	    if (!empty($pkNoticeRaw)) {
	        $decoded = json_decode($pkNoticeRaw, true);
	        if (is_array($decoded)) {
	            $pkNotices = array_values(array_filter(array_map('strval', $decoded)));
	        } elseif (is_string($pkNoticeRaw)) {
	            $pkNotices = [trim($pkNoticeRaw)];
	        }
	        \Typecho\Cookie::delete('__typecho_notice');
	        \Typecho\Cookie::delete('__typecho_notice_type');
	        \Typecho\Cookie::delete('__typecho_notice_highlight');
	    }
	    if (!empty($pkNotices)): ?>
	    <script data-no-instant>
	        jQuery(function () {
	            var msgs = <?php echo json_encode($pkNotices, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	            var type = <?php echo json_encode($pkNoticeType, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	            var toastType = (type === 'success') ? TYPE_SUCCESS : (type === 'error') ? TYPE_DANGER : (type === 'warning') ? TYPE_WARNING : TYPE_INFO;
	            if (window.Puock && typeof window.Puock.toast === 'function') {
	                msgs.forEach(function (m) {
	                    if (m) window.Puock.toast(String(m), toastType);
	                });
	            }
	        });
	    </script>
	<?php endif; $this->footer(); ?>
</body>
</html>