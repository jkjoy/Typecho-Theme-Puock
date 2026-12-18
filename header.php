<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, minimum-scale=1.0">
	    <script>
	        (function () {
	            if (!window.trustedTypes || !window.trustedTypes.createPolicy) return;
	
	            function ensureDefaultPolicy(win) {
	                if (!win || !win.trustedTypes || !win.trustedTypes.createPolicy) return;
	                try {
	                    win.trustedTypes.createPolicy('default', {
	                        createHTML: function (input) { return input; },
	                        createScript: function (input) { return input; },
	                        createScriptURL: function (input) { return input; }
	                    }, { allowDuplicates: true });
	                    return;
	                } catch (e) {}
	                try {
	                    win.trustedTypes.createPolicy('default', {
	                        createHTML: function (input) { return input; },
	                        createScript: function (input) { return input; },
	                        createScriptURL: function (input) { return input; }
	                    });
	                } catch (e) {}
	            }
	            try {
	                ensureDefaultPolicy(window);

	                var origAppendChild = Node.prototype.appendChild;
	                Node.prototype.appendChild = function (child) {
	                    var ret = origAppendChild.call(this, child);
	                    try {
	                        if (child && child.tagName === 'IFRAME' && child.contentWindow) {
	                            ensureDefaultPolicy(child.contentWindow);
	                        }
	                    } catch (e) {}
	                    return ret;
	                };
	
	                var origInsertBefore = Node.prototype.insertBefore;
	                Node.prototype.insertBefore = function (newNode, referenceNode) {
	                    var ret = origInsertBefore.call(this, newNode, referenceNode);
	                    try {
	                        if (newNode && newNode.tagName === 'IFRAME' && newNode.contentWindow) {
	                            ensureDefaultPolicy(newNode.contentWindow);
	                        }
	                    } catch (e) {}
	                    return ret;
	                };
	            } catch (e) {}
	        })();
	    </script>
    <meta http-equiv='content-language' content='zh_CN'>
    <title>
        <?php if (!empty($GLOBALS['puock_goto_active'])):
        echo htmlspecialchars((string)($GLOBALS['puock_goto_title'] ?? '即将离开本站'), ENT_QUOTES, 'UTF-8'); ?> 
        - 
        <?php $this->options->title();else:
            $this->archiveTitle([
                'category' => _t('分类 %s 下的文章'),
                'search'   => _t('包含关键字 %s 的文章'),
                'tag'      => _t('标签 %s 下的文章'),
                'author'   => _t('%s 发布的文章')
            ], '', ' - ');
            $this->options->title();
            if ($this->is('index')) echo ' - ';
            if ($this->is('index'))
                $this->options->description();endif; ?>
    </title>
    <link rel="canonical" href="<?php $this->options->siteUrl(); ?>">
    <meta name='robots' content='max-image-preview:large' />
    <?php $this->options->addhead(); ?>
    <?php
        $pkRawColor = trim((string)($this->options->primaryColor ?? ''));
        $pkSafeColor = preg_match('/^(?:#[0-9a-fA-F]{3,8}|(?:rgb|hsl)a?\(\s*[\d.%\s,]+\)|[a-zA-Z]{3,20})$/', $pkRawColor) ? $pkRawColor : '#A7E6F4';
        $pkThemeVer = htmlspecialchars((string)get_theme_version(), ENT_QUOTES, 'UTF-8');
        $pkIcoUrl = trim((string)($this->options->icoUrl ?? ''));
    ?>
    <style id='puock-inline-css' type='text/css'>
        body {--pk-c-primary: <?php echo htmlspecialchars($pkSafeColor, ENT_QUOTES, 'UTF-8'); ?> !important;}
        :root {--puock-block-not-tran: 80% !important;}
    </style> 
    <?php if ($pkIcoUrl !== ''): ?>
    <link rel="icon" href="<?php echo htmlspecialchars($pkIcoUrl, ENT_QUOTES, 'UTF-8'); ?>" sizes="32x32" />
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($pkIcoUrl, ENT_QUOTES, 'UTF-8'); ?>" />
	<?php endif; ?>
	<link rel="stylesheet" href="<?php $this->options->themeUrl('assets/css/style.lite.css'); ?>?ver=<?php echo $pkThemeVer; ?>" type="text/css" media="all" />
	<link rel="stylesheet" href="<?php $this->options->themeUrl('assets/css/highlight.css'); ?>?ver=<?php echo $pkThemeVer; ?>" type="text/css" media="all" />
	<?php if ((string)($this->options->dplayer ?? '0') === '1'): ?>
	<link rel="stylesheet" data-no-instant href="<?php $this->options->themeUrl('assets/dplayer/DPlayer.min.css'); ?>?ver=<?php echo $pkThemeVer; ?>" type="text/css" media="all" />
	<?php endif; ?>
	<script src='<?php $this->options->themeUrl('assets/js/jquery.min.js'); ?>?ver=<?php echo $pkThemeVer; ?>' type="text/javascript"></script>
	<!-- 通过自有函数输出HTML头部信息 -->
	<?php $this->header(); ?>
