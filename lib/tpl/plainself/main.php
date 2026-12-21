
<?php
/*
 * Plain Self template.
 * Reader view: Articles and Media tabs, article view with table of contents.
 * Logged-in admins get Edit and Revert links and a Logout button.
 * Admin pages use DokuWiki's layout with the admin bar.
 */
if (!defined('DOKU_INC')) die();
require_once __DIR__ . '/settings.php';

$isAdmin   = function_exists('auth_isadmin') && auth_isadmin();
$isHome    = ($ID == $conf['start']) && ($ACT == 'show');
$isArticle = !$isHome && $ACT == 'show';
$isAuthPage = in_array($ACT, ['login', 'logout', 'profile', 'register', 'resendpwd', 'denied'], true);

/** All wiki pages except start, in assigned article order */
function plainself_pagelist()
{
    global $conf;

    $base = DOKU_INC . 'data/pages';
    $out = [];

    if (!is_dir($base)) return $out;

    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($it as $f) {
        if ($f->getExtension() !== 'txt') continue;

        $id = str_replace(
            '/',
            ':',
            substr($f->getPathname(), strlen($base) + 1, -4)
        );

        if ($id === $conf['start']) continue;

        $out[] = [
            'id' => $id,
            'file' => $f->getPathname(),
            'mtime' => $f->getMTime()
        ];
    }

    return plainself_sort_articles($out);
}

/** First image in the text is the cover */
function plainself_cover($file)
{
    $text = @file_get_contents($file);

    if (
        $text &&
        preg_match('/\{\{([^}|?]+\.(?:png|jpe?g|gif|webp|svg))/i', $text, $m)
    ) {
        return trim($m[1]);
    }

    return null;
}

/** Pager */
function plainself_pager($cur, $total, $url)
{
    if ($total < 2) return '';

    $out = '<nav class="pager">';

    if ($cur > 1) {
        $out .= '<a href="' . $url . ($cur - 1) . '">&larr; Newer</a> ';
    }

    $out .= $cur . ' / ' . $total . ' ';

    if ($cur < $total) {
        $out .= '<a href="' . $url . ($cur + 1) . '">Older &rarr;</a>';
    }

    return $out . '</nav>';
}

/** Move article heading above cover image */
function plainself_title_first($html)
{
    if (preg_match('/<h1[^>]*>.*?<\/h1>/s', $html, $m, PREG_OFFSET_CAPTURE)) {
        $h1 = $m[0][0];

        $html = substr_replace(
            $html,
            '',
            $m[0][1],
            strlen($h1)
        );

        $html = $h1 . "\n" . $html;
    }

    return $html;
}

/** Previous version timestamp */
function plainself_previous_version($id)
{
    $base = str_replace(':', '/', $id);
    $times = [];

    foreach (glob(DOKU_INC . 'data/attic/' . $base . '.*.txt.gz') ?: [] as $f) {
        if (preg_match('/\.(\d+)\.txt\.gz$/', $f, $m)) {
            $times[] = (int) $m[1];
        }
    }

    if (!$times) return null;

    rsort($times);

    return $times[0];
}

// Admin pages
// The admin overview needs a login: send guests to the login form.
if ($ACT === 'admin' && !$isAdmin && !headers_sent()) {
    header('Location: ' . wl($conf['start'], ['do' => 'login'], false, '&'));
    exit;
}

$isAdminView = $isAdmin && in_array(
    $ACT,
    ['edit', 'preview', 'media', 'admin', 'index', 'recent'],
    true
);

if ($isAdminView) {
    global $conf;

    $conf['template'] = 'dokuwiki';

    include __DIR__ . '/admin-view.php';

    return;
}

// First-run hint
$plainselfUsers = DOKU_INC . 'conf/users.auth.php';
$plainselfHasAdmin = false;
$plainselfSetupEnabled = getenv('PLAINSELF_ALLOW_FIRST_ADMIN_SETUP') === '1'
    || PHP_SAPI === 'cli-server';

