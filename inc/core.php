<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/** 头像镜像加速全局设置
 * @param $email
 * @param $size
 * @param $default
 * @return string
*/
$options = Typecho_Widget::widget('Widget_Options');
$gravatarPrefix = empty($options->cnavatar) ? 'https://cravatar.cn/avatar/' : $options->cnavatar;
define('__TYPECHO_GRAVATAR_PREFIX__', $gravatarPrefix);

/*
* 文章浏览数统计
*/
function get_post_view($archive) {
    $cid = (int)$archive->cid;
    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();
    static $viewsColChecked = false;
    if (!$viewsColChecked) {
        $sample = $db->fetchRow($db->select()->from('table.contents')->limit(1));
        if (is_array($sample) && !array_key_exists('views', $sample)) {
            $db->query('ALTER TABLE `' . $prefix . 'contents` ADD `views` INT(10) DEFAULT 0;');
            $viewsColChecked = true;
            echo 0;
            return;
        }
        $viewsColChecked = true;
    }
    $row = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $cid));
    if ($row && $archive->is('single')) {
        $views = Typecho_Cookie::get('extend_contents_views');
        $views = empty($views)
            ? array()
            : array_values(array_filter(array_map('intval', explode(',', (string)$views)), static function ($v) {
                return $v > 0;
            }));
        if (!in_array($cid, $views, true)) {
            $currentViews = isset($row['views']) ? (int)$row['views'] : 0;
            $db->query($db->update('table.contents')->rows(array('views' => $currentViews + 1))->where('cid = ?', $cid));
            $views[] = $cid;
            $views = array_values(array_unique($views));
            // 限制 Cookie 记录上限，防止 Cookie 膨胀触发 HTTP 400
            if (count($views) > 100) {
                $views = array_slice($views, -100);
            }
            Typecho_Cookie::set('extend_contents_views', implode(',', $views));
        }
    }
    echo (int)($row['views'] ?? 0);
}

/*
* 点赞数统计
*/
// 点赞显示函数
function get_post_like($archive) {
    $cid = (int)$archive->cid;
    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();
    static $likesColChecked = false;
    if (!$likesColChecked) {
        $sample = $db->fetchRow($db->select()->from('table.contents')->limit(1));
        if (is_array($sample) && !array_key_exists('likes', $sample)) {
            $db->query('ALTER TABLE `' . $prefix . 'contents` ADD `likes` INT(10) DEFAULT 0;');
            $likesColChecked = true;
            echo 0;
            return;
        }
        $likesColChecked = true;
    }
    $row = $db->fetchRow($db->select('likes')->from('table.contents')->where('cid = ?', $cid));
    echo (int)($row['likes'] ?? 0);
}

/**
 * 随机封面
 */
/**
 * 安全获取文章自定义字段对象（Typecho Widget 的 $item->fields 为魔术属性，不可用 isset / ?? 判断）
 */
function puock_get_item_fields($item)
{
    if (is_array($item)) {
        if (!empty($item['hidden'])) {
            return null;
        }
        $f = $item['puock_fields'] ?? ($item['fields'] ?? null);
        if (is_array($f)) {
            return (object)$f;
        }
        return is_object($f) ? $f : null;
    }
    if (!is_object($item)) {
        return null;
    }
    if (!empty($item->hidden)) {
        return null;
    }
    try {
        $f = $item->fields;
        if (is_object($f)) {
            return $f;
        }
        if (is_array($f)) {
            return (object)$f;
        }
    } catch (Throwable $e) {
    }
    return null;
}

/**
 * 从文章对象或原始行构建公开安全的 HTML（先剥离隐藏短代码再转换 Markdown，
 * 确保引用式图片 ![alt][1] 可识别、代码示例内 <img> 不误提取、且图片严格按文档先后顺序提取，同时绝不泄露已解锁隐藏内容）
 */
