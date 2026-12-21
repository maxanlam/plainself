<?php
/*
 * Plain Self static export.
 *
 *   php bin/plainself-export.php
 *
 * By default, writes public/: plain HTML, CSS, media and the paged publication.
 * The administrator download flow can set PLAINSELF_EXPORT_DIR to use a temporary directory.
 * The output has no PHP, no login and no admin pages.
 * Run it again after every change, then upload only public/.
 */

if (PHP_SAPI !== 'cli' && !defined('PLAINSELF_ADMIN_STATIC_EXPORT')) {
    http_response_code(403);
    exit('Run this script from the command line or the administrator dashboard.');
}

if (!defined('DOKU_INC')) define('DOKU_INC', dirname(__DIR__) . '/');
require_once DOKU_INC . 'inc/init.php';
require_once DOKU_INC . 'inc/parserutils.php';
require_once DOKU_INC . 'lib/tpl/plainself/settings.php';

$outDir  = defined('PLAINSELF_EXPORT_DIR')
    ? rtrim(PLAINSELF_EXPORT_DIR, '/\\') . DIRECTORY_SEPARATOR
    : DOKU_INC . 'public/';
$start   = $conf['start'];
$pubName = plainself_publication_name();
$perPage = 6;

// ---------- helpers ----------

/** file name for a page or media id: no colons, no slashes */
function flat($id)
{
    return str_replace([':', '/'], '_', $id);
}

/** write a file below the export directory */
function put($rel, $data)
{
    global $outDir;
    $file = $outDir . $rel;
    $dir = dirname($file);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create export directory: ' . $dir);
    }
    if ($data === false || file_put_contents($file, $data) === false) {
        throw new RuntimeException('Could not write export file: ' . $file);
    }
}

/** delete an export folder tree */
function rrmdir($dir)
{
    $dir = rtrim($dir, DIRECTORY_SEPARATOR);
    if (is_link($dir)) {
        throw new RuntimeException('Refusing to replace a symlinked export directory.');
    }
    if (!is_dir($dir)) return;
    $entries = scandir($dir);
    if ($entries === false) throw new RuntimeException('Could not read export directory: ' . $dir);
    foreach (array_diff($entries, ['.', '..']) as $f) {
        $p = $dir . '/' . $f;
        if (is_link($p)) {
            if (!unlink($p)) throw new RuntimeException('Could not remove export symlink: ' . $p);
        } elseif (is_dir($p)) {
            rrmdir($p);
        } elseif (!unlink($p)) {
            throw new RuntimeException('Could not remove export file: ' . $p);
        }
    }
    if (!rmdir($dir)) throw new RuntimeException('Could not remove export directory: ' . $dir);
}

/** all wiki pages except the start page, newest first */
function all_pages()
{
    global $start;
    $base = DOKU_INC . 'data/pages';
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() !== 'txt') continue;
        $id = str_replace('/', ':', substr($f->getPathname(), strlen($base) + 1, -4));
        if ($id === $start || auth_aclcheck($id, '', []) < AUTH_READ) continue;
        $out[] = ['id' => $id, 'file' => $f->getPathname(), 'mtime' => $f->getMTime()];
    }
    usort($out, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return $out;
}

/** first image in the text (the cover), or null */
function cover_of($file)
{
    $text = (string) @file_get_contents($file);
    if (preg_match('/\{\{([^}|?]+\.(?:png|jpe?g|gif|webp|svg))/i', $text, $m)) return trim($m[1]);
    return null;
}

/** copy a media file to the export directory and return its path there */
function media_copy($id)
{
    global $outDir;
    $src = DOKU_INC . 'data/media/' . str_replace(':', '/', $id);
    if (!media_ispublic($id) || !is_file($src)) return '';
    $rel = 'media/' . flat($id);
    if (!is_file($outDir . $rel)) {
        $contents = file_get_contents($src);
        if ($contents === false) throw new RuntimeException('Could not read media file: ' . $src);
        put($rel, $contents);
    }
    return $rel;
}

