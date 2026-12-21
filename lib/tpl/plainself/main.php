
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
    <?php if ($isAdmin || ($plainselfLocal && $plainselfSetupEnabled && !$plainselfHasAdmin)) : ?><link rel="stylesheet" href="<?php echo DOKU_BASE ?>lib/tpl/plainself/css/admin-frontend.css" /><?php endif ?>

    <meta name="viewport" content="width=device-width,initial-scale=1" />

    <?php echo tpl_favicon(['favicon', 'mobile']) ?>
</head>

<body>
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

<script>
(function () {

    var DOKU_BASE_URL = <?php echo json_encode(DOKU_BASE) ?>;
    var onHome = <?php echo json_encode((bool) $isHome) ?>;

    var mediaLoaded = false;

    var slot = document.getElementById('media-slot');

    /*
     * Cross-page publication selection.
     * Selections are stored in sessionStorage for this browser tab.
     */
    var selectionKey = 'plainself-publication-selection';
    var selectAll = document.getElementById('select-all-articles');
    var articleCheckboxes = document.querySelectorAll('.article-checkbox');
    var selectionForm = document.getElementById('publication-selection');
    var publicationSummary = document.getElementById('publication-summary');
    var clearSelectionButton = document.getElementById('clear-publication-selection');

    function readSelection() {
        try {
            var stored = sessionStorage.getItem(selectionKey);

            if (!stored) return [];

            var parsed = JSON.parse(stored);

            if (!Array.isArray(parsed)) return [];

            return Array.from(new Set(
                parsed.filter(function (id) {
                    return typeof id === 'string' && id.length > 0;
                })
            ));

        } catch (error) {
            console.warn('Could not read publication selection.', error);
            return [];
        }
    }

    function saveSelection(ids) {
        try {
            sessionStorage.setItem(
                selectionKey,
                JSON.stringify(Array.from(new Set(ids)))
            );
        } catch (error) {
            console.warn('Could not save publication selection.', error);
        }
    }

    function updatePublicationSummary(ids) {
        if (!publicationSummary) return;

        var count = ids.length;

        publicationSummary.textContent =
            count > 0
                ? 'Publication options · ' + count + ' selected'
                : 'Publication options';
    }

    function updatePageCheckboxes(ids) {
        var selectedSet = new Set(ids);

        articleCheckboxes.forEach(function (cb) {
            cb.checked = selectedSet.has(cb.value);
        });

        if (selectAll) {
            var boxes = Array.from(articleCheckboxes);

            selectAll.checked =
                boxes.length > 0 &&
                boxes.every(function (box) {
                    return box.checked;
                });

            selectAll.indeterminate =
                boxes.some(function (box) {
                    return box.checked;
                }) && !selectAll.checked;
        }
    }

    function updateSelectionFromPage() {
        var ids = readSelection();
        var selectedSet = new Set(ids);

        articleCheckboxes.forEach(function (cb) {
            if (cb.checked) {
                selectedSet.add(cb.value);
            } else {
                selectedSet.delete(cb.value);
            }
        });

        ids = Array.from(selectedSet);

        saveSelection(ids);
        updatePublicationSummary(ids);
    }

    if (selectionForm) {

        var savedSelection = readSelection();

        updatePageCheckboxes(savedSelection);
        updatePublicationSummary(savedSelection);

        articleCheckboxes.forEach(function (cb) {

            cb.addEventListener('change', function () {
                updateSelectionFromPage();
                updatePageCheckboxes(readSelection());
            });

        });

        if (selectAll) {

            selectAll.addEventListener('change', function () {

                articleCheckboxes.forEach(function (cb) {
                    cb.checked = selectAll.checked;
                });

                updateSelectionFromPage();
                updatePageCheckboxes(readSelection());

            });

        }

        if (clearSelectionButton) {

            clearSelectionButton.addEventListener('click', function () {

                saveSelection([]);
                updatePageCheckboxes([]);
                updatePublicationSummary([]);

            });

        }

        selectionForm.addEventListener('submit', function (e) {

            var ids = readSelection();

            if (!ids.length) {
                e.preventDefault();
                alert('Please select at least one article.');
                return;
            }

            /*
             * Remove the visible page checkboxes from the submitted form.
             * The hidden inputs below contain the complete cross-page selection.
             */
            articleCheckboxes.forEach(function (cb) {
                cb.disabled = true;
            });

            /*
             * Remove any previously generated hidden IDs.
             */
            selectionForm.querySelectorAll(
                'input[data-publication-hidden="true"]'
            ).forEach(function (input) {
                input.remove();
            });

            /*
             * Submit every selected article, including those from other pages.
             */
            ids.forEach(function (id) {

                var input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                input.setAttribute('data-publication-hidden', 'true');

                selectionForm.appendChild(input);

            });

        });

    }

    function showView(name) {

        document.querySelectorAll('[data-tab]').forEach(function (t) {

            var on = t.getAttribute('data-tab') === name;

            t.classList.toggle('active', on);

            t.setAttribute(
                'aria-selected',
                on ? 'true' : 'false'
            );

        });

        document.getElementById('view-articles').hidden =
            (name !== 'articles');

        document.getElementById('view-media').hidden =
            (name !== 'media');

        if (name === 'media' && !mediaLoaded) {

            mediaLoaded = true;

            loadMedia(DOKU_BASE_URL + 'media.php?fragment=1');

        }

    }

    function loadMedia(url) {

        fetch(url)
            .then(function (r) {
                if (!r.ok) throw new Error('Media request failed');
                return r.text();
            })
            .then(function (html) {

                slot.innerHTML = html;

                makeMediaCardsClickable();

            })
            .catch(function (error) {

                console.error(error);

                slot.innerHTML =
                    '<p class="media-error">Could not load media.</p>';

            });

    }

    function makeMediaCardsClickable() {

        var links = slot.querySelectorAll('a');

        links.forEach(function (link) {

            if (link.dataset.cardEnhanced === 'true') return;

            var item = link.closest(
                'li, .media-item, .media-card, .file, .thumb, .image, .dokuwiki div'
            );

            if (!item || !item.contains(link)) return;

            if (
                item.querySelector('a.media-card-link') ||
                item.tagName.toLowerCase() === 'a'
            ) return;

            var href = link.getAttribute('href') || '';

            if (!href) return;

            if (
                !link.querySelector('img') &&
                !link.textContent.trim()
            ) return;

            link.dataset.cardEnhanced = 'true';

            item.classList.add('media-card-clickable');

        });

    }

    slot.addEventListener('click', function (e) {

        var link = e.target.closest
            ? e.target.closest('a')
            : null;

        if (!link || !slot.contains(link)) return;

        if (
            link.target === '_blank' ||
            e.ctrlKey ||
            e.metaKey ||
            e.shiftKey ||
            e.altKey
        ) return;

        if (link.hasAttribute('data-page')) {

            e.preventDefault();

            loadMedia(
                DOKU_BASE_URL + link.getAttribute('href')
            );

        }

    });

    document.querySelectorAll('[data-tab]').forEach(function (t) {

        t.addEventListener('click', function (e) {

            var name = t.getAttribute('data-tab');

            if (name === 'articles' && !onHome) {
                return;
            }

            e.preventDefault();

            showView(name);

        });

    });

    document.querySelectorAll('[data-print]').forEach(function (btn) {

        btn.addEventListener('click', function () {
            window.print();
        });

    });

    // Images in articles open the media detail page, like the Media tab.
    document.querySelectorAll('.article a.media').forEach(function (a) {
        var href = a.getAttribute('href') || '';
        var m = href.match(/[?&]media=([^&]+)/);
        var id = m ? decodeURIComponent(m[1]) : null;
        if (!id) {
            var p = href.match(/\/_media\/([^?#]+)/);
            if (p) id = decodeURIComponent(p[1]).replace(/\//g, ':');
        }
        if (id) {
            a.setAttribute('href', DOKU_BASE_URL + 'media-detail.php?id=' + encodeURIComponent(id));
        }
    });


})();
</script>

</body>
</html>
