<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 解析表情短代码为图片
 * @param string $content
 * @return string
 */
function parse_smiley_shortcode($content) {
    $smileys = [
        ':?:' => 'doubt.png',
        ':razz:' => 'razz.png',
        ':sad:' => 'sad.png',
        ':evil:' => 'evil.png',
        ':naughty:' => 'naughty.png',
        ':!:' => 'scare.png',
        ':smile:' => 'smile.png',
        ':oops:' => 'oops.png',
        ':neutral:' => 'neutral.png',
        ':cry:' => 'cry.png',
        ':mrgreen:' => 'mrgreen.png',
        ':grin:' => 'grin.png',
        ':eek:' => 'eek.png',
        ':shock:' => 'shock.png',
        ':???:' => 'bz.png',
        ':cool:' => 'cool.png',
        ':lol:' => 'lol.png',
        ':mad:' => 'mad.png',
        ':twisted:' => 'twisted.png',
        ':roll:' => 'roll.png',
        ':wink:' => 'wink.png',
        ':idea:' => 'idea.png',
        ':despise:' => 'despise.png',
        ':celebrate:' => 'celebrate.png',
        ':watermelon:' => 'watermelon.png',
        ':xmas:' => 'xmas.png',
        ':warn:' => 'warn.png',
        ':rainbow:' => 'rainbow.png',
        ':loveyou:' => 'loveyou.png',
        ':love:' => 'love.png',
        ':beer:' => 'beer.png',
    ];
    $themeUrl = Helper::options()->themeUrl . '/assets/img/smiley/';
    foreach ($smileys as $code => $img) {
        $imgTag = '<img class="smiley-img" src="' . $themeUrl . $img . '" alt="' . $code . '" title="表情" style="width:16px;height:16px;vertical-align:middle;" />';
        $content = str_replace($code, $imgTag, $content);
    }
    return $content;
}

/**
 * 安全的正则替换包装：若长文本触发 PCRE 栈/回溯限制返回 null，保留原文本避免整篇正文被清空
 */
function puock_safe_preg_replace($pattern, $replacement, string $subject, int $limit = -1): string
{
    $res = @preg_replace($pattern, $replacement, $subject, $limit);
    return is_string($res) ? $res : $subject;
}

/**
 * 安全的正则回调替换包装：若触发 PCRE 异常返回 null，保留原文本不丢数据
 */
function puock_safe_preg_replace_callback($pattern, callable $callback, string $subject, int $limit = -1, ?int &$count = null): string
{
    $localCount = 0;
    $res = @preg_replace_callback($pattern, $callback, $subject, $limit, $localCount);
    if ($count !== null) {
        $count = is_string($res) ? $localCount : 0;
    }
    return is_string($res) ? $res : $subject;
}

/**
 * 若一个已定位的短代码区间 [spanStart, spanEnd] 被独立的 <p>...</p> 成对包裹，则同步扩展区间以消除空段落
 */
function puock_expand_wrapping_paragraph(string $content, int $cursor, int &$spanStart, int &$spanEnd): void
{
    $leftWindowStart = max($cursor, $spanStart - 16);
    $leftSlice = substr($content, $leftWindowStart, $spanStart - $leftWindowStart);
    $rightSlice = substr($content, $spanEnd, 16);
    if (preg_match('/<p>\s*$/i', $leftSlice, $lm) && preg_match('/^\s*<\/p>/i', $rightSlice, $rm)) {
        $spanStart -= strlen($lm[0]);
        $spanEnd += strlen($rm[0]);
    }
}

/**
 * 线性 O(N) 保护 Markdown 行内反引号代码段（避免回溯正则，且不跨空行段落）
 */
function puock_protect_inline_backticks(string $content, callable $store): string
{
    if ($content === '' || strpos($content, '`') === false) {
        return $content;
    }

    $len = strlen($content);
    $out = '';
    $pos = 0;

    while ($pos < $len) {
        $tickPos = strpos($content, '`', $pos);
        if ($tickPos === false) {
            $out .= substr($content, $pos);
            break;
        }

        $out .= substr($content, $pos, $tickPos - $pos);
        $tickLen = strspn($content, '`', $tickPos);
        $searchFrom = $tickPos + $tickLen;
        $needle = str_repeat('`', $tickLen);

        // 限定在同一段落内（不跨 \n\n）且最多 4096 字节寻找匹配的闭合反引号串
        $paraBreak = strpos($content, "\n\n", $searchFrom);
        $paraBreakCr = strpos($content, "\r\n\r\n", $searchFrom);
        $limit = min($len, $searchFrom + 4096);
        if ($paraBreak !== false && $paraBreak < $limit) {
            $limit = $paraBreak;
        }
        if ($paraBreakCr !== false && $paraBreakCr < $limit) {
            $limit = $paraBreakCr;
        }

        $foundClose = -1;
        $scan = $searchFrom;
        while ($scan < $limit) {
            $cand = strpos($content, $needle, $scan);
            if ($cand === false || $cand + $tickLen > $limit) {
                break;
            }
            $prevIsTick = ($cand > $searchFrom && $content[$cand - 1] === '`');
            $nextIsTick = ($cand + $tickLen < $len && $content[$cand + $tickLen] === '`');
            if (!$prevIsTick && !$nextIsTick) {
                $foundClose = $cand;
                break;
            }
            $scan = $cand + 1;
        }

        if ($foundClose !== -1) {
            $end = $foundClose + $tickLen;
            $out .= $store(substr($content, $tickPos, $end - $tickPos));
            $pos = $end;
        } else {
            $out .= substr($content, $tickPos, $tickLen);
            $pos = $searchFrom;
        }
    }

    return $out;
}

/**
 * 拆解单行 Markdown 引用块前缀（支持 `>`、`> >`、`>>` 等任意嵌套层级）
 */
function puock_split_blockquote_prefix(string $line): array
{
    if (preg_match('/^((?:[ \t]{0,3}>[ \t]?)+)([\s\S]*)$/', $line, $m)) {
        return [
            'depth' => substr_count($m[1], '>'),
            'body'  => (string)$m[2],
        ];
    }
    return [
        'depth' => 0,
        'body'  => $line,
    ];
}

/**
 * 线性 O(N) 保护 Markdown 多行围栏代码块（``` / ~~~，含引用块 `>` 及嵌套引用 `> >` 内的围栏，未闭合延伸至引用块结束或字符串末尾 \z）
 * 与四空格/Tab 缩进代码块，防止代码示例中的 [/password] / [login] 干扰隐藏短代码解析。
 */
function puock_protect_fenced_and_indented_code_blocks(string $content, callable $store): string
{
    if ($content === '') {
        return $content;
    }

    $parts = preg_split('/(\r\n|\r|\n)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return $content;
    }

    $lineTexts = [];
    $lineEnds = [];
    $partCount = count($parts);
    for ($p = 0; $p < $partCount; $p += 2) {
        $lineTexts[] = $parts[$p];
        $lineEnds[] = ($p + 1 < $partCount) ? $parts[$p + 1] : '';
    }

    $total = count($lineTexts);
    $out = '';
    $i = 0;
    $prevWasBlank = true;
    $prevDepth = 0;

    while ($i < $total) {
        $line = $lineTexts[$i];
        $cur = puock_split_blockquote_prefix($line);
        $curDepth = $cur['depth'];
        $curBody = $cur['body'];

        // 1. Markdown 围栏代码块（``` 或 ~~~，兼容普通行与任意层级引用块 > / > > 内）
        if (preg_match('/^[ \t]{0,3}(`{3,}|~{3,})([^\r\n]*)$/', $curBody, $fm)) {
            $fence = $fm[1];
            $fenceChar = $fence[0];
            $fenceLen = strlen($fence);
            $info = (string)$fm[2];
            // 反引号围栏 info 字符串不可含反引号（否则为单行反引号代码，留给行内保护处理）
            if (!($fenceChar === '`' && strpos($info, '`') !== false)) {
                $closePattern = '/^[ \t]{0,3}' . preg_quote($fenceChar, '/') . '{' . $fenceLen . ',}[ \t]*$/';
                $j = $i + 1;
                $endIdx = $total - 1;
                while ($j < $total) {
                    $next = puock_split_blockquote_prefix($lineTexts[$j]);
                    // 若原围栏在引用块内且下一行退出该引用层级，按 CommonMark 规范在上一行自动结束围栏
                    if ($curDepth > 0 && $next['depth'] < $curDepth) {
                        $endIdx = $j - 1;
                        break;
                    }
                    if ($next['depth'] === $curDepth && preg_match($closePattern, $next['body'])) {
                        $endIdx = $j;
                        break;
                    }
                    $j++;
                }
                $block = '';
                for ($k = $i; $k < $endIdx; $k++) {
                    $block .= $lineTexts[$k] . $lineEnds[$k];
                }
                $block .= $lineTexts[$endIdx];
                $out .= $store($block) . $lineEnds[$endIdx];
                $prevWasBlank = false;
                $prevDepth = $curDepth;
                $i = $endIdx + 1;
                continue;
            }
        }

        // 2. Markdown 四空格或 Tab 缩进代码块（须位于文档开头、空行后或新进入引用块首行，且首行非空）
        $canStartIndented = $prevWasBlank || ($curDepth !== $prevDepth);
        if ($canStartIndented && trim($curBody) !== '' && preg_match('/^(?: {4}|\t)/', $curBody)) {
            $lastIndented = $i;
            $j = $i + 1;
            while ($j < $total) {
                $next = puock_split_blockquote_prefix($lineTexts[$j]);
                if ($curDepth > 0 && $next['depth'] < $curDepth) {
                    break;
                }
                if ($next['depth'] !== $curDepth) {
                    break;
                }
                if (trim($next['body']) === '') {
                    $j++;
                    continue;
                }
                if (preg_match('/^(?: {4}|\t)/', $next['body'])) {
                    $lastIndented = $j;
                    $j++;
                    continue;
                }
                break;
            }
            $block = '';
            for ($k = $i; $k < $lastIndented; $k++) {
                $block .= $lineTexts[$k] . $lineEnds[$k];
            }
            $block .= $lineTexts[$lastIndented];
            $out .= $store($block) . $lineEnds[$lastIndented];
            $prevWasBlank = false;
            $prevDepth = $curDepth;
            $i = $lastIndented + 1;
            continue;
        }

        $out .= $line . $lineEnds[$i];
        $prevWasBlank = (trim($curBody) === '');
        $prevDepth = $curDepth;
        $i++;
    }

    return $out;
}

/**
 * 检查文本中是否存在与指定标签匹配的 Markdown 引用链接定义（如 `[ref]: https://...`）
 */
function puock_has_markdown_ref_definition(string $content, string $refLabel): bool
{
    $refLabel = trim($refLabel);
    if ($refLabel === '') {
        return false;
    }
    $pat = '/^[ \t]{0,3}\[' . preg_quote($refLabel, '/') . '\]:[ \t]*\S/im';
    return (bool)@preg_match($pat, $content);
}

/**
 * 判断 [tag] 令牌后是否紧跟真实的 Markdown 链接语法：
 * - 行内链接 `[login](/login)`、`[reply](https://...)`（排除 `(1)`、`[login](注)` 等非 URL 文本）
 * - 引用式链接 `[login][authlink]`（必须存在对应的 `[authlink]: url` 定义，排除 `[login][t-info]` / `[login_email][会员专享]`）
 * - 行首链接定义 `[login]: https://...`
 */