function puock_build_public_html_for_cover($item, bool $requireFullText = false): string
{
    $raw = '';
    $isMarkdown = false;
    $widgetObj = null;

    if (is_array($item)) {
        if (!empty($item['hidden'])) {
            return '';
        }
        if (function_exists('puock_is_post_row_password_hidden') && puock_is_post_row_password_hidden($item)) {
            return '';
        }
        $raw = (string)($item['text'] ?? '');
        if (0 === strpos($raw, '<!--markdown-->')) {
            $isMarkdown = true;
            $raw = substr($raw, 15);
        } elseif (!empty($item['isMarkdown'])) {
            $isMarkdown = true;
        }
    } elseif (is_object($item)) {
        if (!empty($item->hidden)) {
            return '';
        }
        $widgetObj = $item;
        $raw = (string)($item->text ?? '');
        if (0 === strpos($raw, '<!--markdown-->')) {
            $isMarkdown = true;
            $raw = substr($raw, 15);
        } else {
            $isMarkdown = !empty($item->isMarkdown);
        }
    } else {
        $raw = (string)$item;
        if (0 === strpos($raw, '<!--markdown-->')) {
            $isMarkdown = true;
            $raw = substr($raw, 15);
        }
    }

    if ($raw === '') {
        return '';
    }

    if (function_exists('puock_strip_hidden_shortcodes')) {
        $clean = puock_strip_hidden_shortcodes($raw);
    } else {
        $clean = (string)preg_replace('/\[(reply|login|login_email|password)\b[^\]]*\][\s\S]*?\[\/\1\]/i', '', $raw);
    }

    // 仅提取封面时，若公开正文既不含 Markdown 图片语法 `![` 也不含 `<img`，跳过 Markdown 转换节省开销
    if (!$requireFullText && strpos($clean, '![') === false && stripos($clean, '<img') === false) {
        return '';
    }

    if ($isMarkdown) {
        if (is_object($widgetObj) && method_exists($widgetObj, 'markdown')) {
            return (string)$widgetObj->markdown($clean);
        }
        if (class_exists('\\Utils\\Markdown')) {
            return (string)\Utils\Markdown::convert($clean);
        }
    } elseif (is_object($widgetObj) && method_exists($widgetObj, 'autoP')) {
        return (string)$widgetObj->autoP($clean);
    }

    return $clean;
}

function getPostCover($content, $cid, $fields = null) {
    // 优先使用自定义封面字段
    if ($fields && !empty($fields->cover)) {
        return $fields->cover;
    }
    // 从内容中提取第一张图片前，先剥离回复/登录/邮箱/密码可见短代码与代码块，避免隐藏图或代码示例中的 <img> 误作为封面
    $content = (string)$content;
    if (function_exists('puock_strip_hidden_shortcodes')) {
        $content = puock_strip_hidden_shortcodes($content);
    } else {
        $content = (string)preg_replace('/\[(reply|login|login_email|password)\b[^\]]*\][\s\S]*?\[\/\1\]/i', '', $content);
    }
    $content = (string)preg_replace('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', '', $content);
    $content = (string)preg_replace('/<code\b[^>]*>[\s\S]*?<\/code>/i', '', $content);

    // HTML <img ...>
    if (preg_match('/<img\\b[^>]*>/i', $content, $mTag)) {
        $tag = $mTag[0];
        $candidates = ['data-src', 'data-original', 'data-lazy-src', 'data-srcset', 'src'];
        foreach ($candidates as $attr) {
            if (preg_match('/\\b' . preg_quote($attr, '/') . '\\s*=\\s*(["\\\'])(.*?)\\1/i', $tag, $m)) {
                $val = html_entity_decode(trim((string)$m[2]), ENT_QUOTES | ENT_HTML5);
                if ($val !== '' && !preg_match('#^(data|blob):#i', $val)) {
                    // srcset 取第一个
                    if ($attr === 'data-srcset') {
                        $parts = preg_split('/\\s*,\\s*/', $val);
                        $val = trim((string)($parts[0] ?? ''));
                        $val = preg_split('/\\s+/', $val)[0] ?? $val;
                        $val = trim((string)$val);
                    }
                    return $val;
                }
            }
            if (preg_match('/\\b' . preg_quote($attr, '/') . '\\s*=\\s*([^\\s>]+)/i', $tag, $m2)) {
                $val = trim((string)$m2[1], "\"' ");
                $val = html_entity_decode($val, ENT_QUOTES | ENT_HTML5);
                if ($val !== '' && !preg_match('#^(data|blob):#i', $val)) {
                    return $val;
                }
            }
        }
    }

    // Markdown ![alt](url)
    if (preg_match('/!\\[[^\\]]*\\]\\(([^\\)\\s]+)(?:\\s+\\\"[^\\\"]*\\\")?\\)/', $content, $mMd)) {
        $val = html_entity_decode(trim((string)$mMd[1]), ENT_QUOTES | ENT_HTML5);
        if ($val !== '' && !preg_match('#^(data|blob):#i', $val)) {
            return $val;
        }
    }

    // 没有图片则用随机封面
    $coverNumber = ($cid % 8) + 1;
    return Helper::options()->themeUrl . '/assets/img/random/' . $coverNumber . '.jpg';
}

