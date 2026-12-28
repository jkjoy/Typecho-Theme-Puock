<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 全部标签按字母书序排列
 */
// 引入 Composer 自动加载
require __DIR__ . '/vendor/autoload.php';
use Overtrue\Pinyin\Pinyin;

function getFirstChar($str) {
    if (empty($str)) return '#';

    $pinyin = new Pinyin();
    $firstChar = mb_substr($str, 0, 1, 'UTF-8');

    // 数字
    if (is_numeric($firstChar)) {
        return '0';
    }

    // 英文字母
    if (preg_match('/^[a-zA-Z]$/', $firstChar)) {
        return strtoupper($firstChar);
    }

    // 中文转拼音首字母
    $abbr = $pinyin->abbr($firstChar, '');
    return strtoupper($abbr[0] ?? '#');
}

/**
 * 判断是否包含index.php
 */
function get_correct_url($path) {
    // 获取当前请求的URI
    $requestUri = $_SERVER['REQUEST_URI'];
    
    // 检查是否包含index.php
    $isIndexPhp = strpos($requestUri, '/index.php/') !== false;
    
    // 获取站点URL
    $siteUrl = Helper::options()->siteUrl;
    
    // 如果是/index.php/结构
    if ($isIndexPhp) {
        return $siteUrl . 'index.php' . $path;
    }
    
    return $siteUrl . ltrim($path, '/');
}

/**
 * 友好时间显示函数
 * @param $timestamp
 * @return string
 */
function friendly_date($timestamp) {
    $time = is_numeric($timestamp) ? $timestamp : strtotime($timestamp);
    $diff = time() - $time;
    if ($diff < 60) {
        return '刚刚';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . '分钟前';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . '小时前';
    } elseif ($diff < 2592000) {
        return floor($diff / 86400) . '天前';
    } elseif ($diff < 31536000) {
        return floor($diff / 2592000) . '月前';
    } else {
        return date('Y-m-d H:i:s', $time);
    }
}

/**
 * 关闭评论反垃圾保护
 * 评论层级突破999
 * 关闭检查评论来源URL与文章链接是否一致判断
 * 最新评论显示在前
 */
function themeInit($archive)
{
    puock_sync_go_route();
    if (function_exists('puock_sync_uc_route')) {
        puock_sync_uc_route();
    }

    // 站外链接跳转提醒与前台用户中心路由拦截
    // - /go/<token> 或 /?goto=<token>
    // - /uc[/<tab>] 或 /?uc=<tab>
    $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $requestPath = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '');
    $sitePath = (string)(parse_url((string)Helper::options()->siteUrl, PHP_URL_PATH) ?: '');
    $sitePath = rtrim($sitePath, '/');
    if ($sitePath !== '' && str_starts_with($requestPath, $sitePath)) {
        $requestPath = substr($requestPath, strlen($sitePath));
        if ($requestPath === '') $requestPath = '/';
    }
    $requestPath = '/' . ltrim($requestPath, '/');

    if (preg_match('#^/(?:index\\.php/)?go/([A-Za-z0-9_-]+)(?:/)?$#', $requestPath, $m)) {
        $GLOBALS['puock_goto_active'] = true;
        $GLOBALS['puock_goto_title'] = '即将离开本站';
        puock_handle_goto_request($archive, $m[1]);
        exit;
    }

    if (isset($_GET['goto']) && $_GET['goto'] !== '') {
        $GLOBALS['puock_goto_active'] = true;
        $GLOBALS['puock_goto_title'] = '即将离开本站';
        puock_handle_goto_request($archive, null);
        exit;
    }

    if (preg_match('#^/(?:index\\.php/)?uc(?:/([A-Za-z0-9_-]+))?(?:/)?$#', $requestPath, $ucm)) {
        if (function_exists('puock_handle_user_center_request')) {
            puock_handle_user_center_request($archive, (string)($ucm[1] ?? 'profile'));
            exit;
        }
    }

    if (isset($_GET['uc']) && $_GET['uc'] !== '') {
        if (function_exists('puock_handle_user_center_request')) {
            $ucTab = (string)$_GET['uc'];
            if ($ucTab === '1') {
                $ucTab = 'profile';
            }
            puock_handle_user_center_request($archive, $ucTab);
            exit;
        }
    }

    Helper::options()->commentsMaxNestingLevels = 999;
    Helper::options()->commentsOrder = 'DESC';

    $isFeedRequest = (bool)preg_match('#^/(?:index\.php/)?feed(?:/|$)#i', $requestPath);
    $archiveParam = is_object($archive) ? $archive->parameter : null;
    if (is_object($archiveParam) && !empty($archiveParam->isFeed)) {
        $isFeedRequest = true;
    }
    $GLOBALS['puock_is_feed'] = $isFeedRequest;

    // CMS 模式首页与分类页每页文章数同步（避免第 2 页及以上误判 404；RSS 聚合保持默认条数）
    if (!$isFeedRequest && is_object($archive) && method_exists($archive, 'is') && is_object($archiveParam)) {
        $options = Helper::options();
        if ($archive->is('index') && !empty($options->cmsmodel)) {
            $cmsNewNum = (int)($options->cms_show_new_num ?? 6);
            if ($cmsNewNum > 0) {
                $archiveParam->pageSize = $cmsNewNum;
            }
        } elseif ($archive->is('category')) {
            $catPerPage = (int)($options->category_posts_per_page ?? 0);
            if ($catPerPage > 0) {
                $archiveParam->pageSize = $catPerPage;
            }
        }
    }

    // 捕获文章/页面内 [password] 与 [login_email] 邮箱验证表单提交（须在 header 输出前处理）
    if (!$isFeedRequest && is_object($archive) && method_exists($archive, 'is') && $archive->is('single')) {
        if (function_exists('puock_capture_password_shortcode_submit')) {
            puock_capture_password_shortcode_submit($archive);
        }
        if (function_exists('puock_capture_email_verify_submit')) {
            puock_capture_email_verify_submit($archive);
        }
    }

    // 站外链接跳转提醒（文章/页面/评论）、Markdown 前置隐藏短代码拦截（阻断脚注逃逸）及摘要（<!--more--> 截断前后）过滤
    // 使用较高权重（_99）确保在第三方 content/excerpt Markdown 插件之后仍有最终裁决权：
    // 若原文无隐藏短代码则直接保留第三方插件渲染结果；若含隐藏短代码则在 Markdown 前剥离/拦截后再转换，彻底杜绝脚注逃逸。
    if (class_exists('Typecho_Plugin')) {
        Typecho_Plugin::factory('Widget_Abstract_Contents')->content_99 = 'puock_filter_content_pre_markdown';
        Typecho_Plugin::factory('Widget_Abstract_Contents')->contentEx = 'puock_filter_external_links_to_go';
        Typecho_Plugin::factory('Widget_Abstract_Contents')->excerpt_99 = 'puock_filter_excerpt_pre_more';
        Typecho_Plugin::factory('Widget_Abstract_Contents')->excerptEx = 'puock_filter_excerpt_safe';
        Typecho_Plugin::factory('Widget_Abstract_Comments')->contentEx = 'puock_filter_comment_content_ex';
        Typecho_Plugin::factory('Widget_Abstract_Comments')->excerptEx = 'puock_filter_comment_excerpt_ex';
        if (function_exists('puock_on_before_comment')) {
            Typecho_Plugin::factory('Widget_Feedback')->comment = 'puock_on_before_comment';
        }
        if (function_exists('puock_on_finish_comment_all')) {
            Typecho_Plugin::factory('Widget_Feedback')->finishComment = 'puock_on_finish_comment_all';
        } elseif (function_exists('puock_on_finish_comment')) {
            Typecho_Plugin::factory('Widget_Feedback')->finishComment = 'puock_on_finish_comment';
        }
        // 搜索页与 RSS 搜索聚合均需过滤仅命中隐藏短代码的文章，防止通过 /feed/search/ 侧信道探测
        if (is_object($archive) && method_exists($archive, 'is') && $archive->is('search') && function_exists('puock_filter_search_hidden_shortcodes')) {
            Typecho_Plugin::factory('Widget_Archive')->query = 'puock_filter_search_hidden_shortcodes';
        }
    }

    // Typecho 在 singleHandle 阶段（早于 themeInit）已预先生成 $archive->description，
    // 注册 excerptEx 后必须在此重新生成安全描述，避免隐藏短代码正文及 pass="..." 泄露到 HTML meta description。
    if (is_object($archive) && method_exists($archive, 'is') && $archive->is('single') && method_exists($archive, 'setDescription')) {
        if (!empty($archive->hidden)) {
            $archive->setDescription(_t('此内容被密码保护'));
        } else {
            $fields = function_exists('puock_get_item_fields') ? puock_get_item_fields($archive) : null;
            $descSource = '';
            if (is_object($fields) && !empty($fields->summary)) {
                $descSource = (string)$fields->summary;
            } else {
                $descSource = (string)$archive->excerpt;
            }
            if (function_exists('puock_strip_hidden_shortcodes')) {
                $descSource = puock_strip_hidden_shortcodes($descSource);
            }
            $plainDesc = trim((string)preg_replace('/\s+/u', ' ', strip_tags($descSource)));
            if ($plainDesc === '') {
                $plainDesc = (string)$archive->title;
            }
            if (class_exists('\\Typecho\\Common')) {
                $plainDesc = \Typecho\Common::subStr($plainDesc, 0, 100, '...');
            } elseif (mb_strlen($plainDesc, 'UTF-8') > 100) {
                $plainDesc = mb_substr($plainDesc, 0, 100, 'UTF-8') . '...';
            }
            $archive->setDescription($plainDesc);
        }
    }
}

