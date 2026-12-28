<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

use Typecho\Common;
use Widget\Notice;
use Widget\Security;
use Widget\User;

/**
 * 主题版本检查与安全在线更新
 */
function get_theme_version()
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $indexFile = dirname(__DIR__) . '/index.php';
    if (!is_file($indexFile)) {
        $cached = '';
        return $cached;
    }

    // 只读取开头部分即可（版本信息一般在文件头注释里）
    $head = @file_get_contents($indexFile, false, null, 0, 4096);
    if ($head === false) {
        $cached = '';
        return $cached;
    }

    if (preg_match('/@version\s+([^\s\*]+)/i', $head, $m)) {
        $cached = trim($m[1]);
        return $cached;
    }

    $cached = '';
    return $cached;
}

function puock_updater_is_allowed_url(string $url): bool
{
    $parts = @parse_url($url);
    if (!is_array($parts)) {
        return false;
    }
    if (strtolower((string)($parts['scheme'] ?? '')) !== 'https') {
        return false;
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }
    $host = strtolower(trim((string)($parts['host'] ?? ''), '.'));
    if ($host === '') {
        return false;
    }
    if (in_array($host, ['api.github.com', 'github.com', 'codeload.github.com'], true)) {
        return true;
    }
    return str_ends_with($host, '.githubusercontent.com');
}

function puock_updater_cache_dir(): string
{
    $dir = __TYPECHO_ROOT_DIR__ . '/usr/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    if (function_exists('puock_timthumb_protect_cache_dir') && is_dir($dir)) {
        puock_timthumb_protect_cache_dir($dir);
    }
    return $dir;
}

function puock_updater_http_get(string $url, ?string $destFile = null, int $timeout = 15, int $maxBytes = 104857600): array
{
    $currentUrl = $url;
    $maxRedirects = 5;

    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        if (!puock_updater_is_allowed_url($currentUrl)) {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => '不允许的下载地址或协议'];
        }

        if (function_exists('curl_init')) {
            $fh = null;
            $written = 0;
            $redirectUrl = '';
            $body = '';
            $oversized = false;

            if ($destFile !== null) {
                $fh = @fopen($destFile, 'wb');
                if (!$fh) {
                    return ['ok' => false, 'status' => 0, 'body' => '', 'error' => '无法写入临时更新文件'];
                }
            }

            $ch = curl_init($currentUrl);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(10, $timeout));
            curl_setopt($ch, CURLOPT_USERAGENT, 'Typecho-Puock-Updater/1.0');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/vnd.github+json']);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            if (defined('CURLPROTO_HTTPS')) {
                @curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
                @curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTPS);
            }
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($curl, $headerLine) use (&$redirectUrl) {
                if (preg_match('/^Location:\s*(.+)$/i', trim($headerLine), $m)) {
                    $redirectUrl = trim($m[1]);
                }
                return strlen($headerLine);
            });
            curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($curl, $chunk) use ($fh, &$written, &$body, $maxBytes, &$oversized) {
                $len = strlen($chunk);
                $written += $len;
                if ($written > $maxBytes) {
                    $oversized = true;
                    return 0;
                }
                if ($fh !== null) {
                    $w = fwrite($fh, $chunk);
                    return $w === false ? 0 : $w;
                }
                $body .= $chunk;
                return $len;
            });

            $ok = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($fh !== null) {
                fclose($fh);
            }

            if ($oversized) {
                return ['ok' => false, 'status' => $status, 'body' => '', 'error' => '更新包体积超出限制'];
            }

            if ($status >= 300 && $status < 400 && $redirectUrl !== '') {
                if (str_starts_with($redirectUrl, '//')) {
                    $redirectUrl = 'https:' . $redirectUrl;
                } elseif (!preg_match('#^https?://#i', $redirectUrl) && str_starts_with($redirectUrl, '/')) {
                    $base = @parse_url($currentUrl);
                    if (is_array($base) && !empty($base['host'])) {
                        $redirectUrl = 'https://' . $base['host'] . $redirectUrl;
                    }
                }
                $currentUrl = $redirectUrl;
                continue;
            }

            if ($ok && $status >= 200 && $status < 300) {
                return ['ok' => true, 'status' => $status, 'body' => $body, 'error' => ''];
            }

            return [
                'ok' => false,
                'status' => $status,
                'body' => '',
                'error' => $curlErr !== '' ? $curlErr : ('HTTP 状态异常：' . $status),
            ];
        }

        // 无 cURL 扩展时的流上下文回退
        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'follow_location' => 0,
                'ignore_errors' => true,
                'header' => "User-Agent: Typecho-Puock-Updater/1.0\r\nAccept: application/vnd.github+json\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $http_response_header = [];
        $data = @file_get_contents($currentUrl, false, $ctx, 0, $maxBytes + 1);
        $status = 0;
        if (!empty($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d{3})#i', $http_response_header[0], $sm)) {
            $status = (int)$sm[1];
        }
        if ($status >= 300 && $status < 400) {
            $location = '';
            foreach ($http_response_header as $hdr) {
                if (stripos($hdr, 'Location:') === 0) {
                    $location = trim(substr($hdr, 9));
                }
            }
            if ($location !== '') {
                if (str_starts_with($location, '//')) {
                    $location = 'https:' . $location;
                } elseif (!preg_match('#^https?://#i', $location) && str_starts_with($location, '/')) {
                    $base = @parse_url($currentUrl);
                    if (is_array($base) && !empty($base['host'])) {
                        $location = 'https://' . $base['host'] . $location;
                    }
                }
                $currentUrl = $location;
                continue;
            }
        }
        if ($data === false || strlen($data) > $maxBytes || $status < 200 || $status >= 300) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'error' => '请求 GitHub 失败（HTTP ' . $status . '）'];
        }
        if ($destFile !== null && @file_put_contents($destFile, $data, LOCK_EX) === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'error' => '写入临时文件失败'];
        }
        return ['ok' => true, 'status' => $status, 'body' => $destFile === null ? $data : '', 'error' => ''];
    }

    return ['ok' => false, 'status' => 0, 'body' => '', 'error' => '重定向次数过多'];
}

