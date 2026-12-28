<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 前台用户中心（/uc 及自定义页面模板 page-user-center.php 共用）
 */

function puock_sync_uc_route(): void
{
    $routes = [
        'puock_uc'      => '/uc/[tab:alpha]',
        'puock_uc_root' => '/uc',
    ];

    try {
        $routingTable = Helper::options()->routingTable;
        foreach ($routes as $routeName => $routeUrl) {
            $route = (is_array($routingTable) && isset($routingTable[$routeName]) && is_array($routingTable[$routeName]))
                ? $routingTable[$routeName]
                : null;
            $matched = is_array($route)
                && (string)($route['url'] ?? '') === $routeUrl
                && (string)($route['widget'] ?? '') === 'Widget_Archive'
                && (string)($route['action'] ?? '') === 'render';

            if ($matched) {
                continue;
            }
            if (is_array($route)) {
                Helper::removeRoute($routeName);
            }
            Helper::addRoute($routeName, $routeUrl, 'Widget_Archive', 'render', 'index');
        }
    } catch (Throwable $e) {
    }
}

function puock_uc_get_menus(): array
{
    return [
        'profile' => [
            'title'    => '个人资料',
            'subtitle' => '您的基本个人资料',
            'icon'     => 'fa-regular fa-id-card',
        ],
        'security' => [
            'title'    => '账号安全',
            'subtitle' => '修改密码与邮箱验证状态',
            'icon'     => 'fa-solid fa-shield-halved',
        ],
        'posts' => [
            'title'    => '我的文章',
            'subtitle' => '已发布的文章与草稿',
            'icon'     => 'fa-regular fa-file-lines',
        ],
        'comments' => [
            'title'    => '我的评论',
            'subtitle' => '最近发表的评论记录',
            'icon'     => 'fa-regular fa-comments',
        ],
    ];
}

function puock_uc_get_user_bio(int $uid): string
{
    if ($uid <= 0) {
        return '';
    }
    if (function_exists('puock_get_user_option')) {
        return trim((string)puock_get_user_option($uid, 'puock_user_bio'));
    }
    try {
        $db = Typecho_Db::get();
        $row = $db->fetchRow(
            $db->select('value')
                ->from('table.options')
                ->where('name = ?', 'puock_user_bio')
                ->where('user = ?', $uid)
                ->limit(1)
        );
        return is_array($row) ? trim((string)($row['value'] ?? '')) : '';
    } catch (Throwable $e) {
        return '';
    }
}