function puock_go_secret()
{
    $secret = '';
    try {
        $secret = (string)Helper::options()->secret;
    } catch (Throwable $e) {
        $secret = '';
    }
    if ($secret === '' && function_exists('puock_timthumb_get_key')) {
        $secret = puock_timthumb_get_key();
    }
    return hash('sha256', 'puock-go|' . $secret);
}

function puock_go_base64url_encode($raw)
{
    $encoded = base64_encode((string)$raw);
    return rtrim(strtr($encoded, '+/', '-_'), '=');
}

function puock_go_base64url_decode($token)
{
    $token = (string)$token;
    $token = strtr($token, '-_', '+/');
    $padLen = strlen($token) % 4;
    if ($padLen) {
        $token .= str_repeat('=', 4 - $padLen);
    }
    $decoded = base64_decode($token, true);
    return $decoded === false ? '' : $decoded;
}

function puock_go_encode_url($url)
{
    $payload = puock_go_base64url_encode((string)$url);
    $sig = substr(hash_hmac('sha256', $payload, puock_go_secret()), 0, 16);
    return $sig . '-' . $payload;
}

function puock_go_decode_url($token)
{
    $token = (string)$token;
    if (!str_contains($token, '-')) {
        return '';
    }
    [$sig, $payload] = explode('-', $token, 2);
    if (!preg_match('/^[0-9a-f]{16}$/', $sig) || $payload === '') {
        return '';
    }
    $expected = substr(hash_hmac('sha256', $payload, puock_go_secret()), 0, 16);
    if (!hash_equals($expected, $sig)) {
        return '';
    }
    return puock_go_base64url_decode($payload);
}

function puock_sync_go_route()
{
    $routeName = 'puock_go';
    $routeUrl = '/go/[token:alpha]';
    $routeWidget = 'Widget_Archive';
    $routeAction = 'render';

    try {
        $routingTable = Helper::options()->routingTable;
        $route = (is_array($routingTable) && isset($routingTable[$routeName]) && is_array($routingTable[$routeName]))
            ? $routingTable[$routeName]
            : null;
        $matched = is_array($route)
            && (string)($route['url'] ?? '') === $routeUrl
            && (string)($route['widget'] ?? '') === $routeWidget
            && (string)($route['action'] ?? '') === $routeAction;

        if ($matched) {
            return;
        }

        if (is_array($route)) {
            Helper::removeRoute($routeName);
        }
        Helper::addRoute($routeName, $routeUrl, $routeWidget, $routeAction, 'index');
    } catch (Throwable $e) {
    }
}

function puock_go_link_mode()
{
    $mode = strtolower(trim((string)Helper::options()->go_link_mode));
    return in_array($mode, ['path', 'query'], true) ? $mode : 'path';
}

function puock_go_route_available()
{
    if (!class_exists('Typecho\\Router')) {
        return false;
    }
    try {
        return Typecho\Router::get('puock_go') !== null;
    } catch (Throwable $e) {
        return false;
    }
}

function puock_go_page_base_url()
{
    static $cached = [];

    $mode = puock_go_link_mode();
    if (isset($cached[$mode])) {
        return $cached[$mode];
    }

    $siteUrl = (string)Helper::options()->siteUrl;
    $siteUrl = $siteUrl !== '' ? rtrim($siteUrl, '/') . '/' : '/';

    if ($mode === 'path' && puock_go_route_available()) {
        if (function_exists('get_correct_url')) {
            $cached[$mode] = (string)get_correct_url('/go/');
        } else {
            $cached[$mode] = $siteUrl . 'go/';
        }
        return $cached[$mode];
    }

    $cached[$mode] = $siteUrl . 'index.php';
    return $cached[$mode];
}