</head>
<body class="puock-auto custom-background">
    <div>
        <div id="header-box" class="animated fadeInDown"></div>
        <header id="header" class="animated fadeInDown blur">
            <div class="navbar navbar-dark shadow-sm">
                <div class="container"> 
                    <?php
                        $logoUrl = trim((string)($this->options->logoUrl ?? ''));
                        $useLogo = !empty($this->options->uselogo) && $logoUrl !== '';
                    ?>
                    <?php if ($useLogo): ?>
                    <a href="<?php $this->options->siteUrl(); ?>" id="logo" class="navbar-brand logo-loop-light">
                        <img id="logo-light" alt="logo" class="w-100 " src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>"> 
                        <img id="logo-dark" alt="logo" class="w-100 d-none" src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>"> 
                    </a>
                    <?php else: ?>
                    <a href="<?php $this->options->siteUrl(); ?>" id="logo" class="navbar-brand logo-loop-light"> 
                        <span class="puock-text txt-logo"><?php $this->options->title(); ?></span> 
                    </a>
                    <?php endif; ?>
                    <div class="d-none d-lg-block puock-links">
                    <div id="menus" class="t-md ">
                    <ul>
                    <?php if ($this->is('index')): ?>
                    <li class="menu-current current-menu-item"><?php else: ?><li><?php endif; ?>
                        <a class="nav-link" href="<?php $this->options->siteUrl(); ?>">
                           <?php _e('首页'); ?>
                        </a>
                    </li>
                    <li class='menu-item'>
                        <a class='ww' data-color='auto' href='#'>分类<i class="fa fa-chevron-down t-sm ml-1 menu-sub-icon"></i></a>
                        <ul class="sub-menu ">
                            <?php $categories = Typecho_Widget::widget('Widget_Metas_Category_List');while($categories->next()): ?>
                            <li class="menu-itemmenu-item-child">
                            <a href="<?php $categories->permalink(); ?>" class='ww' data-color='auto'>
                            <?php $categories->name(); ?>
                            </a>
                            </li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                    <?php \Widget\Contents\Page\Rows::alloc()->to($pages);while ($pages->next()): ?>
                    <li class="menu-item <?php if ($this->is('page', $pages->slug)) echo ' current-menu-item current_page_item menu-current'; ?>">
                        <a class='ww'
                            href="<?php $pages->permalink(); ?>"
                            title="<?php $pages->title(); ?>">
                            <?php $pages->title(); ?>
                        </a>
                    </li>
                    <?php endwhile;if($this->user->hasLogin()): ?> 
                        <li>
                            <a data-bs-toggle="tooltip" title="用户中心" href="/admin/" target="_blank">
                            <img alt="用户中心" src="<?php $stats = get_site_statistics();echo htmlspecialchars((string)$stats['avatar'], ENT_QUOTES, 'UTF-8'); ?>" class="min-avatar">
                            </a>
                        </li>
	                    <?php else: ?>
	                        <li>
	                            <a data-no-instant data-bs-toggle="tooltip" title="登入" data-title="登入" class="pk-login-open" href="<?php $this->options->loginUrl(); ?>" aria-label="登入">
	                                <i class="fa fa-right-to-bracket"></i>
	                            </a>
	                        </li>
	                    <?php endif; ?>
                        <li>
                            <button type="button" class="colorMode" data-bs-toggle="tooltip" title="模式切换" aria-label="模式切换">
                                <i class="fa fa-circle-half-stroke"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="search-modal-btn" data-bs-toggle="tooltip" title="搜索" aria-label="搜索">
                                <i class="fa fa-search"></i>
                            </button>
                        </li>
                        </ul>
                        </div>
                    </div>
                    <div class="mobile-menus d-block d-lg-none p-1 puock-text"> 
                        <i class="fa fa-bars t-md mr-2 mobile-menu-s"></i> 
                        <i class="fa fa-circle-half-stroke colorMode t-md mr-2"></i> 
                        <i class="search-modal-btn fa fa-search t-md position-relative" style="top:0.5px"></i> 
                    </div>
                </div>
            </div>
        </header>
        <div id="search" class="d-none">
            <div class="w-100 d-flex justify-content-center">
                <div id="search-main" class="container p-block">
                    <form class="global-search-form" action="<?php $this->options->siteUrl(); ?>">
                        <div class="search-layout">
                            <div class="search-input"> <input required type="text" name="s" class="form-control" placeholder="请输入搜索关键字"> </div>
                            <div class="search-start"> <button type="submit" class="btn-dark btn"><i class="fa fa-search mr-1"></i>搜索</button> </div>
                            <div class="search-close-btn"> <button type="button" class="btn-danger btn ml-1 search-modal-btn"><i class="fa fa-close"></i></button> </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div id="mobile-menu" class="d-none">
            <div class="menus">
                <div class="p-block">
                    <div class="text-end"><i class="fa fa-close t-xl puock-link mobile-menu-close ta3"></i></div>
                    <nav>
                        <ul class='puock-links t-md'>
                            <li class='menu-item current-menu-item'>
                                <span>
                                    <a href="<?php $this->options->siteUrl(); ?>">首页</a>
                                </span>
                            </li>
                            <?php \Widget\Contents\Page\Rows::alloc()->to($pages); while ($pages->next()): ?>
                            <li class='menu-item'>
                                <span>
                                    <a class='ww' href="<?php $pages->permalink(); ?>" title="<?php $pages->title(); ?>">
                                    <?php $pages->title(); ?>
                                    </a>
                                </span>
                            </li>
                            <?php endwhile; ?>
                            <li class='menu-item'>
                            <span><a href="#">分类</a>
                            <a href="#menu" data-bs-toggle="collapse"><i class="fa fa-chevron-down t-sm ml-1 menu-sub-icon"></i></a></span>
                            <ul id="menu" class="sub-menu collapse">
                            <?php $categories = Typecho_Widget::widget('Widget_Metas_Category_List');while($categories->next()): ?>
                            <li class="menu-item menu-item-type-post_type menu-item-object-page menu-item-child">
                            <span>
                            <a href="<?php $categories->permalink(); ?>" class='ww' data-color='auto'>
                            <?php $categories->name(); ?>
                            </a>
                            </span> 
                            </li>
                            <?php endwhile; ?>
                            </ul>
                            <?php if($this->user->hasLogin()): ?> 
                        <li>
                        <a data-bs-toggle="tooltip" title="用户中心" href="/admin/" target="_blank">
                            <img alt="用户中心" src="<?php $stats = get_site_statistics();echo htmlspecialchars((string)$stats['avatar'], ENT_QUOTES, 'UTF-8'); ?>" class="min-avatar">
                        </a>
                        </li>
	                    <?php else: ?>
	                    <li>
	                        <a data-no-instant data-bs-toggle="tooltip" title="登入" data-title="登入" class="pk-login-open" href="<?php $this->options->loginUrl(); ?>" aria-label="登入">
	                            <i class="fa fa-right-to-bracket"></i>
	                        </a>
	                    </li>
	                    <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