/** which pages use which media file */
function usage_map()
{
    $use = [];
    foreach (all_pages() as $p) {
        $text = (string) file_get_contents($p['file']);
        if (!preg_match_all('/\{\{:?([^}|?#]+)/', $text, $m)) continue;
        foreach ($m[1] as $ref) {
            if (strpos($ref, '://') === false) $use[cleanID($ref)][$p['id']] = $p['id'];
        }
    }
    return $use;
}

/** rewrite links of rendered DokuWiki HTML for the static site */
function rewrite_links($html, $depth)
{
    global $start;
    $p = str_repeat('../', $depth);
    return preg_replace_callback('~\b(href|src)="([^"]*)"~', function ($m) use ($p, $start) {
        $url   = html_entity_decode($m[2], ENT_QUOTES);
        $parts = parse_url($url) ?: [];
        $path  = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $q);

        if (substr($path, -strlen('lib/exe/fetch.php')) === 'lib/exe/fetch.php' && !empty($q['media'])) {
            $rel = media_copy(cleanID($q['media']));
            return $rel === '' ? $m[1] . '="#"' : $m[1] . '="' . $p . $rel . '"';
        }
        if (substr($path, -strlen('doku.php')) === 'doku.php' && !empty($q['id'])) {
            if (!empty($q['do'])) return $m[1] . '="#"';          // admin and tool links are not part of the site
            $id = cleanID($q['id']);
            if (auth_aclcheck($id, '', []) < AUTH_READ) return $m[1] . '="#"';
            $file = $id === $start ? 'index.html' : flat($id) . '.html';
            $frag = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
            return $m[1] . '="' . $p . $file . $frag . '"';
        }
        return $m[0];
    }, $html);
}

/** move the first heading above the cover, as the template does */
function title_first($html)
{
    if (preg_match('/<h1[^>]*>.*?<\/h1>/s', $html, $m, PREG_OFFSET_CAPTURE)) {
        $h1 = $m[0][0];
        $html = substr_replace($html, '', $m[0][1], strlen($h1));
        $html = $h1 . "\n" . $html;
    }
    return $html;
}

/** the page frame: title, tabs, content */
function shell($title, $body, $depth)
{
    global $pubName;
    $p = str_repeat('../', $depth);
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . hsc($title) . ' [' . hsc($pubName) . ']</title>'
        . '<link rel="stylesheet" href="' . $p . 'assets/style.css">'
        . '<link rel="stylesheet" href="' . $p . 'assets/footnotes.css">'
        . '<link rel="stylesheet" href="' . $p . 'assets/print.css" media="print">'
        . '<script src="' . $p . 'assets/plainself.js" defer></script>'
        . '</head><body><div class="wrap">'
        . '<h1 class="publication-title"><a href="' . $p . 'index.html">' . hsc($pubName) . '</a></h1>'
        . '<header class="top"><nav class="tabstrip">'
        . '<a class="tab" href="' . $p . 'index.html">Articles</a>'
        . '<a class="tab" href="' . $p . 'media.html">Media</a>'
        . '</nav></header>'
        . $body
        . '</div></body></html>';
}

// ---------- build ----------

if (defined('PLAINSELF_EXPORT_DIR')) {
    if (!mkdir($outDir, 0755, true)) {
        throw new RuntimeException('Could not create temporary export directory: ' . $outDir);
    }
} else {
    rrmdir($outDir);
    if (!mkdir($outDir, 0755, true) && !is_dir($outDir)) {
        throw new RuntimeException('Could not create export directory: ' . $outDir);
    }
}

