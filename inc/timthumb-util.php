<?php

function puock_timthumb_protect_cache_dir(string $dir): void
{
    $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents(
            $htaccess,
            "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
            LOCK_EX
        );
    }
    $indexHtml = $dir . DIRECTORY_SEPARATOR . 'index.html';
    if (!is_file($indexHtml)) {
        @file_put_contents($indexHtml, '', LOCK_EX);
    }
    $webConfig = $dir . DIRECTORY_SEPARATOR . 'web.config';
    if (!is_file($webConfig)) {
        @file_put_contents(
            $webConfig,
            "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n    <authorization>\n      <deny users=\"*\" />\n    </authorization>\n  </system.webServer>\n</configuration>\n",
            LOCK_EX
        );
    }
}

function puock_timthumb_cache_dir(): string
{
    $themeDir = dirname(__DIR__);
    $usrDir = dirname(dirname($themeDir));
    $dir = $usrDir . DIRECTORY_SEPARATOR . 'cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    if (is_dir($dir)) {
        puock_timthumb_protect_cache_dir($dir);
        return $dir;
    }

    $base = rtrim((string)sys_get_temp_dir(), '/\\');
    $fallback = $base . DIRECTORY_SEPARATOR . 'puock-timthumb-cache';
    if (!is_dir($fallback)) {
        @mkdir($fallback, 0750, true);
    }
    if (is_dir($fallback)) {
        puock_timthumb_protect_cache_dir($fallback);
    }
    return $fallback;
}

function puock_timthumb_key_file_path(): string
{
    return puock_timthumb_cache_dir() . DIRECTORY_SEPARATOR . 'puock-timthumb-key.php';
}

function puock_timthumb_get_key(): string
{
    $file = puock_timthumb_key_file_path();
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }

    if (is_file($file)) {
        $content = @file_get_contents($file);
        if (is_string($content) && $content !== '') {
            $content = preg_replace('/^<\\?php\\s+exit;\\s*\\?>\\s*/', '', $content);
            $content = trim((string)$content);
            if ($content !== '' && strlen($content) >= 32) {
                return $content;
            }
        }
    }

    try {
        $key = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        if (function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes(32);
            $key = is_string($bytes) ? bin2hex($bytes) : hash('sha256', uniqid((string)getmypid(), true));
        } else {
            $key = hash('sha256', uniqid((string)getmypid(), true));
        }
    }

    @file_put_contents($file, "<?php exit; ?>\n" . $key, LOCK_EX);
    @chmod($file, 0600);
    return $key;
}

function puock_timthumb_is_remote_url(string $url, string $siteUrl): bool
{
    $url = trim($url);
    if ($url === '' || preg_match('#^(data|blob):#i', $url)) return false;
    if (!preg_match('#^https?://#i', $url)) return false;

    $uHost = strtolower((string)(parse_url($url, PHP_URL_HOST) ?? ''));
    $sHost = strtolower((string)(parse_url($siteUrl, PHP_URL_HOST) ?? ''));
    $uHost = preg_replace('/^www\\./i', '', $uHost);
    $sHost = preg_replace('/^www\\./i', '', $sHost);
    if ($uHost === '' || $sHost === '') return true;
    return $uHost !== $sHost;
}

function puock_timthumb_sign(string $src, int $w, int $h, int $zc = 1, int $q = 90, ?string $key = null): string
{
    $key = $key ?? puock_timthumb_get_key();
    $payload = $src . '|' . $w . '|' . $h . '|' . $zc . '|' . $q;
    return hash_hmac('sha256', $payload, $key);
}

function puock_timthumb_build_url(string $timthumbUrl, string $src, int $w, int $h, int $zc = 1, int $q = 90): string
{
    $timthumbUrl = trim($timthumbUrl);
    if ($timthumbUrl === '' || $src === '') return $src;

    $params = [
        'src' => $src,
        'w'   => $w,
        'h'   => $h,
        'zc'  => $zc,
        'q'   => $q,
    ];
    $params['sig'] = puock_timthumb_sign($params['src'], $params['w'], $params['h'], $params['zc'], $params['q']);

    $qs = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    return rtrim($timthumbUrl, '?') . (str_contains($timthumbUrl, '?') ? '&' : '?') . $qs;
}