function puock_go_build_url($targetUrl)
{
    $base = puock_go_page_base_url();
    $token = puock_go_encode_url((string)$targetUrl);

    if (puock_go_link_mode() === 'path' && puock_go_route_available()) {
        $base = rtrim((string)$base, '/') . '/';
        return $base . rawurlencode($token);
    }

    $joiner = str_contains((string)$base, '?') ? '&' : '?';
    return (string)$base . $joiner . 'goto=' . rawurlencode($token);
}

function puock_normalize_host($host)
{
    $host = strtolower(trim((string)$host));
    $host = preg_replace('/^www\\./i', '', $host);
    return $host;
}

function puock_is_external_url($url)
{
    $url = trim((string)$url);
    if ($url === '') return false;

    if (preg_match('#^(mailto|tel|javascript|data):#i', $url)) return false;
    if (str_starts_with($url, '#') || str_starts_with($url, '/') || str_starts_with($url, '?') || str_starts_with($url, './') || str_starts_with($url, '../')) {
        return false;
    }

    if (str_starts_with($url, '//')) {
        $url = 'https:' . $url;
    }

    $parts = @parse_url($url);
    if (!is_array($parts)) return false;

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) return false;

    $host = (string)($parts['host'] ?? '');
    if ($host === '') return false;

    $siteHost = parse_url((string)Helper::options()->siteUrl, PHP_URL_HOST) ?: '';
    if ($siteHost === '') return true;

    $hostNorm = puock_normalize_host($host);
    $siteHostNorm = puock_normalize_host($siteHost);

    if ($hostNorm === $siteHostNorm) return false;
    if ($siteHostNorm !== '' && str_ends_with($hostNorm, '.' . $siteHostNorm)) return false;
    if ($hostNorm !== '' && str_ends_with($siteHostNorm, '.' . $hostNorm)) return false;

    return true;
}