if (is_file($plainselfUsers)) {
    foreach (file($plainselfUsers, FILE_IGNORE_NEW_LINES) as $l) {
        $l = trim($l);

        if ($l === '' || $l[0] === '#') continue;

        $parts = explode(':', $l);

        if (
            in_array(
                'admin',
                array_map('trim', explode(',', end($parts))),
                true
            )
        ) {
            $plainselfHasAdmin = true;
            break;
        }
    }
}

$plainselfLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && empty($_SERVER['HTTP_X_FORWARDED_FOR'])
    && empty($_SERVER['HTTP_X_REAL_IP'])
    && empty($_SERVER['HTTP_CF_CONNECTING_IP']);

$publicationName = plainself_publication_name();

$previous = ($isAdmin && $ACT == 'revisions')
    ? plainself_previous_version($ID)
    : null;
?>

<!DOCTYPE html>
<html lang="<?php echo $conf['lang'] ?>">

<head>
    <meta charset="utf-8" />


    <title>
        <?php tpl_pagetitle() ?>
        [<?php echo strip_tags($publicationName) ?>]
    </title>

    <?php tpl_metaheaders() ?>
    <script src="<?php echo tpl_basedir() ?>js/plainself.js" defer></script>
    <?php if ($isAdmin || ($plainselfLocal && $plainselfSetupEnabled && !$plainselfHasAdmin)) : ?><link rel="stylesheet" href="<?php echo DOKU_BASE ?>lib/tpl/plainself/css/admin-frontend.css" /><?php endif ?>

    <meta name="viewport" content="width=device-width,initial-scale=1" />

    <?php echo tpl_favicon(['favicon', 'mobile']) ?>
</head>

<body data-base-url="<?php echo hsc(DOKU_BASE) ?>" data-on-home="<?php echo $isHome ? 'true' : 'false' ?>">
<?php if ($isAdmin && !$isAuthPage) : ?>
<nav class="admin-frontend" aria-label="Admin">
    <a href="<?php echo DOKU_BASE ?>admin.php">Admin Panel</a>
    <?php if (!$isHome && $ACT == 'show') : ?>
        <a href="<?php echo wl($ID, ['do' => 'edit']) ?>">Edit</a>
    <?php endif ?>
    <form action="<?php echo DOKU_BASE ?>doku.php?do=admin" method="post" class="static-export-form">
        <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
        <input type="hidden" name="plainself" value="static-export" />
        <button type="submit">Build static site</button>
    </form>
    <form action="<?php echo DOKU_BASE ?>doku.php" method="get" class="logout-form">
        <input type="hidden" name="id" value="<?php echo hsc($conf['start']) ?>" />
        <input type="hidden" name="do" value="logout" />
        <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
        <button type="submit">Logout</button>
    </form>
</nav>
<?php endif ?>

<a href="/">
    <h1 class="publication-title">
        <?php echo hsc($publicationName) ?>
    </h1>
    </a>