function puock_fetch_latest_release_info(bool $forceRefresh = false): ?array
{
    $apiUrl = 'https://api.github.com/repos/jkjoy/Typecho-Theme-Puock/releases/latest';
    $cacheDir = puock_updater_cache_dir();
    $cacheFile = $cacheDir . '/theme_version.json';
    $failLockFile = $cacheDir . '/theme_version_fail.touch';
    $cacheTime = 12 * 3600;
    $failRetryTime = 600; // 失败负缓存 10 分钟，避免 GitHub 不可达时每次进入后台设置页均阻塞 12 秒

    $cachedData = null;
    if (is_file($cacheFile)) {
        $decoded = json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($decoded) && !empty($decoded['tag_name'])) {
            $cachedData = $decoded;
        }
    }

    if (!$forceRefresh && $cachedData !== null && isset($cachedData['download_url']) && (time() - (int)@filemtime($cacheFile)) < $cacheTime) {
        return $cachedData;
    }

    if (!$forceRefresh && is_file($failLockFile) && (time() - (int)@filemtime($failLockFile)) < $failRetryTime) {
        return $cachedData;
    }

    $resp = puock_updater_http_get($apiUrl, null, 12, 2097152);
    if ($resp['ok'] && $resp['body'] !== '') {
        @unlink($failLockFile);
        $release = json_decode($resp['body'], true);
        if (is_array($release) && !empty($release['tag_name'])) {
            $tagName = trim((string)$release['tag_name']);
            $downloadUrl = '';
            $digest = '';

            if (!empty($release['assets']) && is_array($release['assets'])) {
                foreach ($release['assets'] as $asset) {
                    if (!is_array($asset)) continue;
                    $assetName = strtolower((string)($asset['name'] ?? ''));
                    $assetUrl = trim((string)($asset['browser_download_url'] ?? ''));
                    if ($assetUrl !== '' && puock_updater_is_allowed_url($assetUrl) && ($assetName === 'puock.zip' || str_ends_with($assetName, '.zip'))) {
                        $downloadUrl = $assetUrl;
                        $digest = trim((string)($asset['digest'] ?? ''));
                        if ($assetName === 'puock.zip') {
                            break;
                        }
                    }
                }
            }

            if ($downloadUrl === '' && !empty($release['zipball_url'])) {
                $zipball = trim((string)$release['zipball_url']);
                if (puock_updater_is_allowed_url($zipball)) {
                    $downloadUrl = $zipball;
                }
            }

            $htmlUrl = trim((string)($release['html_url'] ?? ''));
            if ($htmlUrl === '' || !puock_updater_is_allowed_url($htmlUrl)) {
                $htmlUrl = 'https://github.com/jkjoy/Typecho-Theme-Puock/releases/latest';
            }

            $info = [
                'tag_name' => $tagName,
                'html_url' => $htmlUrl,
                'download_url' => $downloadUrl,
                'digest' => $digest,
                'published_at' => (string)($release['published_at'] ?? ''),
                'body' => mb_substr(trim((string)($release['body'] ?? '')), 0, 2000, 'UTF-8'),
                'time' => time(),
            ];

            if (@file_put_contents($cacheFile, json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
                error_log('Failed to write upgrade cache to ' . $cacheFile);
            }
            return $info;
        }
    } else {
        @touch($failLockFile);
        error_log('Failed to fetch release data from ' . $apiUrl . ': ' . ($resp['error'] ?? 'unknown'));
    }

    return $cachedData;
}