// assets: stylesheets and scripts used by the static reader and publication
$tpl = DOKU_INC . 'lib/tpl/plainself/';
foreach (['css/style.css', 'css/footnotes.css', 'css/print.css', 'js/plainself.js'] as $f) {
    $contents = file_get_contents($tpl . $f);
    if ($contents === false) throw new RuntimeException('Could not read asset: ' . $tpl . $f);
    put('assets/' . basename($f), $contents);
}
foreach (['publication/publication.css', 'publication/interface.css', 'publication/paged.polyfill.js'] as $f) {
    $contents = file_get_contents($tpl . $f);
    if ($contents === false) throw new RuntimeException('Could not read asset: ' . $tpl . $f);
    put('assets/' . basename($f), $contents);
}

$fontDir = $tpl . 'fonts/';
$fontFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fontDir, FilesystemIterator::SKIP_DOTS));
foreach ($fontFiles as $font) {
    if ($font->isLink()) throw new RuntimeException('Font folders must not contain symlinks.');
    if (!$font->isFile() || basename($font->getPathname()) === '.gitkeep') continue;
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($font->getPathname(), strlen($fontDir)));
    $contents = file_get_contents($font->getPathname());
    if ($contents === false) throw new RuntimeException('Could not read font file: ' . $font->getPathname());
    put('fonts/' . $relative, $contents);
}

$pages = all_pages();
$use   = usage_map();
$pageTitle = [];
foreach ($pages as $p) {
    $pageTitle[$p['id']] = p_get_first_heading($p['id']) ?: $p['id'];
}

// ---------- articles ----------
foreach ($pages as $p) {
    $id = $p['id'];
    global $ID, $ACT, $INFO, $TOC;
    $ID = $id; $ACT = 'show'; $INFO = pageinfo(); $TOC = null;

    $xhtml = p_wiki_xhtml($id, '', false);
    $toc   = tpl_toc(true);
    $xhtml = title_first(rewrite_links($xhtml, 0));

    $body = '<div class="layout"><aside class="toc">' . $toc . '</aside>'
        . '<main class="article">'
        . '<nav class="tools"><button type="button" onclick="window.print()">Print</button> '
        . '<a href="txt/' . flat($id) . '.txt">Download .txt</a></nav>'
        . $xhtml . '</main></div>';

    put('txt/' . flat($id) . '.txt', file_get_contents($p['file']));
    put(flat($id) . '.html', shell($pageTitle[$id], $body, 0));
}

// ---------- home: pages of six articles ----------
$total = max(1, (int) ceil(count($pages) / $perPage));
for ($n = 1; $n <= $total; $n++) {
    $slice = array_slice($pages, ($n - 1) * $perPage, $perPage);
    $cards = '';
    foreach ($slice as $p) {
        $cover = cover_of($p['file']);
        $cards .= '<li>';
        if ($cover) {
            $rel = media_copy(cleanID($cover));
            if ($rel !== '') $cards .= '<a href="' . flat($p['id']) . '.html"><img src="' . $rel . '" alt=""></a>';
        }
        $cards .= '<a href="' . flat($p['id']) . '.html">' . hsc($pageTitle[$p['id']]) . '</a>'
            . ' <span class="date">' . date('Y-m-d', $p['mtime']) . '</span></li>';
    }
    $nav = '<nav class="pager">';
    if ($n > 1) $nav .= '<a href="' . ($n == 2 ? 'index.html' : 'page-' . ($n - 1) . '.html') . '">&larr; Newer</a> ';
    $nav .= $n . ' / ' . $total . ' ';
    if ($n < $total) $nav .= '<a href="page-' . ($n + 1) . '.html">Older &rarr;</a>';
    $nav .= '</nav>';
    $body = '<p class="home-links"><a href="publication.html">Publication (all articles)</a></p>'
        . $nav . '<ul class="grid">' . $cards . '</ul>' . $nav;
    put($n === 1 ? 'index.html' : 'page-' . $n . '.html', shell($pubName, $body, 0));
}

