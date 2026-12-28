<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

// 前台用户中心 AJAX 接口（更新资料 / 修改密码）
if (
    !defined('__TYPECHO_ADMIN__')
    && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && in_array((string)($_POST['pk_action'] ?? ''), ['user_update_profile', 'user_update_password'], true)
) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    $act = (string)$_POST['pk_action'];
    $resp = function_exists('puock_uc_handle_ajax_action')
        ? puock_uc_handle_ajax_action($act)
        : ['code' => 1, 'msg' => '用户中心模块未加载', 'data' => null];
    echo json_encode($resp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// 首页无刷新「加载更多」AJAX 接口
if (!defined('__TYPECHO_ADMIN__') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (($_POST['pk_action'] ?? '') === 'load_more_posts')) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    $currentPaged = isset($_POST['paged']) ? max(1, (int)$_POST['paged']) : 1;
    $nextPaged = $currentPaged + 1;

    try {
        // AJAX 请求在 themeInit 前拦截退出，此处提前注册内容/摘要安全过滤，确保隐藏短代码与脚注不会泄露
        if (class_exists('Typecho_Plugin')) {
            if (function_exists('puock_filter_content_pre_markdown')) {
                Typecho_Plugin::factory('Widget_Abstract_Contents')->content_99 = 'puock_filter_content_pre_markdown';
            }
            if (function_exists('puock_filter_excerpt_pre_more')) {
                Typecho_Plugin::factory('Widget_Abstract_Contents')->excerpt_99 = 'puock_filter_excerpt_pre_more';
            }
            if (function_exists('puock_filter_excerpt_safe')) {
                Typecho_Plugin::factory('Widget_Abstract_Contents')->excerptEx = 'puock_filter_excerpt_safe';
            }
        }

        $user = Typecho_Widget::widget('Widget_User');
        $uid = (is_object($user) && $user->hasLogin()) ? (int)$user->uid : 0;
        $options = Helper::options();
        $isListMode = !empty($options->listmodel);
        $cardColClass = puock_get_card_col_class();

        $res = puock_query_home_posts_page($nextPaged, $uid);
        $html = '';
        $contentsWidget = puock_create_contents_widget_from_rows($res['posts']);
        if (is_object($contentsWidget)) {
            puock_preload_views_for_archive($contentsWidget);
            while ($contentsWidget->next()) {
                $postData = puock_extract_post_item_data($contentsWidget, false);
                $html .= puock_render_post_item_html($postData, $isListMode, $cardColClass);
            }
        } else {
            $enriched = puock_enrich_post_rows_batch($res['posts']);
            foreach ($enriched as $row) {
                $postData = puock_extract_post_item_data($row, false);
                $html .= puock_render_post_item_html($postData, $isListMode, $cardColClass);
            }
        }

        echo json_encode([
            'code' => 0,
            'msg'  => '加载成功',
            'data' => [
                'html'     => $html,
                'paged'    => $nextPaged,
                'has_more' => !empty($res['has_more']),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'code' => 1,
            'msg'  => '加载失败，请稍后重试',
            'data' => null,
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// AJAX 处理函数
if (!defined('__TYPECHO_ADMIN__') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['likeup']) && isset($_POST['cid'])) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }

    $cid = (int)$_POST['cid'];
    if ($cid <= 0) {
        echo json_encode(['success' => false, 'likes' => 0, 'msg' => '文章ID错误']);
        exit;
    }

    $token = isset($_POST['_']) ? (string)$_POST['_'] : '';
    $security = Typecho_Widget::widget('Widget_Security');
    $expected = $security->getToken('puock_like_' . $cid);
    if ($token === '' || !hash_equals($expected, $token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'likes' => 0, 'msg' => '请求校验失败，请刷新页面重试']);
        exit;
    }

    $db = Typecho_Db::get();
    $prefix = $db->getPrefix();

    // 确保likes字段存在
    $sample = $db->fetchRow($db->select()->from('table.contents')->limit(1));
    if (is_array($sample) && !array_key_exists('likes', $sample)) {
        $db->query('ALTER TABLE `' . $prefix . 'contents` ADD `likes` INT(10) DEFAULT 0;');
    }

    $row = $db->fetchRow(
        $db->select('likes')
            ->from('table.contents')
            ->where('cid = ?', $cid)
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->where('password IS NULL')
            ->limit(1)
    );
    if ($row) {
        $likes = Typecho_Cookie::get('extend_contents_likes');
        $likesArr = $likes
            ? array_values(array_filter(array_map('intval', explode(',', (string)$likes)), static function ($v) {
                return $v > 0;
            }))
            : [];
        if (!in_array($cid, $likesArr, true)) {
            // 更新点赞数
            $currentLikes = isset($row['likes']) ? (int)$row['likes'] : 0;
            $newLikes = $currentLikes + 1;
            $db->query($db->update('table.contents')->rows(['likes' => $newLikes])->where('cid = ?', $cid));
            $likesArr[] = $cid;
            $likesArr = array_values(array_unique($likesArr));
            if (count($likesArr) > 100) {
                $likesArr = array_slice($likesArr, -100);
            }
            Typecho_Cookie::set('extend_contents_likes', implode(',', $likesArr));
            echo json_encode(['success' => true, 'likes' => $newLikes]);
        } else {
            $currentLikes = isset($row['likes']) ? (int)$row['likes'] : 0;
            echo json_encode(['success' => false, 'likes' => $currentLikes, 'msg' => '已点赞']);
        }
    } else {
        echo json_encode(['success' => false, 'likes' => 0, 'msg' => '文章ID错误']);
    }
    exit;
}
