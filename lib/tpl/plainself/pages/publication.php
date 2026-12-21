
<?php
/*
 * Publication: one or more articles as a single paged document for A4 output.
 *
 * publication.php                 all articles, in assigned article order
 * publication.php?ids[]=a&ids[]=b selected articles
 * publication.php?ids=a,b        comma-separated article IDs
 *
 * Styling: lib/tpl/plainself/publication/publication.css
 * Paging:  lib/tpl/plainself/publication/paged.polyfill.js
 */

if (!defined('DOKU_INC')) {
    define('DOKU_INC', dirname(__DIR__, 4) . '/');
}

require_once DOKU_INC . 'inc/init.php';
require_once DOKU_INC . 'inc/parserutils.php';
require_once DOKU_INC . 'lib/tpl/plainself/settings.php';

$pubDir = DOKU_BASE . 'lib/tpl/plainself/publication/';

$title = trim((string) ($_GET['title'] ?? ''))
    ?: plainself_publication_name();

/*
 * Read selected article IDs.
 * Supports both ids[] and comma-separated ids.
 */
$ids = [];
$idsParam = $_GET['ids'] ?? '';

if (is_array($idsParam)) {
    foreach ($idsParam as $raw) {
        if (!is_string($raw)) continue;

        $id = cleanID(trim($raw));

        if ($id !== '') {
            $ids[] = $id;
        }
    }
} elseif (is_string($idsParam) && trim($idsParam) !== '') {
    foreach (explode(',', $idsParam) as $raw) {
        $id = cleanID(trim($raw));

        if ($id !== '') {
            $ids[] = $id;
        }
    }
}

/* Remove duplicate IDs. */
$ids = array_values(array_unique($ids));

/*
 * No IDs supplied: include all articles in their assigned order.
 */
if (!$ids) {
    $dir = DOKU_INC . 'data/pages';
    $found = [];

    if (is_dir($dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $dir,
                FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $f) {
            if ($f->getExtension() !== 'txt') continue;

            $id = str_replace(
                '/',
                ':',
                substr(
                    $f->getPathname(),
                    strlen($dir) + 1,
                    -4
                )
            );

            if ($id === $conf['start']) continue;

            $found[] = [
                'id' => $id,
                'mtime' => $f->getMTime()
            ];
        }
    }

    $found = plainself_sort_articles($found);

    foreach ($found as $f) {
        $ids[] = $f['id'];
    }
}

/*
 * Only include existing pages the visitor is allowed to read.
 */
$ids = array_values(array_filter(
    $ids,
    fn($id) =>
        page_exists($id) &&
        auth_quickaclcheck($id) >= AUTH_READ
));

?>
<!DOCTYPE html>
<html lang="<?php echo hsc($conf['lang']) ?>">

<head>
    <meta charset="utf-8" />

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    />

    <title><?php echo hsc($title) ?></title>

    <link
        rel="stylesheet"
        href="<?php echo $pubDir ?>publication.css"
    />

<script>
window.PagedConfig = {
    auto: true
};
</script>



<script src="<?php echo $pubDir ?>paged.polyfill.js"></script>

    <link
        rel="stylesheet"
        href="<?php echo $pubDir ?>interface.css"
    />
</head>


<body>

<section class="cover">
    <h1 class="cover-title">
        <?php echo hsc($title) ?>
    </h1>
</section>

<?php foreach ($ids as $id) : ?>

    <article
        class="publication-article"
        id="<?php echo hsc(str_replace(':', '-', $id)) ?>"
    >
        <?php echo p_wiki_xhtml($id, '', false) ?>
    </article>

<?php endforeach ?>

</body>



</html>