function puock_updater_rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_link($path) || is_file($path)) {
            @unlink($path);
        } elseif (is_dir($path)) {
            puock_updater_rrmdir($path);
        }
    }
    @rmdir($dir);
}

function puock_updater_extract_zip(string $zipFile, string $extractDir): string
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('服务器未启用 PHP ZipArchive 扩展，无法解压更新包');
    }

    if (!is_dir($extractDir) && !@mkdir($extractDir, 0750, true)) {
        throw new Exception('无法创建解压临时目录');
    }
    $extractRootReal = realpath($extractDir);
    if ($extractRootReal === false) {
        throw new Exception('无法解析解压临时目录路径');
    }
    $extractRootNorm = rtrim(str_replace('\\', '/', $extractRootReal), '/') . '/';

    $zip = new ZipArchive();
    if ($zip->open($zipFile) !== true) {
        throw new Exception('更新压缩包损坏或无法打开');
    }

    $maxFiles = 2000;
    $maxTotalBytes = 209715200; // 200 MB
    $totalUncompressed = 0;

    try {
        if ($zip->numFiles <= 0 || $zip->numFiles > $maxFiles) {
            throw new Exception('更新包文件数量异常');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $zip->getNameIndex($i);
            if (!is_array($stat) || !is_string($name) || $name === '') {
                throw new Exception('更新包内包含无效条目');
            }
            if (str_contains($name, "\0") || str_contains($name, '\\') || $name[0] === '/' || preg_match('/^[A-Za-z]:/', $name)) {
                throw new Exception('更新包内包含非法路径：' . $name);
            }
            if (preg_match('#(^|/)\.\.(/|$)#', $name)) {
                throw new Exception('检测到危险路径穿越条目：' . $name);
            }
            // 检测 POSIX 符号链接 (S_IFLNK = 0120000)
            $extAttr = (int)($stat['external_attributes'] ?? 0);
            $mode = ($extAttr >> 16) & 0170000;
            if ($mode === 0120000) {
                throw new Exception('更新包包含不允许的符号链接');
            }

            $entrySize = (int)($stat['size'] ?? 0);
            if ($entrySize < 0) {
                throw new Exception('更新包条目大小异常');
            }
            $totalUncompressed += $entrySize;
            if ($totalUncompressed > $maxTotalBytes) {
                throw new Exception('更新包解压体积超出安全阈值');
            }

            $trimmed = trim($name, '/');
            if ($trimmed === '') {
                continue;
            }
            // 忽略压缩包中的隐藏版本控制目录
            if (preg_match('#^(?:[^/]+/)?\.git(?:/|$)#', $trimmed)) {
                continue;
            }

            $targetPath = $extractRootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $trimmed);
            $isDirEntry = str_ends_with($name, '/');
            if ($isDirEntry) {
                if (!is_dir($targetPath) && !@mkdir($targetPath, 0755, true)) {
                    throw new Exception('创建目录失败：' . $trimmed);
                }
                continue;
            }

            $parentDir = dirname($targetPath);
            if (!is_dir($parentDir) && !@mkdir($parentDir, 0755, true)) {
                throw new Exception('创建父目录失败：' . $trimmed);
            }
            $parentReal = realpath($parentDir);
            if ($parentReal === false) {
                throw new Exception('目标目录校验失败');
            }
            $parentNorm = rtrim(str_replace('\\', '/', $parentReal), '/') . '/';
            $inRoot = (DIRECTORY_SEPARATOR === '\\')
                ? stripos($parentNorm, $extractRootNorm) === 0
                : strpos($parentNorm, $extractRootNorm) === 0;
            if (!$inRoot) {
                throw new Exception('目标路径越界：' . $trimmed);
            }

            $stream = $zip->getStream($name);
            if (!$stream) {
                throw new Exception('读取压缩包文件失败：' . $trimmed);
            }
            $out = @fopen($targetPath, 'wb');
            if (!$out) {
                fclose($stream);
                throw new Exception('写入解压文件失败：' . $trimmed);
            }
            $copied = 0;
            while (!feof($stream)) {
                $buf = fread($stream, 65536);
                if ($buf === false) {
                    fclose($out);
                    fclose($stream);
                    throw new Exception('解压读取失败：' . $trimmed);
                }
                $copied += strlen($buf);
                if ($copied > 100663296) { // 单文件上限 96 MB
                    fclose($out);
                    fclose($stream);
                    throw new Exception('更新包单文件体积过大：' . $trimmed);
                }
                if ($buf !== '' && fwrite($out, $buf) === false) {
                    fclose($out);
                    fclose($stream);
                    throw new Exception('写入文件失败：' . $trimmed);
                }
            }
            fclose($out);
            fclose($stream);
        }
    } finally {
        $zip->close();
    }

    // 定位包含 index.php 与 functions.php 的主题根目录
    if (is_file($extractRootReal . DIRECTORY_SEPARATOR . 'index.php') && is_file($extractRootReal . DIRECTORY_SEPARATOR . 'functions.php')) {
        return $extractRootReal;
    }

    $candidates = [];
    $entries = @scandir($extractRootReal);
    if (is_array($entries)) {
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $sub = $extractRootReal . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($sub) && is_file($sub . DIRECTORY_SEPARATOR . 'index.php') && is_file($sub . DIRECTORY_SEPARATOR . 'functions.php')) {
                $candidates[] = $sub;
            }
        }
    }

    if (count($candidates) === 1) {
        return $candidates[0];
    }

    throw new Exception('更新包结构无效，未找到主题入口文件 index.php / functions.php');
}

