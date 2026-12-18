<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$pkCardColClass = puock_get_card_col_class();
$pkIsCategoryPage = method_exists($this, 'is') && $this->is('category');
?>
<div class="row mr-0 ml-0">
<?php while ($this->next()):
    $pkPostData = puock_extract_post_item_data($this, $pkIsCategoryPage);
    echo puock_render_post_item_html($pkPostData, false, $pkCardColClass);
endwhile; ?>
</div>
