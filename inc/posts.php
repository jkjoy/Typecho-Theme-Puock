<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 安全获取当前 Archive 的页码（Typecho 1.2 中 $archive->currentPage 为 private，不可直接 isset）
 */
function puock_get_archive_current_page($archive): int
{
    if (is_object($archive)) {
        if (method_exists($archive, 'getCurrentPage')) {
            return max(1, (int)$archive->getCurrentPage());
        }
        $p = $archive->currentPage;
        if ($p !== null && (int)$p > 0) {
            return (int)$p;
        }
    }
    return 1;
}

/**
 * 安全获取当前 Archive 的每页文章数（通过 ___parameter() 获取 Config 对象）
 */
function puock_get_archive_page_size($archive): int
{
    if (is_object($archive)) {
        $param = $archive->parameter;
        if (is_object($param) && isset($param->pageSize) && (int)$param->pageSize > 0) {
            return (int)$param->pageSize;
        }
    }
    return max(1, (int)Helper::options()->pageSize);
}

/**
 * 安全获取当前登录用户 UID（不依赖 protected $archive->user）
 */
function puock_get_current_uid(): int
{
    try {
        $user = Typecho_Widget::widget('Widget_User');
        if (is_object($user) && method_exists($user, 'hasLogin') && $user->hasLogin()) {
            return (int)$user->uid;
        }
    } catch (Throwable $e) {
    }
    return 0;
}

/**
 * 清空 Typecho Widget_Archive 内部堆栈（$row/$stack/$length/$sequence 为 protected，直接赋值会落入 __set）
 */
function puock_reset_archive_stack($archive): void
{
    if (!is_object($archive)) {
        return;
    }
    try {
        $resetter = \Closure::bind(function () {
            $this->row = [];
            $this->stack = [];
            $this->length = 0;
            $this->sequence = 0;
        }, $archive, $archive);
        if (is_callable($resetter)) {
            $resetter();
            return;
        }
    } catch (Throwable $e) {
    }
    $archive->row = [];
    $archive->stack = [];
    $archive->length = 0;
}

/**
 * 布尔值配置解析辅助
 */
function puock_parse_bool_flag($raw, bool $default = false): bool
{
    if ($raw === null || $raw === '') {
        return $default;
    }
    if (is_bool($raw)) {
        return $raw;
    }
    $val = strtolower(trim((string)$raw));
    if (in_array($val, ['1', 'true', 'yes', 'on', 'hide'], true)) {
        return true;
    }
    if (in_array($val, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }
    return $default;
}

/**
 * 解析逗号 / 竖线分隔的分类标识（支持 mid 或 slug），按填写顺序返回去重后的 mid 列表
 */
function puock_parse_category_identifiers($raw): array
{
    $raw = trim((string)$raw);
    if ($raw === '') {
        return [];
    }

    $tokens = preg_split('/[\s,|，；;]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY);
    if (empty($tokens)) {
        return [];
    }

    $byMid = [];
    $bySlug = [];
    try {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll(
            $db->select('mid', 'slug')
                ->from('table.metas')
                ->where('type = ?', 'category')
        );
        foreach ($rows as $r) {
            $mid = (int)($r['mid'] ?? 0);
            $slug = strtolower(trim((string)($r['slug'] ?? '')));
            if ($mid > 0) {
                $byMid[$mid] = $mid;
                if ($slug !== '') {
                    $bySlug[$slug] = $mid;
                }
            }
        }
    } catch (Throwable $e) {
        return [];
    }

    $mids = [];
    foreach ($tokens as $tok) {
        $tok = trim((string)$tok);
        if ($tok === '') {
            continue;
        }
        $lower = strtolower($tok);
        if (ctype_digit($tok) && isset($byMid[(int)$tok])) {
            $mids[] = (int)$tok;
        } elseif (isset($bySlug[$lower])) {
            $mids[] = $bySlug[$lower];
        }
    }

    return array_values(array_unique($mids));
}

/**
 * 展开分类及其全部子孙分类 mid 列表
 */
function puock_expand_category_mids_with_children(array $mids): array
{
    $mids = array_values(array_unique(array_filter(array_map('intval', $mids), static function ($v) {
        return $v > 0;
    })));
    if (empty($mids)) {
        return [];
    }

    try {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll(
            $db->select('mid', 'parent')
                ->from('table.metas')
                ->where('type = ?', 'category')
        );
    } catch (Throwable $e) {
        return $mids;
    }

    $childrenMap = [];
    foreach ($rows as $r) {
        $p = (int)($r['parent'] ?? 0);
        $m = (int)($r['mid'] ?? 0);
        if ($m > 0) {
            $childrenMap[$p][] = $m;
        }
    }

    $result = [];
    $queue = $mids;
    while (!empty($queue)) {
        $cur = array_shift($queue);
        if (isset($result[$cur])) {
            continue;
        }
        $result[$cur] = $cur;
        if (!empty($childrenMap[$cur])) {
            foreach ($childrenMap[$cur] as $childMid) {
                if (!isset($result[$childMid])) {
                    $queue[] = $childMid;
                }
            }
        }
    }

    return array_values($result);
}

/**
 * 获取当前有效的卡片列数（开启侧边栏时最多 2 列）
 */
function puock_get_card_columns(?bool $showSidebar = null): int
{
    $options = Helper::options();
    if ($showSidebar === null) {
        $showSidebar = !empty($options->showsidebar);
    }
    $cols = (int)($options->cms_card_columns ?? 2);
    if (!in_array($cols, [2, 3, 4], true)) {
        $cols = 2;
    }
    if ($showSidebar && $cols > 2) {
        $cols = 2;
    }
    return $cols;
}

/**
 * 获取卡片模式对应的响应式栅格 class
 */
function puock_get_card_col_class(?bool $showSidebar = null): string
{
    $cols = puock_get_card_columns($showSidebar);
    if ($cols === 3) {
        return 'col-lg-4 col-md-6 col-sm-6 col-12';
    }
    if ($cols === 4) {
        return 'col-lg-3 col-md-4 col-sm-6 col-12';
    }
    return 'col-md-6 col-12';
}

/**
 * 解析多行图文配置：标题|图片地址|指向链接|新标签打开(1/0)|隐藏(1/0)
 */
function puock_parse_media_list_lines($rawText, int $maxItems = 0): array
{
    $rawText = trim((string)$rawText);
    if ($rawText === '') {
        return [];
    }

    $lines = preg_split('/\r\n|\r|\n/', $rawText);
    $items = [];
    foreach ($lines as $line) {
        $line = trim((string)$line);
        if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '//')) {
            continue;
        }

        $parts = array_map('trim', explode('|', $line));
        if (count($parts) < 2) {
            continue;
        }

        $title = $parts[0] ?? '';
        $img = puock_sanitize_link_url($parts[1] ?? '', true);
        if ($img === '') {
            continue;
        }

        $link = puock_sanitize_link_url($parts[2] ?? '', true);
        $blank = puock_parse_bool_flag($parts[3] ?? '0', false);
        $hide = puock_parse_bool_flag($parts[4] ?? '0', false);
        if ($hide) {
            continue;
        }

        $items[] = [
            'title' => $title,
            'img'   => $img,
            'link'  => $link,
            'blank' => $blank,
        ];

        if ($maxItems > 0 && count($items) >= $maxItems) {
            break;
        }
    }

    return $items;
}

/**
 * 获取全局置顶文章 cid 列表
 */