function puock_rewrite_external_links_to_go($html)
{
    if (!is_string($html) || $html === '') return $html;

    return preg_replace_callback(
        '~<a\\b([^>]*?\\bhref\\s*=\\s*)(?:(["\'])(.*?)\\2|([^\\s"\'>]+))([^>]*)>~i',
        function ($m) {
            $quote = (string)($m[2] ?? '');
            $hrefRaw = (string)($m[3] !== '' ? $m[3] : ($m[4] ?? ''));
            $href = trim(html_entity_decode($hrefRaw, ENT_QUOTES, 'UTF-8'));
            if (!puock_is_external_url($href)) {
                return $m[0];
            }

            $goHref = puock_go_build_url($href);
            $goHref = htmlspecialchars($goHref, ENT_QUOTES, 'UTF-8');
            $quote = ($quote === '"' || $quote === "'") ? $quote : '"';

            $attrsTail = (string)$m[5];
            if (preg_match('/\\btarget\\s*=\\s*(["\'])(.*?)\\1/i', $attrsTail)) {
                $attrsTail = preg_replace('/\\btarget\\s*=\\s*(["\'])(.*?)\\1/i', 'target="_blank"', $attrsTail, 1);
            } else {
                $attrsTail .= ' target="_blank"';
            }

            // Ensure rel contains safe tokens
            if (preg_match('/\\brel\\s*=\\s*(["\'])(.*?)\\1/i', $attrsTail, $rm)) {
                $relQuote = $rm[1];
                $relVal = trim((string)$rm[2]);
                $tokens = preg_split('/\\s+/', $relVal, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $need = ['noopener', 'noreferrer', 'nofollow'];
                foreach ($need as $t) {
                    if (!in_array($t, $tokens, true)) $tokens[] = $t;
                }
                $newRel = implode(' ', $tokens);
                $attrsTail = preg_replace('/\\brel\\s*=\\s*(["\'])(.*?)\\1/i', 'rel=' . $relQuote . $newRel . $relQuote, $attrsTail, 1);
            } else {
                $attrsTail .= ' rel="noopener noreferrer nofollow"';
            }

            return '<a' . $m[1] . $quote . $goHref . $quote . $attrsTail . '>';
        },
        $html
    );
}

/**
 * 在 Markdown 转换前优先执行隐藏短代码拦截（防止 Markdown 解析器或第三方 Markdown 插件将隐藏块内的 [^footnote] 脚注提升到文章末尾造成泄露）
 */
function puock_filter_content_pre_markdown($text, $widget, $lastResult = null)
{
    $isFeed = !empty($GLOBALS['puock_is_feed']);
    if (!$isFeed && is_object($widget)) {
        try {
            $wp = $widget->parameter;
            if (is_object($wp) && !empty($wp->isFeed)) {
                $isFeed = true;
            }
        } catch (Throwable $e) {
        }
    }

    $raw = (string)$text;
    $hasHidden = function_exists('puock_contains_hidden_shortcode')
        ? puock_contains_hidden_shortcode($raw)
        : (bool)preg_match('/\[(reply|login_email|login|password)(?=[\s\]])/i', $raw);

    // 若第三方 content 插件已完成渲染且原文不含任何隐藏短代码，直接保留其结果
    if (!empty($lastResult) && !$hasHidden) {
        return (string)$lastResult;
    }

    $placeholders = [];
    if ($isFeed) {
        if (function_exists('puock_strip_hidden_shortcodes')) {
            $raw = puock_strip_hidden_shortcodes($raw, "\n\n（此处包含隐藏内容，请访问原文查看）\n\n");
        }
    } elseif (class_exists('ContentFilter') && method_exists('ContentFilter', 'resolveHiddenShortcodes')) {
        $raw = ContentFilter::resolveHiddenShortcodes($raw, $widget, true, $placeholders);
    }

    $html = $raw;
    if (is_object($widget)) {
        if (!empty($widget->isMarkdown) && method_exists($widget, 'markdown')) {
            $html = (string)$widget->markdown($raw);
        } elseif (method_exists($widget, 'autoP')) {
            $html = (string)$widget->autoP($raw);
        }
    }

    if (!empty($placeholders) || strpos($html, '<!--PUOCK_VIS_') !== false) {
        if (class_exists('ContentFilter') && method_exists('ContentFilter', 'restorePreMarkdownPlaceholders')) {
            $html = ContentFilter::restorePreMarkdownPlaceholders($html, $placeholders);
        }
    }

    return $html;
}

function puock_filter_external_links_to_go($content, $widget, $lastResult)
{
    $content = empty($lastResult) ? $content : $lastResult;
    $isFeed = !empty($GLOBALS['puock_is_feed']);
    if (!$isFeed && is_object($widget)) {
        try {
            $wp = $widget->parameter;
            if (is_object($wp) && !empty($wp->isFeed)) {
                $isFeed = true;
            }
        } catch (Throwable $e) {
        }
    }
    if ($isFeed && function_exists('puock_strip_hidden_shortcodes')) {
        $content = puock_strip_hidden_shortcodes((string)$content, '<p>（此处包含隐藏内容，请访问原文查看）</p>');
    }
    if (!function_exists('puock_opt_bool') || puock_opt_bool('link_go_page', true)) {
        return puock_rewrite_external_links_to_go($content);
    }
    return (string)$content;
}

/**
 * 在 Typecho 按 <!--more--> 截断摘要前先剥离隐藏短代码，同时保留隐藏块内的 <!--more--> 截断语义，
 * 既避免跨 <!--more--> 的隐藏内容泄露，也避免截断标记之后的公开正文混入摘要；
 * 若第三方 excerpt 插件已返回 $lastResult，仅当原文不含隐藏短代码时直接沿用，含隐藏短代码时从原文剥离后再转换以防脚注泄露。
 */
function puock_filter_excerpt_pre_more($text, $widget, $lastResult = null)
{
    $raw = (string)$text;
    $hasHidden = function_exists('puock_contains_hidden_shortcode')
        ? puock_contains_hidden_shortcode($raw)
        : (bool)preg_match('/\[(reply|login_email|login|password)(?=[\s\]])/i', $raw);

    if (!empty($lastResult) && !$hasHidden) {
        return (string)$lastResult;
    }

    if (function_exists('puock_strip_hidden_shortcodes')) {
        $raw = puock_strip_hidden_shortcodes($raw, '', true);
    } elseif (function_exists('puock_strip_reply_shortcode')) {
        $raw = puock_strip_reply_shortcode($raw);
    }

    if (is_object($widget)) {
        if (!empty($widget->isMarkdown) && method_exists($widget, 'markdown')) {
            return (string)$widget->markdown($raw);
        }
        if (method_exists($widget, 'autoP')) {
            return (string)$widget->autoP($raw);
        }
    }

    return $raw;
}

function puock_filter_excerpt_safe($content, $widget, $lastResult)
{
    $content = empty($lastResult) ? $content : $lastResult;
    if (function_exists('puock_strip_hidden_shortcodes')) {
        $content = puock_strip_hidden_shortcodes((string)$content);
    } elseif (function_exists('puock_strip_reply_shortcode')) {
        $content = puock_strip_reply_shortcode((string)$content);
    }
    if (!function_exists('puock_opt_bool') || puock_opt_bool('link_go_page', true)) {
        return puock_rewrite_external_links_to_go($content);
    }
    return (string)$content;
}

function puock_handle_goto_request($archive, $tokenFromPath = null)
{
    $options = Helper::options();
    $GLOBALS['puock_goto_active'] = true;
    $GLOBALS['puock_goto_title'] = '即将离开本站';
    // themeInit 阶段 $archive->options 可能尚未注入，导致 header.php 内 $this->options 为空
    try {
        if (is_object($archive) && (!isset($archive->options) || $archive->options === null)) {
            $archive->options = $options;
        }
    } catch (Throwable $e) {
    }

    $rawToken = $tokenFromPath !== null ? (string)$tokenFromPath : (isset($_GET['goto']) ? (string)$_GET['goto'] : '');

    $targetUrl = '';
    if ($rawToken !== '') {
        $targetUrl = (string)puock_go_decode_url($rawToken);
    }

    $targetUrl = trim((string)$targetUrl);
    $targetUrl = preg_replace('/[\\x00-\\x1F\\x7F]+/u', '', $targetUrl);
    $showFullUrl = ((string)Helper::options()->go_show_full_url) !== '1';

    $isValid = false;
    $targetHost = '';
    if ($targetUrl !== '') {
        if (str_starts_with($targetUrl, '//')) {
            $scheme = parse_url((string)Helper::options()->siteUrl, PHP_URL_SCHEME) ?: 'https';
            $targetUrl = $scheme . ':' . $targetUrl;
        }

        $parts = @parse_url($targetUrl);
        $scheme = is_array($parts) ? strtolower((string)($parts['scheme'] ?? '')) : '';
        $targetHost = is_array($parts) ? (string)($parts['host'] ?? '') : '';

        if (in_array($scheme, ['http', 'https'], true) && filter_var($targetUrl, FILTER_VALIDATE_URL)) {
            $isValid = true;
        }
    }

    $siteHost = parse_url((string)$options->siteUrl, PHP_URL_HOST) ?: '';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $backUrl = (string)$options->siteUrl;
    if ($referer !== '') {
        $refererHost = parse_url((string)$referer, PHP_URL_HOST) ?: '';
        if ($refererHost !== '' && $siteHost !== '' && strtolower($refererHost) === strtolower($siteHost)) {
            $backUrl = $referer;
        }
    }

    $archive->need('header.php');
    ?>
    <div id="breadcrumb" class="animated fadeInUp">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a class="a-link" href="<?php $options->siteUrl(); ?>">首页</a></li>
                <li class="breadcrumb-item active" aria-current="page">链接跳转</li>
            </ol>
        </nav>
    </div>

    <div id="page-empty">
        <div id="page" class="row row-cols-1">
            <div id="post-main" class="col-lg-12 col-md-12">
                <div class="p-block">
                    <h1 id="post-title" class="mb-0 puock-text t-xxl">即将离开本站</h1>
                    <div class="mt20 puock-text entry-content">
                        <?php if (!$isValid): ?>
                            <div class="alert alert-warning">
                                <i class="fa fa-exclamation-circle"></i>&nbsp;链接无效或缺少参数
                            </div>
                            <p class="mt10">
                                <a class="btn btn-primary btn-ssm" href="<?php $options->siteUrl(); ?>">返回首页</a>
                            </p>
                        <?php else: ?>
                            <div class="alert alert-primary alert-outline">
                                <span class="c-sub fs14">
                                    <i class="fa fa-circle-exclamation me-1"></i>
                                    你将前往站外地址，请注意账号与财产安全。
                                </span>
                            </div>
                            <p class="t-sm c-sub mt10">目标站点：<?php echo htmlspecialchars($targetHost ?: $targetUrl, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if ($showFullUrl): ?>
                                <p class="t-sm c-sub mt10" style="word-break: break-all;">完整地址：<?php echo htmlspecialchars($targetUrl, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                            <div class="mt20">
                                <a class="btn btn-primary btn-ssm"
                                   href="<?php echo htmlspecialchars($targetUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   target="_self"
                                   data-no-blank="1"
                                   rel="noopener noreferrer nofollow">继续访问</a>
                                <a class="btn btn-outline-secondary btn-ssm ml-1"
                                   href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   rel="nofollow">返回上一页</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    $archive->need('footer.php');
}

function themeConfigHandle($settings, $isInit)
{
    $db = Typecho_Db::get();
    $theme = trim((string)Helper::options()->theme);
    if ($theme !== '') {
        $name = 'theme:' . $theme;
        $value = serialize((array)$settings);
        $exists = $db->fetchRow($db->select('name')->from('table.options')->where('name = ?', $name)->limit(1));
        if ($exists) {
            $db->query($db->update('table.options')->rows(['value' => $value])->where('name = ?', $name));
        } else {
            $db->query($db->insert('table.options')->rows(['name' => $name, 'value' => $value, 'user' => 0]));
        }
    }

    puock_sync_go_route();
    if (function_exists('puock_sync_uc_route')) {
        puock_sync_uc_route();
    }
}

/**
 * 检查指定插件是否已激活
 */
function puock_is_plugin_activated($pluginName)
{
    try {
        $plugins = Helper::options()->plugins;
        return is_array($plugins) && isset($plugins['activated'][$pluginName]);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * 默认友链图标（内联 SVG，避免未安装插件时图片 404）
 */
function puock_default_link_avatar()
{
    return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='32' fill='%23eef3f8'/%3E%3Cpath d='M27.5 36.5a7 7 0 0 1 0-9.9l5.1-5.1a7 7 0 0 1 9.9 9.9l-2.2 2.2' fill='none' stroke='%236c7a89' stroke-width='3.5' stroke-linecap='round'/%3E%3Cpath d='M36.5 27.5a7 7 0 0 1 0 9.9l-5.1 5.1a7 7 0 0 1-9.9-9.9l2.2-2.2' fill='none' stroke='%236c7a89' stroke-width='3.5' stroke-linecap='round'/%3E%3C/svg%3E";
}

/**
 * 根据邮箱生成头像地址（遵循主题 Gravatar 镜像配置）
 */
function puock_resolve_avatar_url($email, $size = 64, $default = 'mm')
{
    $size = max(16, (int)$size);
    $cnavatar = '';
    try {
        $cnavatar = trim((string)Helper::options()->cnavatar);
    } catch (Throwable $e) {
        $cnavatar = '';
    }
    if ($cnavatar === '') {
        $cnavatar = 'https://cravatar.cn/avatar/';
    }
    $hash = md5(strtolower(trim((string)$email)));
    return rtrim($cnavatar, '/') . '/' . $hash . '?s=' . $size . '&d=' . rawurlencode((string)$default);
}

/**
 * 校验友链或图片 URL 安全性
 */
function puock_sanitize_link_url($url, $allowRelative = false)
{
    $url = trim((string)$url);
    if ($url === '') {
        return '';
    }
    if (preg_match('/^(?:https?:)?\/\/[^\s<>"\']+$/i', $url)) {
        return $url;
    }
    if ($allowRelative && str_starts_with($url, '/') && !str_starts_with($url, '//') && !preg_match('/[\s<>"\']/', $url)) {
        return $url;
    }
    return '';
}

/**
 * 解析主题设置中的兜底友情链接文本
 * 支持格式：名称|网址|图标|描述|邮箱|分类（后四项均可选，兼容 名称|网址|描述 简写）
 */
function puock_parse_theme_friendlinks($rawText = null)
{
    if ($rawText === null) {
        try {
            $rawText = (string)(Helper::options()->friendlinks ?? '');
        } catch (Throwable $e) {
            $rawText = '';
        }
    }

    $rawText = trim((string)$rawText);
    if ($rawText === '') {
        return [];
    }

    $lines = preg_split('/\r\n|\r|\n/', $rawText);
    $result = [];
    $idx = 1;

    foreach ($lines as $line) {
        $line = trim((string)$line);
        if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '//')) {
            continue;
        }

        $parts = array_map('trim', explode('|', $line));
        if (count($parts) < 2) {
            continue;
        }

        $name = $parts[0];
        $url = puock_sanitize_link_url($parts[1], true);
        if ($name === '' || $url === '') {
            continue;
        }

        $p2 = $parts[2] ?? '';
        $p3 = $parts[3] ?? '';
        $email = $parts[4] ?? '';
        $sort = $parts[5] ?? '';

        $p2Url = puock_sanitize_link_url($p2, true);
        $p3Url = puock_sanitize_link_url($p3, true);

        if ($p2Url !== '') {
            $image = $p2Url;
            $description = $p3;
        } elseif ($p2 !== '' && $p3Url !== '') {
            // 兼容 名称|网址|描述|图标 顺序
            $description = $p2;
            $image = $p3Url;
        } else {
            // 兼容 名称|网址|描述 或 名称|网址||描述
            $image = '';
            $description = $p3 !== '' ? $p3 : $p2;
        }

        $result[] = [
            'lid'         => $idx,
            'name'        => $name,
            'url'         => $url,
            'sort'        => $sort,
            'email'       => $email,
            'image'       => $image,
            'description' => $description,
            'user'        => '',
            'state'       => 1,
            'order'       => $idx,
        ];
        $idx++;
    }

    return $result;
}

/**
 * 读取全部启用的友情链接（优先直读数据库 table.links，无表或无有效记录时回退主题设置）
 */
function puock_load_all_friend_links($forceRefresh = false)
{
    static $cached = null;
    if ($cached !== null && !$forceRefresh) {
        return $cached;
    }

    $links = [];
    try {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll($db->select()->from('table.links'));
        if (is_array($rows) && !empty($rows)) {
            usort($rows, static function ($a, $b) {
                $orderCmp = ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0));
                if ($orderCmp !== 0) {
                    return $orderCmp;
                }
                return ((int)($a['lid'] ?? 0)) <=> ((int)($b['lid'] ?? 0));
            });

            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (array_key_exists('state', $row) && (int)$row['state'] !== 1) {
                    continue;
                }
                $name = trim((string)($row['name'] ?? ''));
                $url = puock_sanitize_link_url((string)($row['url'] ?? ''), true);
                if ($name === '' || $url === '') {
                    continue;
                }
                $links[] = [
                    'lid'         => (int)($row['lid'] ?? 0),
                    'name'        => $name,
                    'url'         => $url,
                    'sort'        => trim((string)($row['sort'] ?? '')),
                    'email'       => trim((string)($row['email'] ?? '')),
                    'image'       => puock_sanitize_link_url((string)($row['image'] ?? ''), true),
                    'description' => trim((string)($row['description'] ?? '')),
                    'user'        => trim((string)($row['user'] ?? '')),
                    'state'       => 1,
                    'order'       => (int)($row['order'] ?? 0),
                ];
            }
        }
    } catch (Throwable $e) {
        $links = [];
    }

    if (empty($links)) {
        $links = puock_parse_theme_friendlinks();
    }

    $cached = $links;
    return $cached;
}