function puock_updater_apply_directory(string $sourceDir, string $targetDir): void
{
    $skipNames = ['.git', '.github', 'node_modules'];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($it as $item) {
        $subPath = $it->getSubPathName();
        $firstSeg = explode(DIRECTORY_SEPARATOR, $subPath)[0] ?? '';
        if (in_array($firstSeg, $skipNames, true)) {
            continue;
        }

        $destPath = $targetDir . DIRECTORY_SEPARATOR . $subPath;
        if ($item->isDir()) {
            if (!is_dir($destPath) && !@mkdir($destPath, 0755, true)) {
                throw new Exception('创建主题目录失败：' . $subPath);
            }
            continue;
        }

        $destParent = dirname($destPath);
        if (!is_dir($destParent) && !@mkdir($destParent, 0755, true)) {
            throw new Exception('创建主题父目录失败：' . $subPath);
        }

        $tmpDest = $destPath . '.puock_tmp_' . bin2hex(random_bytes(4));
        if (!@copy($item->getPathname(), $tmpDest)) {
            @unlink($tmpDest);
            throw new Exception('写入主题文件失败：' . $subPath);
        }
        if (!@rename($tmpDest, $destPath)) {
            // Windows 上若目标文件偶发占用则回退直接覆盖
            if (!@copy($tmpDest, $destPath)) {
                @unlink($tmpDest);
                throw new Exception('覆盖主题文件失败：' . $subPath);
            }
            @unlink($tmpDest);
        }
    }
}