function puock_is_markdown_link_token(string $content, int $pos, int $endPos, string $attrs = '', string $tag = ''): bool
{
    $len = strlen($content);
    if ($endPos >= $len) {
        return false;
    }
    if (strpos($attrs, '=') !== false) {
        return false;
    }
    $nextChar = $content[$endPos];

    // 1. 行内链接：[login](/login) / [reply](https://example.com "title") / [login](#anchor)
    if ($nextChar === '(') {
        $tail = substr($content, $endPos, 1024);
        if (preg_match('/^\(\s*([^\r\n)]+?)\s*\)/', $tail, $lm)) {
            $destRaw = trim((string)$lm[1]);
            // 提取目标地址（去掉可选的 "title" / 'title'）
            if (preg_match('/^<([^>\r\n]+)>/', $destRaw, $dm)) {
                $dest = trim($dm[1]);
            } else {
                $dest = preg_split('/\s+/', $destRaw, 2)[0] ?? '';
            }
            // 仅将具备真实 URL / 路径 / 锚点特征的目标视为 Markdown 链接，拒绝 (1)、(说明) 等正文括号
            if ($dest !== '' && preg_match('/^(?:(?:https?:\/\/|\/\/|mailto:|tel:|\/|\.\.?\/|#|\?)\S*|[a-z0-9._~-]+\/[a-z0-9._~\/#?=&%-]*|[a-z0-9._~-]+\.[a-z]{2,}(?:[\/#?]\S*)?)$/i', $dest)) {
                return true;
            }
        }
        return false;
    }

    // 2. 引用式链接：[login][ref] 或 [login][]（必须确实存在对应的 [ref]: url 链接定义，且 ref 不是短代码）
    if ($nextChar === '[' && trim($attrs) === '') {
        $tail = substr($content, $endPos, 256);
        if (preg_match('/^\[([^\r\n\]]*)\]/', $tail, $rm)) {
            $refInner = trim((string)$rm[1]);
            $lookupLabel = ($refInner === '') ? $tag : $refInner;
            if (
                $lookupLabel !== ''
                && strpos($refInner, '=') === false
                && !preg_match('/^\/?(?:reply|login|login_email|password|btn-[a-z0-9_-]+|t-[a-z0-9_-]+|videos?|music|download|dltable|collapse|article|github|pre|success|primary|danger|warning|info|dark)(?:$|[\s=])/i', $refInner)
                && puock_has_markdown_ref_definition($content, $lookupLabel)
            ) {
                return true;
            }
        }
        return false;
    }

    // 3. 链接引用定义（行首）：[login]: https://example.com
    if ($nextChar === ':' && trim($attrs) === '') {
        $before = substr($content, 0, $pos);
        $nlPos = strrpos($before, "\n");
        $prefix = $nlPos === false ? $before : substr($before, $nlPos + 1);
        if (preg_match('/^[ \t]{0,3}$/', $prefix) && preg_match('/^:[ \t]*\S/', substr($content, $endPos, 64))) {
            return true;
        }
    }

    return false;
}

/**
 * 预先判定一批同类短代码令牌中哪些开标签属于需要跳过的 Markdown 链接：
 * 核心原则：若某候选开标签在后续存在未被其它普通开标签消耗的匹配闭合标签 [/tag]，则优先按隐藏短代码解析！
 * 仅当不存在可匹配的闭合标签时，才按 Markdown 链接放行。
 */
function puock_classify_markdown_link_tokens(string $protected, array $matches): array
{
    $skipIndices = [];
    $byTag = [];
    foreach ($matches as $idx => $m) {
        $full = (string)$m[0][0];
        $pos = (int)$m[0][1];
        $endPos = $pos + strlen($full);
        $isClose = ($m[1][0] === '/');
        $tag = strtolower((string)$m[2][0]);
        $attrs = (string)$m[3][0];
        $byTag[$tag][] = [
            'idx'     => $idx,
            'isClose' => $isClose,
            'isLink'  => !$isClose && puock_is_markdown_link_token($protected, $pos, $endPos, $attrs, $tag),
        ];
    }

    foreach ($byTag as $tag => $list) {
        // 先用普通（非链接形态）开标签配对闭合标签；剩余未被消耗的闭合标签则逆序优先配给疑似链接的开标签
        $normalStack = [];
        $candidateStack = [];
        foreach ($list as $item) {
            if (!$item['isClose']) {
                if ($item['isLink']) {
                    $candidateStack[] = $item['idx'];
                } else {
                    $normalStack[] = $item['idx'];
                }
            } else {
                if (!empty($normalStack)) {
                    array_pop($normalStack);
                } elseif (!empty($candidateStack)) {
                    // 存在可匹配的闭合标签 [/tag]，因此该开标签按真实隐藏短代码处理（不跳过）
                    array_pop($candidateStack);
                }
            }
        }
        // 仍留在 $candidateStack 中的令牌没有任何匹配闭合标签，确认为普通 Markdown 链接
        foreach ($candidateStack as $linkIdx) {
            $skipIndices[$linkIdx] = true;
        }
    }

    return $skipIndices;
}

/**
 * 快速检测文本中（排除代码示例与 Markdown 链接后）是否包含真实隐藏短代码
 */
function puock_contains_hidden_shortcode(string $content): bool
{
    if ($content === '' || stripos($content, '[') === false) {
        return false;
    }
    $placeholders = [];
    $protected = puock_protect_code_regions($content, $placeholders);
    $tokenPattern = '/\[(\/?)(reply|login_email|login|password)(?=[\s\]])([^\]]*)\]/i';
    if (!@preg_match_all($tokenPattern, $protected, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        return false;
    }
    $skipLinkIndices = puock_classify_markdown_link_tokens($protected, $matches);
    foreach ($matches as $idx => $m) {
        if ($m[1][0] === '/') {
            continue;
        }
        if (empty($skipLinkIndices[$idx])) {
            return true;
        }
    }
    return false;
}

/**
 * 统一保护所有代码示例区域（HTML <pre>/<code>、Markdown 多行围栏与四空格缩进代码块、[pre] 短代码、Markdown 行内反引号代码），
 * 防止代码示例中的 [login] / [/password] 等字面量干扰真实隐藏短代码解析。
 */
function puock_protect_code_regions(string $content, array &$placeholders): string
{
    $placeholders = [];
    if ($content === '') {
        return $content;
    }

    $tokenPrefix = '<!--PUOCK_CODE_' . substr(md5(uniqid('', true)), 0, 10) . '_';
    $store = static function (string $raw) use (&$placeholders, $tokenPrefix): string {
        $key = $tokenPrefix . count($placeholders) . '-->';
        $placeholders[$key] = $raw;
        return $key;
    };

    // 1. HTML <pre>...</pre> 与 <code>...</code>
    $content = puock_safe_preg_replace_callback('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', static function ($m) use ($store) {
        return $store($m[0]);
    }, $content);
    $content = puock_safe_preg_replace_callback('/<code\b[^>]*>[\s\S]*?<\/code>/i', static function ($m) use ($store) {
        return $store($m[0]);
    }, $content);

    // 2. [pre]...[/pre] 短代码
    $content = puock_safe_preg_replace_callback('/\[pre\][\s\S]*?\[\/pre\]/i', static function ($m) use ($store) {
        return $store($m[0]);
    }, $content);

    // 3. Markdown 多行围栏代码块（``` / ~~~）与四空格/Tab 缩进代码块（线性扫描，未闭合保护至 \z）
    $content = puock_protect_fenced_and_indented_code_blocks($content, $store);

    // 4. Markdown 行内反引号代码 `...` / ``...`` / ```...```
    $content = puock_protect_inline_backticks($content, $store);

    return $content;
}

/**
 * 还原被保护的代码示例区域（仅还原仍在输出中的占位符，被拦截隐藏块内的代码占位符自然随隐藏块丢弃）
 */
function puock_restore_code_regions(string $content, array $placeholders): string
{
    if (empty($placeholders) || $content === '') {
        return $content;
    }
    $reversed = array_reverse($placeholders, true);
    return str_replace(array_keys($reversed), array_values($reversed), $content);
}

/**
 * 统一 O(N) 栈式隐藏短代码解析器：
 * - 支持 [reply]、[login]、[login_email]、[password]
 * - 自动保护 HTML <pre>/<code>、Markdown 围栏代码块、[pre] 与行内反引号代码，代码示例不会误开/误闭隐藏块
 * - 正确处理同名嵌套（如 [login]a [login]b[/login] c[/login]）与跨标签嵌套，杜绝外层尾段泄露
 * - 未闭合的隐藏短代码按 fail-closed 原则覆盖至文本末尾，杜绝明文口令与隐藏正文泄露
 * - 线性扫描无回溯，对超长文章零 PCRE JIT 栈溢出风险
 */
function puock_replace_hidden_blocks(string $content, callable $handler): string
{
    if ($content === '' || stripos($content, '[') === false) {
        return $content;
    }

    $codePlaceholders = [];
    $protected = puock_protect_code_regions($content, $codePlaceholders);

    $tokenPattern = '/\[(\/?)(reply|login_email|login|password)(?=[\s\]])([^\]]*)\]/i';
    if (!@preg_match_all($tokenPattern, $protected, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        return $content;
    }

    $out = '';
    $cursor = 0;
    $stack = [];
    $len = strlen($protected);
    $skipLinkIndices = puock_classify_markdown_link_tokens($protected, $matches);

    foreach ($matches as $idx => $m) {
        $full = (string)$m[0][0];
        $pos = (int)$m[0][1];
        $endPos = $pos + strlen($full);
        $isClose = ($m[1][0] === '/');
        $tag = strtolower((string)$m[2][0]);
        $attrs = (string)$m[3][0];

        if (!$isClose) {
            // 仅排除无匹配闭合标签且符合真实 Markdown 链接语法的令牌（如 [login](/login)、[login][ref]）
            if (!empty($skipLinkIndices[$idx])) {
                continue;
            }
            $stack[] = [
                'tag'        => $tag,
                'attrs'      => $attrs,
                'openStart'  => $pos,
                'innerStart' => $endPos,
            ];
            continue;
        }

        // 查找栈中最近的同名起始标签
        $matchIdx = -1;
        for ($i = count($stack) - 1; $i >= 0; $i--) {
            if ($stack[$i]['tag'] === $tag) {
                $matchIdx = $i;
                break;
            }
        }

        if ($matchIdx < 0) {
            // 栈外残留孤立闭合标签直接剥离
            if (empty($stack)) {
                $out .= substr($protected, $cursor, $pos - $cursor);
                $cursor = $endPos;
            }
            continue;
        }

        if ($matchIdx === 0) {
            $open = $stack[0];
            $stack = [];
            $spanStart = $open['openStart'];
            $spanEnd = $endPos;
            $innerProtected = substr($protected, $open['innerStart'], $pos - $open['innerStart']);
            $innerRestored = puock_restore_code_regions($innerProtected, $codePlaceholders);
            puock_expand_wrapping_paragraph($protected, $cursor, $spanStart, $spanEnd);
            $out .= substr($protected, $cursor, $spanStart - $cursor);
            $out .= (string)$handler($open['tag'], $open['attrs'], $innerRestored, false);
            $cursor = $spanEnd;
        } else {
            // 闭合内层嵌套块，继续等待外层块闭合
            array_splice($stack, $matchIdx);
        }
    }

    // 未闭合隐藏短代码：fail-closed，从最外层未闭合起始标签直至正文末尾整体按隐藏块处理
    if (!empty($stack)) {
        $open = $stack[0];
        $spanStart = $open['openStart'];
        $spanEnd = $len;
        $innerProtected = substr($protected, $open['innerStart']);
        $innerRestored = puock_restore_code_regions($innerProtected, $codePlaceholders);
        $out .= substr($protected, $cursor, $spanStart - $cursor);
        $out .= (string)$handler($open['tag'], $open['attrs'], $innerRestored, true);
        $cursor = $spanEnd;
    }

    if ($cursor < $len) {
        $out .= substr($protected, $cursor);
    }

    return puock_restore_code_regions($out, $codePlaceholders);
}

/**
 * 线性 O(N) 分段解析成对/自闭合媒体与组件短代码（如 [music]、[video]/[videos]、[github]）：
 * - 绝不使用 ((?:(?!...)[\s\S])*?) 等易触发 PCRE JIT 栈溢出的回溯正则
 * - 当自闭合 [video url="..."] 与后文成对 [video]...[/video] 混用时，完整保留中间正文
 * - 当同一短代码同时填写 url 属性与正文并配有闭合标签 [video url="..."]说明[/video] 时，完整消费闭合标签不留残余
 */
function puock_replace_paired_or_selfclose_shortcodes(string $content, array $tagNames, callable $renderer, bool $allowSelfCloseWithAttrs = true): string
{
    if ($content === '' || stripos($content, '[') === false || empty($tagNames)) {
        return $content;
    }

    $tagGroup = implode('|', array_map(static function ($t) {
        return preg_quote((string)$t, '/');
    }, $tagNames));
    $tokenPattern = '/\[(\/?)(' . $tagGroup . ')(?=[\s\/\]])([^\]]*?)\]/i';
    if (!@preg_match_all($tokenPattern, $content, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
        return $content;
    }

    $skipMediaLinks = puock_classify_markdown_link_tokens($content, $matches);
    $tokens = [];
    foreach ($matches as $idx => $m) {
        $full = (string)$m[0][0];
        $start = (int)$m[0][1];
        $end = $start + strlen($full);
        $isClose = ($m[1][0] === '/');
        $rawTail = (string)$m[3][0];
        if (!$isClose && !empty($skipMediaLinks[$idx])) {
            continue;
        }
        $tag = strtolower((string)$m[2][0]);
        $explicitSelfClose = !$isClose && (bool)preg_match('/\/\s*$/', $rawTail);
        $attrsStr = $explicitSelfClose ? (string)preg_replace('/\/\s*$/', '', $rawTail) : $rawTail;
        $tokens[] = [
            'full'              => $full,
            'start'             => $start,
            'end'               => $end,
            'isClose'           => $isClose,
            'tag'               => $tag,
            'attrsStr'          => $attrsStr,
            'explicitSelfClose' => $explicitSelfClose,
        ];
    }

    $out = '';
    $cursor = 0;
    $count = count($tokens);
    $i = 0;

    while ($i < $count) {
        $tok = $tokens[$i];
        if ($tok['isClose']) {
            $i++;
            continue;
        }

        // 显式自闭合 [tag ... /]
        if ($tok['explicitSelfClose']) {
            if ($allowSelfCloseWithAttrs) {
                $spanStart = $tok['start'];
                $spanEnd = $tok['end'];
                puock_expand_wrapping_paragraph($content, $cursor, $spanStart, $spanEnd);
                $out .= substr($content, $cursor, $spanStart - $cursor);
                $out .= (string)$renderer($tok['tag'], $tok['attrsStr'], '', $tok['full']);
                $cursor = $spanEnd;
            }
            $i++;
            continue;
        }

        // 若紧邻的下一个同类短代码令牌是匹配的闭合标签，则成对消费（同时避免残留 [/video] / [/music]）
        $next = ($i + 1 < $count) ? $tokens[$i + 1] : null;
        if ($next !== null && $next['isClose'] && $next['tag'] === $tok['tag']) {
            $spanStart = $tok['start'];
            $spanEnd = $next['end'];
            $inner = substr($content, $tok['end'], $next['start'] - $tok['end']);
            $fullSpan = substr($content, $spanStart, $spanEnd - $spanStart);
            puock_expand_wrapping_paragraph($content, $cursor, $spanStart, $spanEnd);
            $out .= substr($content, $cursor, $spanStart - $cursor);
            $out .= (string)$renderer($tok['tag'], $tok['attrsStr'], $inner, $fullSpan);
            $cursor = $spanEnd;
            $i += 2;
            continue;
        }

        // 无紧邻闭合标签：若允许属性自闭合且带有属性，则按自闭合渲染并保留后续正文
        if ($allowSelfCloseWithAttrs && trim($tok['attrsStr']) !== '') {
            $spanStart = $tok['start'];
            $spanEnd = $tok['end'];
            puock_expand_wrapping_paragraph($content, $cursor, $spanStart, $spanEnd);
            $out .= substr($content, $cursor, $spanStart - $cursor);
            $out .= (string)$renderer($tok['tag'], $tok['attrsStr'], '', $tok['full']);
            $cursor = $spanEnd;
        }

        $i++;
    }

    if ($cursor < strlen($content)) {
        $out .= substr($content, $cursor);
    }

    return $out;
}

/**
 * 剥离回复/登录/邮箱/密码可见等隐藏短代码（用于摘要/meta描述/RSS/封面/海报等公开场景）
 * @param string $content
 * @param string $replacement
 * @param bool $preserveMore 若为 true 且被剥离的隐藏块包含 <!--more-->，则保留截断标记以维持摘要截断语义
 */
function puock_strip_hidden_shortcodes($content, string $replacement = '', bool $preserveMore = false)
{
    return puock_replace_hidden_blocks((string)$content, static function (string $tag, string $attrs, string $inner) use ($replacement, $preserveMore) {
        if ($preserveMore && stripos($inner, '<!--more-->') !== false) {
            return $replacement . "\n\n<!--more-->\n\n";
        }
        return $replacement;
    });
}

/**
 * 剥离前置解析生成的锁定提示块（用于字数统计与分享海报摘要，避免混入锁提示文案）
 */
function puock_strip_locked_notice_html(string $html): string
{
    if ($html === '' || strpos($html, '<!--PUOCK_LOCKED_START-->') === false) {
        return $html;
    }
    return puock_safe_preg_replace('/<!--PUOCK_LOCKED_START-->[\s\S]*?<!--PUOCK_LOCKED_END-->/', '', $html);
}

/**
 * 向后兼容别名：剥离回复/隐藏可见短代码
 */
function puock_strip_reply_shortcode($content)
{
    return puock_strip_hidden_shortcodes($content);
}

/**
 * 清理短代码 class 属性，仅允许安全的 HTML class 字符
 */
function puock_sc_safe_class($classes): string
{
    $out = [];
    foreach (preg_split('/\s+/', trim((string)$classes), -1, PREG_SPLIT_NO_EMPTY) as $cls) {
        $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $cls);
        if ($clean !== '') {
            $out[] = $clean;
        }
    }
    return implode(' ', $out);
}

/**
 * 校验下载/媒体/按钮链接安全性（仅允许 http/https、协议相对 // 或单斜杠站内路径，拒绝反斜杠与控制字符）
 */
function puock_is_safe_download_url($url)
{
    $url = trim((string)$url);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F\s\\\\]/', $url)) {
        return false;
    }
    if (preg_match('#^//[a-z0-9.-]+(?::\d+)?(?:/|$)#i', $url)) {
        return true;
    }
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
        $parts = @parse_url($url);
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        return in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    // 站内相对路径仅允许以单斜杠 /、./、../ 或 # 开头
    return (bool)preg_match('~^(?:/(?!/)|\.\.?/|#)~', $url);
}

