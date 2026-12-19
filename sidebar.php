<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<div id="sidebar" class="<?php echo puock_box_anim_class('animated fadeInRight'); ?> col-lg-4 d-none d-lg-block">
    <div class="sidebar-main">
        <?php puock_render_sidebar_widgets($this); ?>
    </div>
</div>
