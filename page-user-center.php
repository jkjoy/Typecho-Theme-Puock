<?php
/**
 * 用户中心
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$pkUcTab = isset($_GET['tab']) ? (string)$_GET['tab'] : 'profile';
$pkUcMenus = function_exists('puock_uc_get_menus') ? puock_uc_get_menus() : [];
if (!isset($pkUcMenus[$pkUcTab])) {
    $pkUcTab = 'profile';
}

$this->need('header.php');
?>
<div id="breadcrumb" class="<?php echo puock_box_anim_class('animated fadeInUp'); ?>">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a class="a-link" href="<?php $this->options->siteUrl(); ?>">首页</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php $this->title(); ?></li>
        </ol>
    </nav>
</div>
<?php
if (function_exists('puock_render_user_center_body')) {
    puock_render_user_center_body($this, $pkUcTab, (string)$this->permalink);
}
$this->need('footer.php');
