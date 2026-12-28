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
	                var policyRules = {
	                    createHTML: function (input) {
	                        var str = String(input == null ? '' : input);
	                        // 阻断经由 innerHTML 等 DOM 注入点写入的 <script> 标签
	                        return str.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
	                    },
	                    createScript: function (input) {
	                        return String(input == null ? '' : input);
	                    },
	                    createScriptURL: function (input) {
	                        var raw = String(input == null ? '' : input).trim();
	                        try {
	                            var parsed = new URL(raw, win.location.href);
	                            if ((parsed.protocol === 'http:' || parsed.protocol === 'https:') && parsed.origin === win.location.origin) {
	                                return parsed.href;
	                            }
	                        } catch (e) {}
	                        throw new TypeError('Blocked untrusted script URL: ' + raw);
	                    }
	                };
	                try {
	                    win.trustedTypes.createPolicy('default', policyRules, { allowDuplicates: true });
	                    return;
	                } catch (e) {}
	                try {
	                    win.trustedTypes.createPolicy('default', policyRules);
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
    <?php
        $pkThemeModeDefault = puock_get_theme_mode();
        $pkDarkPalette = puock_get_dark_palette();
        $pkModeSwitchEnabled = puock_opt_bool('theme_mode_s', true);
        $pkScTcToggle = puock_opt_bool('cn_sc_tc_toggle', false);
        $pkNavBlur = puock_opt_bool('nav_blur', true);
        $pkLogoLoopLight = puock_opt_bool('logo_loop_light', true);
        $pkReadProgress = puock_opt_bool('post_read_progress', true);
        $pkAnimDown = puock_box_anim_class('animated fadeInDown');
        $pkSiteMaxWidth = puock_get_site_max_width();
        $pkBlockOpacity = puock_get_block_opacity();
        $pkGreyMode = puock_opt_bool('grey', false);
        $pkCustomCss = trim((string)($this->options->css_code_header ?? ''));
        if ($pkCustomCss !== '') {
            $pkCustomCss = str_ireplace('</style', '<\/style', $pkCustomCss);
        }
        $pkCanonical = (string)$this->options->siteUrl;
        if (empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])) {
            if ($this->is('single')) {
                $pkCanonical = (string)$this->permalink;
            } elseif (method_exists($this, 'getArchiveUrl') && $this->getArchiveUrl()) {
                $pkCanonical = (string)$this->getArchiveUrl();
            }
        }
    ?>
    <script>
        (function () {
            var defaultMode = <?php echo json_encode($pkThemeModeDefault); ?>;
            var allowSwitch = <?php echo $pkModeSwitchEnabled ? 'true' : 'false'; ?>;
            var mode = defaultMode;
            if (allowSwitch) {
                var match = document.cookie.match(/(?:^|;\s*)mode=([^;]*)/);
                if (match) {
                    var cookieMode = decodeURIComponent(match[1]);
                    if (cookieMode === 'light' || cookieMode === 'dark' || cookieMode === 'auto') {
                        mode = cookieMode;
                    }
                }
            }
            var isDark = mode === 'dark';
            if (mode === 'auto' && window.matchMedia) {
                isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            }
            document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
            document.documentElement.dataset.pkInitMode = isDark ? 'dark' : 'light';
        })();
    </script>
    <title>
        <?php if (!empty($GLOBALS['puock_goto_active'])):
            echo htmlspecialchars((string)($GLOBALS['puock_goto_title'] ?? '即将离开本站'), ENT_QUOTES, 'UTF-8'); ?> - <?php $this->options->title();
        elseif (!empty($GLOBALS['puock_uc_active'])):
            echo htmlspecialchars((string)($GLOBALS['puock_uc_title'] ?? '用户中心'), ENT_QUOTES, 'UTF-8'); ?> - <?php $this->options->title();
        else:
            $this->archiveTitle([
                'category' => _t('分类 %s 下的文章'),
                'search'   => _t('包含关键字 %s 的文章'),
                'tag'      => _t('标签 %s 下的文章'),
                'author'   => _t('%s 发布的文章')
            ], '', ' - ');
            $this->options->title();
            if ($this->is('index')) {
                echo ' - ';
                $this->options->description();
            }
        endif; ?>
    </title>
    <?php if (!empty($GLOBALS['puock_goto_active']) || !empty($GLOBALS['puock_uc_active'])): ?>
    <meta name="robots" content="noindex, nofollow" />
    <?php else: ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($pkCanonical, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name='robots' content='max-image-preview:large' />
    <?php endif; ?>
    <?php $this->options->addhead(); ?>
    <?php
        $pkRawColor = trim((string)($this->options->primaryColor ?? ''));
        $pkSafeColor = preg_match('/^(?:#[0-9a-fA-F]{3,8}|(?:rgb|hsl)a?\(\s*[\d.%\s,]+\)|[a-zA-Z]{3,20})$/', $pkRawColor) ? $pkRawColor : '';
        $pkThemeVer = htmlspecialchars((string)get_theme_version(), ENT_QUOTES, 'UTF-8');
        $pkIcoUrl = trim((string)($this->options->icoUrl ?? ''));
    ?>
    <style id='puock-inline-css' type='text/css'>
        <?php if ($pkSafeColor !== ''): ?>
        body {--pk-c-primary: <?php echo htmlspecialchars($pkSafeColor, ENT_QUOTES, 'UTF-8'); ?> !important; --bs-primary: <?php echo htmlspecialchars($pkSafeColor, ENT_QUOTES, 'UTF-8'); ?>;}
        <?php endif; ?>
        :root {--puock-block-not-tran: <?php echo (int)$pkBlockOpacity; ?>%;}
        <?php if ($pkBlockOpacity < 100): ?>
        .p-block, #header.blur {opacity: <?php echo round($pkBlockOpacity / 100, 2); ?>;}
        <?php endif; ?>
        <?php if ($pkSiteMaxWidth !== 1240): ?>
        @media (min-width: 1200px) {.container, .container-lg, .container-md, .container-sm {max-width: <?php echo (int)$pkSiteMaxWidth; ?>px;}}
        <?php endif; ?>
        <?php if ($pkGreyMode): ?>
        html {filter: grayscale(100%); -webkit-filter: grayscale(100%); -moz-filter: grayscale(100%); -o-filter: grayscale(100%);}
        <?php endif; ?>
    </style>
    <?php if ($pkCustomCss !== ''): ?>
    <style id="puock-custom-css" type="text/css"><?php echo $pkCustomCss; ?></style>
    <?php endif; ?>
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
<body class="puock-<?php echo htmlspecialchars($pkThemeModeDefault, ENT_QUOTES, 'UTF-8'); ?> puock-dark-palette-<?php echo htmlspecialchars($pkDarkPalette, ENT_QUOTES, 'UTF-8'); ?> custom-background">
    <script>
        (function () {
            var initMode = document.documentElement.dataset.pkInitMode;
            if (initMode === 'dark' || initMode === 'light') {
                document.body.classList.remove('puock-auto', 'puock-light', 'puock-dark');
                document.body.classList.add('puock-' + initMode);
            }
        })();
    </script>
    <div>
        <?php if ($pkReadProgress && $this->is('post') && empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])): ?>
        <div class="progress" id="page-read-progress">
            <div class="progress-bar progress-bar-striped progress-bar-animated" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" role="progressbar"></div>
        </div>
        <?php endif; ?>
        <div id="header-box" class="<?php echo $pkAnimDown; ?>"></div>
        <header id="header" class="<?php echo trim($pkAnimDown . ($pkNavBlur ? ' blur' : '')); ?>">
            <div class="navbar navbar-dark shadow-sm">
                <div class="container"> 
                    <?php
                        $logoUrl = trim((string)($this->options->logoUrl ?? ''));
                        $darkLogoUrl = trim((string)($this->options->darkLogoUrl ?? ''));
                        if ($darkLogoUrl === '') {
                            $darkLogoUrl = $logoUrl;
                        }
                        $useLogo = !empty($this->options->uselogo) && $logoUrl !== '';
                        $logoBrandClass = 'navbar-brand' . ($pkLogoLoopLight ? ' logo-loop-light' : '');
                        $pkUcUrl = puock_get_user_center_url();
                        $pkUcTarget = puock_is_user_center_enabled() ? '' : ' target="_blank"';
                        $pkUserAvatar = $this->user->hasLogin() ? puock_get_current_user_avatar($this->user, 64) : '';
                    ?>
                    <?php if ($useLogo): ?>
                    <a href="<?php $this->options->siteUrl(); ?>" id="logo" class="<?php echo $logoBrandClass; ?>">
                        <img id="logo-light" alt="logo" class="w-100" src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        <img id="logo-dark" alt="logo" class="w-100 d-none" src="<?php echo htmlspecialchars($darkLogoUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    </a>
                    <?php else: ?>
                    <a href="<?php $this->options->siteUrl(); ?>" id="logo" class="<?php echo $logoBrandClass; ?>">
                        <span class="puock-text txt-logo"><?php $this->options->title(); ?></span>
                    </a>
                    <?php endif; ?>
                    <div class="d-none d-lg-block puock-links">
                    <div id="menus" class="t-md ">
                    <ul>
                    <?php if ($this->is('index') && empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])): ?>
                    <li class="menu-current current-menu-item"><?php else: ?><li><?php endif; ?>
                        <a class="nav-link" href="<?php $this->options->siteUrl(); ?>">
                           <?php _e('首页'); ?>
                        </a>
                    </li>
                    <li class='menu-item'>
                        <a class='ww' data-color='auto' href='javascript:void(0)'>分类<i class="fa fa-chevron-down t-sm ml-1 menu-sub-icon"></i></a>
                        <ul class="sub-menu ">
                            <?php $categories = Typecho_Widget::widget('Widget_Metas_Category_List');while($categories->next()): ?>
                            <li class="menu-item menu-item-child">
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
                            <a data-bs-toggle="tooltip" title="用户中心" href="<?php echo htmlspecialchars($pkUcUrl, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $pkUcTarget; ?><?php echo puock_is_user_center_enabled() ? ' data-no-instant' : ''; ?>>
                            <img alt="用户中心" src="<?php echo htmlspecialchars($pkUserAvatar, ENT_QUOTES, 'UTF-8'); ?>" class="min-avatar">
                            </a>
                        </li>
	                    <?php else: ?>
	                        <li>
	                            <a data-no-instant data-bs-toggle="tooltip" title="登入" data-title="登入" class="pk-login-open" href="<?php $this->options->loginUrl(); ?>" aria-label="登入">
	                                <i class="fa fa-right-to-bracket"></i>
	                            </a>
	                        </li>
	                    <?php endif; ?>
                        <?php if ($pkModeSwitchEnabled): ?>
                        <li>
                            <button type="button" class="colorMode" data-bs-toggle="tooltip" title="模式切换" aria-label="模式切换">
                                <i class="fa fa-circle-half-stroke"></i>
                            </button>
                        </li>
                        <?php endif; ?>
                        <?php if ($pkScTcToggle): ?>
                        <li>
                            <button type="button" class="sc-tc-toggle" data-bs-toggle="tooltip" title="简繁转换" aria-label="简繁转换">
                                <i class="fa fa-language"></i>
                            </button>
                        </li>
                        <?php endif; ?>
                        <li>
                            <button type="button" class="search-modal-btn" data-bs-toggle="tooltip" title="搜索" aria-label="搜索">
                                <i class="fa fa-search"></i>
                            </button>
                        </li>
                        </ul>
                        </div>
                    </div>
                    <div class="mobile-menus d-block d-lg-none p-1 puock-text">
                        <i class="fa fa-bars t-md mr-2 mobile-menu-s" role="button" tabindex="0" aria-label="展开导航菜单"></i>
                        <?php if ($pkModeSwitchEnabled): ?>
                        <i class="fa fa-circle-half-stroke colorMode t-md mr-2" role="button" tabindex="0" aria-label="模式切换"></i>
                        <?php endif; ?>
                        <?php if ($pkScTcToggle): ?>
                        <i class="fa fa-language sc-tc-toggle t-md mr-2" style="cursor:pointer" role="button" tabindex="0" aria-label="简繁转换" title="简繁转换"></i>
                        <?php endif; ?>
                        <i class="search-modal-btn fa fa-search t-md position-relative" style="top:0.5px" role="button" tabindex="0" aria-label="搜索"></i>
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
                    <div class="text-end"><i class="fa fa-close t-xl puock-link mobile-menu-close ta3" role="button" tabindex="0" aria-label="关闭菜单"></i></div>
                    <nav>
                        <ul class='puock-links t-md'>
                            <li class='menu-item<?php if ($this->is('index') && empty($GLOBALS['puock_goto_active']) && empty($GLOBALS['puock_uc_active'])) echo ' current-menu-item menu-current'; ?>'>
                                <span>
                                    <a href="<?php $this->options->siteUrl(); ?>">首页</a>
                                </span>
                            </li>
                            <?php \Widget\Contents\Page\Rows::alloc()->to($pages); while ($pages->next()): ?>
                            <li class='menu-item<?php if ($this->is('page', $pages->slug)) echo ' current-menu-item menu-current'; ?>'>
                                <span>
                                    <a class='ww' href="<?php $pages->permalink(); ?>" title="<?php $pages->title(); ?>">
                                    <?php $pages->title(); ?>
                                    </a>
                                </span>
                            </li>
                            <?php endwhile; ?>
                            <li class='menu-item'>
                                <span><a href="javascript:void(0)" data-bs-toggle="collapse" data-bs-target="#mobile-cat-menu">分类</a>
                                <a href="#mobile-cat-menu" data-bs-toggle="collapse" aria-label="展开分类"><i class="fa fa-chevron-down t-sm ml-1 menu-sub-icon"></i></a></span>
                                <ul id="mobile-cat-menu" class="sub-menu collapse">
                                <?php $categories = Typecho_Widget::widget('Widget_Metas_Category_List');while($categories->next()): ?>
                                <li class="menu-item menu-item-child">
                                <span>
                                <a href="<?php $categories->permalink(); ?>" class='ww' data-color='auto'>
                                <?php $categories->name(); ?>
                                </a>
                                </span>
                                </li>
                                <?php endwhile; ?>
                                </ul>
                            </li>
                            <?php if($this->user->hasLogin()): ?> 
                            <li class="menu-item<?php if (!empty($GLOBALS['puock_uc_active'])) echo ' current-menu-item menu-current'; ?>">
                                <span>
                                    <a title="用户中心" href="<?php echo htmlspecialchars($pkUcUrl, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $pkUcTarget; ?><?php echo puock_is_user_center_enabled() ? ' data-no-instant' : ''; ?>>
                                        <img alt="用户中心" src="<?php echo htmlspecialchars($pkUserAvatar, ENT_QUOTES, 'UTF-8'); ?>" class="min-avatar mr-1">
                                        <span>用户中心</span>
                                    </a>
                                </span>
                            </li>
	                        <?php else: ?>
	                        <li class="menu-item">
	                            <span>
	                                <a data-no-instant title="登入" data-title="登入" class="pk-login-open" href="<?php $this->options->loginUrl(); ?>" aria-label="登入">
	                                    <i class="fa fa-right-to-bracket mr-1"></i><span>登入</span>
	                                </a>
	                            </span>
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