/**
 * 获取筛选后的友情链接列表
 */
function puock_get_friend_links($sort = null, $limit = 0, $size = 64)
{
    $all = puock_load_all_friend_links();
    if (empty($all)) {
        return [];
    }

    $sort = $sort !== null ? trim((string)$sort) : '';
    if ($sort !== '' && strtoupper($sort) !== 'ALL') {
        $filtered = array_values(array_filter($all, static function ($item) use ($sort) {
            return strcasecmp((string)($item['sort'] ?? ''), $sort) === 0;
        }));
        // 兼容通用 Links 插件：若首页请求 sort=home 但没有任何友链使用 home 分类，则回退展示全部启用友链
        if (!empty($filtered) || strtolower($sort) !== 'home') {
            $all = $filtered;
        }
    }

    $limit = (int)$limit;
    if ($limit > 0) {
        $all = array_slice($all, 0, $limit);
    }

    $size = max(16, (int)$size);
    $defaultImg = puock_default_link_avatar();

    foreach ($all as &$link) {
        if ($link['image'] === '') {
            if ($link['email'] !== '') {
                $link['image'] = puock_resolve_avatar_url($link['email'], $size, 'mm');
            } else {
                $link['image'] = $defaultImg;
            }
        }
    }
    unset($link);

    return $all;
}