<div class="wrap">

    <?php if ($plainselfLocal && $plainselfSetupEnabled && !$plainselfHasAdmin) : ?>
        <p class="setup-hint">
            <a href="<?php echo DOKU_BASE ?>wikiadmin/setup.php">
                No admin account yet: create one
            </a>
        </p>
    <?php endif ?>

    <header class="top">

        <?php if (!$isAuthPage) : ?>
        <nav class="tabstrip" role="tablist">
            <a href="<?php echo wl($conf['start']) ?>" role="tab" class="tab<?php echo $isHome ? ' active' : '' ?>" data-tab="articles" aria-selected="<?php echo $isHome ? 'true' : 'false' ?>">Articles</a>
            <a href="#media" role="tab" class="tab" data-tab="media" aria-selected="false">Media</a>
        </nav>
        <?php endif ?>

    </header>

    <div id="view-articles">

        <?php html_msgarea() ?>

        <?php if ($isHome) :

            $all = plainself_pagelist();
            $perPage = 6;

            $total = max(1, (int) ceil(count($all) / $perPage));

            $cur = max(
                1,
                min($total, (int) ($_GET['p'] ?? 1))
            );

            $list = array_slice(
                $all,
                ($cur - 1) * $perPage,
                $perPage
            );

            $pagerUrl = DOKU_BASE . 'doku.php?id=' .
                rawurlencode($ID) . '&p=';

        ?>

            <details class="publication-options" id="publication-options">

                <summary id="publication-summary">
                    Publication options
                </summary>

                <form
                    id="publication-selection"
                    action="<?php echo DOKU_BASE ?>publication.php"
                    method="get"
                >

                    <p class="home-links">
                        <a href="<?php echo DOKU_BASE ?>publication.php">
                            Create publication with all articles
                        </a>
                    </p>

                    <p class="publication-selection-tools">

                        <label>
                            <input
                                type="checkbox"
                                id="select-all-articles"
                            />
                            Select all articles on this page
                        </label>

                    </p>

                    <ul class="publication-checkboxes">

                        <?php foreach ($list as $p) : ?>

                            <li>
                                <label>

                                    <input
                                        type="checkbox"
                                        name="ids[]"
                                        value="<?php echo hsc($p['id']) ?>"
                                        class="article-checkbox"
                                    />

                                    <?php echo hsc(
                                        p_get_first_heading($p['id']) ?: $p['id']
                                    ) ?>

                                </label>
                            </li>

                        <?php endforeach ?>

                    </ul>

                    <button type="submit">
                        Create publication from selected articles
                    </button>

                    <button
                        type="button"
                        id="clear-publication-selection"
                    >
                        Clear selection
                    </button>

                </form>

            </details>

            <ul class="grid" id="articlelist">

                <?php foreach ($list as $p) :

                    $cover = plainself_cover($p['file']);
                    $articleUrl = wl($p['id']);

                ?>

                    <li>

                        <a
                            class="article-card"
                            href="<?php echo $articleUrl ?>"
                        >

                            <?php if ($cover) : ?>

                                <img
                                    src="<?php echo ml($cover, ['w' => 400]) ?>"
                                    alt=""
                                />

                            <?php endif ?>

                            <span class="article-title">
                                <?php echo hsc(
                                    p_get_first_heading($p['id']) ?: $p['id']
                                ) ?>
                            </span>

                            <span class="date">
                                <?php echo date('Y-m-d', $p['mtime']) ?>
                            </span>

                        </a>

                    </li>

                <?php endforeach ?>

            </ul>

            <?php echo plainself_pager($cur, $total, $pagerUrl) ?>

        <?php else :

            ob_start();

            tpl_content();

            $content = ob_get_clean();

            if ($isArticle) {
                $content = plainself_title_first($content);
            }

            $toc = $isArticle ? tpl_toc(true) : '';

        ?>

            <div class="layout">

                <aside class="toc">

                    <?php echo $toc ?>

                    <nav class="tools">

                        <a href="<?php echo DOKU_BASE ?>publication.php?ids=<?php echo rawurlencode($ID) ?>">
                            Create Publication (Article)
                        </a>

                    </nav>

                </aside>

                <main class="article">

                    <nav class="tabs">

                        <a
                            href="<?php echo wl($ID) ?>"
                            class="<?php echo ($ACT == 'show') ? 'active' : '' ?>"
                        >
                            Read
                        </a>

                        <a
                            href="<?php echo wl($ID, ['do' => 'revisions']) ?>"
                            class="<?php echo ($ACT == 'revisions') ? 'active' : '' ?>"
                        >
                            Versions
                        </a>

                        <a
                            href="<?php echo wl($ID, ['do' => 'source']) ?>"
                            class="<?php echo ($ACT == 'source') ? 'active' : '' ?>"
                        >
                            Source
                        </a>

                    </nav>

                    <?php if ($previous) : ?>

                        <nav class="tools">

                            <a href="<?php echo wl($ID, [
                                'do' => 'revert',
                                'rev' => $previous,
                                'sectok' => getSecurityToken()
                            ]) ?>">
                                Revert to the previous version
                            </a>

                        </nav>

                    <?php endif ?>

                    <?php echo $content ?>

                </main>

            </div>

        <?php endif ?>

    </div>

    <div id="view-media" hidden>

        <div id="media-slot"></div>

    </div>

</div>



</body>
</html>