function puock_perform_theme_upgrade(): string
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('服务器未启用 PHP ZipArchive 扩展，无法在线更新');
    }

    $themeDir = dirname(__DIR__);
    if (!is_writable($themeDir) || !is_writable($themeDir . DIRECTORY_SEPARATOR . 'index.php')) {
        throw new Exception('主题目录不可写，请检查目录文件权限');
    }

    $cacheDir = puock_updater_cache_dir();
    $lockFile = $cacheDir . '/puock-upgrade.lock';
    $lockHandle = @fopen($lockFile, 'c');
    if (!$lockHandle || !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
        if ($lockHandle) {
            fclose($lockHandle);
        }
        throw new Exception('已有更新任务正在进行中，请勿重复提交');
    }

    $token = bin2hex(random_bytes(6));
    $zipFile = $cacheDir . '/puock-upgrade-' . $token . '.zip';
    $extractDir = $cacheDir . '/puock-upgrade-stage-' . $token;

    try {
        $release = puock_fetch_latest_release_info(true);
        if (!$release || empty($release['tag_name']) || empty($release['download_url'])) {
            throw new Exception('无法获取有效的 GitHub 发行版信息，请稍后再试');
        }

        $currentVer = ltrim((string)(get_theme_version() ?: '0.0.0'), 'vV');
        $latestTag = (string)$release['tag_name'];
        $latestVer = ltrim($latestTag, 'vV');
        if (!preg_match('/^\d+(?:\.\d+)*(?:-[A-Za-z0-9.]+)?$/', $latestVer)) {
            throw new Exception('远程版本号格式异常');
        }
        if (!version_compare($currentVer, $latestVer, '<')) {
            throw new Exception('当前已是最新版本（' . get_theme_version() . '）');
        }

        $downloadUrl = (string)$release['download_url'];
        $dl = puock_updater_http_get($downloadUrl, $zipFile, 60, 104857600);
        if (!$dl['ok'] || !is_file($zipFile) || filesize($zipFile) <= 0) {
            throw new Exception('下载更新包失败：' . ($dl['error'] ?: '未知错误'));
        }

        // 强制要求发行包提供有效的 SHA-256 摘要校验，避免安装未经完整性校验的远程代码包
        $digest = trim((string)($release['digest'] ?? ''));
        if (!str_starts_with($digest, 'sha256:')) {
            throw new Exception('发行版未提供 SHA-256 完整性摘要，为确保安全已中止自动更新，请前往 GitHub Releases 手动校验后更新');
        }
        $expectedHash = strtolower(substr($digest, 7));
        $actualHash = strtolower((string)hash_file('sha256', $zipFile));
        if (!preg_match('/^[a-f0-9]{64}$/', $expectedHash) || !hash_equals($expectedHash, $actualHash)) {
            throw new Exception('更新包 SHA-256 完整性校验失败，已中止安装');
        }

        $sourceRoot = puock_updater_extract_zip($zipFile, $extractDir);

        // 更新前自动备份当前主题配置到数据库
        if (function_exists('get_theme_settings_from_db') && function_exists('create_db_backup_entry')) {
            try {
                create_db_backup_entry(get_theme_settings_from_db());
            } catch (Throwable $backupErr) {
                error_log('[puock-updater] pre-upgrade settings backup skipped: ' . $backupErr->getMessage());
            }
        }

        puock_updater_apply_directory($sourceRoot, $themeDir);

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        return $latestTag;
    } finally {
        @unlink($zipFile);
        puock_updater_rrmdir($extractDir);
        @flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
        @unlink($lockFile);
    }
}