<div id="mobile-menu-backdrop" class="modal-backdrop d-none"></div>
<div id="search-backdrop" class="modal-backdrop d-none"></div>
<template id="pk-login-template">
    <div class="min-width-modal">
        <?php Typecho_Widget::widget('Widget_Security')->to($security); ?>
        <?php $pkLoginAction = Typecho_Router::url('do', array('action' => 'login', 'widget' => 'Login'), Typecho_Common::url('index.php', $this->options->rootUrl)); ?>
        <form id="front-login-form" action="<?php echo htmlspecialchars((string)$security->getTokenUrl($pkLoginAction, $this->request->getRequestUrl()), ENT_QUOTES, 'UTF-8'); ?>" method="post">
            <div class="mb15">
                <label for="_front_login_username" class="form-label">用户名/邮箱</label>
                <input type="text" name="name" class="form-control form-control-sm" id="_front_login_username" required placeholder="请输入用户名或邮箱">
            </div>
            <div class="mb15">
                <label for="_front_login_password" class="form-label">密码</label>
                <input type="password" name="password" class="form-control form-control-sm" required id="_front_login_password" placeholder="请输入密码">
            </div>
            <div class="mb15 d-flex justify-content-center wh100">
                <button class="btn btn-ssm btn-primary mr5" type="submit">
                    <i class="fa fa-right-to-bracket"></i> 立即登录
                </button>
            </div>
            <input type="hidden" name="referer" value="<?php echo htmlspecialchars((string)$this->request->getRequestUrl(), ENT_QUOTES, 'UTF-8'); ?>">
        </form>
    </div>