function puock_get_home_sticky_cids(): array
{
    $sticky = trim((string)(Helper::options()->sticky ?? ''));
    if ($sticky === '') {
        return [];
    }
    $cids = [];
    foreach (preg_split('/[\s,|，]+/', $sticky, -1, PREG_SPLIT_NO_EMPTY) as $rawCid) {
        $rawCid = trim((string)$rawCid);
        if ($rawCid !== '' && ctype_digit($rawCid) && (int)$rawCid > 0) {
            $cids[] = (int)$rawCid;
        }
    }
    return array_values(array_unique($cids));
}

/**
 * 获取首页（博客/CMS）列表查询与分页策略配置
 */
function puock_get_home_query_config(): array
{
    $options = Helper::options();
    $isCms = !empty($options->cmsmodel);
    $cmsShowNew = !$isCms || ((string)($options->cms_show_new ?? '1') !== '0');
    $defaultPageSize = max(1, (int)($options->pageSize ?? 10));

    if ($isCms) {
        $cmsNum = (int)($options->cms_show_new_num ?? 6);
        $pageSize = $cmsNum > 0 ? $cmsNum : $defaultPageSize;
    } else {
        $pageSize = $defaultPageSize;
    }

    $sortMode = $isCms && ((string)($options->cms_new_sort ?? 'published') === 'updated') ? 'updated' : 'published';
    $sortColumn = $sortMode === 'updated' ? 'modified' : 'created';

    $excludeMids = $isCms
        ? puock_expand_category_mids_with_children(puock_parse_category_identifiers($options->cms_new_exclude_cats ?? ''))
        : [];

    $showLoadMore = $isCms
        ? ((string)($options->cms_show_load_more ?? '0') === '1')
        : ((string)($options->blog_show_load_more ?? '0') === '1');

    if ($showLoadMore) {
        $showPagination = false;
    } elseif ($isCms) {
        $showPagination = ((string)($options->cms_show_pagination ?? '0') === '1');
    } else {
        $showPagination = ((string)($options->pageprev ?? '0') === '1');
    }

    return [
        'is_cms'          => $isCms,
        'cms_show_new'    => $cmsShowNew,
        'page_size'       => $pageSize,
        'sort_mode'       => $sortMode,
        'sort_column'     => $sortColumn,
        'exclude_mids'    => $excludeMids,
        'sticky_cids'     => puock_get_home_sticky_cids(),
        'show_load_more'  => $showLoadMore,
        'show_pagination' => $showPagination,
    ];
}

/**
 * 获取分类的完整祖先 slug 链路（从顶级父分类到自身），与 Typecho Widget\Base\Contents::filter() 一致
 */