function puock_uc_set_user_bio(int $uid, string $bio): bool
{
    if ($uid <= 0) {
        return false;
    }
    if (function_exists('puock_set_user_option')) {
        return puock_set_user_option($uid, 'puock_user_bio', $bio);
    }
    try {
        $db = Typecho_Db::get();
        $exists = $db->fetchRow(
            $db->select('name')
                ->from('table.options')
                ->where('name = ?', 'puock_user_bio')
                ->where('user = ?', $uid)
                ->limit(1)
        );
        if (is_array($exists) && !empty($exists)) {
            $db->query(
                $db->update('table.options')
                    ->rows(['value' => $bio])
                    ->where('name = ?', 'puock_user_bio')
                    ->where('user = ?', $uid)
            );
        } else {
            $db->query(
                $db->insert('table.options')
                    ->rows(['name' => 'puock_user_bio', 'user' => $uid, 'value' => $bio])
            );
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function puock_uc_verify_password(string $plain, string $storedHash): bool
{
    if ($plain === '' || $storedHash === '') {
        return false;
    }
    if (strpos($storedHash, '$P$') === 0 || strpos($storedHash, '$H$') === 0) {
        $hasher = null;
        if (class_exists('\\Utils\\PasswordHash')) {
            $hasher = new \Utils\PasswordHash(8, true);
        } elseif (class_exists('PasswordHash')) {
            $hasher = new PasswordHash(8, true);
        }
        if ($hasher !== null && method_exists($hasher, 'checkPassword')) {
            return (bool)$hasher->checkPassword($plain, $storedHash);
        }
    }
    if (strpos($storedHash, '$T$') === 0 && class_exists('\\Typecho\\Common')) {
        return \Typecho\Common::hashValidate($plain, $storedHash);
    }
    return hash_equals($storedHash, md5($plain));
}

function puock_uc_hash_password(string $plain): string
{
    if (class_exists('\\Utils\\PasswordHash')) {
        $hasher = new \Utils\PasswordHash(8, true);
        return (string)$hasher->hashPassword($plain);
    }
    if (class_exists('PasswordHash')) {
        $hasher = new PasswordHash(8, true);
        return (string)$hasher->hashPassword($plain);
    }
    if (class_exists('\\Typecho\\Common')) {
        return (string)\Typecho\Common::hash($plain);
    }
    return password_hash($plain, PASSWORD_BCRYPT);
}

function puock_uc_tab_url(string $tab, string $baseUrl = '', int $page = 1): string
{
    $tab = strtolower(trim($tab));
    if (!in_array($tab, ['profile', 'security', 'posts', 'comments'], true)) {
        $tab = 'profile';
    }

    if ($baseUrl !== '') {
        $parts = @parse_url($baseUrl);
        $query = [];
        if (is_array($parts) && !empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $query['tab'] = $tab;
        if ($page > 1) {
            $query['page'] = $page;
        } else {
            unset($query['page']);
        }
        $cleanBase = preg_replace('/\?.*$/', '', $baseUrl);
        return $cleanBase . '?' . http_build_query($query);
    }

    $url = puock_get_user_center_url($tab);
    if ($page > 1) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . 'page=' . $page;
    }
    return $url;
}

/**
 * 处理前台用户中心 AJAX 表单提交（更新资料 / 修改密码）
 */
function puock_uc_handle_ajax_action(string $action): array
{
    $user = Typecho_Widget::widget('Widget_User');
    if (!is_object($user) || !$user->hasLogin()) {
        return ['code' => 1, 'msg' => '请先登录后再操作', 'data' => null];
    }

    $uid = (int)$user->uid;
    if ($uid <= 0) {
        return ['code' => 1, 'msg' => '用户状态异常，请重新登录', 'data' => null];
    }

    $security = Typecho_Widget::widget('Widget_Security');
    $token = trim((string)($_POST['_'] ?? ''));

    if ($action === 'user_update_profile') {
        $expected = $security->getToken('puock_uc_profile_' . $uid);
        if ($token === '' || !hash_equals($expected, $token)) {
            return ['code' => 1, 'msg' => '安全令牌无效，请刷新页面重试', 'data' => null];
        }

        $screenName = trim(strip_tags((string)($_POST['screenName'] ?? '')));
        $mail = trim((string)($_POST['mail'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $bio = trim(strip_tags((string)($_POST['bio'] ?? '')));

        if ($screenName === '') {
            return ['code' => 1, 'msg' => '昵称不能为空', 'data' => null];
        }
        if (mb_strlen($screenName, 'UTF-8') > 32) {
            return ['code' => 1, 'msg' => '昵称长度不能超过 32 个字符', 'data' => null];
        }
        if ($mail === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($mail) > 150) {
            return ['code' => 1, 'msg' => '请输入有效的电子邮箱地址', 'data' => null];
        }
        if ($url !== '') {
            $safeUrl = function_exists('puock_sanitize_link_url') ? puock_sanitize_link_url($url, false) : '';
            if ($safeUrl === '' || strlen($safeUrl) > 200) {
                return ['code' => 1, 'msg' => '网站地址格式无效（需以 http:// 或 https:// 开头）', 'data' => null];
            }
            $url = $safeUrl;
        }
        if (mb_strlen($bio, 'UTF-8') > 300) {
            $bio = mb_substr($bio, 0, 300, 'UTF-8');
        }

        try {
            $db = Typecho_Db::get();

            $dupName = $db->fetchRow(
                $db->select('uid')
                    ->from('table.users')
                    ->where('screenName = ?', $screenName)
                    ->where('uid <> ?', $uid)
                    ->limit(1)
            );
            if (is_array($dupName) && !empty($dupName)) {
                return ['code' => 1, 'msg' => '该昵称已被其他用户使用', 'data' => null];
            }

            $dupMail = $db->fetchRow(
                $db->select('uid')
                    ->from('table.users')
                    ->where('mail = ?', $mail)
                    ->where('uid <> ?', $uid)
                    ->limit(1)
            );
            if (is_array($dupMail) && !empty($dupMail)) {
                return ['code' => 1, 'msg' => '该电子邮箱已被其他账号绑定', 'data' => null];
            }

            $oldMail = strtolower(trim((string)($user->mail ?? '')));
            $db->query(
                $db->update('table.users')
                    ->rows([
                        'screenName' => $screenName,
                        'mail'       => $mail,
                        'url'        => $url,
                    ])
                    ->where('uid = ?', $uid)
            );

            if (!puock_uc_set_user_bio($uid, $bio)) {
                return ['code' => 1, 'msg' => '个人说明保存失败，请稍后重试', 'data' => null];
            }

            // 若修改了邮箱，清除旧邮箱所有权验证记录，避免绕过 [login_email] 验证
            if ($oldMail !== strtolower($mail) && function_exists('puock_set_user_option')) {
                puock_set_user_option($uid, 'puock_email_verified', '');
            }

            return [
                'code' => 0,
                'msg'  => '个人资料保存成功',
                'data' => ['action' => 'reload'],
            ];
        } catch (Throwable $e) {
            return ['code' => 1, 'msg' => '保存失败，请稍后重试', 'data' => null];
        }
    }

    if ($action === 'user_update_password') {
        $expected = $security->getToken('puock_uc_password_' . $uid);
        if ($token === '' || !hash_equals($expected, $token)) {
            return ['code' => 1, 'msg' => '安全令牌无效，请刷新页面重试', 'data' => null];
        }

        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($oldPass === '' || $newPass === '' || $confirmPass === '') {
            return ['code' => 1, 'msg' => '请完整填写当前密码与新密码', 'data' => null];
        }
        if (strlen($newPass) < 6 || strlen($newPass) > 128) {
            return ['code' => 1, 'msg' => '新密码长度须为 6 - 128 位', 'data' => null];
        }
        if ($newPass !== $confirmPass) {
            return ['code' => 1, 'msg' => '两次输入的新密码不一致', 'data' => null];
        }

        $now = time();
        $pwFailState = ['count' => 0, 'lock_until' => 0];
        if (function_exists('puock_get_user_option')) {
            $rawFail = puock_get_user_option($uid, 'puock_pw_fail');
            if (is_string($rawFail) && $rawFail !== '') {
                $decodedFail = json_decode($rawFail, true);
                if (is_array($decodedFail)) {
                    $pwFailState['count'] = (int)($decodedFail['count'] ?? 0);
                    $pwFailState['lock_until'] = (int)($decodedFail['lock_until'] ?? 0);
                }
            }
        }
        if ($pwFailState['lock_until'] > $now) {
            $waitMin = max(1, (int)ceil(($pwFailState['lock_until'] - $now) / 60));
            return ['code' => 1, 'msg' => '当前密码尝试错误次数过多，请 ' . $waitMin . ' 分钟后再试', 'data' => null];
        }

        try {
            $db = Typecho_Db::get();
            $row = $db->fetchRow(
                $db->select('uid', 'password')
                    ->from('table.users')
                    ->where('uid = ?', $uid)
                    ->limit(1)
            );
            if (!is_array($row) || empty($row['password'])) {
                return ['code' => 1, 'msg' => '无法读取当前账号信息', 'data' => null];
            }
            if (!puock_uc_verify_password($oldPass, (string)$row['password'])) {
                $failCount = $pwFailState['count'] + 1;
                $lockUntil = $failCount >= 5 ? ($now + 900) : 0;
                if (function_exists('puock_set_user_option')) {
                    puock_set_user_option($uid, 'puock_pw_fail', (string)json_encode([
                        'count'      => $failCount >= 5 ? 0 : $failCount,
                        'lock_until' => $lockUntil,
                    ]));
                }
                return ['code' => 1, 'msg' => '当前密码不正确', 'data' => null];
            }

            if (function_exists('puock_delete_user_option')) {
                puock_delete_user_option($uid, 'puock_pw_fail');
            }

            $newHash = puock_uc_hash_password($newPass);
            try {
                $newAuthCode = bin2hex(random_bytes(20));
            } catch (Throwable $e) {
                $newAuthCode = sha1(uniqid((string)$uid . '|' . microtime(true), true));
            }

            $db->query(
                $db->update('table.users')
                    ->rows([
                        'password' => $newHash,
                        'authCode' => $newAuthCode,
                    ])
                    ->where('uid = ?', $uid)
            );

            // 轮换 authCode 后清理当前会话凭证，确保其他设备或已泄露 Cookie 全部失效
            if (class_exists('\\Typecho\\Cookie')) {
                \Typecho\Cookie::delete('__typecho_uid');
                \Typecho\Cookie::delete('__typecho_authCode');
            } elseif (class_exists('Typecho_Cookie')) {
                Typecho_Cookie::delete('__typecho_uid');
                Typecho_Cookie::delete('__typecho_authCode');
            }

            return [
                'code' => 0,
                'msg'  => '密码修改成功，请使用新密码重新登录',
                'data' => ['action' => 'reload'],
            ];
        } catch (Throwable $e) {
            return ['code' => 1, 'msg' => '密码修改失败，请稍后重试', 'data' => null];
        }
    }

    return ['code' => 1, 'msg' => '未知操作', 'data' => null];
}

/**
 * 渲染用户中心主体内容（独立路由 /uc 与页面模板 page-user-center.php 共用）
 */
function puock_render_user_center_body($archive, string $currentTab = 'profile', string $customBaseUrl = ''): void
{
    $options = Helper::options();
    $user = Typecho_Widget::widget('Widget_User');
    $menus = puock_uc_get_menus();
    $currentTab = strtolower(trim($currentTab));
    if (!isset($menus[$currentTab])) {
        $currentTab = 'profile';
    }
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

    if (!is_object($user) || !$user->hasLogin()) {
        ?>
        <div class="p-block text-center" id="user-center" style="padding: 40px 20px;">
            <div class="mb15">
                <i class="fa-regular fa-circle-user c-sub" style="font-size: 48px;"></i>
            </div>
            <h5 class="puock-text mb10">请先登录后访问用户中心</h5>
            <p class="c-sub t-sm mb20">登录后可管理个人资料、修改密码，并查看您的文章与评论记录。</p>
            <div>
                <a data-no-instant class="btn btn-primary btn-ssm pk-login-open mr5" href="<?php $options->loginUrl(); ?>">
                    <i class="fa fa-right-to-bracket"></i>&nbsp;立即登录
                </a>
                <a class="btn btn-outline-secondary btn-ssm" href="<?php $options->siteUrl(); ?>">
                    <i class="fa fa-house"></i>&nbsp;返回首页
                </a>
            </div>
        </div>
        <?php
        return;
    }

    $uid = (int)$user->uid;
    $db = Typecho_Db::get();
    $userRow = $db->fetchRow(
        $db->select('uid', 'name', 'screenName', 'mail', 'url', 'created', 'group')
            ->from('table.users')
            ->where('uid = ?', $uid)
            ->limit(1)
    );
    if (!is_array($userRow)) {
        $userRow = [
            'uid'        => $uid,
            'name'       => (string)($user->name ?? ''),
            'screenName' => (string)($user->screenName ?? ''),
            'mail'       => (string)($user->mail ?? ''),
            'url'        => (string)($user->url ?? ''),
            'created'    => 0,
            'group'      => (string)($user->group ?? 'subscriber'),
        ];
    }

    $groupLabels = [
        'administrator' => '管理员',
        'editor'        => '编辑',
        'contributor'   => '贡献者',
        'subscriber'    => '关注者',
        'visitor'       => '访问者',
    ];
    $groupKey = (string)($userRow['group'] ?? 'subscriber');
    $groupName = $groupLabels[$groupKey] ?? $groupKey;
    $avatarUrl = puock_resolve_avatar_url((string)($userRow['mail'] ?? ''), 96, 'identicon');
    $ajaxEndpoint = rtrim((string)$options->siteUrl, '/') . '/';
    $security = Typecho_Widget::widget('Widget_Security');
    $logoutUrl = (string)$options->logoutUrl;
    $adminUrl = (string)$options->adminUrl;
    ?>
    <div class="p-block" id="user-center">
        <div class="row row-cols-1">
            <div class="col-lg-3 col-md-12 mb15">
                <div class="list-group user-center-menus">
                    <?php foreach ($menus as $key => $menu): ?>
                        <a data-no-instant
                           href="<?php echo htmlspecialchars(puock_uc_tab_url($key, $customBaseUrl), ENT_QUOTES, 'UTF-8'); ?>"
                           class="ta3 list-group-item d-flex justify-content-between align-items-start <?php echo $currentTab === $key ? 'current' : ''; ?>">
                            <div class="ms-1 me-auto">
                                <div>
                                    <i class="<?php echo htmlspecialchars($menu['icon'], ENT_QUOTES, 'UTF-8'); ?> me-1"></i>
                                    <?php echo htmlspecialchars($menu['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <span class="sub-title d-none d-md-inline-block"><?php echo htmlspecialchars($menu['subtitle'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-9 col-md-12 fs14 puock-text">
                <?php if ($currentTab === 'profile'):
                    $bio = puock_uc_get_user_bio($uid);
                    $profileToken = $security->getToken('puock_uc_profile_' . $uid);
                    ?>
                    <div class="user-center-header-card">
                        <img src="<?php echo htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?php echo htmlspecialchars((string)$userRow['screenName'], ENT_QUOTES, 'UTF-8'); ?>"
                             class="user-center-avatar">
                        <div class="flex-grow-1">
                            <div class="t-lg fw-semibold">
                                <?php echo htmlspecialchars((string)($userRow['screenName'] ?: $userRow['name']), ENT_QUOTES, 'UTF-8'); ?>
                                <span class="badge bg-primary ms-1 fs12"><?php echo htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="c-sub fs12 mt-1">
                                UID: <?php echo $uid; ?>
                                <?php if (!empty($userRow['created'])): ?>
                                    · 注册于 <?php echo date('Y-m-d', (int)$userRow['created']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <?php if ($user->pass('contributor', true)): ?>
                                <a data-no-instant href="<?php echo htmlspecialchars($adminUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-ssm btn-primary">
                                    <i class="fa fa-gauge-high"></i>&nbsp;进入后台
                                </a>
                            <?php endif; ?>
                            <a data-no-instant href="<?php echo htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-ssm btn-danger pk-uc-logout">
                                <i class="fa fa-right-from-bracket"></i>&nbsp;注销登录
                            </a>
                        </div>
                    </div>

                    <form action="<?php echo htmlspecialchars($ajaxEndpoint, ENT_QUOTES, 'UTF-8'); ?>" method="post" class="ajax-form" data-no-reset>
                        <input type="hidden" name="pk_action" value="user_update_profile">
                        <input type="hidden" name="_" value="<?php echo htmlspecialchars($profileToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3 row">
                            <label class="col-sm-2 col-form-label">用户名</label>
                            <div class="col-sm-10">
                                <input type="text" readonly class="form-control" value="<?php echo htmlspecialchars((string)$userRow['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                <small class="c-sub">登录用户名不可更改</small>
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label class="col-sm-2 col-form-label" for="uc-screenName">昵称</label>
                            <div class="col-sm-10">
                                <input id="uc-screenName" name="screenName" type="text" class="form-control" data-required data-tip="昵称不能为空" maxlength="32" value="<?php echo htmlspecialchars((string)$userRow['screenName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label class="col-sm-2 col-form-label" for="uc-mail">电子邮箱</label>
                            <div class="col-sm-10">
                                <input id="uc-mail" name="mail" type="email" class="form-control" data-required data-tip="电子邮箱不能为空" maxlength="150" value="<?php echo htmlspecialchars((string)$userRow['mail'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                <small class="c-sub">用于头像展示与评论通知；更改邮箱后需重新完成邮箱验证</small>
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label class="col-sm-2 col-form-label" for="uc-url">网站地址</label>
                            <div class="col-sm-10">
                                <input id="uc-url" name="url" type="url" class="form-control" maxlength="200" placeholder="https://example.com" value="<?php echo htmlspecialchars((string)$userRow['url'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label class="col-sm-2 col-form-label" for="uc-bio">个人说明</label>
                            <div class="col-sm-10">
                                <textarea id="uc-bio" name="bio" class="form-control" rows="4" maxlength="300" placeholder="介绍一下你自己..."><?php echo htmlspecialchars($bio, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                        <div class="mb-2 text-center">
                            <button class="btn btn-primary btn-sm" type="submit">
                                <i class="fa fa-check me-1"></i>提交保存
                            </button>
                        </div>
                    </form>

                <?php elseif ($currentTab === 'security'):
                    $passToken = $security->getToken('puock_uc_password_' . $uid);
                    $emailVerified = function_exists('puock_is_user_email_verified')
                        ? puock_is_user_email_verified($uid, (string)($userRow['mail'] ?? ''))
                        : false;
                    ?>
                    <div class="uc-list-item mb15 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="fw-semibold">邮箱所有权验证状态</div>
                            <div class="c-sub fs12 mt-1">当前绑定邮箱：<?php echo htmlspecialchars((string)$userRow['mail'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div>
                            <?php if ($emailVerified): ?>
                                <span class="badge bg-success"><i class="fa fa-check-circle me-1"></i>已验证</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><i class="fa fa-circle-info me-1"></i>未验证</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form action="<?php echo htmlspecialchars($ajaxEndpoint, ENT_QUOTES, 'UTF-8'); ?>" method="post" class="ajax-form">
                        <input type="hidden" name="pk_action" value="user_update_password">
                        <input type="hidden" name="_" value="<?php echo htmlspecialchars($passToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label" for="uc-old-pass">当前密码</label>
                            <div class="col-sm-9">
                                <input id="uc-old-pass" name="old_password" type="password" class="form-control" autocomplete="current-password" data-required data-tip="请输入当前密码" required>
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label" for="uc-new-pass">新密码</label>
                            <div class="col-sm-9">
                                <input id="uc-new-pass" name="new_password" type="password" class="form-control" autocomplete="new-password" minlength="6" maxlength="128" data-required data-tip="请输入新密码（至少 6 位）" required>
                                <small class="c-sub">建议使用字母、数字与符号组合，长度 6 位以上</small>
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label class="col-sm-3 col-form-label" for="uc-confirm-pass">确认新密码</label>
                            <div class="col-sm-9">
                                <input id="uc-confirm-pass" name="confirm_password" type="password" class="form-control" autocomplete="new-password" minlength="6" maxlength="128" data-required data-tip="请再次输入新密码" required>
                            </div>
                        </div>
                        <div class="mb-2 text-center">
                            <button class="btn btn-primary btn-sm" type="submit">
                                <i class="fa fa-key me-1"></i>更新密码
                            </button>
                        </div>
                    </form>

                <?php elseif ($currentTab === 'posts'):
                    $perPage = 10;
                    $totalPosts = 0;
                    $postRows = [];
                    try {
                        $cntObj = $db->fetchObject(
                            $db->select(['COUNT(cid)' => 'num'])
                                ->from('table.contents')
                                ->where('authorId = ?', $uid)
                                ->where('type IN ?', ['post', 'post_draft'])
                        );
                        $totalPosts = $cntObj ? (int)$cntObj->num : 0;
                        if ($totalPosts > 0) {
                            $postRows = $db->fetchAll(
                                $db->select('cid', 'title', 'slug', 'created', 'type', 'status', 'commentsNum', 'password')
                                    ->from('table.contents')
                                    ->where('authorId = ?', $uid)
                                    ->where('type IN ?', ['post', 'post_draft'])
                                    ->order('created', Typecho_Db::SORT_DESC)
                                    ->limit($perPage)
                                    ->offset(($page - 1) * $perPage)
                            );
                        }
                    } catch (Throwable $e) {
                        $postRows = [];
                    }
                    $totalPages = $totalPosts > 0 ? (int)ceil($totalPosts / $perPage) : 1;
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb15">
                        <span class="fw-semibold">我的文章（共 <?php echo $totalPosts; ?> 篇）</span>
                        <?php if ($user->pass('contributor', true)): ?>
                            <a data-no-instant href="<?php echo htmlspecialchars((string)$options->adminUrl('write-post.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-ssm btn-primary">
                                <i class="fa fa-pen-to-square me-1"></i>撰写文章
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($postRows)): ?>
                        <div class="text-center c-sub py-4">暂无发布记录</div>
                    <?php else: ?>
                        <?php foreach ($postRows as $pr):
                            $pUrl = function_exists('puock_build_post_permalink') ? puock_build_post_permalink($pr) : Typecho_Router::url('post', $pr, $options->index);
                            $isDraft = ((string)($pr['type'] ?? '') === 'post_draft');
                            $statusLabel = $isDraft ? '草稿' : (((string)($pr['status'] ?? '') === 'publish') ? '已发布' : (string)($pr['status'] ?? ''));
                            $statusClass = $isDraft ? 'bg-secondary' : (((string)($pr['status'] ?? '') === 'publish') ? 'bg-success' : 'bg-warning text-dark');
                            ?>
                            <div class="uc-list-item">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="badge <?php echo $statusClass; ?> me-1"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if (!empty($pr['password'])): ?>
                                            <span class="badge bg-info me-1">加密</span>
                                        <?php endif; ?>
                                        <?php if (!$isDraft && (string)($pr['status'] ?? '') === 'publish'): ?>
                                            <a class="a-link fw-semibold" href="<?php echo htmlspecialchars((string)$pUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars((string)($pr['title'] ?: '无标题'), ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="fw-semibold"><?php echo htmlspecialchars((string)($pr['title'] ?: '无标题'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($user->pass('contributor', true)): ?>
                                        <a data-no-instant class="btn btn-ssm btn-outline-secondary flex-shrink-0" href="<?php echo htmlspecialchars((string)$options->adminUrl('write-post.php?cid=' . (int)$pr['cid']), ENT_QUOTES, 'UTF-8'); ?>">编辑</a>
                                    <?php endif; ?>
                                </div>
                                <div class="c-sub fs12 mt-1">
                                    <span><i class="fa-regular fa-clock me-1"></i><?php echo date('Y-m-d H:i', (int)($pr['created'] ?? 0)); ?></span>
                                    <span class="ms-3"><i class="fa-regular fa-comment me-1"></i><?php echo (int)($pr['commentsNum'] ?? 0); ?> 评论</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($totalPages > 1): ?>
                            <div class="mt15 p-flex-s-right">
                                <ul class="pagination">
                                    <?php if ($page > 1): ?>
                                        <li><a data-no-instant href="<?php echo htmlspecialchars(puock_uc_tab_url('posts', $customBaseUrl, $page - 1), ENT_QUOTES, 'UTF-8'); ?>">&laquo;</a></li>
                                    <?php endif; ?>
                                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                        <li class="<?php echo $i === $page ? 'cur' : ''; ?>">
                                            <a data-no-instant href="<?php echo htmlspecialchars(puock_uc_tab_url('posts', $customBaseUrl, $i), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <?php if ($page < $totalPages): ?>
                                        <li><a data-no-instant href="<?php echo htmlspecialchars(puock_uc_tab_url('posts', $customBaseUrl, $page + 1), ENT_QUOTES, 'UTF-8'); ?>">&raquo;</a></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                <?php elseif ($currentTab === 'comments'):
                    $perPage = 10;
                    $totalComments = 0;
                    $commentRows = [];
                    try {
                        $cntObj = $db->fetchObject(
                            $db->select(['COUNT(coid)' => 'num'])
                                ->from('table.comments')
                                ->where('authorId = ?', $uid)
                                ->where('type = ?', 'comment')
                        );
                        $totalComments = $cntObj ? (int)$cntObj->num : 0;
                        if ($totalComments > 0) {
                            $commentRows = $db->fetchAll(
                                $db->select('coid', 'cid', 'created', 'text', 'status')
                                    ->from('table.comments')
                                    ->where('authorId = ?', $uid)
                                    ->where('type = ?', 'comment')
                                    ->order('created', Typecho_Db::SORT_DESC)
                                    ->limit($perPage)
                                    ->offset(($page - 1) * $perPage)
                            );
                        }
                    } catch (Throwable $e) {
                        $commentRows = [];
                    }
                    $postMetaMap = [];
                    if (!empty($commentRows)) {
                        $cids = array_values(array_unique(array_map(static function ($r) {
                            return (int)($r['cid'] ?? 0);
                        }, $commentRows)));
                        $cids = array_filter($cids, static function ($v) { return $v > 0; });
                        if (!empty($cids)) {
                            try {
                                $pRows = $db->fetchAll(
                                    $db->select('cid', 'title', 'slug', 'created', 'type')
                                        ->from('table.contents')
                                        ->where('cid IN ?', array_values($cids))
                                );
                                foreach ($pRows as $pRow) {
                                    $postMetaMap[(int)$pRow['cid']] = $pRow;
                                }
                            } catch (Throwable $e) {
                            }
                        }
                    }
                    $totalPages = $totalComments > 0 ? (int)ceil($totalComments / $perPage) : 1;
                    ?>
                    <div class="mb15 fw-semibold">我的评论（共 <?php echo $totalComments; ?> 条）</div>
                    <?php if (empty($commentRows)): ?>
                        <div class="text-center c-sub py-4">暂无评论记录</div>
                    <?php else: ?>
                        <?php foreach ($commentRows as $cr):
                            $coid = (int)($cr['coid'] ?? 0);
                            $cid = (int)($cr['cid'] ?? 0);
                            $pRow = $postMetaMap[$cid] ?? null;
                            $pTitle = is_array($pRow) ? (string)($pRow['title'] ?? '查看文章') : '查看文章';
                            $pUrl = '';
                            if (is_array($pRow)) {
                                $routeType = ((string)($pRow['type'] ?? 'post') === 'page') ? 'page' : 'post';
                                $pUrl = ($routeType === 'post' && function_exists('puock_build_post_permalink'))
                                    ? puock_build_post_permalink($pRow)
                                    : Typecho_Router::url($routeType, $pRow, $options->index);
                            }
                            $statusVal = (string)($cr['status'] ?? 'approved');
                            $statusBadge = $statusVal === 'approved'
                                ? '<span class="badge bg-success">已通过</span>'
                                : ($statusVal === 'waiting' ? '<span class="badge bg-warning text-dark">待审核</span>' : '<span class="badge bg-secondary">' . htmlspecialchars($statusVal, ENT_QUOTES, 'UTF-8') . '</span>');
                            $isPriv = function_exists('puock_is_comment_private_flag') && puock_is_comment_private_flag($coid);
                            $plainText = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)($cr['text'] ?? ''))));
                            if (mb_strlen($plainText, 'UTF-8') > 160) {
                                $plainText = mb_substr($plainText, 0, 160, 'UTF-8') . '...';
                            }
                            ?>
                            <div class="uc-list-item">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                    <div class="fs12 c-sub">
                                        <?php echo $statusBadge; ?>
                                        <?php if ($isPriv): ?>
                                            <span class="comment-private-badge"><i class="fa fa-lock me-1"></i>仅作者可见</span>
                                        <?php endif; ?>
                                        <span class="ms-2"><i class="fa-regular fa-clock me-1"></i><?php echo date('Y-m-d H:i', (int)($cr['created'] ?? 0)); ?></span>
                                    </div>
                                    <?php if ($pUrl !== ''): ?>
                                        <a class="fs12 a-link" href="<?php echo htmlspecialchars($pUrl . '#comment-' . $coid, ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="fa-regular fa-file-lines me-1"></i><?php echo htmlspecialchars($pTitle, ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="puock-text"><?php echo htmlspecialchars($plainText, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($totalPages > 1): ?>
                            <div class="mt15 p-flex-s-right">
                                <ul class="pagination">
                                    <?php if ($page > 1): ?>
                                        <li><a data-no-instant href="<?php echo htmlspecialchars(puock_uc_tab_url('comments', $customBaseUrl, $page - 1), ENT_QUOTES, 'UTF-8'); ?>">&laquo;</a></li>
                                    <?php endif; ?>
                                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                        <li class="<?php echo $i === $page ? 'cur' : ''; ?>">
                                            <a data-no-instant href="<?php echo htmlspecialchars(puock_uc_tab_url('comments', $customBaseUrl, $i), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <?php if ($page < $totalPages): ?>
                                        <li><a data-no-instant href="<?php echo htmlspecialchars(puock_uc_tab_url('comments', $customBaseUrl, $page + 1), ENT_QUOTES, 'UTF-8'); ?>">&raquo;</a></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * 路由入口：渲染 /uc 或 /?uc=... 独立用户中心页面
 */
function puock_handle_user_center_request($archive, string $tab = 'profile'): void
{
    $options = Helper::options();
    $user = Typecho_Widget::widget('Widget_User');

    if (!puock_is_user_center_enabled()) {
        $dest = (is_object($user) && $user->hasLogin()) ? (string)$options->adminUrl('profile.php') : (string)$options->loginUrl;
        if (!headers_sent()) {
            header('Location: ' . $dest, true, 302);
        }
        return;
    }

    $menus = puock_uc_get_menus();
    $tab = strtolower(trim($tab));
    if (!isset($menus[$tab])) {
        $tab = 'profile';
    }

    $GLOBALS['puock_uc_active'] = true;
    $GLOBALS['puock_uc_title'] = $menus[$tab]['title'] . ' - 用户中心';

    try {
        if (is_object($archive)) {
            if (!isset($archive->options) || $archive->options === null) {
                $archive->options = $options;
            }
            if (!isset($archive->user) || $archive->user === null) {
                $archive->user = $user;
            }
        }
    } catch (Throwable $e) {
    }

    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    $archive->need('header.php');
    ?>
    <div id="breadcrumb" class="<?php echo puock_box_anim_class('animated fadeInUp'); ?>">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a class="a-link" href="<?php $options->siteUrl(); ?>">首页</a></li>
                <li class="breadcrumb-item"><a data-no-instant class="a-link" href="<?php echo htmlspecialchars(puock_get_user_center_url('profile'), ENT_QUOTES, 'UTF-8'); ?>">用户中心</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($menus[$tab]['title'], ENT_QUOTES, 'UTF-8'); ?></li>
            </ol>
        </nav>
    </div>
    <?php
    puock_render_user_center_body($archive, $tab, '');
    $archive->need('footer.php');
}