/**
 * 按模板输出友情链接（兼容原 Puock_Plugin::output / Links_Plugin::output 占位符）
 */
function puock_output_friend_links($pattern = '', $linksNum = 0, $sort = null, $size = 64, $mode = '')
{
    $links = puock_get_friend_links($sort, (int)$linksNum, (int)$size);
    if (empty($links)) {
        if ($mode === 'HTML') {
            return '';
        }
        return '';
    }

    if (trim((string)$pattern) === '') {
        $pattern = '<li><a href="{url}" title="{title}" target="_blank" rel="noopener">{name}</a></li>' . "\n";
    }

    $size = max(16, (int)$size);
    $out = '';
    foreach ($links as $link) {
        $esc = static function ($v) {
            return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        };
        $desc = $esc($link['description']);
        $out .= str_replace(
            ['{lid}', '{name}', '{url}', '{sort}', '{title}', '{description}', '{image}', '{user}', '{size}'],
            [
                (string)(int)$link['lid'],
                $esc($link['name']),
                $esc($link['url']),
                $esc($link['sort']),
                $desc !== '' ? $desc : $esc($link['name']),
                $desc,
                $esc($link['image']),
                $esc($link['user']),
                (string)$size,
            ],
            $pattern
        );
    }

    if ($mode === 'HTML') {
        return $out;
    }

    echo $out;
    return $out;
}

/**
 * 按评论邮箱匹配友链记录（兼容 table.links 的 email/user 字段及主题设置兜底）
 */
function puock_find_friend_link_by_email($email)
{
    $needle = strtolower(trim((string)$email));
    if ($needle === '') {
        return null;
    }

    foreach (puock_load_all_friend_links() as $link) {
        $linkEmail = strtolower(trim((string)($link['email'] ?? '')));
        $linkUser = strtolower(trim((string)($link['user'] ?? '')));
        if ($linkEmail === $needle || $linkUser === $needle) {
            return $link;
        }
    }

    return null;
}

/**
 * 拆分瞬间内容中的正文与图片（兼容 Markdown 图片与 HTML img 标签）
 */
function puock_moment_split_text_and_images($rawContent)
{
    $content = preg_replace('/^\s*<!--markdown-->\s*/i', '', (string)$rawContent);
    $text = (string)$content;
    $images = [];

    if (preg_match_all('/!\[[^\]]*\]\((\S+?)(?:\s+"[^"]*")?\)/', $text, $mMd)) {
        foreach ($mMd[1] as $url) {
            $images[] = (string)$url;
        }
        $text = preg_replace('/!\[[^\]]*\]\((\S+?)(?:\s+"[^"]*")?\)/', '', $text);
    }

    if (preg_match_all('/<img\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1[^>]*>/i', $text, $mHtml)) {
        foreach ($mHtml[2] as $url) {
            $images[] = html_entity_decode((string)$url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $text = preg_replace('/<img\b[^>]*>/i', '', $text);
    }

    $safeImages = [];
    foreach (array_unique(array_map('trim', $images)) as $url) {
        $cleanUrl = puock_sanitize_link_url($url, true);
        if ($cleanUrl !== '') {
            $safeImages[] = $cleanUrl;
        }
    }

    return [
        'text'   => trim((string)$text),
        'images' => $safeImages,
    ];
}

/**
 * 使用 DOM 白名单进一步净化瞬间 HTML（移除危险标签、事件属性与前端交互触发类/data-* 属性）
 */
function puock_sanitize_moment_html(string $html): string
{
    if ($html === '' || !class_exists('DOMDocument')) {
        return $html;
    }

    $allowedTags = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'del', 'mark', 'small', 'sub', 'sup',
        'span', 'a', 'code', 'pre', 'blockquote', 'ul', 'ol', 'li', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];
    $dropEntireTags = ['script', 'style', 'iframe', 'object', 'embed', 'applet', 'svg', 'math', 'form', 'template', 'link', 'meta', 'base'];

    $prevLibxml = libxml_use_internal_errors(true);
    try {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="UTF-8"><div id="pk-moment-sanitize-root">' . $html . '</div>';
        if (!$dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET)) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
        }
        $root = $dom->getElementById('pk-moment-sanitize-root');
        if (!$root) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
        }

        $cleanNode = null;
        $cleanNode = static function (DOMNode $node) use (&$cleanNode, $allowedTags, $dropEntireTags): void {
            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                if ($child instanceof DOMComment) {
                    $node->removeChild($child);
                    continue;
                }
                if (!($child instanceof DOMElement)) {
                    continue;
                }
                $tag = strtolower($child->tagName);
                if (in_array($tag, $dropEntireTags, true)) {
                    $node->removeChild($child);
                    continue;
                }
                $cleanNode($child);
                if (!in_array($tag, $allowedTags, true)) {
                    // 保留纯文本子内容并解包不允许的标签
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                $attrsToRemove = [];
                if ($child->hasAttributes()) {
                    foreach ($child->attributes as $attr) {
                        $attrName = strtolower($attr->name);
                        $attrVal = (string)$attr->value;
                        if ($tag === 'a' && in_array($attrName, ['href', 'title', 'target', 'rel'], true)) {
                            if ($attrName === 'href') {
                                $safeHref = puock_sanitize_link_url($attrVal, true);
                                if ($safeHref === '' && !str_starts_with(trim($attrVal), '#')) {
                                    $attrsToRemove[] = $attr->name;
                                } else {
                                    $child->setAttribute('href', $safeHref !== '' ? $safeHref : trim($attrVal));
                                }
                            } elseif ($attrName === 'target' && !in_array(strtolower($attrVal), ['_blank', '_self'], true)) {
                                $attrsToRemove[] = $attr->name;
                            }
                            continue;
                        }
                        if ($attrName === 'class' && in_array($tag, ['code', 'pre'], true)) {
                            $safeCls = [];
                            foreach (preg_split('/\s+/', trim($attrVal), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $cls) {
                                if (preg_match('/^language-[a-zA-Z0-9_+-]+$/', $cls)) {
                                    $safeCls[] = $cls;
                                }
                            }
                            if (empty($safeCls)) {
                                $attrsToRemove[] = $attr->name;
                            } else {
                                $child->setAttribute('class', implode(' ', $safeCls));
                            }
                            continue;
                        }
                        $attrsToRemove[] = $attr->name;
                    }
                }
                foreach ($attrsToRemove as $rmName) {
                    $child->removeAttribute($rmName);
                }
            }
        };

        $cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return $out;
    } catch (Throwable $e) {
        return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($prevLibxml);
    }
}

