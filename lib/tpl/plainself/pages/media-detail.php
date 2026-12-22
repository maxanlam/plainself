<?php
/* Single media page: preview, all file information, copyright notice and the pages that use the file. */
if (!defined('DOKU_INC')) define('DOKU_INC', dirname(__DIR__, 4) . '/');   // lib/tpl/plainself/pages -> wiki root
require_once DOKU_INC . 'inc/init.php';
require_once DOKU_INC . 'inc/parserutils.php';
require_once DOKU_INC . 'inc/JpegMeta.php';
require_once DOKU_INC . 'lib/tpl/plainself/settings.php';

$publicationName = plainself_publication_name();
$id   = cleanID($_GET['id'] ?? '');
$path = DOKU_INC . 'data/media/' . str_replace(':', '/', $id);
$ok   = $id !== '' && is_file($path) && auth_quickaclcheck($id) >= AUTH_READ;
$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

/** pages that use this file, oldest first */
function detail_used_in($id)
{
    $base = DOKU_INC . 'data/pages';
    $used = [];
    if (!is_dir($base)) return $used;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    $files = [];
    foreach ($it as $f) {
        if ($f->getExtension() === 'txt') $files[$f->getMTime()][] = $f;
    }
    ksort($files);
    foreach ($files as $group) {
        foreach ($group as $f) {
            $pid = str_replace('/', ':', substr($f->getPathname(), strlen($base) + 1, -4));
            $text = (string) file_get_contents($f->getPathname());
            if (preg_match_all('/\{\{([^}|?#]+)/', $text, $m)) {
                foreach ($m[1] as $ref) {
                    if (strpos($ref, '://') === false && cleanID($ref) === $id) { $used[$pid] = $pid; }
                }
            }
        }
    }
    return array_values($used);
}

$cssLink = DOKU_BASE . 'lib/tpl/plainself/css/style.css';
?><!DOCTYPE html>
<html lang="<?php echo $conf['lang'] ?>">
<head>
    <meta charset="utf-8" />
    <title><?php echo hsc($ok ? $id : 'Not found') ?> [<?php echo strip_tags($conf['title']) ?>]</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="<?php echo $cssLink ?>" />
    <?php if (auth_isadmin()) : ?><link rel="stylesheet" href="<?php echo DOKU_BASE ?>lib/tpl/plainself/css/admin-frontend.css" /><?php endif ?>
</head>
<body>
    <?php include __DIR__ . '/../admin-frontend-header.php' ?>
    <a href="<?php echo DOKU_BASE ?>">
    <h1 class="publication-title">
        <?php echo hsc($publicationName) ?>
    </h1>
    </a>
<div class="wrap">
<header class="top">
    <div class="tabstrip">
        <a href="<?php echo DOKU_BASE ?>doku.php?id=<?php echo rawurlencode($conf['start']) ?>" class="tab">Articles</a>
        <a href="<?php echo DOKU_BASE ?>media.php" class="tab active">Media</a>
    </div>
</header>

<?php if (!$ok) : ?>
    <p>This file does not exist or is not public.</p>
<?php else :
    $url      = ml($id);
    $image    = in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp', 'svg']);
    $video    = in_array($ext, ['mp4', 'webm', 'ogv', 'mov']);
    $audio    = in_array($ext, ['mp3', 'ogg', 'oga', 'wav', 'flac', 'm4a']);
    $text     = in_array($ext, ['txt', 'md', 'csv', 'tsv']);
    $size     = filesize($path);
    $info     = [];
    $info[]   = ['Type', strtoupper($ext) . ' file'];
    $info[]   = ['File size', filesize_h($size)];
    $info[] = ['Last change', date('Y-m-d H:i', filemtime($path))];
    if ($image) {
        $i = @getimagesize($path);
        if ($i) {
            $info[] = ['Dimensions', $i[0] . ' × ' . $i[1] . ' px'];
        }
    }
    $copyright = '';
    if (in_array($ext, ['jpg', 'jpeg'])) {
        try {
            $meta = new JpegMeta($path);
            $meta->_parseAll();
            $copyright = (string) ($meta->getField('Iptc.Copyright') ?? '');
        } catch (Throwable $e) {
            $copyright = '';
        }
    }
    $used = detail_used_in($id);
?>
<main class="media-detail">
    <h1><?php echo hsc(basename($path)) ?></h1>

    <div class="media-preview">
        <?php if ($image) : ?><img src="<?php echo $url ?>" alt="" />
        <?php elseif ($video) : ?><video src="<?php echo $url ?>" controls preload="metadata"></video>
        <?php elseif ($audio) : ?><audio src="<?php echo $url ?>" controls preload="metadata"></audio>
        <?php else : ?><p><a href="<?php echo $url ?>">Open file</a></p>
        <?php endif ?>
    </div>

    <dl class="media-info">
        <?php foreach ($info as [$label, $value]) : ?>
            <dt><?php echo hsc($label) ?></dt><dd><?php echo hsc((string) $value) ?></dd>
        <?php endforeach ?>
        <?php if ($copyright !== '') : ?>
            <dt>Copyright</dt><dd><?php echo hsc($copyright) ?></dd>
        <?php endif ?>
    </dl>

    <h2>Used in</h2>
    <?php if ($used) : ?>
        <ul>
        <?php foreach ($used as $pid) : ?>
            <li><a href="<?php echo wl($pid) ?>"><?php echo hsc(p_get_first_heading($pid) ?: $pid) ?></a></li>
        <?php endforeach ?>
        </ul>
    <?php else : ?>
        <p>Not used in any article yet.</p>
    <?php endif ?>

    <p><a href="<?php echo $url ?>">Download</a></p>
</main>
<?php endif ?>
</div>
</body>
</html>