/**
 * 渲染下载卡片 HTML
 */
function puock_render_download_shortcode($file, $size, $bodyHtml)
{
    $downTips = trim((string)(Helper::options()->down_tips ?? ''));
    if ($downTips === '') {
        $downTips = '本站部分资源来自于网络收集，若侵犯了你的隐私或版权，请及时联系我们删除有关信息。';
    }
    $bodyTrim = trim((string)$bodyHtml);
    if (preg_match('/<a\s+[^>]*href=/i', $bodyTrim)) {
        $downloadHtml = class_exists('Typecho_Common') && method_exists('Typecho_Common', 'removeXSS')
            ? Typecho_Common::removeXSS($bodyTrim)
            : $bodyTrim;
    } else {
        $url = ContentFilter::extractUrlPublic($bodyTrim);
        $safeUrl = puock_is_safe_download_url($url) ? $url : '#';
        $downloadHtml = '<a href="' . htmlspecialchars($safeUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer nofollow">点此下载</a>';
    }

    return '<div class="p-block p-down-box">'
        . '<div class="mb15"><i class="fa fa-file-zipper"></i>&nbsp;<span> 文件名称：' . htmlspecialchars((string)$file, ENT_QUOTES, 'UTF-8') . '</span></div>'
        . '<div class="mb15"><i class="fa fa-download"></i>&nbsp;<span> 文件大小：' . htmlspecialchars((string)$size, ENT_QUOTES, 'UTF-8') . '</span></div>'
        . '<div class="mb15"><i class="fa-regular fa-bell"></i>&nbsp;<span> 下载声明：' . htmlspecialchars($downTips, ENT_QUOTES, 'UTF-8') . '</span></div>'
        . '<div><i class="fa fa-link"></i><span> 下载地址：' . $downloadHtml . ' </span></div></div>';
}

function puock_reply_cookie_secret()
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
    return hash('sha256', 'puock-reply|' . $secret);
}

function puock_pass_cookie_secret(): string
{
    return hash('sha256', 'puock-pass|' . puock_reply_cookie_secret());
}

/**
 * [password] 短代码防暴力破解限流存储路径（按客户端 IP + cid 隔离）
 */
function puock_pass_rate_limit_file(int $cid): string
{
    $baseDir = function_exists('puock_timthumb_cache_dir')
        ? puock_timthumb_cache_dir()
        : rtrim((string)sys_get_temp_dir(), '/\\');
    $rlDir = $baseDir . DIRECTORY_SEPARATOR . 'puock-pass-rl';
    if (!is_dir($rlDir)) {
        @mkdir($rlDir, 0750, true);
    }
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $key = hash_hmac('sha256', $ip . '|' . $cid, puock_pass_cookie_secret());
    return $rlDir . DIRECTORY_SEPARATOR . $key . '.json';
}

function puock_pass_rate_limit_get_wait(int $cid): int
{
    if ($cid <= 0) {
        return 0;
    }
    $file = puock_pass_rate_limit_file($cid);
    if (!is_file($file)) {
        return 0;
    }
    $raw = @file_get_contents($file);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return 0;
    }
    $lockUntil = (int)($data['lock_until'] ?? 0);
    $now = time();
    if ($lockUntil > $now) {
        return $lockUntil - $now;
    }
    return 0;
}

function puock_pass_rate_limit_record_failure(int $cid): int
{
    if ($cid <= 0) {
        return 0;
    }
    $file = puock_pass_rate_limit_file($cid);
    $now = time();
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return 0;
    }
    $wait = 0;
    if (@flock($fh, LOCK_EX)) {
        $raw = stream_get_contents($fh);
        $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($data) || ($now - (int)($data['first_at'] ?? 0)) > 600) {
            $data = ['count' => 0, 'first_at' => $now, 'lock_until' => 0];
        }
        $data['count'] = (int)($data['count'] ?? 0) + 1;
        if ($data['count'] >= 5) {
            $data['lock_until'] = $now + 600;
            $data['count'] = 0;
            $wait = 600;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string)json_encode($data));
        fflush($fh);
        @flock($fh, LOCK_UN);
    }
    fclose($fh);
    return $wait;
}