function getPostThumb($content, $cid, $fields = null, $w = 400, $h = 300, $zc = 1, $q = 85)
{
    $src = (string)getPostCover($content, $cid, $fields);
    $src = trim($src);
    if ($src === '') return $src;

    // Normalize to absolute URL for timthumb.
    if (!preg_match('#^(data|blob):#i', $src) && !preg_match('#^https?://#i', $src)) {
        $site = (string)Helper::options()->siteUrl;
        $site = $site !== '' ? rtrim($site, '/') . '/' : '';
        $scheme = (string)(parse_url($site, PHP_URL_SCHEME) ?: ($_SERVER['REQUEST_SCHEME'] ?? 'https'));
        if (str_starts_with($src, '//')) {
            $src = $scheme . ':' . $src;
        } elseif (str_starts_with($src, '/')) {
            $src = rtrim($site, '/') . $src;
        } elseif (preg_match('#^[a-z0-9.-]+\\.[a-z]{2,}(/|$)#i', $src)) {
            $src = $scheme . '://' . $src;
        } else {
            $src = rtrim($site, '/') . '/' . ltrim($src, '/');
        }
    }

    if (function_exists('puock_timthumb_build_url')) {
        // Don't use ?? here: Typecho options may expose URLs via magic getters and isset() can be false.
        $themeBase = trim((string)Helper::options()->themeUrl);
        $timthumb = rtrim($themeBase, '/') . '/timthumb.php';
        if (!preg_match('#^https?://#i', $timthumb)) {
            $site = rtrim((string)Helper::options()->siteUrl, '/');
            if ($site !== '' && str_starts_with($timthumb, '/')) {
                $timthumb = $site . $timthumb;
            } elseif ($site !== '') {
                $timthumb = $site . '/' . ltrim($timthumb, '/');
            }
        }
        return puock_timthumb_build_url($timthumb, $src, (int)$w, (int)$h, (int)$zc, (int)$q);
    }

    return $src;
}

/**
 * 读取主题字符串配置（兼容旧版未保存新配置项时的默认值）
 */
function puock_opt_str(string $key, string $default = ''): string
{
    try {
        $opts = Helper::options();
        $val = $opts->{$key};
        if ($val === null) {
            return $default;
        }
        $str = (string)$val;
        return $str === '' ? $default : $str;
    } catch (Throwable $e) {
        return $default;
    }
}

/**
 * 读取主题开关配置（'1' / '0'，未配置时返回默认值）
 */