/**
 * 将瞬间文本转换为安全 HTML
 */
function puock_moment_content_to_html($text)
{
    $text = trim((string)$text);
    if ($text === '') {
        return '';
    }

    if (class_exists('\Utils\Markdown')) {
        $html = \Utils\Markdown::convert($text);
        $html = Typecho_Common::removeXSS($html);
        $html = puock_sanitize_moment_html($html);
    } elseif (class_exists('Markdown') && method_exists('Markdown', 'convert')) {
        $html = Markdown::convert($text);
        $html = Typecho_Common::removeXSS($html);
        $html = puock_sanitize_moment_html($html);
    } else {
        $html = '<p>' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</p>';
    }

    if (function_exists('parse_smiley_shortcode')) {
        $html = parse_smiley_shortcode($html);
    }
    if ((!function_exists('puock_opt_bool') || puock_opt_bool('link_go_page', true)) && function_exists('puock_rewrite_external_links_to_go')) {
        $html = puock_rewrite_external_links_to_go($html);
    }

    return $html;
}

/**
 * 按分类（sort）对友情链接进行分组（用于友情链接独立页，对齐原版 Puock）
 *
 * @param string $sortFilterRaw 可选，逗号或 | 分隔的分类名列表；留空展示全部分类
 * @param string $defaultGroupName 未填分类的友链归属分组名
 * @param int $size 头像尺寸
 * @return array<int, array{id: string, name: string, links: array}>
 */
function puock_get_grouped_friend_links(string $sortFilterRaw = '', string $defaultGroupName = '友情链接', int $size = 64): array
{
    $all = puock_get_friend_links(null, 0, $size);
    if (empty($all)) {
        return [];
    }

    $filterList = [];
    $sortFilterRaw = trim($sortFilterRaw);
    if ($sortFilterRaw !== '') {
        $tokens = preg_split('/[,|，\s]+/u', $sortFilterRaw, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($tokens)) {
            foreach ($tokens as $t) {
                $t = trim((string)$t);
                if ($t !== '') {
                    $filterList[] = $t;
                }
            }
        }
    }

    $buckets = [];
    foreach ($all as $link) {
        $rawSort = trim((string)($link['sort'] ?? ''));
        $groupKey = $rawSort !== '' ? strtolower($rawSort) : '__default__';
        $groupName = $rawSort !== '' ? $rawSort : ($defaultGroupName !== '' ? $defaultGroupName : '友情链接');

        if (!isset($buckets[$groupKey])) {
            $buckets[$groupKey] = [
                'id'    => substr(md5($groupKey), 0, 8),
                'name'  => $groupName,
                'links' => [],
            ];
        }
        $buckets[$groupKey]['links'][] = $link;
    }

    if (!empty($filterList)) {
        $ordered = [];
        $seen = [];
        foreach ($filterList as $f) {
            $k = strtolower($f);
            if (isset($buckets[$k]) && !isset($seen[$k])) {
                $ordered[] = $buckets[$k];
                $seen[$k] = true;
            }
        }
        return $ordered;
    }

    return array_values($buckets);
}

/**
 * 读取指定独立页面下的博主/编辑/贡献者顶层公开评论作为瞬间列表
 */