// ---------- media list and media info pages ----------
$mediaDir = DOKU_INC . 'data/media';
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($mediaDir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->isDir()) continue;
    $rel = substr($f->getPathname(), strlen($mediaDir) + 1);
    $id = cleanID(str_replace('/', ':', $rel));
    if (!media_ispublic($id)) continue;
    $files[] = ['id' => $id, 'name' => basename($rel),
                'ext' => strtolower($f->getExtension()), 'size' => $f->getSize(), 'mtime' => $f->getMTime()];
}
usort($files, fn($a, $b) => strcasecmp($a['name'], $b['name']));

$rows = '';
foreach ($files as $m) {
    $rel = media_copy($m['id']);
    $preview = '';
    if (in_array($m['ext'], ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'])) {
        $preview = '<img src="' . $rel . '" width="160" alt="" loading="lazy">';
    } elseif (in_array($m['ext'], ['mp4', 'webm', 'ogv', 'mov'])) {
        $preview = '<video src="' . $rel . '" width="160" controls preload="metadata"></video>';
    } elseif (in_array($m['ext'], ['mp3', 'ogg', 'oga', 'wav', 'flac', 'm4a'])) {
        $preview = '<audio src="' . $rel . '" controls preload="none"></audio>';
    }
    $used = [];
    foreach ($use[$m['id']] ?? [] as $pid) {
        $used[] = '<a href="' . flat($pid) . '.html">' . hsc($pageTitle[$pid] ?? $pid) . '</a>';
    }
    $info = 'media-info/' . flat($m['id']) . '.html';
    $rows .= '<li>' . $preview . '<div><a href="' . $info . '">' . hsc($m['name']) . '</a> ('
        . hsc(filesize_h($m['size'])) . ')<br>' . ($used ? 'Used in: ' . implode(', ', $used) : '(not used yet)')
        . '</div></li>';

    $dims = '';
    if (in_array($m['ext'], ['png', 'jpg', 'jpeg', 'gif', 'webp'])) {
        $i = @getimagesize($mediaDir . '/' . str_replace(':', '/', $m['id']));
        if ($i) $dims = '<dt>Dimensions</dt><dd>' . $i[0] . ' × ' . $i[1] . ' px</dd>';
    }
    $infoBody = '<main class="media-detail"><h1>' . hsc($m['name']) . '</h1>'
        . '<div class="media-preview">' . str_replace($rel, '../' . $rel, $preview) . '</div>'
        . '<dl class="media-info"><dt>File size</dt><dd>' . hsc(filesize_h($m['size'])) . '</dd>'
        . '<dt>Last change</dt><dd>' . date('Y-m-d H:i', $m['mtime']) . '</dd>' . $dims
        . '<dt>Used in</dt><dd>' . ($used ? implode(', ', $used) : 'not used yet') . '</dd></dl>'
        . '<p><a href="../' . $rel . '">Download</a></p></main>';
    put($info, shell($m['name'], $infoBody, 1));
}
put('media.html', shell('Media', '<ul class="media-list">' . $rows . '</ul>', 0));

// ---------- publication: all articles, paged by paged.js ----------
$pubBody = '<section class="cover"><h1 class="cover-title">' . hsc($pubName) . '</h1></section>';
foreach (array_reverse($pages) as $p) {
    $ID = $p['id']; $ACT = 'show'; $INFO = pageinfo(); $TOC = null;
    $pubBody .= '<article class="publication-article">' . title_first(rewrite_links(p_wiki_xhtml($p['id'], '', false), 0)) . '</article>';
}
put('publication.html', '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
    . '<title>' . hsc($pubName) . '</title>'
    . '<link rel="stylesheet" href="assets/publication.css">'
    . '<link rel="stylesheet" href="assets/interface.css">'
    . '<link rel="stylesheet" href="assets/footnotes.css">'
    . '<script src="assets/paged.polyfill.js"></script>'
    . '</head><body>' . $pubBody . '</body></html>');

echo 'Exported ' . count($pages) . ' articles, ' . count($files) . ' media files to ' . $outDir . "\n";