function puock_opt_bool(string $key, bool $default = false): bool
{
    try {
        $opts = Helper::options();
        $val = $opts->{$key};
        if ($val === null || $val === '') {
            return $default;
        }
        $s = strtolower(trim((string)$val));
        if (in_array($s, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($s, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
        return $default;
    } catch (Throwable $e) {
        return $default;
    }
}

/**
 * 默认主题模式（auto / light / dark）
 */
function puock_get_theme_mode(): string
{
    $mode = strtolower(trim(puock_opt_str('theme_mode', 'auto')));
    return in_array($mode, ['auto', 'light', 'dark'], true) ? $mode : 'auto';
}

/**
 * 暗黑模式配色方案（blueblack / bootstrap）
 */
function puock_get_dark_palette(): string
{
    $palette = strtolower(trim(puock_opt_str('theme_dark_palette', 'blueblack')));
    return in_array($palette, ['blueblack', 'bootstrap'], true) ? $palette : 'blueblack';
}

/**
 * 网站最大宽度（px，320 - 2560，默认 1240）
 */
function puock_get_site_max_width(): int
{
    $w = (int)puock_opt_str('site_max_width', '1240');
    if ($w < 320 || $w > 2560) {
        return 1240;
    }
    return $w;
}

/**
 * 全站区块不透明度（10 - 100，默认 100）
 */
function puock_get_block_opacity(): int
{
    $val = (int)puock_opt_str('block_not_tran', '100');
    if ($val < 10 || $val > 100) {
        return 100;
    }
    return $val;
}

/**
 * 模块入场动画类名（受 page_animate 开关控制）
 */
function puock_box_anim_class(string $classes): string
{
    return puock_opt_bool('page_animate', true) ? $classes : '';
}

/**
 * 正文容器类名（受 post_content_indent 与 page_link_before_icon 控制）
 */
function puock_entry_content_class(string $extra = ''): string
{
    $classes = ['entry-content'];
    if (puock_opt_bool('page_link_before_icon', true)) {
        $classes[] = 'show-link-icon';
    }
    if (puock_opt_bool('post_content_indent', false)) {
        $classes[] = 'post-content-indent';
    }
    $extra = trim($extra);
    if ($extra !== '') {
        $classes[] = $extra;
    }
    return implode(' ', $classes);
}

/**
 * 判断当前页面是否应显示侧边栏（综合全局 showsidebar、keep_single_sidebar 与单篇 hide_side 字段）
 */
function puock_show_sidebar_for($archive = null): bool
{
    $globalShow = puock_opt_bool('showsidebar', false);
    $isSingle = is_object($archive) && method_exists($archive, 'is') && ($archive->is('post') || $archive->is('page'));
    $isPost = is_object($archive) && method_exists($archive, 'is') && $archive->is('post');

    if ($isSingle) {
        $fields = puock_get_item_fields($archive);
        if (is_object($fields) && (string)($fields->hide_side ?? '0') === '1') {
            return false;
        }
    }

    if ($globalShow) {
        return true;
    }

    if ($isPost && puock_opt_bool('keep_single_sidebar', false)) {
        return true;
    }

    return false;
}

/**
 * 判断全站评论是否已通过主题设置关闭
 */
function puock_is_comment_closed_globally(): bool
{
    return puock_opt_bool('close_post_comment', false);
}

/**
 * 判断是否隐藏文章浏览量
 */
function puock_hide_post_views(): bool
{
    return puock_opt_bool('hide_post_views', false);
}

/**
 * 判断当前是否启用前台用户中心
 */
function puock_is_user_center_enabled(): bool
{
    return puock_opt_bool('open_user_center', true);
}

/**
 * 获取前台用户中心 URL（未启用时回退到 Typecho 后台个人设置页）
 */
function puock_get_user_center_url(string $tab = 'profile'): string
{
    $tab = strtolower(trim($tab));
    if (!in_array($tab, ['profile', 'security', 'posts', 'comments'], true)) {
        $tab = 'profile';
    }

    try {
        $options = Helper::options();
        if (!puock_is_user_center_enabled()) {
            return (string)$options->adminUrl('profile.php');
        }

        $routeReady = false;
        if (class_exists('Typecho\\Router')) {
            try {
                $routeReady = Typecho\Router::get('puock_uc') !== null;
            } catch (Throwable $e) {
                $routeReady = false;
            }
        }

        if ($routeReady && function_exists('get_correct_url')) {
            return (string)get_correct_url('/uc/' . $tab);
        }

        $siteUrl = rtrim((string)$options->siteUrl, '/') . '/';
        return $siteUrl . '?uc=' . rawurlencode($tab);
    } catch (Throwable $e) {
        return '/uc/' . $tab;
    }
}

/**
 * 获取当前登录用户的头像 URL
 */
function puock_get_current_user_avatar($user = null, int $size = 64): string
{
    try {
        if (!is_object($user)) {
            $user = Typecho_Widget::widget('Widget_User');
        }
        $mail = (is_object($user) && $user->hasLogin()) ? (string)($user->mail ?? '') : '';
        if (function_exists('puock_resolve_avatar_url')) {
            return puock_resolve_avatar_url($mail, $size, 'identicon');
        }
        $cnavatar = puock_opt_str('cnavatar', 'https://cravatar.cn/avatar/');
        return rtrim($cnavatar, '/') . '/' . md5(strtolower(trim($mail))) . '?s=' . max(16, $size) . '&d=identicon';
    } catch (Throwable $e) {
        return '';
    }
}