function puock_get_category_directory_slugs(int $mid, string $fallbackSlug = ''): array
{
    static $parentMap = null;
    if ($mid <= 0) {
        return $fallbackSlug !== '' ? [$fallbackSlug] : [];
    }

    try {
        if (class_exists('\\Widget\\Metas\\Category\\Rows')) {
            $rowsWidget = \Widget\Metas\Category\Rows::alloc();
            if (is_object($rowsWidget) && method_exists($rowsWidget, 'getAllParentsSlug')) {
                $parents = (array)$rowsWidget->getAllParentsSlug($mid);
                $cat = method_exists($rowsWidget, 'getCategory') ? $rowsWidget->getCategory($mid) : null;
                $selfSlug = is_array($cat) && isset($cat['slug']) ? (string)$cat['slug'] : $fallbackSlug;
                if ($selfSlug !== '') {
                    $parents[] = $selfSlug;
                }
                return array_values(array_filter($parents, static function ($s) {
                    return is_string($s) && $s !== '';
                }));
            }
        }
    } catch (Throwable $e) {
    }

    if ($parentMap === null) {
        $parentMap = [];
        try {
            $db = Typecho_Db::get();
            $rows = $db->fetchAll(
                $db->select('mid', 'parent', 'slug')
                    ->from('table.metas')
                    ->where('type = ?', 'category')
            );
            foreach ($rows as $r) {
                $parentMap[(int)$r['mid']] = [
                    'parent' => (int)($r['parent'] ?? 0),
                    'slug'   => (string)($r['slug'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            $parentMap = [];
        }
    }

    $chain = [];
    $visited = [];
    $cur = $mid;
    while ($cur > 0 && isset($parentMap[$cur]) && !isset($visited[$cur])) {
        $visited[$cur] = true;
        if ($parentMap[$cur]['slug'] !== '') {
            array_unshift($chain, $parentMap[$cur]['slug']);
        }
        $cur = $parentMap[$cur]['parent'];
    }
    if (empty($chain) && $fallbackSlug !== '') {
        $chain[] = $fallbackSlug;
    }
    return $chain;
}

/**
 * 构建 Typecho 文章永久链接（兼容 1.2 / 1.3 及多级分类 directory 占位符）
 */
function puock_build_post_permalink(array $post, array $categories = []): string
{
    $options = Helper::options();
    $row = $post;

    $firstCat = !empty($categories) && is_array($categories[0] ?? null) ? $categories[0] : null;
    $firstSlug = (string)($row['category'] ?? ($firstCat['slug'] ?? ''));
    $firstMid = (int)($firstCat['mid'] ?? 0);

    if (isset($row['directory'])) {
        if (is_array($row['directory'])) {
            $dirSlugs = $row['directory'];
        } else {
            $dirSlugs = array_filter(explode('/', (string)$row['directory']), static function ($s) {
                return $s !== '';
            });
        }
    } elseif ($firstMid > 0) {
        $dirSlugs = puock_get_category_directory_slugs($firstMid, $firstSlug);
    } elseif ($firstSlug !== '') {
        $dirSlugs = [$firstSlug];
    } else {
        $dirSlugs = [];
    }

    if (isset($row['created']) && is_numeric($row['created'])) {
        $ts = (int)$row['created'] + (int)($options->timezone ?? 0);
        $row['year'] = $row['year'] ?? gmdate('Y', $ts);
        $row['month'] = $row['month'] ?? gmdate('m', $ts);
        $row['day'] = $row['day'] ?? gmdate('d', $ts);
    }

    $row['slug'] = urlencode((string)($row['slug'] ?? ''));
    $row['category'] = urlencode($firstSlug);
    $row['directory'] = implode('/', array_map('urlencode', $dirSlugs));

    try {
        if (class_exists('\\Typecho\\Router') && class_exists('\\Typecho\\Common')) {
            $pathinfo = (string)\Typecho\Router::url('post', $row);
            return (string)\Typecho\Common::url($pathinfo, $options->index);
        }
        return (string)Typecho_Router::url('post', $row, $options->index);
    } catch (Throwable $e) {
        return (string)$options->siteUrl;
    }
}

/**
 * 批量预加载多篇文章的浏览量，避免归档页 N+1 查询及 Typecho 默认查询缺少 views 字段导致显示为 0
 */
function puock_preload_views_for_cids(array $cids): void
{
    if (!isset($GLOBALS['puock_views_cache']) || !is_array($GLOBALS['puock_views_cache'])) {
        $GLOBALS['puock_views_cache'] = [];
    }
    $need = [];
    foreach ($cids as $cid) {
        $cidInt = (int)$cid;
        if ($cidInt > 0 && !array_key_exists($cidInt, $GLOBALS['puock_views_cache'])) {
            $need[$cidInt] = $cidInt;
        }
    }
    if (empty($need)) {
        return;
    }
    if (!puock_ensure_views_column_exists()) {
        foreach ($need as $cidInt) {
            $GLOBALS['puock_views_cache'][$cidInt] = 0;
        }
        return;
    }
    try {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll(
            $db->select('cid', 'views')
                ->from('table.contents')
                ->where('cid IN ?', array_values($need))
        );
        foreach ($rows as $r) {
            $GLOBALS['puock_views_cache'][(int)$r['cid']] = (int)($r['views'] ?? 0);
        }
        foreach ($need as $cidInt) {
            if (!array_key_exists($cidInt, $GLOBALS['puock_views_cache'])) {
                $GLOBALS['puock_views_cache'][$cidInt] = 0;
            }
        }
    } catch (Throwable $e) {
    }
}

/**
 * 为当前 Archive 堆栈中的所有文章批量预加载浏览量
 */
function puock_preload_views_for_archive($archive): void
{
    if (!is_object($archive)) {
        return;
    }
    $cids = [];
    try {
        $reader = \Closure::bind(function () {
            $out = [];
            if (is_array($this->stack)) {
                foreach ($this->stack as $row) {
                    if (is_array($row) && !empty($row['cid']) && !array_key_exists('views', $row)) {
                        $out[] = (int)$row['cid'];
                    }
                }
            }
            return $out;
        }, $archive, $archive);
        if (is_callable($reader)) {
            $cids = (array)$reader();
        }
    } catch (Throwable $e) {
    }
    if (!empty($cids)) {
        puock_preload_views_for_cids($cids);
    }
}

/**
 * 安全获取文章浏览量（优先使用行内已查出的 views，否则从缓存/数据库只读获取）
 */
function puock_get_post_views_cached(int $cid, $item = null): int
{
    if (is_array($item) && array_key_exists('views', $item) && $item['views'] !== null) {
        return (int)$item['views'];
    }
    if (is_object($item) && isset($item->views)) {
        return (int)$item->views;
    }
    if ($cid <= 0) {
        return 0;
    }
    if (!isset($GLOBALS['puock_views_cache']) || !array_key_exists($cid, $GLOBALS['puock_views_cache'])) {
        puock_preload_views_for_cids([$cid]);
    }
    return (int)($GLOBALS['puock_views_cache'][$cid] ?? 0);
}

/**
 * 判断原始文章行是否处于 Typecho 原生密码保护隐藏状态
 */
function puock_is_post_row_password_hidden(array $row): bool
{
    if (!empty($row['hidden'])) {
        return true;
    }
    $password = (string)($row['password'] ?? '');
    if ($password === '') {
        return false;
    }
    $cid = (int)($row['cid'] ?? 0);
    $cookiePass = null;
    if (class_exists('\\Typecho\\Cookie')) {
        $cookiePass = \Typecho\Cookie::get('protectPassword_' . $cid);
    } elseif (class_exists('Typecho_Cookie')) {
        $cookiePass = Typecho_Cookie::get('protectPassword_' . $cid);
    }
    if ($cookiePass !== null && (string)$cookiePass === $password) {
        return false;
    }
    try {
        $user = Typecho_Widget::widget('Widget_User');
        if (is_object($user) && method_exists($user, 'hasLogin') && $user->hasLogin()) {
            if (method_exists($user, 'pass') && $user->pass('editor', true)) {
                return false;
            }
            if ((int)($row['authorId'] ?? 0) === (int)$user->uid) {
                return false;
            }
        }
    } catch (Throwable $e) {
    }
    return true;
}

/**
 * 使用 Typecho 原生 Widget_Base_Contents 过滤文章行数组（完整复用密码保护、多级目录永久链接、摘要与字段逻辑）
 */
function puock_create_contents_widget_from_rows(array $rows)
{
    static $seq = 0;
    $seq++;
    $alias = 'puock_ajax_contents_' . $seq;
    $widget = null;
    try {
        if (class_exists('\\Widget\\Base\\Contents')) {
            $widget = \Widget\Base\Contents::allocWithAlias($alias);
        } elseif (class_exists('Widget_Abstract_Contents')) {
            $widget = Typecho_Widget::widget('Widget_Abstract_Contents@' . $alias);
        }
    } catch (Throwable $e) {
        $widget = null;
    }
    if (!is_object($widget)) {
        return null;
    }
    foreach ($rows as $row) {
        if (is_array($row)) {
            $widget->push($row);
        }
    }
    return $widget;
}

/**
 * 确保 contents 表存在 views 字段（仅检测一次）
 */
function puock_ensure_views_column_exists(): bool
{
    static $checked = null;
    if ($checked !== null) {
        return $checked;
    }
    try {
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $sample = $db->fetchRow($db->select()->from('table.contents')->limit(1));
        if (is_array($sample) && !array_key_exists('views', $sample)) {
            $adapter = method_exists($db, 'getAdapter') ? $db->getAdapter() : null;
            $qTable = (is_object($adapter) && method_exists($adapter, 'quoteColumn'))
                ? $adapter->quoteColumn($prefix . 'contents')
                : '"' . $prefix . 'contents"';
            $qCol = (is_object($adapter) && method_exists($adapter, 'quoteColumn'))
                ? $adapter->quoteColumn('views')
                : '"views"';
            $db->query("ALTER TABLE {$qTable} ADD COLUMN {$qCol} INTEGER DEFAULT 0");
        }
        $checked = true;
    } catch (Throwable $e) {
        $checked = false;
    }
    return $checked;
}

/**
 * 批量读取多篇文章的自定义字段与分类信息，避免 N+1 查询
 */
function puock_enrich_post_rows_batch(array $rows): array
{
    if (empty($rows)) {
        return [];
    }

    $cids = [];
    foreach ($rows as $r) {
        $cid = (int)($r['cid'] ?? 0);
        if ($cid > 0) {
            $cids[] = $cid;
        }
    }
    $cids = array_values(array_unique($cids));
    if (empty($cids)) {
        return $rows;
    }

    $db = Typecho_Db::get();
    $options = Helper::options();
    $cidListSql = implode(',', $cids);

    // 批量查自定义字段
    $fieldsByCid = [];
    try {
        $fieldRows = $db->fetchAll(
            $db->select('cid', 'name', 'type', 'str_value', 'int_value', 'float_value')
                ->from('table.fields')
                ->where('cid IN (' . $cidListSql . ')')
        );
        foreach ($fieldRows as $fr) {
            $cid = (int)($fr['cid'] ?? 0);
            $name = (string)($fr['name'] ?? '');
            $type = (string)($fr['type'] ?? 'str');
            if ($cid <= 0 || $name === '') {
                continue;
            }
            $val = $fr[$type . '_value'] ?? ($fr['str_value'] ?? '');
            $fieldsByCid[$cid][$name] = $val;
        }
    } catch (Throwable $e) {
    }

    // 批量查分类
    $catsByCid = [];
    try {
        $catRows = $db->fetchAll(
            $db->select('table.relationships.cid', 'table.metas.mid', 'table.metas.name', 'table.metas.slug', 'table.metas.parent', 'table.metas.order')
                ->from('table.relationships')
                ->join('table.metas', 'table.relationships.mid = table.metas.mid')
                ->where('table.metas.type = ?', 'category')
                ->where('table.relationships.cid IN (' . $cidListSql . ')')
                ->order('table.metas.order', Typecho_Db::SORT_ASC)
        );
        $catWidget = Typecho_Widget::widget('Widget_Metas_Category_List');
        foreach ($catRows as $cr) {
            $cid = (int)($cr['cid'] ?? 0);
            $mid = (int)($cr['mid'] ?? 0);
            if ($cid <= 0 || $mid <= 0) {
                continue;
            }
            $catInfo = null;
            if (is_object($catWidget) && method_exists($catWidget, 'getCategory')) {
                $catInfo = $catWidget->getCategory($mid);
            }
            $permalink = is_array($catInfo) && !empty($catInfo['permalink'])
                ? (string)$catInfo['permalink']
                : (class_exists('\\Typecho\\Router')
                    ? (string)\Typecho\Router::url('category', ['mid' => $mid, 'slug' => urlencode((string)$cr['slug'])], $options->index)
                    : (string)Typecho_Router::url('category', ['mid' => $mid, 'slug' => urlencode((string)$cr['slug'])], $options->index));
            $catsByCid[$cid][] = [
                'mid'       => $mid,
                'name'      => (string)($cr['name'] ?? ''),
                'slug'      => (string)($cr['slug'] ?? ''),
                'permalink' => $permalink,
            ];
        }
    } catch (Throwable $e) {
    }

    $result = [];
    foreach ($rows as $row) {
        $cid = (int)($row['cid'] ?? 0);
        $rowFields = $fieldsByCid[$cid] ?? [];
        $rowCats = $catsByCid[$cid] ?? [];
        $row['puock_categories'] = $rowCats;
        $row['puock_permalink'] = puock_build_post_permalink($row, $rowCats);
        if (puock_is_post_row_password_hidden($row)) {
            $row['hidden'] = true;
            $row['title'] = _t('此内容被密码保护');
            $row['text'] = _t('请输入密码访问');
            $row['commentsNum'] = 0;
            $row['puock_fields'] = null;
        } else {
            $row['hidden'] = false;
            $row['puock_fields'] = (object)$rowFields;
        }
        $result[] = $row;
    }

    return $result;
}

/**
 * 统一首页文章分页查询（被 sticky.php 与 AJAX 加载更多共同调用，保证结果与分页完全一致）
 */
function puock_query_home_posts_page(int $page = 1, int $uid = 0): array
{
    $page = max(1, $page);
    $cfg = puock_get_home_query_config();
    $pageSize = $cfg['page_size'];
    $sortCol = $cfg['sort_column'];
    $excludeMids = $cfg['exclude_mids'];
    $stickyCids = $cfg['sticky_cids'];

    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();
    $tableContents = $prefix . 'contents';
    $tableRelationships = $prefix . 'relationships';
    $now = (int)time();
    $uidInt = max(0, (int)$uid);
    puock_ensure_views_column_exists();

    $excludeMidsInt = array_values(array_unique(array_filter(array_map('intval', $excludeMids), static function ($v) {
        return $v > 0;
    })));
    $excludeExistsSql = !empty($excludeMidsInt)
        ? ' AND NOT EXISTS (SELECT 1 FROM ' . $tableRelationships . ' AS r WHERE r.cid = c.cid AND r.mid IN (' . implode(',', $excludeMidsInt) . '))'
        : '';

    // 1. 查询有效的置顶文章（按设置顺序，排除已屏蔽分类；使用 NOT EXISTS 避免 SQLite 表达式深度限制）
    $stickyPosts = [];
    $validStickyCids = [];
    $stickyCidsInt = array_values(array_unique(array_filter(array_map('intval', $stickyCids), static function ($v) {
        return $v > 0;
    })));

    if (!empty($stickyCidsInt)) {
        $stickySql = "SELECT c.* FROM {$tableContents} AS c"
            . " WHERE c.type = 'post' AND c.status = 'publish' AND c.created < {$now}"
            . " AND (c.password IS NULL OR c.password = '')"
            . " AND c.cid IN (" . implode(',', $stickyCidsInt) . ")"
            . $excludeExistsSql;

        try {
            $rawSticky = $db->fetchAll($stickySql);
        } catch (Throwable $e) {
            $rawSticky = [];
        }

        $stickyByCid = [];
        foreach ($rawSticky as $row) {
            $stickyByCid[(int)$row['cid']] = $row;
        }
        foreach ($stickyCidsInt as $scid) {
            if (isset($stickyByCid[$scid])) {
                $item = $stickyByCid[$scid];
                $item['isSticky'] = true;
                $item['stickyHtml'] = '<span class="badge bg-danger"><i class="fa fa-bolt-lightning"></i>置顶</span>';
                $stickyPosts[] = $item;
                $validStickyCids[] = $scid;
            }
        }
    }

    $stickyCount = count($stickyPosts);
    $adapter = method_exists($db, 'getAdapter') ? $db->getAdapter() : null;
    $colAuthorId = (is_object($adapter) && method_exists($adapter, 'quoteColumn'))
        ? $adapter->quoteColumn('authorId')
        : '"authorId"';
    $statusSql = $uidInt > 0
        ? "(c.status = 'publish' OR (c.{$colAuthorId} = {$uidInt} AND c.status = 'private'))"
        : "c.status = 'publish'";
    $notStickySql = !empty($validStickyCids)
        ? ' AND c.cid NOT IN (' . implode(',', array_map('intval', $validStickyCids)) . ')'
        : '';
    $baseWhereSql = "c.type = 'post' AND c.created < {$now} AND {$statusSql}{$notStickySql}{$excludeExistsSql}";

    // 2. 统计普通文章总数
    $countSql = "SELECT COUNT(c.cid) AS num FROM {$tableContents} AS c WHERE {$baseWhereSql}";
    try {
        $countRow = $db->fetchObject($countSql);
        $normalTotal = $countRow ? (int)$countRow->num : 0;
    } catch (Throwable $e) {
        $normalTotal = 0;
    }

    $total = $stickyCount + $normalTotal;
    $totalPages = $total > 0 ? (int)ceil($total / $pageSize) : 1;

    // 3. 计算本页切片
    $globalOffset = ($page - 1) * $pageSize;
    $pagePosts = [];

    if ($globalOffset < $stickyCount) {
        $pagePosts = array_slice($stickyPosts, $globalOffset, $pageSize);
    }

    $needNormal = $pageSize - count($pagePosts);
    if ($needNormal > 0 && $normalTotal > 0) {
        $normalOffset = max(0, $globalOffset - $stickyCount);
        $sortColSafe = ($sortCol === 'modified') ? 'modified' : 'created';
        $normalSql = "SELECT c.* FROM {$tableContents} AS c WHERE {$baseWhereSql}"
            . " ORDER BY c.{$sortColSafe} DESC, c.cid DESC"
            . " LIMIT " . (int)$needNormal . " OFFSET " . (int)$normalOffset;

        try {
            $normalRows = $db->fetchAll($normalSql);
        } catch (Throwable $e) {
            $normalRows = [];
        }

        foreach ($normalRows as $nr) {
            $pagePosts[] = $nr;
        }
    }

    return [
        'posts'       => $pagePosts,
        'total'       => $total,
        'page'        => $page,
        'page_size'   => $pageSize,
        'total_pages' => $totalPages,
        'has_more'    => $page < $totalPages,
        'config'      => $cfg,
    ];
}

/**
 * 将当前首页 Archive 对象替换为符合置顶与 CMS 高级配置的文章队列
 */
function puock_apply_home_archive_query($archive): array
{
    $currentPage = puock_get_archive_current_page($archive);
    $uid = puock_get_current_uid();

    $result = puock_query_home_posts_page($currentPage, $uid);

    $param = is_object($archive) ? $archive->parameter : null;
    if (is_object($param)) {
        $param->pageSize = $result['page_size'];
    }
    puock_reset_archive_stack($archive);
    if (method_exists($archive, 'setTotal')) {
        $archive->setTotal($result['total']);
    }

    foreach ($result['posts'] as $postRow) {
        $archive->push($postRow);
    }

    return $result;
}

/**
 * 获取单篇文章在列表中的渲染数据（兼容 Archive 对象与原始数组）
 */
function puock_extract_post_item_data($item, bool $isCategoryPage = false): array
{
    $options = Helper::options();
    $dateFormat = (string)($options->postDateFormat ?: 'Y-m-d');

    if (is_array($item)) {
        $isHidden = puock_is_post_row_password_hidden($item);
        $cid = (int)($item['cid'] ?? 0);
        $title = $isHidden ? _t('此内容被密码保护') : (string)($item['title'] ?? '');
        $fields = $isHidden ? null : ($item['puock_fields'] ?? null);
        $hasCustomCover = is_object($fields) && !empty($fields->cover);
        $content = ($isHidden || $hasCustomCover)
            ? ''
            : (function_exists('puock_build_public_html_for_cover') ? puock_build_public_html_for_cover($item, false) : (string)($item['text'] ?? ''));
        $categories = is_array($item['puock_categories'] ?? null) ? $item['puock_categories'] : [];
        $permalink = (string)($item['puock_permalink'] ?? puock_build_post_permalink($item, $categories));
        $views = puock_get_post_views_cached($cid, $item);
        $commentsNum = $isHidden ? 0 : (int)($item['commentsNum'] ?? 0);
        $created = (int)($item['created'] ?? 0);
        $dateText = $created > 0 ? date($dateFormat, $created + (int)($options->timezone ?? 0) - (int)date('Z')) : '';
        $isSticky = !empty($item['isSticky']);
        $stickyHtml = (string)($item['stickyHtml'] ?? '<span class="badge bg-danger"><i class="fa fa-bolt-lightning"></i>置顶</span>');
        $isCatSticky = $isCategoryPage && !$isSticky && !empty($item['isCategorySticky']);
        if ($isHidden) {
            $excerpt = _t('请输入密码访问');
        } else {
            $summarySource = [
                'text'   => (string)($item['text'] ?? ''),
                'fields' => is_object($fields) ? (array)$fields : [],
            ];
            $excerpt = function_exists('get_article_summary') ? get_article_summary($summarySource, 200) : '';
        }
    } else {
        $isHidden = !empty($item->hidden);
        $cid = (int)($item->cid ?? 0);
        $title = (string)$item->title;
        $fields = $isHidden ? null : (function_exists('puock_get_item_fields') ? puock_get_item_fields($item) : null);
        $hasCustomCover = is_object($fields) && !empty($fields->cover);
        // 封面提取统一走「先剥离隐藏块 -> 转换 Markdown -> 提取首图」，兼顾引用图片、代码内 <img> 排除与图片先后顺序
        $content = ($isHidden || $hasCustomCover)
            ? ''
            : (function_exists('puock_build_public_html_for_cover') ? puock_build_public_html_for_cover($item, false) : (string)($item->text ?? ''));
        $rawCats = $item->categories;
        $categories = is_array($rawCats) ? $rawCats : [];
        $permalink = (string)$item->permalink;
        $views = puock_get_post_views_cached($cid, $item);
        $commentsNum = $isHidden ? 0 : (int)($item->commentsNum ?? 0);
        ob_start();
        if (method_exists($item, 'date')) {
            $item->date();
        }
        $dateText = trim(ob_get_clean());
        $isSticky = !empty($item->isSticky);
        $stickyHtml = (string)($item->stickyHtml ?? '<span class="badge bg-danger"><i class="fa fa-bolt-lightning"></i>置顶</span>');
        $isCatSticky = false;
        if ($isCategoryPage && !$isSticky) {
            if (!empty($item->isCategorySticky)) {
                $isCatSticky = true;
            } elseif (is_object($fields) && puock_parse_bool_flag($fields->sticky_in_category ?? '0', false)) {
                $isCatSticky = true;
            }
        }
        if (!$isHidden && is_object($fields) && !empty($fields->summary)) {
            $excerpt = trim((string)$fields->summary);
            if (function_exists('puock_strip_hidden_shortcodes')) {
                $excerpt = trim(strip_tags(puock_strip_hidden_shortcodes($excerpt)));
            }
        } else {
            ob_start();
            if (method_exists($item, 'excerpt')) {
                $item->excerpt(200, '...');
            }
            $excerpt = trim(strip_tags(ob_get_clean()));
        }
    }

    return [
        'cid'              => $cid,
        'title'            => $title,
        'content'          => $content,
        'fields'           => $fields,
        'categories'       => $categories,
        'permalink'        => $permalink,
        'views'            => $views,
        'commentsNum'      => $commentsNum,
        'date'             => $dateText,
        'excerpt'          => $excerpt,
        'isSticky'         => $isSticky,
        'stickyHtml'       => $stickyHtml,
        'isCategorySticky' => $isCatSticky,
    ];
}

/**
 * 渲染单篇文章项 HTML（列表模式 / 卡片模式统一复用）
 */
function puock_render_post_item_html(array $post, bool $isListMode, string $cardColClass = 'col-md-6 col-12'): string
{
    $options = Helper::options();
    $loadSvg = htmlspecialchars((string)$options->themeUrl . '/assets/img/load.svg', ENT_QUOTES, 'UTF-8');
    $colors = ['bg-primary', 'bg-secondary', 'bg-success', 'bg-danger', 'bg-warning', 'bg-info'];

    $cid = (int)$post['cid'];
    $titleEsc = htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8');
    $permalinkEsc = htmlspecialchars((string)$post['permalink'], ENT_QUOTES, 'UTF-8');
    $excerptEsc = htmlspecialchars((string)$post['excerpt'], ENT_QUOTES, 'UTF-8');
    $dateEsc = htmlspecialchars((string)$post['date'], ENT_QUOTES, 'UTF-8');
    $views = (int)$post['views'];
    $commentsNum = (int)$post['commentsNum'];
    $hideViews = function_exists('puock_hide_post_views') && puock_hide_post_views();
    $hideComments = function_exists('puock_is_comment_closed_globally') && puock_is_comment_closed_globally();

    $listMetaViews = $hideViews
        ? ''
        : '<span class="mr-2"><i class="fa-regular fa-eye mr-1"></i><span class="view">浏览：' . $views . '</span><span class="t-sm d-none d-sm-inline-block">次阅读</span></span>';
    $cardMetaViews = $hideViews
        ? ''
        : '<span class="mr-2"><i class="fa-regular fa-eye mr-1"></i><span class="view">浏览：' . $views . '</span><span class="t-sm d-none d-sm-inline-block">次</span></span>';
    $metaComments = $hideComments
        ? ''
        : '<a class="c-sub-a" href="' . $permalinkEsc . '#comments"><i class="fa-regular fa-comment mr-1"></i>' . $commentsNum . '<span class="t-sm d-none d-sm-inline-block">个评论</span></a>';

    $catStickyBadge = !empty($post['isCategorySticky'])
        ? '<span class="badge bg-warning text-dark"><i class="fa fa-thumbtack"></i>分类置顶</span>'
        : '';

    $catDesktopHtml = '';
    $catMobileHtml = '';
    foreach ((array)$post['categories'] as $idx => $cat) {
        $catName = htmlspecialchars((string)($cat['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $catUrl = htmlspecialchars((string)($cat['permalink'] ?? '#'), ENT_QUOTES, 'UTF-8');
        $colorClass = $colors[($cid + $idx) % count($colors)];
        $catDesktopHtml .= '<a class="badge d-none d-md-inline-block ' . $colorClass . ' ahfff" href="' . $catUrl . '"><i class="fa-regular fa-folder-open"></i> ' . $catName . '</a> ';
        $catMobileHtml .= '<a class="c-sub-a t-sm ml-md-2 line-h-20 d-inline-block d-md-none" href="' . $catUrl . '"><i class="fa-regular fa-folder-open"></i> ' . $catName . '</a> ';
    }

    if ($isListMode) {
        $coverImage = getPostThumb($post['content'], $cid, $post['fields'], 400, 300, 1, 85);
        $coverEsc = htmlspecialchars((string)$coverImage, ENT_QUOTES, 'UTF-8');
        $stickyPrefix = !empty($post['isSticky']) ? $post['stickyHtml'] : $catStickyBadge;

        return '<article class="block card-plain post-item p-block post-item-list">'
            . '<div class="thumbnail">'
            . '<a class="t-sm ww" href="' . $permalinkEsc . '">'
            . '<img title="' . $titleEsc . '" alt="' . $titleEsc . '" src="' . $loadSvg . '" class="lazy" data-src="' . $coverEsc . '" />'
            . '</a>'
            . '</div>'
            . '<div class="post-info">'
            . '<div class="info-top">'
            . '<h2 class="info-title">'
            . $stickyPrefix . $catDesktopHtml
            . '<a class="a-link" title="' . $titleEsc . '" href="' . $permalinkEsc . '">' . $titleEsc . '</a>'
            . '</h2>'
            . '<div class="info-meta c-sub text-2line d-none d-md-block">' . $excerptEsc . '</div>'
            . '</div>'
            . '<div class="info-footer w-100">'
            . '<div><span class="t-sm c-sub">'
            . $listMetaViews
            . $metaComments
            . '</span></div>'
            . '<div>'
            . $catMobileHtml
            . '<span class="t-sm ml-md-2 c-sub line-h-20 d-none d-md-inline-block"><i class="fa-regular fa-clock"></i> ' . $dateEsc . '</span>'
            . '</div>'
            . '</div>'
            . '</div>'
            . '<span class="title-l-c bg-primary"></span>'
            . '</article>';
    }

    $coverImage = getPostThumb($post['content'], $cid, $post['fields'], 600, 300, 1, 85);
    $coverEsc = htmlspecialchars((string)$coverImage, ENT_QUOTES, 'UTF-8');
    $cardTagHtml = !empty($post['isSticky']) ? $post['stickyHtml'] : $catStickyBadge;

    return '<article class="block card-plain post-item ' . htmlspecialchars($cardColClass, ENT_QUOTES, 'UTF-8') . ' post-item-card">'
        . '<div class="p-block post-item-block">'
        . '<div class="thumbnail position-relative">'
        . '<a class="t-sm ww" href="' . $permalinkEsc . '">'
        . '<img title="' . $titleEsc . '" alt="' . $titleEsc . '" src="' . $loadSvg . '" data-src="' . $coverEsc . '" class="lazy" />'
        . '</a>'
        . '<div class="post-tags">' . $cardTagHtml . '</div>'
        . '</div>'
        . '<div class="post-info">'
        . '<h2 class="info-title">'
        . $catDesktopHtml
        . '<a class="a-link puock-text" title="' . $titleEsc . '" href="' . $permalinkEsc . '">' . $titleEsc . '</a>'
        . '</h2>'
        . '<div class="info-meta c-sub"><div class="text-2line">' . $excerptEsc . '</div></div>'
        . '<div class="info-footer w-100">'
        . '<div><span class="t-sm c-sub">'
        . $cardMetaViews
        . $metaComments
        . '</span></div>'
        . '<div>'
        . $catMobileHtml
        . '<span class="t-sm ml-md-2 c-sub line-h-20 d-none d-md-inline-block"><i class="fa-regular fa-clock"></i> ' . $dateEsc . '</span>'
        . '</div>'
        . '</div>'
        . '</div>'
        . '</div>'
        . '</article>';
}

/**
 * 渲染 CMS 首页四宫格（仅 CMS 模式首页第 1 页且开启配置时显示）
 */
function puock_render_cms_four_grid($archive): void
{
    $options = Helper::options();
    if (empty($options->cmsmodel) || (string)($options->cms_show_four_grid ?? '0') !== '1') {
        return;
    }
    $currentPage = puock_get_archive_current_page($archive);
    if ($currentPage > 1) {
        return;
    }

    $items = puock_parse_media_list_lines($options->cms_four_grid_list ?? '', 4);
    $count = count($items);
    if ($count <= 0) {
        return;
    }

    $cols = max(1, min(4, $count));
    $mobileCols = max(1, min(2, $count));
    $loadSvg = htmlspecialchars((string)$options->themeUrl . '/assets/img/load.svg', ENT_QUOTES, 'UTF-8');
    $styleAttr = sprintf('--cms-four-grid-columns:%d;--cms-four-grid-mobile-columns:%d;', $cols, $mobileCols);

    echo '<div id="cms-four-grid" class="mb15" style="' . htmlspecialchars($styleAttr, ENT_QUOTES, 'UTF-8') . '">';
    foreach ($items as $item) {
        $titleEsc = htmlspecialchars((string)$item['title'], ENT_QUOTES, 'UTF-8');
        $imgEsc = htmlspecialchars((string)$item['img'], ENT_QUOTES, 'UTF-8');
        $imgHtml = '<img alt="' . $titleEsc . '" title="' . $titleEsc . '" src="' . $loadSvg . '" data-src="' . $imgEsc . '" class="lazy cms-four-grid-img" />';

        if ($item['link'] !== '') {
            $linkEsc = htmlspecialchars((string)$item['link'], ENT_QUOTES, 'UTF-8');
            $targetAttr = !empty($item['blank']) ? ' target="_blank" rel="noopener noreferrer"' : '';
            echo '<a data-no-instant class="cms-four-grid-item cms-four-grid-link" href="' . $linkEsc . '"' . $targetAttr . '>' . $imgHtml . '</a>';
        } else {
            echo '<div class="cms-four-grid-item">' . $imgHtml . '</div>';
        }
    }
    echo '</div>';
}

/**
 * 构建首页幻灯片 Swiper 参数 JSON
 */
function puock_get_carousel_swiper_args(int $slideCount = 2): string
{
    $options = Helper::options();
    $args = [
        'navigation' => [
            'nextEl' => '.index-banner-swiper .swiper-button-next',
            'prevEl' => '.index-banner-swiper .swiper-button-prev',
        ],
        'pagination' => [
            'el'             => '.index-banner-swiper .swiper-pagination',
            'clickable'      => true,
            'dynamicBullets' => true,
        ],
    ];

    $allowedEffects = ['fade', 'cube', 'flip', 'coverflow', 'cards'];
    $effect = trim((string)($options->index_carousel_switch_effect ?? ''));
    if ($effect !== '' && in_array($effect, $allowedEffects, true)) {
        $args['effect'] = $effect;
        if ($effect === 'fade') {
            $args['fadeEffect'] = ['crossFade' => true];
        }
    }

    if ((string)($options->index_carousel_mousewheel ?? '1') !== '0') {
        $args['mousewheel'] = ['invert' => true];
    }

    $speedRaw = $options->index_carousel_autoplay_speed;
    $speed = ($speedRaw === null || $speedRaw === '') ? 3000 : (int)$speedRaw;
    if ($speed > 0) {
        $args['autoplay'] = ['delay' => max(500, $speed), 'disableOnInteraction' => false];
    }

    if ((string)($options->index_carousel_loop ?? '1') !== '0' && $slideCount > 1) {
        $args['loop'] = true;
    }

    return (string)json_encode($args, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/**
 * 解析全局公告列表（兼容 1~4 段格式：标题|链接|图标|隐藏）
 */
function puock_parse_global_notices(): array
{
    $options = Helper::options();
    if ((string)($options->global_notice ?? '1') === '0') {
        return [];
    }

    $raw = trim((string)($options->gonggao ?? ''));
    if ($raw === '') {
        return [];
    }

    $items = [];
    $lines = preg_split('/\r\n|\r|\n/', $raw);
    foreach ($lines as $line) {
        $line = trim((string)$line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line));
        $rawTitle = $parts[0] ?? '';
        if ($rawTitle === '') {
            continue;
        }
        $url = $parts[1] ?? '';
        $icon = $parts[2] ?? '';
        $hide = puock_parse_bool_flag($parts[3] ?? '0', false);
        if ($hide) {
            continue;
        }

        // 仅允许安全的行内 HTML 标签并移除 XSS
        $cleanTitle = strip_tags($rawTitle, '<b><strong><i><em><span><code><small><u><s><mark><a>');
        if (class_exists('Typecho_Common') && method_exists('Typecho_Common', 'removeXSS')) {
            $cleanTitle = Typecho_Common::removeXSS($cleanTitle);
        }

        $safeHref = '';
        if ($url !== '' && (!function_exists('puock_is_safe_download_url') || puock_is_safe_download_url($url))) {
            $safeHref = $url;
        }

        $safeIcon = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $icon);
        $safeIcon = trim((string)$safeIcon) !== '' ? trim((string)$safeIcon) : 'fa-regular fa-bell';

        $items[] = [
            'title_html' => $cleanTitle,
            'href'       => $safeHref,
            'icon'       => $safeIcon,
        ];
    }

    return $items;
}

/**
 * 构建全局公告 Swiper 参数 JSON
 */
function puock_get_global_notice_swiper_args(int $noticeCount = 2): string
{
    $options = Helper::options();
    $args = [
        'direction' => 'vertical',
    ];

    $speedRaw = $options->global_notice_autoplay_speed;
    $speed = ($speedRaw === null || $speedRaw === '') ? 3000 : (int)$speedRaw;
    if ($speed > 0) {
        $args['autoplay'] = ['delay' => max(500, $speed), 'disableOnInteraction' => false];
    }
    if ($noticeCount > 1) {
        $args['loop'] = true;
    }

    return (string)json_encode($args, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/**
 * 获取当前分类归档的详细信息（mid、父级链、子分类列表）
 */
function puock_get_current_category_context($archive): array
{
    if (!is_object($archive) || !method_exists($archive, 'is') || !$archive->is('category')) {
        return ['current' => null, 'ancestors' => [], 'children' => []];
    }

    $options = Helper::options();
    $db = Typecho_Db::get();

    $slug = '';
    $mid = 0;
    if (method_exists($archive, 'getPageRow')) {
        $pageRow = $archive->getPageRow();
        $mid = (int)($pageRow['mid'] ?? 0);
        $slug = urldecode((string)($pageRow['slug'] ?? ''));
    }
    if ($mid <= 0 && method_exists($archive, 'getArchiveSlug')) {
        $slug = (string)$archive->getArchiveSlug();
    }

    try {
        $allCats = $db->fetchAll(
            $db->select('mid', 'name', 'slug', 'parent', 'description', 'count', 'order')
                ->from('table.metas')
                ->where('type = ?', 'category')
                ->order('order', Typecho_Db::SORT_ASC)
        );
    } catch (Throwable $e) {
        return ['current' => null, 'ancestors' => [], 'children' => []];
    }

    $byMid = [];
    $current = null;
    $catWidget = Typecho_Widget::widget('Widget_Metas_Category_List');

    foreach ($allCats as $row) {
        $m = (int)($row['mid'] ?? 0);
        if ($m <= 0) {
            continue;
        }
        $catInfo = (is_object($catWidget) && method_exists($catWidget, 'getCategory'))
            ? $catWidget->getCategory($m)
            : null;
        $row['mid'] = $m;
        $row['parent'] = (int)($row['parent'] ?? 0);
        $row['permalink'] = (is_array($catInfo) && !empty($catInfo['permalink']))
            ? (string)$catInfo['permalink']
            : (class_exists('\\Typecho\\Router')
                ? (string)\Typecho\Router::url('category', ['mid' => $m, 'slug' => urlencode((string)$row['slug'])], $options->index)
                : (string)Typecho_Router::url('category', ['mid' => $m, 'slug' => urlencode((string)$row['slug'])], $options->index));
        $byMid[$m] = $row;

        if ($mid > 0 && $m === $mid) {
            $current = $row;
        } elseif ($mid <= 0 && $slug !== '' && (string)$row['slug'] === $slug) {
            $current = $row;
        }
    }

    if (!$current) {
        return ['current' => null, 'ancestors' => [], 'children' => []];
    }

    $ancestors = [];
    $seen = [$current['mid'] => true];
    $parentId = (int)$current['parent'];
    while ($parentId > 0 && isset($byMid[$parentId]) && !isset($seen[$parentId])) {
        $seen[$parentId] = true;
        array_unshift($ancestors, $byMid[$parentId]);
        $parentId = (int)$byMid[$parentId]['parent'];
    }

    $children = [];
    foreach ($byMid as $row) {
        if ((int)$row['parent'] === (int)$current['mid']) {
            $children[] = $row;
        }
    }

    return [
        'current'   => $current,
        'ancestors' => $ancestors,
        'children'  => $children,
    ];
}

/**
 * 渲染归档页（分类 / 标签 / 搜索 / 作者 / 日期）的面包屑导航
 */
function puock_render_archive_breadcrumb($archive, ?array $catCtx = null): void
{
    $options = Helper::options();
    $homeUrl = htmlspecialchars((string)$options->siteUrl, ENT_QUOTES, 'UTF-8');

    $items = [
        '<li class="breadcrumb-item"><a class="a-link" href="' . $homeUrl . '">首页</a></li>',
    ];

    if ($archive->is('category')) {
        $catCtx = $catCtx ?? puock_get_current_category_context($archive);
        foreach ($catCtx['ancestors'] as $anc) {
            $ancUrl = htmlspecialchars((string)$anc['permalink'], ENT_QUOTES, 'UTF-8');
            $ancName = htmlspecialchars((string)$anc['name'], ENT_QUOTES, 'UTF-8');
            $items[] = '<li class="breadcrumb-item"><a class="a-link" href="' . $ancUrl . '">' . $ancName . '</a></li>';
        }
        $curName = !empty($catCtx['current']['name'])
            ? (string)$catCtx['current']['name']
            : (string)$archive->getArchiveTitle();
        $items[] = '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars($curName, ENT_QUOTES, 'UTF-8') . '</li>';
    } elseif ($archive->is('tag')) {
        $items[] = '<li class="breadcrumb-item">标签</li>';
        $items[] = '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars((string)$archive->getArchiveTitle(), ENT_QUOTES, 'UTF-8') . '</li>';
    } elseif ($archive->is('search')) {
        $kw = (string)$archive->getArchiveTitle();
        $items[] = '<li class="breadcrumb-item active" aria-current="page">搜索“' . htmlspecialchars($kw, ENT_QUOTES, 'UTF-8') . '”的结果</li>';
    } elseif ($archive->is('author')) {
        $items[] = '<li class="breadcrumb-item">作者</li>';
        $items[] = '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars((string)$archive->getArchiveTitle(), ENT_QUOTES, 'UTF-8') . '</li>';
    } elseif ($archive->is('date')) {
        $items[] = '<li class="breadcrumb-item">日期归档</li>';
        $items[] = '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars((string)$archive->getArchiveTitle(), ENT_QUOTES, 'UTF-8') . '</li>';
    } else {
        ob_start();
        $archive->archiveTitle('', '', '');
        $title = trim(ob_get_clean());
        if ($title !== '') {
            $items[] = '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</li>';
        }
    }

    echo '<div id="breadcrumb" class="animated fadeInUp"><nav aria-label="breadcrumb"><ol class="breadcrumb">'
        . implode('', $items)
        . '</ol></nav></div>';
}

/**
 * 渲染无文章内容时的空状态提示与再搜索表单（对齐原版 templates/content-none.php）
 */
function puock_render_content_none($archive): void
{
    $options = Helper::options();
    $siteUrl = htmlspecialchars((string)$options->siteUrl, ENT_QUOTES, 'UTF-8');
    $kw = ($archive && method_exists($archive, 'is') && $archive->is('search'))
        ? htmlspecialchars((string)$archive->getArchiveTitle(), ENT_QUOTES, 'UTF-8')
        : '';

    echo '<div class="p-block">'
        . '<div class="t-lg puock-text text-center">暂未找到你想要的内容</div>'
        . '<div class="mt20"><div class="w-100"><div class="container">'
        . '<form class="global-search-form" action="' . $siteUrl . '" method="get">'
        . '<div class="row">'
        . '<div class="col-12">'
        . '<input type="text" name="s" class="form-control" value="' . $kw . '" placeholder="或许你可以尝试搜索一下">'
        . '</div>'
        . '<div class="mt20 col-12 text-center">'
        . '<button type="submit" class="btn-dark btn btn-sm"><i class="fa fa-search mr-1"></i>开始搜索</button>'
        . '</div>'
        . '</div>'
        . '</form>'
        . '</div></div></div>'
        . '</div>';
}

/**
 * 分类归档页置顶排序：支持自定义字段 sticky_in_category=1 的文章在该分类页置顶
 */
function puock_apply_category_sticky_query($archive, array $catCtx): void
{
    if (empty($catCtx['current']['mid'])) {
        return;
    }

    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();
    $currentMid = (int)$catCtx['current']['mid'];
    $allMids = puock_expand_category_mids_with_children([$currentMid]);
    if (empty($allMids)) {
        return;
    }

    $page = puock_get_archive_current_page($archive);
    $pageSize = puock_get_archive_page_size($archive);
    $uid = puock_get_current_uid();
    $now = time();

    $allMidsInt = array_map('intval', $allMids);

    // 查询本分类树下设置了 sticky_in_category = 1 / true 的文章 cid
    try {
        $stickyRows = $db->fetchAll(
            $db->select('DISTINCT table.fields.cid')
                ->from('table.fields')
                ->join('table.relationships', 'table.fields.cid = table.relationships.cid')
                ->where('table.fields.name = ?', 'sticky_in_category')
                ->where('(table.fields.str_value = ? OR table.fields.str_value = ? OR table.fields.int_value = ?)', '1', 'true', 1)
                ->where('table.relationships.mid IN ?', $allMidsInt)
        );
    } catch (Throwable $e) {
        return;
    }

    if (empty($stickyRows)) {
        return;
    }

    $catStickyCids = [];
    foreach ($stickyRows as $sr) {
        $cid = (int)($sr['cid'] ?? 0);
        if ($cid > 0) {
            $catStickyCids[] = $cid;
        }
    }
    $catStickyCids = array_values(array_unique($catStickyCids));
    if (empty($catStickyCids)) {
        return;
    }

    // 查询有效的分类置顶文章
    $stickySelect = $db->select('table.contents.*')
        ->from('table.contents')
        ->join('table.relationships', 'table.contents.cid = table.relationships.cid')
        ->where('table.contents.type = ?', 'post')
        ->where('table.contents.created < ?', $now)
        ->where('table.relationships.mid IN ?', $allMidsInt)
        ->where('table.contents.cid IN ?', $catStickyCids)
        ->group('table.contents.cid')
        ->order('table.contents.created', Typecho_Db::SORT_DESC);
    if ($uid > 0) {
        $stickySelect->where('(table.contents.status = ? OR (table.contents.authorId = ? AND table.contents.status = ?))', 'publish', $uid, 'private');
    } else {
        $stickySelect->where('table.contents.status = ?', 'publish');
    }

    try {
        $stickyPosts = $db->fetchAll($stickySelect);
    } catch (Throwable $e) {
        return;
    }
    if (empty($stickyPosts)) {
        return;
    }

    $validStickyCids = [];
    foreach ($stickyPosts as &$sp) {
        $sp['isCategorySticky'] = true;
        $validStickyCids[] = (int)$sp['cid'];
    }
    unset($sp);
    $stickyCount = count($stickyPosts);

    // 统计该分类下普通文章数（使用单条 NOT IN 避免大量分类置顶触发 SQLite 表达式深度限制）
    $tableContents = $prefix . 'contents';
    $tableRelationships = $prefix . 'relationships';
    $midsSql = implode(',', array_map('intval', $allMidsInt));
    $stickyNotInSql = ' AND c.cid NOT IN (' . implode(',', array_map('intval', $validStickyCids)) . ')';
    $uidInt = max(0, (int)$uid);
    $adapter = method_exists($db, 'getAdapter') ? $db->getAdapter() : null;
    $colAuthorId = (is_object($adapter) && method_exists($adapter, 'quoteColumn'))
        ? $adapter->quoteColumn('authorId')
        : '"authorId"';
    $statusSql = $uidInt > 0
        ? "(c.status = 'publish' OR (c.{$colAuthorId} = {$uidInt} AND c.status = 'private'))"
        : "c.status = 'publish'";
    $catBaseWhere = "c.type = 'post' AND c.created < " . (int)$now
        . " AND {$statusSql}{$stickyNotInSql}"
        . " AND EXISTS (SELECT 1 FROM {$tableRelationships} AS r WHERE r.cid = c.cid AND r.mid IN ({$midsSql}))";

    try {
        $countRow = $db->fetchObject("SELECT COUNT(c.cid) AS num FROM {$tableContents} AS c WHERE {$catBaseWhere}");
        $normalTotal = $countRow ? (int)$countRow->num : 0;
    } catch (Throwable $e) {
        $normalTotal = 0;
    }

    $total = $stickyCount + $normalTotal;
    $globalOffset = ($page - 1) * $pageSize;

    $pagePosts = [];
    if ($globalOffset < $stickyCount) {
        $pagePosts = array_slice($stickyPosts, $globalOffset, $pageSize);
    }

    $needNormal = $pageSize - count($pagePosts);
    if ($needNormal > 0 && $normalTotal > 0) {
        $normalOffset = max(0, $globalOffset - $stickyCount);
        $normalSql = "SELECT c.* FROM {$tableContents} AS c WHERE {$catBaseWhere}"
            . " ORDER BY c.created DESC, c.cid DESC"
            . " LIMIT " . (int)$needNormal . " OFFSET " . (int)$normalOffset;

        try {
            $normalRows = $db->fetchAll($normalSql);
        } catch (Throwable $e) {
            $normalRows = [];
        }
        foreach ($normalRows as $nr) {
            $pagePosts[] = $nr;
        }
    }

    puock_reset_archive_stack($archive);
    if (method_exists($archive, 'setTotal')) {
        $archive->setTotal($total);
    }
    foreach ($pagePosts as $postRow) {
        $archive->push($postRow);
    }
}
