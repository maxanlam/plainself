<?php
/* Media overview. Full page: media.php. Fragment only (used by the Media tab): media.php?fragment=1
 * Each item: preview, file name, (size) (extra info), pages that use it. Newest use first, unused last. */
if (!defined('DOKU_INC')) define('DOKU_INC', dirname(__DIR__, 4) . '/');   // lib/tpl/plainself/pages -> wiki root
require_once DOKU_INC . 'inc/init.php';
require_once DOKU_INC . 'inc/parserutils.php';

$fragment = !empty($_GET['fragment']);

/** size, dimensions, duration, word count as list of strings */
function media_info($m)
{
    $out = [filesize_h($m['size'])];
    if (in_array($m['ext'], ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp'])) {
        $i = @getimagesize($m['file']);
        if ($i) $out[] = $i[0] . '×' . $i[1] . ' px';
    }
    if (in_array($m['ext'], ['mp4', 'webm', 'ogv', 'mov', 'mp3', 'ogg', 'oga', 'wav', 'flac', 'm4a'])) {
        $r = @shell_exec('ffprobe -v error -show_entries format=duration -of csv=p=0 ' . escapeshellarg($m['file']) . ' 2>/dev/null');
        if ($r !== null && is_numeric(trim($r))) {
            $s = (int) round((float) trim($r));
            $out[] = $s >= 3600
                ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60)
                : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
        }
    }
    if (in_array($m['ext'], ['txt', 'md', 'csv', 'tsv']) && $m['size'] < 5 * 1024 * 1024) {
        $out[] = str_word_count((string) file_get_contents($m['file'])) . ' words';
    }
    return $out;
}

/** pager; links carry data-page so the Media tab can load them in place */
function media_pager($cur, $total, $url)
{
    if ($total < 2) return '';
    $out = '<nav class="pager">';
    if ($cur > 1) $out .= '<a href="' . $url . ($cur - 1) . '" data-page>&larr; Newer</a> ';
    $out .= $cur . ' / ' . $total . ' ';
    if ($cur < $total) $out .= '<a href="' . $url . ($cur + 1) . '" data-page>Older &rarr;</a>';
    return $out . '</nav>';
}

// 1. wiki pages, oldest first, so "first use" is chronological
$pages = [];
$pageDir = DOKU_INC . 'data/pages';
if (is_dir($pageDir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pageDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() !== 'txt') continue;
        $id = str_replace('/', ':', substr($f->getPathname(), strlen($pageDir) + 1, -4));
        $pages[] = ['id' => $id, 'file' => $f->getPathname(), 'mtime' => $f->getMTime()];
    }
}
usort($pages, fn($a, $b) => $a['mtime'] <=> $b['mtime']);
$pageTime = [];
foreach ($pages as $p) $pageTime[$p['id']] = $p['mtime'];

// 2. which media is used on which page, in chronological order
$usage = [];
foreach ($pages as $p) {
    $text = (string) file_get_contents($p['file']);
    if (!preg_match_all('/\{\{([^}|?#]+)/', $text, $m)) continue;
    foreach ($m[1] as $ref) {
        if (strpos($ref, '://') !== false) continue;
        $mid = cleanID($ref);
        if ($mid !== '') $usage[$mid][$p['id']] = $p['id'];
    }
}

// 3. media files
$media = [];
$mediaDir = DOKU_INC . 'data/media';
if (is_dir($mediaDir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($mediaDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isDir()) continue;
        $rel  = substr($f->getPathname(), strlen($mediaDir) + 1);
        $id   = cleanID(str_replace('/', ':', $rel));
        $used = array_values($usage[$id] ?? []);
        $media[] = [
            'id' => $id, 'file' => $f->getPathname(), 'name' => basename($rel),
            'size' => $f->getSize(), 'ext' => strtolower($f->getExtension()),
            'pages' => $used,
            'key' => $used ? $pageTime[$used[0]] : $f->getMTime(),
        ];
    }
}
usort($media, function ($a, $b) {
    $ua = !empty($a['pages']); $ub = !empty($b['pages']);
    if ($ua !== $ub) return $ub <=> $ua;
    return $b['key'] <=> $a['key'];
});

// 4. pagination
$perPage = 24;
$total   = max(1, (int) ceil(count($media) / $perPage));
$cur     = max(1, min($total, (int) ($_GET['p'] ?? 1)));
$media   = array_slice($media, ($cur - 1) * $perPage, $perPage);
$pagerUrl = 'media.php?fragment=1&p=';

/** the list and its pager, used by both the fragment and the full page */
function media_render_list($media, $cur, $total, $pagerUrl)
{
    echo media_pager($cur, $total, $pagerUrl);
    echo '<ul class="media-list">';
    foreach ($media as $m) {
        $mediaUrl = ml($m['id']);
        echo '<li>';
        if (in_array($m['ext'], ['png', 'jpg', 'jpeg', 'gif', 'webp'])) {
            echo '<img src="' . ml($m['id'], ['w' => 160]) . '" width="160" loading="lazy" alt="" />';
        } elseif (in_array($m['ext'], ['mp4', 'webm', 'ogv', 'mov'])) {
            echo '<video src="' . $mediaUrl . '" width="160" controls preload="metadata"></video>';
        } elseif (in_array($m['ext'], ['mp3', 'ogg', 'oga', 'wav', 'flac', 'm4a'])) {
            echo '<audio src="' . $mediaUrl . '" controls preload="none"></audio>';
        }
        echo '<div><a href="media-detail.php?id=' . rawurlencode($m['id']) . '">' . hsc($m['name']) . '</a>';
        foreach (media_info($m) as $info) echo ' (' . hsc($info) . ')';
        echo '</div><div>';
        if ($m['pages']) {
            echo 'Used in: ';
            foreach ($m['pages'] as $i => $pid) {
                echo ($i ? ', ' : '') . '<a href="' . wl($pid) . '">' . hsc(p_get_first_heading($pid) ?: $pid) . '</a>';
            }
        } else {
            echo '(not used yet)';
        }
        echo '</div></li>';
    }
    echo '</ul>';
    echo media_pager($cur, $total, $pagerUrl);
}

if ($fragment) {
    media_render_list($media, $cur, $total, $pagerUrl);
    exit;
}
?><!DOCTYPE html>
<html lang="<?php echo $conf['lang'] ?>">
<head>
    <meta charset="utf-8" />
    <title>Media [<?php echo strip_tags($conf['title']) ?>]</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="<?php echo DOKU_BASE ?>lib/tpl/plainself/css/style.css" />
</head>
<body>
<div class="wrap">
    <p><a href="<?php echo DOKU_BASE ?>doku.php?id=start"><?php echo hsc($conf['title']) ?></a></p>
    <?php media_render_list($media, $cur, $total, $pagerUrl) ?>
</div>
</body>
</html>