function puock_fetch_comment_moments($cid, $limit = 10, $page = 1, $ownerId = 0)
{
    $cid = (int)$cid;
    $limit = max(1, (int)$limit);
    $page = max(1, (int)$page);
    $ownerId = (int)$ownerId;
    if ($cid <= 0) {
        return ['total' => 0, 'items' => []];
    }

    try {
        $db = Typecho_Db::get();

        // 仅允许站点管理员/编辑（及页面所有者）的顶层公开评论作为瞬间，防止低权限角色绕过审核直发内容
        $allowedUids = [];
        if ($ownerId > 0) {
            $allowedUids[] = $ownerId;
        }
        $staffRows = $db->fetchAll(
            $db->select('uid', 'name', 'screenName', 'mail', 'group')
                ->from('table.users')
                ->where('group IN ?', ['administrator', 'editor'])
        );
        $userMap = [];
        foreach ($staffRows as $u) {
            $uid = (int)($u['uid'] ?? 0);
            if ($uid > 0) {
                $allowedUids[] = $uid;
                $userMap[$uid] = [
                    'name' => trim((string)($u['screenName'] ?? '')) !== ''
                        ? trim((string)$u['screenName'])
                        : trim((string)($u['name'] ?? '')),
                    'mail' => trim((string)($u['mail'] ?? '')),
                ];
            }
        }
        $allowedUids = array_values(array_unique($allowedUids));
        if (empty($allowedUids)) {
            return ['total' => 0, 'items' => []];
        }

        // 排除当前页面下的私密评论（仅取属于本 cid 的私密 coid，避免 Typecho Db\Query 不支持 NOT IN ?）
        $privateCoids = function_exists('puock_get_private_comment_ids') ? puock_get_private_comment_ids() : [];
        $pagePrivateCoids = [];
        if (!empty($privateCoids)) {
            $privOnPage = $db->fetchAll(
                $db->select('coid')
                    ->from('table.comments')
                    ->where('cid = ?', $cid)
                    ->where('coid IN ?', array_values($privateCoids))
            );
            foreach ($privOnPage as $pr) {
                $pc = (int)($pr['coid'] ?? 0);
                if ($pc > 0) {
                    $pagePrivateCoids[] = $pc;
                }
            }
        }

        $baseWhere = static function ($select) use ($cid, $allowedUids, $pagePrivateCoids) {
            $select->where('cid = ?', $cid)
                ->where('status = ?', 'approved')
                ->where('type = ?', 'comment')
                ->where('parent = ?', 0)
                ->where('authorId IN ?', $allowedUids);
            foreach ($pagePrivateCoids as $pc) {
                $select->where('coid != ?', $pc);
            }
            return $select;
        };

        $countRow = $db->fetchObject(
            $baseWhere($db->select(['COUNT(coid)' => 'num'])->from('table.comments'))
        );
        $total = $countRow ? (int)$countRow->num : 0;
        if ($total <= 0) {
            return ['total' => 0, 'items' => []];
        }

        $rows = $db->fetchAll(
            $baseWhere($db->select()->from('table.comments'))
                ->order('created', Typecho_Db::SORT_DESC)
                ->order('coid', Typecho_Db::SORT_DESC)
                ->limit($limit)
                ->offset(($page - 1) * $limit)
        );

        if (empty($rows)) {
            return ['total' => $total, 'items' => []];
        }

        $missingUids = [];
        foreach ($rows as $r) {
            $uid = (int)($r['authorId'] ?? 0);
            if ($uid > 0 && !isset($userMap[$uid])) {
                $missingUids[] = $uid;
            }
        }
        if (!empty($missingUids)) {
            $extraUsers = $db->fetchAll(
                $db->select('uid', 'name', 'screenName', 'mail')
                    ->from('table.users')
                    ->where('uid IN ?', array_values(array_unique($missingUids)))
            );
            foreach ($extraUsers as $u) {
                $uid = (int)($u['uid'] ?? 0);
                $userMap[$uid] = [
                    'name' => trim((string)($u['screenName'] ?? '')) !== ''
                        ? trim((string)$u['screenName'])
                        : trim((string)($u['name'] ?? '')),
                    'mail' => trim((string)($u['mail'] ?? '')),
                ];
            }
        }

        $items = [];
        foreach ($rows as $r) {
            $uid = (int)($r['authorId'] ?? 0);
            $authorName = $userMap[$uid]['name'] ?? trim((string)($r['author'] ?? ''));
            $mail = $userMap[$uid]['mail'] ?? trim((string)($r['mail'] ?? ''));
            $items[] = [
                'id'            => (int)($r['coid'] ?? 0),
                'content'       => (string)($r['text'] ?? ''),
                'created'       => (int)($r['created'] ?? 0),
                'creatorName'   => $authorName !== '' ? $authorName : '博主',
                'creatorAvatar' => puock_resolve_avatar_url($mail, 80, 'identicon'),
            ];
        }

        return ['total' => $total, 'items' => $items];
    } catch (Throwable $e) {
        return ['total' => 0, 'items' => []];
    }
}

/**
 * 渲染原生评论模式的瞬间 HTML 列表
 */
function puock_render_comment_moments_html(array $items)
{
    if (empty($items)) {
        return '<div class="p-block text-center c-sub t-sm">暂无瞬间动态</div>';
    }

    $loadSvg = '';
    try {
        $loadSvg = htmlspecialchars((string)Helper::options()->themeUrl . '/assets/img/load.svg', ENT_QUOTES, 'UTF-8');
    } catch (Throwable $e) {
        $loadSvg = '';
    }
    $contentClass = function_exists('puock_entry_content_class')
        ? puock_entry_content_class('mt10 moment-content')
        : 'mt10 moment-content entry-content show-link-icon';

    $out = '';
    foreach ($items as $moment) {
        $id = (int)($moment['id'] ?? 0);
        $created = (int)($moment['created'] ?? 0);
        $exactTime = $created > 0 ? date('Y-m-d H:i', $created) : '';
        $display = ($created > 0 && function_exists('friendly_date')) ? (string)friendly_date($created) : $exactTime;
        $creatorName = htmlspecialchars((string)($moment['creatorName'] ?? '博主'), ENT_QUOTES, 'UTF-8');
        $creatorAvatar = htmlspecialchars((string)($moment['creatorAvatar'] ?? ''), ENT_QUOTES, 'UTF-8');
        $avatarSrc = $loadSvg !== '' ? $loadSvg : $creatorAvatar;

        $split = puock_moment_split_text_and_images((string)($moment['content'] ?? ''));
        $textHtml = puock_moment_content_to_html($split['text']);

        $mediaHtml = '';
        $imgCount = count($split['images']);
        if ($imgCount > 0) {
            $gridMod = ($imgCount === 1) ? ' resimg-1' : (($imgCount === 2) ? ' resimg-2' : (($imgCount === 4) ? ' resimg-4' : ''));
            $inner = '';
            foreach ($split['images'] as $imgUrl) {
                $safeImg = htmlspecialchars((string)$imgUrl, ENT_QUOTES, 'UTF-8');
                $imgPlaceholder = $loadSvg !== '' ? $loadSvg : $safeImg;
                $inner .= '<a href="' . $safeImg . '" class="no-icon" rel="nofollow noopener">'
                    . '<img src="' . $imgPlaceholder . '" class="lazy" data-src="' . $safeImg . '" alt="" />'
                    . '</a>';
            }
            $mediaHtml = '<div class="resimg' . $gridMod . '">' . $inner . '</div>';
        }

        $out .= '<div class="mb20 puock-text moments-item" id="moment-' . $id . '">'
            . '<div class="row">'
            . '<div class="col-12 col-md-1">'
            . '<span class="meta ta3">'
            . '<div class="avatar mb10">'
            . '<img src="' . $avatarSrc . '" class="lazy md-avatar mt-1" data-src="' . $creatorAvatar . '" alt="' . $creatorName . '" title="' . $creatorName . '">'
            . '</div>'
            . '<div class="t-line-1 info fs12">' . $creatorName . '</div>'
            . '</span>'
            . '</div>'
            . '<div class="col-12 col-md-11">'
            . '<div class="p-block moment-content-box"><span class="al"></span>'
            . '<div class="' . htmlspecialchars($contentClass, ENT_QUOTES, 'UTF-8') . '">'
            . $textHtml
            . $mediaHtml
            . '</div>'
            . '<div class="mt10 moment-footer p-flex-s-right"><span class="t-sm c-sub">'
            . '<span class="me-2" title="' . htmlspecialchars($exactTime, ENT_QUOTES, 'UTF-8') . '"><i class="fa-regular fa-clock me-1"></i>' . htmlspecialchars($display, ENT_QUOTES, 'UTF-8') . '</span>'
            . '</span></div>'
            . '</div>'
            . '</div>'
            . '</div>'
            . '</div>' . "\n";
    }

    return $out;
}