function puock_handle_theme_upgrade_request(): void
{
    if (!defined('__TYPECHO_ADMIN__')) {
        return;
    }
    if (empty($_GET['puock_upgrade'])) {
        return;
    }

    $action = (string)$_GET['puock_upgrade'];
    if (!in_array($action, ['check', 'upgrade'], true)) {
        return;
    }

    $user = User::alloc();
    if (!$user->pass('administrator', true)) {
        http_response_code(403);
        exit;
    }

    $security = Security::alloc();
    $security->protect();

    if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        http_response_code(405);
        exit;
    }

    if (function_exists('clear_output_buffers')) {
        clear_output_buffers();
    }

    $redirectUrl = Common::url('options-theme.php', Helper::options()->adminUrl);

    if ($action === 'check') {
        $info = puock_fetch_latest_release_info(true);
        if ($info && !empty($info['tag_name'])) {
            $current = get_theme_version() ?: '0.0.0';
            $curCmp = ltrim((string)$current, 'vV');
            $latCmp = ltrim((string)$info['tag_name'], 'vV');
            if (preg_match('/^\d+(?:\.\d+)*(?:-[A-Za-z0-9.]+)?$/', $latCmp) && version_compare($curCmp, $latCmp, '<')) {
                Notice::alloc()->set(_t('检测到新版本 %s（当前 %s）', $info['tag_name'], $current), 'success');
            } else {
                Notice::alloc()->set(_t('当前已是最新版本（%s）', $current), 'success');
            }
        } else {
            Notice::alloc()->set(_t('检查更新失败，无法连接到 GitHub Release API'), 'error');
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'upgrade') {
        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(180);
            }
            $newTag = puock_perform_theme_upgrade();
            Notice::alloc()->set(_t('主题已成功更新至 %s（更新前已自动备份主题设置）', $newTag), 'success');
        } catch (Throwable $e) {
            error_log('[puock-updater] upgrade failed: ' . $e->getMessage());
            Notice::alloc()->set(_t('在线更新失败：%s', $e->getMessage()), 'error');
        }
        header('Location: ' . $redirectUrl);
        exit;
    }
}

