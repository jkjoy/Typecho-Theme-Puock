<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * 视频链接解析器
 * 支持 YouTube、Bilibili、优酷
 */

class VideoParser {
    /**
     * 处理文章内容
     * 将视频链接替换为播放器
     */
    public static function parseContent($content) {
        if (empty($content)) {
            return $content;
        }
        // 保护代码块、已生成的短代码组件及标签属性内的视频链接，避免误替换
        $protected = [];
        $store = static function ($raw) use (&$protected) {
            $key = '<!--PUOCK_VID_PROTECT_' . count($protected) . '-->';
            $protected[$key] = $raw;
            return $key;
        };
        $protectPatterns = [
            '/<pre\b[^>]*>[\s\S]*?<\/pre>/i',
            '/<code\b[^>]*>[\s\S]*?<\/code>/i',
            '/<(?:iframe|video|audio)\b[^>]*>[\s\S]*?<\/(?:iframe|video|audio)>/i',
            '/<div\b[^>]*class="[^"]*(?:p-down-box|pk-dplayer-box|pk-sc-bili|video-player-wrapper)[^"]*"[^>]*>[\s\S]*?<\/div>/i',
            '/<a\b[^>]*class="[^"]*sc-btn[^"]*"[^>]*>[\s\S]*?<\/a>/i',
        ];
        foreach ($protectPatterns as $pat) {
            $res = @preg_replace_callback($pat, static function ($m) use ($store) {
                return $store($m[0]);
            }, $content);
            if (is_string($res)) {
                $content = $res;
            }
        }

        $content = self::replaceVideoLinks($content);

        if (!empty($protected)) {
            $reversed = array_reverse($protected, true);
            $content = str_replace(array_keys($reversed), array_values($reversed), $content);
        }

        return $content;
    }

    /**
     * 替换视频链接为播放器
     */
    private static function replaceVideoLinks($content) {
        // 处理a标签中的视频链接
        $res = @preg_replace_callback(
            '/<a\s+[^>]*href=["\']([^"\']*)["\'][^>]*>.*?<\/a>/i',
            function($matches) {
                $url = $matches[1];
                $videoInfo = self::extractVideoInfo($url);

                if ($videoInfo) {
                    return self::generatePlayer($videoInfo);
                }

                return $matches[0]; // 保持原样
            },
            $content
        );
        if (is_string($res)) {
            $content = $res;
        }

        // 处理纯文本中的视频链接
        $res = @preg_replace_callback(
            '/https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?v=|youtu\.be\/|bilibili\.com\/video\/|v\.youku\.com\/v_show\/id_)[^\s<]+/i',
            function($matches) {
                $url = $matches[0];
                $videoInfo = self::extractVideoInfo($url);

                if ($videoInfo) {
                    return self::generatePlayer($videoInfo);
                }

                return $matches[0]; // 保持原样
            },
            $content
        );
        if (is_string($res)) {
            $content = $res;
        }

        return $content;
    }

    /**
     * 提取视频信息（严格校验平台域名与 videoId 字符集，防止路径或参数注入）
     */
    private static function extractVideoInfo($url) {
        $url = trim((string)$url);
        $parts = @parse_url($url);
        if (!is_array($parts)) {
            return null;
        }
        $host = strtolower((string)($parts['host'] ?? ''));

        // YouTube
        if (
            ($host === 'youtu.be' || preg_match('/(^|\.)youtube\.com$/', $host))
            && preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,32})(?:[&#?\/]|$)/i', $url, $matches)
        ) {
            return [
                'platform' => 'youtube',
                'videoId' => $matches[1]
            ];
        }

        // Bilibili - BV号
        if (
            preg_match('/(^|\.)bilibili\.com$/', $host)
            && preg_match('/bilibili\.com\/video\/(BV[A-Za-z0-9]{8,20})(?:[\/?#]|$)/i', $url, $matches)
        ) {
            return [
                'platform' => 'bilibili',
                'videoId' => $matches[1]
            ];
        }

        // Bilibili - AV号
        if (
            preg_match('/(^|\.)bilibili\.com$/', $host)
            && preg_match('/bilibili\.com\/video\/(av\d{1,15})(?:[\/?#]|$)/i', $url, $matches)
        ) {
            return [
                'platform' => 'bilibili',
                'videoId' => $matches[1]
            ];
        }

        // 优酷
        if (
            $host === 'v.youku.com'
            && preg_match('/v\.youku\.com\/v_show\/id_([A-Za-z0-9_=+-]{6,64})\.html(?:[?#]|$)/i', $url, $matches)
        ) {
            return [
                'platform' => 'youku',
                'videoId' => $matches[1]
            ];
        }

        return null;
    }

    /**
     * 生成播放器HTML
     */
    private static function generatePlayer($videoInfo) {
        $platform = preg_replace('/[^a-z]/', '', strtolower((string)$videoInfo['platform']));
        $videoId = (string)$videoInfo['videoId'];
        $embedUrl = self::getEmbedUrl($platform, $videoId);
        if ($embedUrl === '') {
            return '';
        }

        $platformLabel = strtoupper($platform);

        $html = '<div class="video-player-wrapper">';
        $html .= '<div class="platform-label label-' . htmlspecialchars($platform, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($platformLabel, ENT_QUOTES, 'UTF-8') . '</div>';
        $html .= '<div class="player-container ' . htmlspecialchars($platform, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<iframe src="' . htmlspecialchars($embedUrl, ENT_QUOTES, 'UTF-8') . '" ';
        $html .= 'allowfullscreen ';
        $html .= 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" ';
        $html .= 'style="width: 100%; height: 500px; border: none;">';
        $html .= '</iframe>';
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * 获取嵌入URL
     */
    private static function getEmbedUrl($platform, $videoId) {
        $encodedId = rawurlencode((string)$videoId);
        switch($platform) {
            case 'youtube':
                return 'https://www.youtube.com/embed/' . $encodedId;
            case 'bilibili':
                if (preg_match('/^av(\d+)$/i', (string)$videoId, $m)) {
                    return 'https://player.bilibili.com/player.html?aid=' . $m[1] . '&high_quality=1&danmaku=0';
                }
                return 'https://player.bilibili.com/player.html?bvid=' . $encodedId . '&high_quality=1&danmaku=0';
            case 'youku':
                return 'https://player.youku.com/embed/' . $encodedId;
            default:
                return '';
        }
    }
}