function puock_pass_rate_limit_clear(int $cid): void
{
    if ($cid <= 0) {
        return;
    }
    $file = puock_pass_rate_limit_file($cid);
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * 在 themeInit 阶段记录用户提交的 [password] 短代码口令到签名 Cookie（强制 POST + CSRF + 限流）
 */
function puock_capture_password_shortcode_submit($archive): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    $submitted = null;
    if (isset($_POST['pk_sc_pass']) && is_string($_POST['pk_sc_pass'])) {
        $submitted = trim($_POST['pk_sc_pass']);
    } elseif (isset($_POST['pass']) && is_string($_POST['pass'])) {
        $submitted = trim($_POST['pass']);
    }
    if ($submitted === null || $submitted === '') {
        return;
    }

    $cid = (is_object($archive) && isset($archive->cid)) ? (int)$archive->cid : 0;
    if ($cid <= 0) {
        return;
    }

    $GLOBALS['puock_submitted_pass_block'] = isset($_POST['pk_sc_block']) ? (int)$_POST['pk_sc_block'] : 0;

    // CSRF 令牌校验
    $token = isset($_POST['pk_sc_pass_token']) ? (string)$_POST['pk_sc_pass_token'] : '';
    try {
        $security = Typecho_Widget::widget('Widget_Security');
        $expectedToken = $security->getToken('puock_sc_pass_' . $cid);
        if ($token === '' || !hash_equals($expectedToken, $token)) {
            $GLOBALS['puock_pass_error_msg'] = '验证请求已过期，请刷新页面后重试';
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    // 防爆破限流检查
    $waitSec = puock_pass_rate_limit_get_wait($cid);
    if ($waitSec > 0) {
        $waitMin = max(1, (int)ceil($waitSec / 60));
        $GLOBALS['puock_pass_error_msg'] = '密码尝试错误次数过多，请 ' . $waitMin . ' 分钟后再试';
        return;
    }

    $GLOBALS['puock_submitted_pass'] = $submitted;

    $passHash = substr(hash('sha256', $submitted), 0, 16);
    $sig = substr(hash_hmac('sha256', $cid . '|' . $passHash, puock_pass_cookie_secret()), 0, 24);
    $newToken = $cid . ':' . $passHash . ':' . $sig;

    $raw = isset($_COOKIE['puock_pass_tokens']) ? (string)$_COOKIE['puock_pass_tokens'] : '';
    $tokens = $raw !== '' ? array_filter(explode(',', $raw)) : [];
    $filtered = [];
    foreach ($tokens as $item) {
        if ($item !== $newToken) {
            $filtered[] = $item;
        }
    }
    $filtered[] = $newToken;
    if (count($filtered) > 30) {
        $filtered = array_slice($filtered, -30);
    }
    $value = implode(',', $filtered);
    $_COOKIE['puock_pass_tokens'] = $value;
    if (!headers_sent()) {
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
        @setcookie('puock_pass_tokens', $value, [
            'expires'  => time() + 86400 * 7,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $isHttps,
        ]);
    }
}

function puock_has_valid_pass_cookie(int $cid, string $expectedPass): bool
{
    if ($cid <= 0 || $expectedPass === '') {
        return false;
    }
    $raw = isset($_COOKIE['puock_pass_tokens']) ? (string)$_COOKIE['puock_pass_tokens'] : '';
    if ($raw === '') {
        return false;
    }
    $secret = puock_pass_cookie_secret();
    $wantHash = substr(hash('sha256', $expectedPass), 0, 16);
    foreach (explode(',', $raw) as $token) {
        $parts = explode(':', trim($token), 3);
        if (count($parts) !== 3) {
            continue;
        }
        [$tCid, $tHash, $tSig] = $parts;
        if (!ctype_digit($tCid) || !preg_match('/^[0-9a-f]{16}$/', $tHash) || !preg_match('/^[0-9a-f]{24}$/', $tSig)) {
            continue;
        }
        if ((int)$tCid !== $cid) {
            continue;
        }
        $expectedSig = substr(hash_hmac('sha256', (int)$tCid . '|' . $tHash, $secret), 0, 24);
        if (hash_equals($expectedSig, $tSig) && hash_equals($wantHash, $tHash)) {
            return true;
        }
    }
    return false;
}

function puock_issue_reply_cookie($cid, $coid)
{
    $cid = (int)$cid;
    $coid = (int)$coid;
    if ($cid <= 0 || $coid <= 0) {
        return;
    }
    $secret = puock_reply_cookie_secret();
    $sig = substr(hash_hmac('sha256', $cid . '|' . $coid, $secret), 0, 24);
    $newToken = $cid . ':' . $coid . ':' . $sig;

    $raw = isset($_COOKIE['puock_reply_tokens']) ? (string)$_COOKIE['puock_reply_tokens'] : '';
    $tokens = $raw !== '' ? array_filter(explode(',', $raw)) : [];
    $filtered = [];
    foreach ($tokens as $item) {
        if (!str_starts_with($item, $cid . ':')) {
            $filtered[] = $item;
        }
    }
    $filtered[] = $newToken;
    if (count($filtered) > 20) {
        $filtered = array_slice($filtered, -20);
    }
    $value = implode(',', $filtered);
    $_COOKIE['puock_reply_tokens'] = $value;
    if (!headers_sent()) {
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
        @setcookie('puock_reply_tokens', $value, [
            'expires' => time() + 86400 * 30,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
    }
}

function puock_on_finish_comment($commentWidget)
{
    if (!is_object($commentWidget)) {
        return;
    }
    $cid = (int)($commentWidget->cid ?? 0);
    $coid = (int)($commentWidget->coid ?? 0);
    if ($cid > 0 && $coid > 0) {
        puock_issue_reply_cookie($cid, $coid);
    }
}

function puock_can_view_reply($widget)
{
    $isArchive = (class_exists('Widget_Archive') && $widget instanceof Widget_Archive)
        || (class_exists('\Typecho\Widget\Archive') && $widget instanceof \Typecho\Widget\Archive);

    if (!$isArchive || !method_exists($widget, 'is') || !$widget->is('single')) {
        return false;
    }

    $cid = isset($widget->cid) ? (int)$widget->cid : 0;
    if ($cid <= 0) {
        return false;
    }

    $user = \Typecho\Widget::widget('Widget_User');
    $db = Typecho_Db::get();

    if (puock_user_has_login($user)) {
        if (method_exists($user, 'pass') && $user->pass('editor', true)) {
            return true;
        }
        $uid = (int)($user->uid ?? 0);
        if ($uid > 0 && isset($widget->authorId) && (int)$widget->authorId === $uid) {
            return true;
        }
        $mail = trim((string)($user->mail ?? ''));
        // 仅当当前邮箱已完成所有权验证时才允许按 mail 匹配访客评论，防止登录用户改绑他人邮箱绕过 [reply]
        $mailVerified = $uid > 0 && $mail !== '' && puock_is_user_email_verified($uid, $mail);
        $query = $db->select('coid')->from('table.comments')
            ->where('cid = ?', $cid)
            ->where('status = ?', 'approved');
        if ($uid > 0 && $mailVerified) {
            $query->where('(authorId = ? OR mail = ?)', $uid, $mail);
        } elseif ($uid > 0) {
            $query->where('authorId = ?', $uid);
        } else {
            $query = null;
        }
        if ($query !== null && $db->fetchRow($query->limit(1))) {
            return true;
        }
    }

    $rawCookie = isset($_COOKIE['puock_reply_tokens']) ? (string)$_COOKIE['puock_reply_tokens'] : '';
    if ($rawCookie === '') {
        return false;
    }

    $secret = puock_reply_cookie_secret();
    foreach (explode(',', $rawCookie) as $token) {
        $parts = explode(':', trim($token), 3);
        if (count($parts) !== 3) {
            continue;
        }
        [$tCid, $tCoid, $tSig] = $parts;
        if (!ctype_digit($tCid) || !ctype_digit($tCoid) || !preg_match('/^[0-9a-f]{24}$/', $tSig)) {
            continue;
        }
        if ((int)$tCid !== $cid) {
            continue;
        }
        $expected = substr(hash_hmac('sha256', (int)$tCid . '|' . (int)$tCoid, $secret), 0, 24);
        if (!hash_equals($expected, $tSig)) {
            continue;
        }
        $approved = $db->fetchRow(
            $db->select('coid')
                ->from('table.comments')
                ->where('coid = ?', (int)$tCoid)
                ->where('cid = ?', $cid)
                ->where('status = ?', 'approved')
                ->limit(1)
        );
        if ($approved) {
            return true;
        }
    }

    return false;
}

/**
 * 安全判断 Typecho Widget_User 登录状态（Typecho 中 $user->hasLogin 为 private 属性，必须调用 hasLogin() 方法）
 */
function puock_user_has_login($user): bool
{
    if (!is_object($user)) {
        return false;
    }
    if (method_exists($user, 'hasLogin')) {
        return (bool)$user->hasLogin();
    }
    return !empty($user->hasLogin);
}

/**
 * 判断当前访客是否为已登录用户
 */
function puock_can_view_login(): bool
{
    try {
        $user = \Typecho\Widget::widget('Widget_User');
        return puock_user_has_login($user);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * 读取/写入/删除 Typecho 原生 table.options 中的用户级键值对（name <= 32 字节）
 */
function puock_get_user_option(int $uid, string $name): ?string
{
    if ($uid <= 0 || $name === '') {
        return null;
    }
    try {
        $db = Typecho_Db::get();
        $row = $db->fetchRow(
            $db->select('value')
                ->from('table.options')
                ->where('name = ?', $name)
                ->where('user = ?', $uid)
                ->limit(1)
        );
        return (is_array($row) && array_key_exists('value', $row)) ? (string)$row['value'] : null;
    } catch (Throwable $e) {
        return null;
    }
}

function puock_set_user_option(int $uid, string $name, string $value): bool
{
    if ($uid <= 0 || $name === '') {
        return false;
    }
    try {
        $db = Typecho_Db::get();
        $exists = $db->fetchRow(
            $db->select('name')
                ->from('table.options')
                ->where('name = ?', $name)
                ->where('user = ?', $uid)
                ->limit(1)
        );
        if ($exists) {
            $db->query(
                $db->update('table.options')
                    ->rows(['value' => $value])
                    ->where('name = ?', $name)
                    ->where('user = ?', $uid)
            );
        } else {
            $db->query(
                $db->insert('table.options')->rows([
                    'name'  => $name,
                    'user'  => $uid,
                    'value' => $value,
                ])
            );
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function puock_delete_user_option(int $uid, string $name): void
{
    if ($uid <= 0 || $name === '') {
        return;
    }
    try {
        $db = Typecho_Db::get();
        $db->query(
            $db->delete('table.options')
                ->where('name = ?', $name)
                ->where('user = ?', $uid)
        );
    } catch (Throwable $e) {
    }
}

function puock_is_valid_non_placeholder_email(string $mail): bool
{
    $mail = strtolower(trim($mail));
    if ($mail === '' || filter_var($mail, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }
    if (str_ends_with($mail, '@null.com') || str_ends_with($mail, '@no-email.local') || str_ends_with($mail, '.invalid')) {
        return false;
    }
    return true;
}

function puock_mask_email_for_display(string $mail): string
{
    $mail = trim($mail);
    $at = strpos($mail, '@');
    if ($at === false || $at === 0) {
        return $mail;
    }
    $local = substr($mail, 0, $at);
    $domain = substr($mail, $at);
    $keep = strlen($local) <= 2 ? 1 : 2;
    return substr($local, 0, $keep) . '***' . $domain;
}

/**
 * 校验用户当前邮箱是否已完成所有权验证（修改个人资料邮箱后自动失效，需重新验证）
 */
function puock_is_user_email_verified(int $uid, string $mail): bool
{
    $mailNorm = strtolower(trim($mail));
    if ($uid <= 0 || !puock_is_valid_non_placeholder_email($mailNorm)) {
        return false;
    }
    $stored = puock_get_user_option($uid, 'puock_email_verified');
    if ($stored === null || $stored === '') {
        return false;
    }
    return hash_equals(strtolower(trim($stored)), $mailNorm);
}

/**
 * 将指定用户的当前邮箱标记为已完成所有权验证
 */
function puock_mark_user_email_verified(int $uid, string $mail): bool
{
    $mailNorm = strtolower(trim($mail));
    if ($uid <= 0 || !puock_is_valid_non_placeholder_email($mailNorm)) {
        return false;
    }
    return puock_set_user_option($uid, 'puock_email_verified', $mailNorm);
}

/**
 * 检查是否有第三方插件接管了 Puock_Shortcode::verifyLoginEmail 邮箱验证判定
 * 安全原则：一旦第三方插件已接管该钩子，若插件执行抛出异常必须 fail-closed（保持 $plugged=true 并返回 false），
 * 绝不回退到内置验证记录。
 */
function puock_eval_login_email_plugin($user, string $mail, bool &$plugged): bool
{
    $plugged = false;
    if (!class_exists('Typecho_Plugin')) {
        return false;
    }

    // 预先检测是否已注册第三方插件句柄，确保即使回调抛异常也能准确识别接管状态
    $hasRegisteredHook = false;
    try {
        $exported = Typecho_Plugin::export();
        if (is_array($exported) && !empty($exported['handles']['Puock_Shortcode:verifyLoginEmail'])) {
            $hasRegisteredHook = true;
        }
    } catch (Throwable $e) {
    }

    try {
        $pluginRes = Typecho_Plugin::factory('Puock_Shortcode')->trigger($plugged)->verifyLoginEmail($user, $mail);
        if ($plugged || $hasRegisteredHook) {
            $plugged = true;
            return (bool)$pluginRes;
        }
    } catch (Throwable $e) {
        if ($plugged || $hasRegisteredHook) {
            $plugged = true;
        }
        return false;
    }
    return false;
}

/**
 * 在 themeInit 阶段捕获 [login_email] 邮箱验证码发送与验证提交
 */
function puock_capture_email_verify_submit($archive): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    $action = isset($_POST['pk_sc_email_action']) ? trim((string)$_POST['pk_sc_email_action']) : '';
    if (!in_array($action, ['send', 'verify'], true)) {
        return;
    }

    try {
        $user = \Typecho\Widget::widget('Widget_User');
    } catch (Throwable $e) {
        return;
    }
    if (!puock_user_has_login($user)) {
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '请先登录后再验证邮箱'];
        return;
    }

    $uid = (int)($user->uid ?? 0);
    $mail = strtolower(trim((string)($user->mail ?? '')));
    if ($uid <= 0 || !puock_is_valid_non_placeholder_email($mail)) {
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '当前账号未设置有效邮箱，请先在个人资料中填写有效邮箱'];
        return;
    }

    // 若第三方邮箱验证插件已接管判定，禁用内置验证码表单处理，避免出现“内置验证成功但仍被插件拦截”的冲突提示
    $pluginHandled = false;
    puock_eval_login_email_plugin($user, $mail, $pluginHandled);
    if ($pluginHandled) {
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'warning', 'msg' => '当前站点已由邮箱验证插件接管验证，请通过站点账户或插件流程完成邮箱验证'];
        return;
    }

    // CSRF 令牌校验
    $token = isset($_POST['pk_sc_email_token']) ? (string)$_POST['pk_sc_email_token'] : '';
    try {
        $security = Typecho_Widget::widget('Widget_Security');
        $expected = $security->getToken('puock_email_verify_' . $uid);
        if ($token === '' || !hash_equals($expected, $token)) {
            $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '验证请求已过期，请刷新页面重试'];
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    $now = time();
    $secret = hash('sha256', 'puock-email-verify|' . puock_reply_cookie_secret());

    if ($action === 'send') {
        $existingRaw = puock_get_user_option($uid, 'puock_email_challenge');
        if ($existingRaw !== null) {
            $existing = json_decode($existingRaw, true);
            if (is_array($existing) && ($existing['mail'] ?? '') === $mail && ($now - (int)($existing['sent_at'] ?? 0)) < 60) {
                $wait = 60 - ($now - (int)$existing['sent_at']);
                $GLOBALS['puock_email_verify_notice'] = ['type' => 'warning', 'msg' => '验证码发送过于频繁，请 ' . $wait . ' 秒后再试'];
                return;
            }
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $challenge = [
            'mail'     => $mail,
            'hash'     => hash_hmac('sha256', $uid . '|' . $mail . '|' . $code, $secret),
            'sent_at'  => $now,
            'expires'  => $now + 600,
            'attempts' => 0,
        ];
        if (!puock_set_user_option($uid, 'puock_email_challenge', json_encode($challenge, JSON_UNESCAPED_UNICODE))) {
            $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '验证码保存失败，请稍后重试或联系站长检查数据库权限'];
            return;
        }

        $sent = false;
        if (class_exists('Typecho_Plugin')) {
            try {
                $hookSent = Typecho_Plugin::factory('Puock_Shortcode')->trigger($plugged)->sendVerifyEmail($mail, $code, $user);
                if ($plugged) {
                    $sent = (bool)$hookSent;
                }
            } catch (Throwable $e) {
                $sent = false;
            }
        }
        if (!$sent && function_exists('mail')) {
            $siteTitle = trim((string)(Helper::options()->title ?? '站点'));
            $subject = '=?UTF-8?B?' . base64_encode('[' . $siteTitle . '] 邮箱所有权验证码') . '?=';
            $body = "您好，您正在 {$siteTitle} 验证邮箱所有权。\n\n您的 6 位验证码为：{$code}\n\n验证码 10 分钟内有效，如非本人操作请忽略本邮件。";
            $headers = "Content-Type: text/plain; charset=UTF-8\r\n";
            $sent = (bool)@mail($mail, $subject, $body, $headers);
        }

        if ($sent) {
            $GLOBALS['puock_email_verify_notice'] = ['type' => 'success', 'msg' => '验证码已发送至 ' . puock_mask_email_for_display($mail) . '，请在 10 分钟内输入验证'];
        } else {
            puock_delete_user_option($uid, 'puock_email_challenge');
            $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '验证邮件发送失败，请联系站长配置站点发信服务或邮箱验证插件'];
        }
        return;
    }

    // verify 流程
    $submittedCode = isset($_POST['pk_sc_email_code']) ? trim((string)$_POST['pk_sc_email_code']) : '';
    if (!preg_match('/^\d{6}$/', $submittedCode)) {
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '请输入 6 位数字验证码'];
        return;
    }

    $rawChallenge = puock_get_user_option($uid, 'puock_email_challenge');
    $challenge = is_string($rawChallenge) ? json_decode($rawChallenge, true) : null;
    if (!is_array($challenge) || ($challenge['mail'] ?? '') !== $mail) {
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '请先点击发送验证码至当前邮箱'];
        return;
    }
    if ((int)($challenge['expires'] ?? 0) < $now) {
        puock_delete_user_option($uid, 'puock_email_challenge');
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '验证码已过期，请重新发送'];
        return;
    }
    $attempts = (int)($challenge['attempts'] ?? 0);
    if ($attempts >= 5) {
        puock_delete_user_option($uid, 'puock_email_challenge');
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '错误次数过多，请重新发送验证码'];
        return;
    }

    $calcHash = hash_hmac('sha256', $uid . '|' . $mail . '|' . $submittedCode, $secret);
    if (!hash_equals((string)($challenge['hash'] ?? ''), $calcHash)) {
        $challenge['attempts'] = $attempts + 1;
        puock_set_user_option($uid, 'puock_email_challenge', json_encode($challenge, JSON_UNESCAPED_UNICODE));
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '验证码不正确，请核对后重试'];
        return;
    }

    // 校验通过：先确保已验证状态持久化成功，失败时不销毁验证码也不误报成功
    if (!puock_mark_user_email_verified($uid, $mail)) {
        $GLOBALS['puock_email_verify_notice'] = ['type' => 'danger', 'msg' => '邮箱验证状态保存失败，请稍后重试或联系站长检查数据库权限'];
        return;
    }
    puock_delete_user_option($uid, 'puock_email_challenge');
    $GLOBALS['puock_email_verify_notice'] = ['type' => 'success', 'msg' => '邮箱验证成功'];
}

/**
 * 判断当前访客是否已登录且已完成当前邮箱的所有权验证
 * - 管理员/编辑与文章作者豁免
 * - 普通用户须邮箱有效且通过站点邮箱验证插件钩子或主题内置验证码验证（修改邮箱后自动失效）
 */
function puock_can_view_login_email($widget = null): bool
{
    try {
        $user = \Typecho\Widget::widget('Widget_User');
        if (!puock_user_has_login($user)) {
            return false;
        }
        if (method_exists($user, 'pass') && $user->pass('editor', true)) {
            return true;
        }
        $uid = (int)($user->uid ?? 0);
        if ($uid > 0 && is_object($widget) && isset($widget->authorId) && (int)$widget->authorId === $uid) {
            return true;
        }
        $mail = strtolower(trim((string)($user->mail ?? '')));
        if (!puock_is_valid_non_placeholder_email($mail)) {
            return false;
        }
        // 允许第三方邮箱验证插件接入权威判定
        $plugged = false;
        $pluginRes = puock_eval_login_email_plugin($user, $mail, $plugged);
        if ($plugged) {
            return $pluginRes;
        }
        return puock_is_user_email_verified($uid, $mail);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * 判断当前访客是否可查看 [password] 短代码内容（仅接受经 themeInit CSRF/限流校验的 POST 口令或签名 Cookie）
 */
function puock_can_view_password($widget, string $expectedPass, int $blockIndex, bool &$isWrongAttempt): bool
{
    $isWrongAttempt = false;
    $user = \Typecho\Widget::widget('Widget_User');
    if (puock_user_has_login($user)) {
        if (method_exists($user, 'pass') && $user->pass('editor', true)) {
            return true;
        }
        $uid = (int)($user->uid ?? 0);
        if ($uid > 0 && is_object($widget) && isset($widget->authorId) && (int)$widget->authorId === $uid) {
            return true;
        }
    }

    $cid = (is_object($widget) && isset($widget->cid)) ? (int)$widget->cid : 0;

    $submitted = null;
    if (isset($GLOBALS['puock_submitted_pass']) && is_string($GLOBALS['puock_submitted_pass'])) {
        $submitted = $GLOBALS['puock_submitted_pass'];
    }

    if ($submitted !== null && $submitted !== '') {
        if ($expectedPass !== '' && hash_equals($expectedPass, $submitted)) {
            puock_pass_rate_limit_clear($cid);
            return true;
        }
        $submittedBlock = (int)($GLOBALS['puock_submitted_pass_block'] ?? 0);
        if ($submittedBlock === 0 || $submittedBlock === $blockIndex) {
            $isWrongAttempt = true;
            static $recordedFailKey = '';
            $reqKey = $cid . ':' . $blockIndex;
            if ($recordedFailKey !== $reqKey) {
                $recordedFailKey = $reqKey;
                $waitSec = puock_pass_rate_limit_record_failure($cid);
                if ($waitSec > 0) {
                    $GLOBALS['puock_pass_error_msg'] = '密码尝试错误次数过多，请 ' . max(1, (int)ceil($waitSec / 60)) . ' 分钟后再试';
                }
            }
        }
    }

    if ($cid > 0 && puock_has_valid_pass_cookie($cid, $expectedPass)) {
        return true;
    }

    return false;
}

/**
 * 防止站内搜索通过正文内容逐字探测 [reply]/[login]/[login_email]/[password] 隐藏内容及明文密码
 * 通过剥离隐藏短代码后再匹配关键词，跨 MySQL / SQLite / PostgreSQL 稳定生效且不影响公开正文搜索
 */
function puock_filter_search_hidden_shortcodes($archive, $select): void
{
    $db = Typecho_Db::get();
    $isEditor = false;
    try {
        $user = Typecho_Widget::widget('Widget_User');
        $isEditor = is_object($user) && $user->hasLogin() && method_exists($user, 'pass') && $user->pass('editor', true);
    } catch (Throwable $e) {
        $isEditor = false;
    }

    if ($isEditor || !is_object($archive) || !method_exists($archive, 'is') || !$archive->is('search')) {
        $db->fetchAll($select, [$archive, 'push']);
        return;
    }

    $keywords = method_exists($archive, 'getArchiveTitle') ? trim((string)$archive->getArchiveTitle()) : '';
    if ($keywords === '') {
        $db->fetchAll($select, [$archive, 'push']);
        return;
    }

    // 分批扫描轻量字段 (cid, title, text)，避免大量匹配文章一次性载入内存导致峰值内存暴涨
    $page = function_exists('puock_get_archive_current_page')
        ? puock_get_archive_current_page($archive)
        : (method_exists($archive, 'getCurrentPage') ? max(1, (int)$archive->getCurrentPage()) : 1);
    $pageSize = function_exists('puock_get_archive_page_size')
        ? puock_get_archive_page_size($archive)
        : max(1, (int)Helper::options()->pageSize);
    $pageStart = ($page - 1) * $pageSize;
    $pageEnd = $pageStart + $pageSize;

    $scanBase = clone $select;
    $scanBase->select('table.contents.cid', 'table.contents.title', 'table.contents.text');
    $scanBase->cleanAttribute('limit');
    $scanBase->cleanAttribute('offset');

    $terms = preg_split('/\s+/u', $keywords, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $batchSize = 50;
    $offset = 0;
    $matchedCount = 0;
    $pageCids = [];

    while (true) {
        $batchSelect = clone $scanBase;
        $batchSelect->limit($batchSize)->offset($offset);
        $batchRows = $db->fetchAll($batchSelect);
        if (empty($batchRows)) {
            break;
        }

        foreach ($batchRows as $row) {
            $cid = (int)($row['cid'] ?? 0);
            if ($cid <= 0) {
                continue;
            }
            $title = (string)($row['title'] ?? '');
            $rawText = (string)($row['text'] ?? '');
            $isPublicMatch = true;

            if (preg_match('/\[(reply|login|login_email|password)(?=[\s\]])/i', $rawText)) {
                $publicText = puock_strip_hidden_shortcodes($rawText);
                $titleMatched = true;
                $publicMatched = true;
                foreach ($terms as $term) {
                    if (mb_stripos($title, $term, 0, 'UTF-8') === false) {
                        $titleMatched = false;
                    }
                    if (mb_stripos($publicText, $term, 0, 'UTF-8') === false) {
                        $publicMatched = false;
                    }
                }
                $isPublicMatch = ($titleMatched || $publicMatched);
            }

            if ($isPublicMatch) {
                if ($matchedCount >= $pageStart && $matchedCount < $pageEnd) {
                    $pageCids[] = $cid;
                }
                $matchedCount++;
            }
        }

        $fetched = count($batchRows);
        unset($batchRows);
        if ($fetched < $batchSize) {
            break;
        }
        $offset += $batchSize;
    }

    if (method_exists($archive, 'setTotal')) {
        $archive->setTotal($matchedCount);
    }

    if (empty($pageCids)) {
        return;
    }

    // 仅回表查询当前页所需的少量完整文章记录，并按扫描顺序压入堆栈
    $fullRows = $db->fetchAll(
        $db->select()
            ->from('table.contents')
            ->where('table.contents.cid IN ?', $pageCids)
    );
    $rowsByCid = [];
    foreach ($fullRows as $fr) {
        $rowsByCid[(int)$fr['cid']] = $fr;
    }
    foreach ($pageCids as $pcid) {
        if (isset($rowsByCid[$pcid])) {
            $archive->push($rowsByCid[$pcid]);
        }
    }
}

/**
 * 短代码：文章引用卡片
 */
function get_article_info($atts)
{
    $default_atts = array('id' => '');
    $atts = array_merge($default_atts, $atts);
    $cid = isset($atts['id']) ? (int)$atts['id'] : 0;
    if ($cid <= 0) {
        return '请提供文章ID';
    }
    $db = Typecho_Db::get();
    $post = $db->fetchRow(
        $db->select()
            ->from('table.contents')
            ->where('cid = ?', $cid)
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->where('(password IS NULL OR password = ?)', '')
            ->limit(1)
    );
    if (!$post) {
        return '未找到文章';
    }

    if (function_exists('puock_enrich_post_rows_batch')) {
        $enriched = puock_enrich_post_rows_batch([$post]);
        if (!empty($enriched[0])) {
            $post = $enriched[0];
        }
    }

    if (!empty($post['puock_permalink'])) {
        $permalink = (string)$post['puock_permalink'];
    } elseif (function_exists('puock_build_post_permalink')) {
        $permalink = puock_build_post_permalink($post, (array)($post['puock_categories'] ?? []));
    } else {
        $options = Helper::options();
        $permalink = class_exists('\\Typecho\\Router')
            ? (string)\Typecho\Router::url('post', $post, $options->index)
            : (string)Typecho_Router::url('post', $post, $options->index);
    }

    if (!isset($post['fields']) && isset($post['puock_fields']) && is_object($post['puock_fields'])) {
        $post['fields'] = (array)$post['puock_fields'];
    }

    $title = isset($post['title']) ? htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8') : '无标题';
    $summary = get_article_summary($post);

    $output = '<blockquote class="article-quote">';
    $output .= '<div class="t-lg t-line-1">';
    $output .= '<a class="a-link" title="' . $title . '" href="' . htmlspecialchars((string)$permalink, ENT_QUOTES, 'UTF-8') . '" target="_blank">' . $title . '</a>';
    $output .= '</div>';
    $output .= '<div class="t-md c-sub text-2line">' . htmlspecialchars((string)$summary, ENT_QUOTES, 'UTF-8') . '</div>';
    $output .= '</blockquote>';

    return $output;
}

/**
 * 渲染 [video] / [videos] 短代码（兼容 Bilibili / YouTube / 优酷 + DPlayer + 原生 HTML5 video）
 */
function puock_render_video_shortcode(array $atts, string $inner = ''): string
{
    $rawUrl = trim((string)($atts['url'] ?? ($atts['href'] ?? '')));
    $url = $rawUrl !== '' ? ContentFilter::extractUrlPublic($rawUrl) : '';
    if ($url === '' && trim($inner) !== '') {
        $url = ContentFilter::extractUrlPublic($inner);
    }
    if ($url === '') {
        return '<div class="alert alert-warning alert-outline"><span class="c-sub fs14">视频警告：播放链接不能为空</span></div>';
    }

    $ssl = puock_parse_bool_flag($atts['ssl'] ?? '0', false);
    if (!preg_match('#^(?:https?:)?//#i', $url) && !str_starts_with($url, '/')) {
        $url = ($ssl ? 'https://' : 'http://') . $url;
    } elseif (str_starts_with($url, '//')) {
        $url = 'https:' . $url;
    }

    if (!puock_is_safe_download_url($url)) {
        return '<div class="alert alert-warning alert-outline"><span class="c-sub fs14">视频警告：播放链接格式无效</span></div>';
    }

    $autoplay = puock_parse_bool_flag($atts['autoplay'] ?? '0', false);
    $type = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($atts['type'] ?? 'auto')) ?: 'auto';
    $rawPic = trim((string)($atts['pic'] ?? ''));
    $pic = $rawPic !== '' ? ContentFilter::extractUrlPublic($rawPic) : '';
    if ($pic !== '' && !puock_is_safe_download_url($pic)) {
        $pic = '';
    }
    $extraClass = puock_sc_safe_class($atts['class'] ?? '');

    $parsedUrl = @parse_url($url);
    $host = strtolower((string)($parsedUrl['host'] ?? ''));
    $path = (string)($parsedUrl['path'] ?? '');
    $query = (string)($parsedUrl['query'] ?? '');

    // Bilibili 支持（与原版 Puock 对齐）
    if ($host !== '' && (preg_match('/(^|\.)bilibili\.com$/', $host) || preg_match('/(^|\.)b23\.tv$/', $host))) {
        $biliIframeSrc = '';
        if ($host === 'player.bilibili.com') {
            $biliIframeSrc = $url;
        } elseif (preg_match('/\/video\/(BV[a-zA-Z0-9]+)/i', $path, $m)) {
            parse_str($query, $queryArgs);
            $page = isset($queryArgs['p']) ? max(1, (int)$queryArgs['p']) : 1;
            $autoVal = $autoplay ? '1' : '0';
            $biliIframeSrc = 'https://player.bilibili.com/player.html?bvid=' . rawurlencode($m[1]) . '&page=' . $page . '&as_wide=1&high_quality=1&danmaku=0&autoplay=' . $autoVal;
        } elseif (preg_match('/\/video\/av(\d+)/i', $path, $m)) {
            $autoVal = $autoplay ? '1' : '0';
            $biliIframeSrc = 'https://player.bilibili.com/player.html?aid=' . $m[1] . '&as_wide=1&high_quality=1&danmaku=0&autoplay=' . $autoVal;
        }

        if ($biliIframeSrc !== '') {
            $cls = 'pk-sc-bili' . ($extraClass !== '' ? ' ' . $extraClass : '');
            return '<div class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '" style="position: relative; width: 100%; padding-top: 56.25%;">'
                . '<iframe style="position: absolute; width: 100%; height: 100%; left: 0; top: 0; border: 0;" '
                . 'src="' . htmlspecialchars($biliIframeSrc, ENT_QUOTES, 'UTF-8') . '" '
                . 'scrolling="no" frameborder="0" allowfullscreen="true" '
                . 'sandbox="allow-top-navigation allow-same-origin allow-forms allow-scripts"></iframe>'
                . '</div>';
        }
        return '<div class="alert alert-warning alert-outline"><span class="c-sub fs14">视频警告：未能识别有效的B站链接</span></div>';
    }

    // YouTube 支持
    if ($host !== '' && (preg_match('/(^|\.)youtube\.com$/', $host) || $host === 'youtu.be')) {
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#\/]+)/i', $url, $m)) {
            $embed = 'https://www.youtube.com/embed/' . rawurlencode($m[1]);
            $cls = 'pk-sc-bili' . ($extraClass !== '' ? ' ' . $extraClass : '');
            return '<div class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '" style="position: relative; width: 100%; padding-top: 56.25%;">'
                . '<iframe style="position: absolute; width: 100%; height: 100%; left: 0; top: 0; border: 0;" '
                . 'src="' . htmlspecialchars($embed, ENT_QUOTES, 'UTF-8') . '" '
                . 'allowfullscreen="true" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>'
                . '</div>';
        }
    }

    // DPlayer 播放器（开启主题设置 dplayer=1 时使用，由前端 Puock.initDPlayer 兼容 PJAX 统一初始化）
    if ((string)(Helper::options()->dplayer ?? '0') === '1') {
        static $dplayerSeq = 0;
        $dplayerSeq++;
        $domId = 'dplayer-' . mt_rand(1000, 9999) . '-' . $dplayerSeq;
        $cls = trim('pk-dplayer-box ' . $extraClass);
        return '<div id="' . htmlspecialchars($domId, ENT_QUOTES, 'UTF-8') . '" '
            . 'class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-dplayer="init" '
            . 'data-url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" '
            . 'data-autoplay="' . ($autoplay ? 'true' : 'false') . '" '
            . 'data-type="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '" '
            . ($pic !== '' ? 'data-pic="' . htmlspecialchars($pic, ENT_QUOTES, 'UTF-8') . '" ' : '')
            . '></div>';
    }

    // 原生 HTML5 视频播放器
    $attrs = 'controls playsinline';
    if ($autoplay) {
        $attrs .= ' autoplay';
    }
    if ($pic !== '') {
        $attrs .= ' poster="' . htmlspecialchars($pic, ENT_QUOTES, 'UTF-8') . '"';
    }
    if ($extraClass !== '') {
        $attrs .= ' class="' . htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8') . '"';
    }
    return '<video ' . $attrs . ' src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="max-width:100%;"></video>';
}

class ContentFilter {
    /**
     * 对外暴露的 URL 提取辅助方法
     */
    public static function extractUrlPublic($raw): string
    {
        return self::extractUrl($raw);
    }

    /**
     * 还原已被主题外链跳转改写的 /go/<token> 或 ?goto=<token> 链接
     */
    private static function unwrapGoUrl(string $url): string
    {
        if ($url === '' || !function_exists('puock_go_decode_url')) {
            return $url;
        }
        $token = '';
        if (preg_match('#/(?:index\.php/)?go/([A-Za-z0-9_-]+)(?:/|$)#', $url, $m)) {
            $token = $m[1];
        } elseif (preg_match('/[?&]goto=([A-Za-z0-9_%-]+)/', $url, $m)) {
            $token = rawurldecode($m[1]);
        }
        if ($token !== '') {
            $decoded = puock_go_decode_url($token);
            if ($decoded !== '') {
                return $decoded;
            }
        }
        return $url;
    }

    /**
     * 从短代码内部或属性中提取 URL（兼容 Markdown 自动转为 <a> 及外链 /go/ 改写）。
     */
    private static function extractUrl($raw)
    {
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $raw = trim(html_entity_decode($raw, ENT_QUOTES, 'UTF-8'));
        $stripped = trim(strip_tags($raw));

        if (preg_match('/<a\\s+[^>]*href=(["\'])(.*?)\\1/i', $raw, $m)) {
            $href = trim($m[2]);
            if ($stripped !== '' && preg_match('#^https?://\\S+$#i', $stripped)) {
                return self::unwrapGoUrl($stripped);
            }
            return self::unwrapGoUrl($href);
        }

        if (preg_match('/\\[[^\\]]*\\]\\(([^)\\s]+)(?:\\s+\"[^\"]*\")?\\)/', $raw, $m)) {
            return self::unwrapGoUrl(trim($m[1]));
        }

        if ($stripped === '') {
            return '';
        }
        return self::unwrapGoUrl(trim($stripped, " \t\n\r\0\x0B\"'"));
    }

    /**
     * 临时保护非 GitHub 短代码与已有 HTML 标签属性，避免误替换 URL
     */
    private static function protectNonGithubShortcodes($content, &$protected)
    {
        $protected = [];
        $prefix = '<!--PUOCK_SC_' . md5(uniqid('', true)) . '_';
        $suffix = '-->';

        $store = function ($raw) use (&$protected, $prefix, $suffix) {
            $key = $prefix . count($protected) . $suffix;
            $protected[$key] = $raw;
            return $key;
        };

        // 保护视频/音频/按钮/下载框等已生成的短代码组件
        $componentPatterns = [
            '/<div\b[^>]*class="[^"]*(?:p-down-box|pk-dplayer-box|pk-sc-bili|video-player-wrapper)[^"]*"[^>]*>[\s\S]*?<\/div>/i',
            '/<a\b[^>]*class="[^"]*sc-btn[^"]*"[^>]*>[\s\S]*?<\/a>/i',
            '/<(?:video|audio|iframe)\b[^>]*>[\s\S]*?<\/(?:video|audio|iframe)>/i',
        ];
        foreach ($componentPatterns as $pat) {
            $content = puock_safe_preg_replace_callback($pat, static function ($m) use ($store) {
                return $store($m[0]);
            }, $content);
        }

        // 保护成对短代码块：[tag ...]...[/tag]
        $blockPattern = '/\[(?!\/?github(?:=|\s|\]))([a-zA-Z][\\w-]*)(?:\\s+[^\\]]*)?\\][\\s\\S]*?\\[\\/\\1\\]/i';
        for ($i = 0; $i < 50; $i++) {
            $count = 0;
            $content = puock_safe_preg_replace_callback(
                $blockPattern,
                function ($matches) use ($store) {
                    return $store($matches[0]);
                },
                $content,
                -1,
                $count
            );
            if (empty($count)) {
                break;
            }
        }

        // 再保护剩余短代码标签
        $tagPattern = '/\[(?!\/?github(?:=|\s|\]))\\/?[a-zA-Z][\\w-]*(?:\\s+[^\\]]*)?\\]/i';
        $content = puock_safe_preg_replace_callback(
            $tagPattern,
            function ($matches) use ($store) {
                return $store($matches[0]);
            },
            $content
        );

        return $content;
    }

    private static function restoreProtectedShortcodes($content, $protected)
    {
        if (empty($protected)) {
            return $content;
        }
        $reversed = array_reverse($protected, true);
        return str_replace(array_keys($reversed), array_values($reversed), $content);
    }

    /**
     * 统一解析隐藏短代码（支持在 Markdown 转换前执行以阻断脚注/引用链接逃逸，以及在 HTML 阶段兜底执行）
     */
    public static function resolveHiddenShortcodes(string $content, $widget = null, bool $forPreMarkdown = false, array &$preMarkdownPlaceholders = []): string
    {
        if ($content === '' || stripos($content, '[') === false) {
            return $content;
        }

        $passwordBlockIndex = 0;
        $placeholderPrefix = '<!--PUOCK_PREMD_' . substr(md5(uniqid('', true)), 0, 10) . '_';

        $wrapLocked = static function (string $lockHtml) use ($forPreMarkdown, &$preMarkdownPlaceholders, $placeholderPrefix): string {
            $marked = '<!--PUOCK_LOCKED_START-->' . $lockHtml . '<!--PUOCK_LOCKED_END-->';
            if (!$forPreMarkdown) {
                return $marked;
            }
            $key = $placeholderPrefix . count($preMarkdownPlaceholders) . '-->';
            $preMarkdownPlaceholders[$key] = $marked;
            return "\n\n" . $key . "\n\n";
        };

        $wrapVisible = static function (string $cls, string $innerResolved) use ($forPreMarkdown): string {
            if ($forPreMarkdown) {
                return "\n\n<!--PUOCK_VIS_OPEN_" . $cls . "-->\n\n" . $innerResolved . "\n\n<!--PUOCK_VIS_CLOSE_" . $cls . "-->\n\n";
            }
            return '<div class="' . $cls . '">' . $innerResolved . '</div>';
        };

        $resolveHidden = null;
        $resolveHidden = static function (string $seg) use (&$resolveHidden, $widget, &$passwordBlockIndex, $wrapLocked, $wrapVisible): string {
            return puock_replace_hidden_blocks($seg, static function (string $tag, string $attrsStr, string $inner) use (&$resolveHidden, $widget, &$passwordBlockIndex, $wrapLocked, $wrapVisible): string {
                if ($tag === 'reply') {
                    if (puock_can_view_reply($widget)) {
                        return $wrapVisible('reply-visible', $resolveHidden($inner));
                    }
                    return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked"><span class="c-sub fs14"><i class="fa-regular fa-eye"></i>&nbsp; 此处含有隐藏内容，请提交评论并审核通过刷新后即可查看！</span></div>');
                }

                if ($tag === 'login') {
                    if (puock_can_view_login()) {
                        return $wrapVisible('login-visible', $resolveHidden($inner));
                    }
                    return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked"><span class="c-sub fs14"><i class="fa-regular fa-eye"></i>&nbsp; 此处含有隐藏内容，登录后即可查看！</span></div>');
                }

                if ($tag === 'login_email') {
                    if (puock_can_view_login_email($widget)) {
                        return $wrapVisible('login-visible', $resolveHidden($inner));
                    }
                    try {
                        $curUser = \Typecho\Widget::widget('Widget_User');
                    } catch (Throwable $e) {
                        $curUser = null;
                    }
                    if (puock_user_has_login($curUser)) {
                        $uid = (int)($curUser->uid ?? 0);
                        $mail = strtolower(trim((string)($curUser->mail ?? '')));
                        if (!puock_is_valid_non_placeholder_email($mail)) {
                            return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked"><span class="c-sub fs14"><i class="fa-regular fa-eye"></i>&nbsp; 此处含有隐藏内容，请先在个人资料中设置有效邮箱并完成验证后即可查看！</span></div>');
                        }

                        // 若第三方插件接管了 verifyLoginEmail 判定，则同步隐藏内置验证码表单，避免冲突提示
                        $pluginHandled = false;
                        puock_eval_login_email_plugin($curUser, $mail, $pluginHandled);
                        if ($pluginHandled) {
                            if (class_exists('Typecho_Plugin')) {
                                try {
                                    $customLock = Typecho_Plugin::factory('Puock_Shortcode')->trigger($renderPlugged)->renderLoginEmailLock($curUser, $mail, $widget);
                                    if ($renderPlugged && is_string($customLock) && $customLock !== '') {
                                        return $wrapLocked($customLock);
                                    }
                                } catch (Throwable $e) {
                                }
                            }
                            $maskedMail = htmlspecialchars(puock_mask_email_for_display($mail), ENT_QUOTES, 'UTF-8');
                            return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked pk-sc-login-email-plugin"><span class="c-sub fs14"><i class="fa-regular fa-eye"></i>&nbsp; 此处含有隐藏内容，请先通过站点邮箱验证功能完成当前邮箱（' . $maskedMail . '）验证后刷新查看！</span></div>');
                        }

                        $actionUrl = (is_object($widget) && isset($widget->permalink)) ? (string)$widget->permalink : (string)($_SERVER['REQUEST_URI'] ?? '');
                        $csrfToken = '';
                        try {
                            $csrfToken = (string)Typecho_Widget::widget('Widget_Security')->getToken('puock_email_verify_' . $uid);
                        } catch (Throwable $e) {
                        }
                        $noticeHtml = '';
                        if (!empty($GLOBALS['puock_email_verify_notice']) && is_array($GLOBALS['puock_email_verify_notice'])) {
                            $nType = (string)($GLOBALS['puock_email_verify_notice']['type'] ?? 'info');
                            $nMsg = htmlspecialchars((string)($GLOBALS['puock_email_verify_notice']['msg'] ?? ''), ENT_QUOTES, 'UTF-8');
                            $textCls = $nType === 'danger' ? 'text-danger' : ($nType === 'success' ? 'text-success' : 'text-warning');
                            $noticeHtml = '<p class="fs14 ' . $textCls . ' mb-2"><i class="fa-solid fa-circle-info"></i>&nbsp;' . $nMsg . '</p>';
                        }
                        $maskedMail = htmlspecialchars(puock_mask_email_for_display($mail), ENT_QUOTES, 'UTF-8');
                        $actionEsc = htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8');
                        $tokenEsc = htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8');
                        return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked pk-sc-login-email">'
                            . '<p class="fs14 c-sub mb-2"><i class="fa-regular fa-eye"></i>&nbsp;此处含有隐藏内容，需先完成当前邮箱（' . $maskedMail . '）所有权验证后方可查看！</p>'
                            . $noticeHtml
                            . '<div class="d-flex flex-wrap align-items-center gap-2">'
                            . '<form action="' . $actionEsc . '" method="post" data-no-instant class="d-inline-block mr-2 me-2 mb-1">'
                            . '<input type="hidden" name="pk_sc_email_action" value="send" />'
                            . '<input type="hidden" name="pk_sc_email_token" value="' . $tokenEsc . '" />'
                            . '<button type="submit" class="btn btn-sm btn-outline-primary">发送验证码</button>'
                            . '</form>'
                            . '<form action="' . $actionEsc . '" method="post" data-no-instant class="d-inline-flex align-items-center mb-1">'
                            . '<input type="hidden" name="pk_sc_email_action" value="verify" />'
                            . '<input type="hidden" name="pk_sc_email_token" value="' . $tokenEsc . '" />'
                            . '<input type="text" name="pk_sc_email_code" maxlength="6" placeholder="输入6位验证码" required class="form-control form-control-sm mr-2 me-2" style="width:140px;" />'
                            . '<button type="submit" class="btn btn-sm btn-primary">验证邮箱</button>'
                            . '</form>'
                            . '</div></div>');
                    }
                    return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked"><span class="c-sub fs14"><i class="fa-regular fa-eye"></i>&nbsp; 此处含有隐藏内容，需要登录并验证邮箱后即可查看！</span></div>');
                }

                // password
                $passwordBlockIndex++;
                $curBlock = $passwordBlockIndex;
                $atts = self::parse_atts($attrsStr);
                $expectedPass = trim((string)($atts['pass'] ?? ''));
                $desc = trim((string)($atts['desc'] ?? ''));
                if ($desc === '') {
                    $desc = '此处含有隐藏内容，需要正确输入密码后可见！';
                }

                $isWrong = false;
                if (puock_can_view_password($widget, $expectedPass, $curBlock, $isWrong)) {
                    return $wrapVisible('password-visible', $resolveHidden($inner));
                }

                $actionUrl = '';
                if (is_object($widget) && isset($widget->permalink)) {
                    $actionUrl = (string)$widget->permalink;
                }
                if ($actionUrl === '') {
                    $actionUrl = (string)($_SERVER['REQUEST_URI'] ?? '');
                }

                $cid = (is_object($widget) && isset($widget->cid)) ? (int)$widget->cid : 0;
                $passCsrfToken = '';
                if ($cid > 0) {
                    try {
                        $passCsrfToken = (string)Typecho_Widget::widget('Widget_Security')->getToken('puock_sc_pass_' . $cid);
                    } catch (Throwable $e) {
                    }
                }

                $submittedBlock = (int)($GLOBALS['puock_submitted_pass_block'] ?? 0);
                $passErrMsg = (!empty($GLOBALS['puock_pass_error_msg']) && ($submittedBlock === 0 || $submittedBlock === $curBlock))
                    ? (string)$GLOBALS['puock_pass_error_msg']
                    : '';

                $info = '<p class="fs14 c-sub mb-2"><i class="fa-regular fa-eye"></i>&nbsp;' . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '</p>';
                if ($passErrMsg !== '') {
                    $info .= '<p class="fs14 text-danger mb-2"><i class="fa-solid fa-triangle-exclamation"></i>&nbsp;' . htmlspecialchars($passErrMsg, ENT_QUOTES, 'UTF-8') . '</p>';
                } elseif ($isWrong) {
                    $info .= '<p class="fs14 text-danger mb-2"><i class="fa-solid fa-triangle-exclamation"></i>&nbsp;您的密码输入错误，请核对后重新输入</p>';
                }

                return $wrapLocked('<div class="alert alert-primary alert-outline pk-sc-locked pk-sc-password">'
                    . $info
                    . '<form action="' . htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') . '" method="post" data-no-instant>'
                    . '<input type="hidden" name="pk_sc_block" value="' . $curBlock . '" />'
                    . '<input type="hidden" name="pk_sc_pass_token" value="' . htmlspecialchars($passCsrfToken, ENT_QUOTES, 'UTF-8') . '" />'
                    . '<div class="row">'
                    . '<div class="col-8 col-md-10"><input type="password" placeholder="请输入密码" required class="form-control form-control-sm" name="pk_sc_pass" /></div>'
                    . '<div class="col-4 col-md-2 pl-0 ps-0"><button type="submit" class="btn btn-sm btn-primary w-100">立即查看</button></div>'
                    . '</div></form></div>');
            });
        };

        return $resolveHidden($content);
    }

    /**
     * 还原 Markdown 转换前生成的锁定提示占位符与已解锁可见区域包装
     */
    public static function restorePreMarkdownPlaceholders(string $html, array $placeholders): string
    {
        if (!empty($placeholders)) {
            $html = str_replace(array_keys($placeholders), array_values($placeholders), $html);
        }
        if (strpos($html, '<!--PUOCK_VIS_') !== false) {
            $html = puock_safe_preg_replace('/(?:<p>\s*)?<!--PUOCK_VIS_OPEN_([a-z0-9_-]+)-->(\s*<\/p>)?/i', '<div class="$1">', $html);
            $html = puock_safe_preg_replace('/(?:<p>\s*)?<!--PUOCK_VIS_CLOSE_([a-z0-9_-]+)-->(\s*<\/p>)?/i', '</div>', $html);
        }
        return $html;
    }

    /**
     * 核心短代码替换管道（先权限拦截，再逐一解析组件，支持嵌套短代码）
     */
    private static function processShortcodesCore(string $content, $widget = null, bool $isRawMarkdown = false): string
    {
        // 1. 先解析 [pre]...[/pre] 代码嵌入短代码，再统一保护所有代码块/行内代码避免后续短代码误匹配
        $codeBlocks = [];
        $protectCode = static function ($raw) use (&$codeBlocks) {
            $placeholder = '<!--CODEBLOCK_' . count($codeBlocks) . '-->';
            $codeBlocks[$placeholder] = $raw;
            return $placeholder;
        };

        $content = puock_safe_preg_replace_callback('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', static function ($m) use ($protectCode) {
            return $protectCode($m[0]);
        }, $content);
        $content = puock_safe_preg_replace_callback('/<code\b[^>]*>[\s\S]*?<\/code>/i', static function ($m) use ($protectCode) {
            return $protectCode($m[0]);
        }, $content);
        $content = puock_protect_fenced_and_indented_code_blocks($content, $protectCode);

        // 2. [pre]...[/pre] 代码嵌入短代码（解析后立即保护，避免内部反引号或短代码被二次处理）
        $content = puock_safe_preg_replace_callback('/(?:<p>\s*)?\[pre\]([\s\S]*?)\[\/pre\](?:\s*<\/p>)?/i', static function ($m) use ($protectCode) {
            $decoded = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            $html = '<pre><code>' . htmlspecialchars($decoded, ENT_QUOTES, 'UTF-8') . '</code></pre>';
            return $protectCode($html);
        }, $content);

        // 2.5 保护剩余 Markdown 行内反引号代码 `...`
        $content = puock_protect_inline_backticks($content, $protectCode);

        // 3. 权限控制类短代码（若已在 Markdown 前置阶段完成解析则直接快速跳过，否则在此兜底解析）
        $dummyPlaceholders = [];
        $content = self::resolveHiddenShortcodes($content, $widget, false, $dummyPlaceholders);

        // 4. [music]...[/music] 与 [music url="..."] 音频播放短代码（线性 O(N) 分段扫描，零 PCRE JIT 栈风险，不残留闭合标签）
        $content = puock_replace_paired_or_selfclose_shortcodes(
            $content,
            ['music'],
            static function (string $tag, string $attrsStr, string $inner): string {
                $atts = self::parse_atts($attrsStr);
                $rawAttrUrl = trim((string)($atts['url'] ?? ($atts['src'] ?? '')));
                $url = $rawAttrUrl !== '' ? self::extractUrl($rawAttrUrl) : self::extractUrl($inner);
                if ($url === '' || !puock_is_safe_download_url($url)) {
                    return '<div class="alert alert-warning alert-outline"><span class="c-sub fs14">音频警告：播放链接不能为空</span></div>';
                }
                return '<div class="text-center"><audio class="mt-2" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" controls></audio></div>';
            },
            true
        );

        // 5. [video ...] / [videos ...] 视频播放短代码（线性 O(N) 分段扫描，零 PCRE JIT 栈风险，不残留闭合标签）
        $content = puock_replace_paired_or_selfclose_shortcodes(
            $content,
            ['videos', 'video'],
            static function (string $tag, string $attrsStr, string $inner): string {
                $atts = self::parse_atts($attrsStr);
                return puock_render_video_shortcode($atts, $inner);
            },
            true
        );

        // 6. 彩色按钮短代码 [btn-primary|danger|warning|info|success|dark|link href="..."]...[/btn-*]
        $btnTypes = ['primary', 'danger', 'warning', 'info', 'success', 'dark', 'link'];
        $btnGroup = implode('|', $btnTypes);
        $content = puock_safe_preg_replace_callback(
            '/\[btn-(' . $btnGroup . ')([^\]]*)\]([\s\S]*?)\[\/btn-\1\]/i',
            static function ($m) {
                $type = strtolower((string)$m[1]);
                $atts = self::parse_atts($m[2]);
                $rawHref = trim((string)($atts['href'] ?? ($atts['url'] ?? '')));
                $href = $rawHref !== '' ? self::extractUrl($rawHref) : 'javascript:void(0)';
                $label = $m[3];

                if ($href === '' || $href === 'javascript:void(0)') {
                    return '<a href="javascript:void(0)" class="btn btn-sm sc-btn btn-' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . $label . '</a>';
                }
                if (!puock_is_safe_download_url($href)) {
                    $href = '#';
                }
                if (function_exists('puock_is_external_url') && puock_is_external_url($href)) {
                    $goUrl = function_exists('puock_go_build_url') ? puock_go_build_url($href) : $href;
                    return '<a target="_blank" rel="nofollow noopener noreferrer" href="' . htmlspecialchars($goUrl, ENT_QUOTES, 'UTF-8') . '" class="btn btn-sm sc-btn btn-' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . $label . '</a>';
                }
                $targetAttr = '';
                if (!empty($atts['target']) && strtolower((string)$atts['target']) === '_blank') {
                    $targetAttr = ' target="_blank" rel="noopener noreferrer"';
                }
                return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . $targetAttr . ' class="btn btn-sm sc-btn btn-' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">' . $label . '</a>';
            },
            $content
        );

        // 7. 提示框短代码：同时支持原版 [t-primary icon="..." outline="true" class="..."] 与旧版 [primary ...]
        $alertColors = ['success', 'primary', 'danger', 'warning', 'info', 'dark'];
        $colorGroup = implode('|', $alertColors);
        $content = puock_safe_preg_replace_callback(
            '/(?:<p>\s*)?\[(t-|)(' . $colorGroup . ')((?:\s+[^\]]*)?)\]([\s\S]*?)\[\/\1\2\](?:\s*<\/p>)?/i',
            static function ($m) {
                $type = strtolower((string)$m[2]);
                $atts = self::parse_atts($m[3]);
                $icon = puock_sc_safe_class($atts['icon'] ?? '');
                $outline = puock_parse_bool_flag($atts['outline'] ?? '0', false);
                $extraClass = puock_sc_safe_class($atts['class'] ?? '');

                $cls = 'alert alert-' . $type;
                if ($outline) {
                    $cls .= ' alert-outline';
                }
                if ($extraClass !== '') {
                    $cls .= ' ' . $extraClass;
                }

                $body = $m[4];
                if ($icon !== '') {
                    $body = '<i class="' . htmlspecialchars($icon . ' mr-1 me-1', ENT_QUOTES, 'UTF-8') . '"></i>' . $body;
                }
                return '<div class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '">' . $body . '</div>';
            },
            $content
        );

        // 8. [article id="..."] 文章引用短代码
        $content = puock_safe_preg_replace_callback('/(?:<p>\s*)?\[article\s+([^\]]+)\](?:\s*<\/p>)?/i', static function ($matches) {
            $atts = self::parse_atts($matches[1]);
            return get_article_info($atts);
        }, $content);

        // 9. [collapse title="..."]...[/collapse] 折叠面板短代码
        static $collapseIndex = 0;
        $content = puock_safe_preg_replace_callback(
            '/(?:<p>\s*)?\[collapse\s+([^\]]+)\]([\s\S]*?)\[\/collapse\](?:\s*<\/p>)?/i',
            static function ($matches) use (&$collapseIndex) {
                $atts = self::parse_atts($matches[1]);
                $title = (string)($atts['title'] ?? '折叠内容');
                $body = $matches[2];
                $collapseIndex++;
                $uniqid = 'collapse-' . mt_rand(100, 999) . '-' . $collapseIndex;
                return '<div class="pk-sc-collapse"><a class="btn btn-primary btn-sm" data-bs-toggle="collapse" href="#' . $uniqid . '" role="button" aria-expanded="false" aria-controls="' . $uniqid . '"><i class="fa fa-angle-up"></i>&nbsp;' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</a></div><div class="collapse" id="' . $uniqid . '">' . $body . '</div>';
            },
            $content
        );

        // 10. [download ...] / [dltable ...] 下载信息短代码（不限属性顺序，兼容 [dltable] 别名）
        $content = puock_safe_preg_replace_callback(
            '/(?:<p>\s*)?\[(download|dltable)([^\]]*)\]([\s\S]*?)\[\/\1\](?:\s*<\/p>)?/i',
            static function ($matches) {
                $atts = self::parse_atts($matches[2]);
                $file = (string)($atts['file'] ?? ($atts['name'] ?? ''));
                $size = (string)($atts['size'] ?? '');
                return puock_render_download_shortcode($file, $size, $matches[3]);
            },
            $content
        );

        // 11. GitHub 短代码：同时支持 [github=owner/repo] 与原版 [github]owner/repo[/github]（线性扫描，零回溯风险）
        $content = puock_safe_preg_replace_callback('/(?:<p>\s*)?\[github=([\w\-\.]+\/[\w\-\.]+)\](?:\s*<\/p>)?/i', static function ($matches) {
            $repo = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
            return '<div class="github-card text-center" data-repo="' . $repo . '"><div class="spinner-grow text-primary"></div></div>';
        }, $content);
        $content = puock_replace_paired_or_selfclose_shortcodes(
            $content,
            ['github'],
            static function (string $tag, string $attrsStr, string $inner, string $fullSpan): string {
                $raw = trim(strip_tags(html_entity_decode($inner, ENT_QUOTES, 'UTF-8')));
                $raw = (string)preg_replace('#^https?://github\.com/#i', '', $raw);
                $raw = trim($raw, " /\t\n\r");
                if (!preg_match('/^[\w\-\.]+\/[\w\-\.]+$/', $raw)) {
                    return $fullSpan;
                }
                $repo = htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
                return '<div class="github-card text-center" data-repo="' . $repo . '"><div class="spinner-grow text-primary"></div></div>';
            },
            false
        );

        // 12. GitHub 独立直链自动卡片化（排除其它短代码与已生成组件内部链接）
        $protectedShortcodes = [];
        $githubScanContent = self::protectNonGithubShortcodes($content, $protectedShortcodes);
        if ($isRawMarkdown) {
            $githubScanContent = puock_safe_preg_replace_callback(
                '#https://github\.com/([\w\-\.]+/[\w\-\.]+)(?=[\s\.,;:!\?\)\]\}\"\'\n]|$)#i',
                static function ($matches) {
                    $repo = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
                    return '<div class="github-card text-center" data-repo="' . $repo . '"><div class="spinner-grow text-primary"></div></div>';
                },
                $githubScanContent
            );
        } else {
            $githubScanContent = puock_safe_preg_replace_callback(
                '#<a\s+href="https://github\.com/([\w\-\.]+/[\w\-\.]+)"[^>]*>https://github\.com/[\w\-\.]+/[\w\-\.]+</a>#i',
                static function ($matches) {
                    $repo = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
                    return '<div class="github-card text-center" data-repo="' . $repo . '"><div class="spinner-grow text-primary"></div></div>';
                },
                $githubScanContent
            );
        }
        $content = self::restoreProtectedShortcodes($githubScanContent, $protectedShortcodes);

        // 13. 逆序恢复代码块
        if (!empty($codeBlocks)) {
            $reversedCode = array_reverse($codeBlocks, true);
            $content = str_replace(array_keys($reversedCode), array_values($reversedCode), $content);
        }

        return $content;
    }

    /**
     * 过滤内容中的短代码（包含图片懒加载与 Markdown 转换）
     */
    public static function filterContent($content, $widget = null, $lastResult = null)
    {
        $content = self::processShortcodesCore((string)$content, $widget, true);

        // 懒加载图片替换
        $themeUrl = Helper::options()->themeUrl;
        $loadSvg = htmlspecialchars((string)$themeUrl . '/assets/img/load.svg', ENT_QUOTES, 'UTF-8');
        $title = isset($widget->title) ? htmlspecialchars((string)$widget->title, ENT_QUOTES, 'UTF-8') : '';
        $content = puock_safe_preg_replace_callback(
            '/<img\s+[^>]*src=["\']([^"\']+\.(?:jpg|jpeg|png|webp))["\'][^>]*>/i',
            static function ($matches) use ($title, $loadSvg) {
                $imgUrl = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
                return '<img title="' . $title . '" alt="' . $title . '" decoding="async" data-src="' . $imgUrl . '" data-lazy="true" src="' . $loadSvg . '" />';
            },
            $content
        );

        if (empty($lastResult)) {
            if ($widget && method_exists($widget, 'markdown')) {
                $content = $widget->markdown($content);
            } elseif (class_exists('\\Utils\\Markdown')) {
                $content = \Utils\Markdown::convert($content);
            }
        } else {
            $content = $lastResult;
        }

        return $content;
    }

    /**
     * 解析短代码属性（兼容双引号、单引号、无引号、全角空格，以及 Markdown 将属性内 URL 自动转为 <a> 的情况）
     */
    private static function parse_atts($text)
    {
        $atts = array();
        $text = html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8');
        // 还原 Markdown 在属性值内自动生成的 <a href="...">url</a>（避免内层引号截断属性正则）
        $text = (string)preg_replace_callback(
            '/<a\b[^>]*href=(["\'])(.*?)\1[^>]*>([\s\S]*?)<\/a>/i',
            static function ($m) {
                return self::extractUrl($m[0]);
            },
            $text
        );
        $text = preg_replace("/[\x{00a0}\x{200b}]+/u", " ", $text);
        $pattern = '/(\w+)\s*=\s*"([^"]*)"(?:\s|$)|(\w+)\s*=\s*\'([^\']*)\'(?:\s|$)|(\w+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|(\S+)(?:\s|$)/';
        if (preg_match_all($pattern, $text, $match, PREG_SET_ORDER)) {
            foreach ($match as $m) {
                if (!empty($m[1]))
                    $atts[strtolower($m[1])] = stripcslashes($m[2]);
                elseif (!empty($m[3]))
                    $atts[strtolower($m[3])] = stripcslashes($m[4]);
                elseif (!empty($m[5]))
                    $atts[strtolower($m[5])] = stripcslashes($m[6]);
                elseif (isset($m[7]) && strlen($m[7]))
                    $atts[] = stripcslashes($m[7]);
                elseif (isset($m[8]))
                    $atts[] = stripcslashes($m[8]);
            }
        }
        return $atts;
    }

    /**
     * 仅执行短代码替换，不进行 Markdown 转换或图片懒加载
     */
    public static function applyShortcodesOnly($content, $widget = null)
    {
        return self::processShortcodesCore((string)$content, $widget, false);
    }
}

// 为模板提供的短代码解析函数
function parse_shortcodes($content, $widget = null) {
    // 先处理主题短代码（避免 [video]/[download]/[btn-*] 内的视频链接被裸链解析器误替换）
    if (class_exists('ContentFilter')) {
        $content = ContentFilter::applyShortcodesOnly($content, $widget);
    }
    // 再处理正文残留的裸视频链接（已生成的短代码组件与代码块会被 VideoParser 自动跳过）
    if (class_exists('VideoParser')) {
        $content = VideoParser::parseContent($content);
    }
    if ((!function_exists('puock_opt_bool') || puock_opt_bool('link_go_page', true)) && function_exists('puock_rewrite_external_links_to_go')) {
        $content = puock_rewrite_external_links_to_go($content);
    }
    return $content;
}