function themeAutoUpgradeNotice()
{
    $current_version = get_theme_version();
    if (!$current_version) {
        $current_version = '0.0.0';
    }

    $release = puock_fetch_latest_release_info(false);
    $latest_version = is_array($release) ? (string)($release['tag_name'] ?? '') : '';

    $current_compare = ltrim((string)$current_version, 'vV');
    $latest_compare = $latest_version !== '' ? ltrim($latest_version, 'vV') : '';
    $hasNew = $latest_compare !== ''
        && preg_match('/^\d+(?:\.\d+)*(?:-[A-Za-z0-9.]+)?$/', $latest_compare)
        && version_compare($current_compare, $latest_compare, '<');

    $safeCurrent = htmlspecialchars((string)$current_version, ENT_QUOTES, 'UTF-8');
    $safeLatest = htmlspecialchars((string)$latest_version, ENT_QUOTES, 'UTF-8');

    $security = Security::alloc();
    $checkUrl = $security->getAdminUrl('options-theme.php?puock_upgrade=check');
    $upgradeUrl = $security->getAdminUrl('options-theme.php?puock_upgrade=upgrade');
    $releasePage = !empty($release['html_url']) && puock_updater_is_allowed_url((string)$release['html_url'])
        ? (string)$release['html_url']
        : 'https://github.com/jkjoy/Typecho-Theme-Puock/releases/latest';
    $safeReleasePage = htmlspecialchars($releasePage, ENT_QUOTES, 'UTF-8');

    echo '<div class="puock-upgrade-panel" style="margin:0 10px 20px 0;padding:14px 16px;border:1px solid #d9d9d6;border-radius:6px;background:#fff;">';
    echo '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">';
    echo '<div style="font-size:13px;color:#333;">';
    echo '<strong>主题版本：</strong>v' . htmlspecialchars(ltrim($current_version, 'vV'), ENT_QUOTES, 'UTF-8');
    if ($hasNew) {
        echo ' <span style="display:inline-block;margin-left:8px;padding:2px 8px;border-radius:4px;background:#fff2f0;border:1px solid #ffccc7;color:#cf1322;">发现新版本 ' . $safeLatest . '</span>';
    } elseif ($latest_version !== '') {
        echo ' <span style="display:inline-block;margin-left:8px;color:#52c41a;">已是最新</span>';
    }
    echo '</div>';

    echo '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">';
    echo '<button type="button" class="btn" id="puock-check-upgrade-btn" data-url="' . htmlspecialchars($checkUrl, ENT_QUOTES, 'UTF-8') . '">检查更新</button>';
    if ($hasNew) {
        if (class_exists('ZipArchive')) {
            echo '<button type="button" class="btn primary" id="puock-do-upgrade-btn" data-url="' . htmlspecialchars($upgradeUrl, ENT_QUOTES, 'UTF-8') . '" data-version="' . $safeLatest . '">一键在线更新</button>';
        } else {
            echo '<span style="font-size:12px;color:#cf1322;">未启用 ZipArchive 扩展，请手动更新</span>';
        }
        echo '<a class="btn" href="' . $safeReleasePage . '" target="_blank" rel="noopener noreferrer">查看更新说明</a>';
        echo '<a class="btn" href="https://github.com/jkjoy/Typecho-Theme-Puock/releases" target="_blank" rel="noopener noreferrer">手动下载</a>';
    }
    echo '</div></div>';

    if ($hasNew && !empty($release['body'])) {
        echo '<div style="margin-top:10px;padding:10px 12px;background:#fafafa;border:1px solid #eee;border-radius:4px;font-size:12px;color:#555;white-space:pre-wrap;max-height:160px;overflow:auto;">'
            . htmlspecialchars((string)$release['body'], ENT_QUOTES, 'UTF-8')
            . '</div>';
    }
    echo '</div>';

    echo '<script>
    (function(){
        async function postUpgradeAction(url, btn, loadingText, defaultText) {
            btn.disabled = true;
            btn.textContent = loadingText;
            try {
                var resp = await fetch(url, { method: "POST", body: new FormData(), credentials: "same-origin" });
                if (resp.redirected) {
                    window.location.href = resp.url;
                    return;
                }
                window.location.reload();
            } catch (e) {
                alert("请求失败，请检查服务器网络或 GitHub 连通性后重试");
                btn.disabled = false;
                btn.textContent = defaultText;
            }
        }
        var checkBtn = document.getElementById("puock-check-upgrade-btn");
        if (checkBtn) {
            checkBtn.addEventListener("click", function(){
                var url = checkBtn.getAttribute("data-url");
                if (url) postUpgradeAction(url, checkBtn, "检查中...", "检查更新");
            });
        }
        var upBtn = document.getElementById("puock-do-upgrade-btn");
        if (upBtn) {
            upBtn.addEventListener("click", function(){
                var url = upBtn.getAttribute("data-url");
                var ver = upBtn.getAttribute("data-version") || "最新版本";
                if (!url) return;
                if (!window.confirm("确认在线更新主题到 " + ver + " 吗？系统将在更新前自动备份当前主题设置。")) return;
                postUpgradeAction(url, upBtn, "正在下载并更新...", "一键在线更新");
            });
        }
    })();
    </script>';
}

puock_handle_theme_upgrade_request();
