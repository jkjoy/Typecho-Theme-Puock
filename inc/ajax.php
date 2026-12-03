<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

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
        $likesArr = $likes ? array_map('intval', explode(',', $likes)) : [];
        if (!in_array($cid, $likesArr, true)) {
            // 更新点赞数
            $currentLikes = isset($row['likes']) ? (int)$row['likes'] : 0;
            $newLikes = $currentLikes + 1;
            $db->query($db->update('table.contents')->rows(['likes' => $newLikes])->where('cid = ?', $cid));
            $likesArr[] = $cid;
            Typecho_Cookie::set('extend_contents_likes', implode(',', array_unique($likesArr)));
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