</template>
<main id="content" class="mt15 container" role="main"> <!--全局上方-->
<?php if($this->options->adlisttop): ?>
<div class="puock-text p-block t-md ad-global-top"><?php $this->options->adlisttop(); ?></div>
<?php endif;
$pkGlobalNotices = function_exists('puock_parse_global_notices') ? puock_parse_global_notices() : [];
if (!empty($pkGlobalNotices)):
$pkNoticeSwiperArgs = puock_get_global_notice_swiper_args(count($pkGlobalNotices));
?>
<div class="puock-text p-block t-md global-top-notice">
<div data-swiper="init" data-swiper-class="global-top-notice-swiper" data-swiper-args='<?php echo htmlspecialchars($pkNoticeSwiperArgs, ENT_QUOTES, 'UTF-8'); ?>'>
<div class="swiper global-top-notice-swiper">
<div class="swiper-wrapper">
<?php foreach ($pkGlobalNotices as $notice):
    $iconClass = htmlspecialchars((string)$notice['icon'], ENT_QUOTES, 'UTF-8');
    $titleHtml = (string)$notice['title_html'];
    $href = trim((string)$notice['href']);
    echo '<div class="swiper-slide t-line-1">';
    if ($href !== '') {
        echo '<a class="ta3" data-no-instant href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">';
        echo '<span class="notice-icon"><i class="' . $iconClass . '"></i></span>';
        echo '<span>' . $titleHtml . '</span>';
        echo '</a>';
    } else {
        echo '<span class="ta3">';
        echo '<span class="notice-icon"><i class="' . $iconClass . '"></i></span>';
        echo '<span>' . $titleHtml . '</span>';
        echo '</span>';
    }
    echo '</div>';
endforeach; ?>
</div>
</div>
</div>
</div>
<?php endif; ?>