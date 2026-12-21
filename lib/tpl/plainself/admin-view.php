<?php
/* Admin view: DokuWiki's page layout for edit, media, pages, recent changes and admin.
 * The Overview (do=admin without a subpage) is a dashboard with the publication name setting. */
if (!defined('DOKU_INC')) die();
require_once __DIR__ . '/settings.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['plainself'] ?? '') === 'static-export') {
    if (!auth_isadmin() || !checkSecurityToken()) {
        http_response_code(403);
        exit('Static export requires administrator access and a valid form token.');
    }

    define('PLAINSELF_ADMIN_STATIC_EXPORT', true);
    $bufferLevel = ob_get_level();
    ob_start();
    $zipPath = null;
    $exportDir = null;
    try {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP ZIP extension is required to download a static site archive.');
        }

        $exportDir = tempnam(sys_get_temp_dir(), 'plainself-export-');
        if ($exportDir === false) {
            throw new RuntimeException('Could not create a temporary export directory.');
        }
        if (!unlink($exportDir)) {
            throw new RuntimeException('Could not prepare a temporary export directory.');
        }
        define('PLAINSELF_EXPORT_DIR', $exportDir);

        require DOKU_INC . 'bin/plainself-export.php';
        ob_end_clean();

        $zipPath = tempnam(sys_get_temp_dir(), 'plainself-static-');
        if ($zipPath === false) {
            throw new RuntimeException('Could not create a temporary ZIP file.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not open the temporary ZIP file.');
        }

        $exportRoot = realpath($exportDir);
        if ($exportRoot === false) {
            throw new RuntimeException('Static export directory was not created.');
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($exportRoot, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            if (!$file->isFile() || $file->isLink()) continue;
            $relativePath = substr($file->getPathname(), strlen($exportRoot) + 1);
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            if (!$zip->addFile($file->getPathname(), $relativePath)) {
                throw new RuntimeException('Could not add an export file to the ZIP archive.');
            }
        }
        if (!$zip->close()) {
            throw new RuntimeException('Could not finish the ZIP archive.');
        }

        try {
            rrmdir($exportRoot);
            $exportDir = null;
        } catch (RuntimeException $e) {
            error_log('Plain Self static export cleanup failed: ' . $e->getMessage());
        }

        $download = fopen($zipPath, 'rb');
        if ($download === false) {
            throw new RuntimeException('Could not read the completed ZIP archive.');
        }
        $zipStat = fstat($download);
        if ($zipStat === false) {
            fclose($download);
            throw new RuntimeException('Could not determine the ZIP archive size.');
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="plainself-static-site.zip"');
        header('Content-Length: ' . $zipStat['size']);
        header('Cache-Control: no-store');
        if (fpassthru($download) === false) {
            error_log('Plain Self static export failed: Could not stream the ZIP archive.');
        }
        fclose($download);
        if (!unlink($zipPath)) {
            error_log('Plain Self static export failed: Could not remove the temporary ZIP archive.');
        }
        $zipPath = null;
    } catch (RuntimeException $e) {
        while (ob_get_level() > $bufferLevel) ob_end_clean();
        if ($zipPath !== null && is_file($zipPath)) unlink($zipPath);
        if ($exportDir !== null && is_dir($exportDir) && function_exists('rrmdir')) {
            try {
                rrmdir($exportDir);
            } catch (RuntimeException $cleanupError) {
                error_log('Plain Self static export cleanup failed: ' . $cleanupError->getMessage());
            }
        }
        error_log('Plain Self static export failed: ' . $e->getMessage());
        header('Location: ' . DOKU_BASE . 'doku.php?do=admin&static_export=0');
        exit;
    }
    exit;
}

// save the publication name from the dashboard form
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['plainself'] ?? '') === 'publication-name') {
    if (checkSecurityToken()) {
        $saved = plainself_save_publication_name($_POST['publication_name'] ?? '');
        if (!headers_sent()) {
            header('Location: ' . DOKU_BASE . 'doku.php?do=admin&saved=' . ($saved ? '1' : '0'));
            exit;
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['plainself'] ?? '') === 'article-order') {
    $saved = auth_isadmin() && checkSecurityToken()
        && plainself_save_article_order($_POST['article_order'] ?? null);
    if (!headers_sent()) {
        header('Location: ' . DOKU_BASE . 'doku.php?do=admin&order_saved=' . ($saved ? '1' : '0'));
        exit;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['plainself'] ?? '') === 'article-order-reset') {
    $saved = auth_isadmin() && checkSecurityToken() && plainself_reset_article_order();
    if (!headers_sent()) {
        header('Location: ' . DOKU_BASE . 'doku.php?do=admin&order_reset=' . ($saved ? '1' : '0'));
        exit;
    }
}

/** counts and the last change, for the dashboard */
function plainself_admin_stats()
{
    $s = ['articles' => 0, 'pages' => 0, 'media' => 0, 'users' => 0, 'last' => 0];
    $pagesDir = DOKU_INC . 'data/pages';
    if (is_dir($pagesDir)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pagesDir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'txt') continue;
            $id = str_replace('/', ':', substr($f->getPathname(), strlen($pagesDir) + 1, -4));
            $s['pages']++;
            if (strpos($id, ':') === false) $s['articles']++;
            $s['last'] = max($s['last'], $f->getMTime());
        }
    }

    $mediaDir = DOKU_INC . 'data/media';
    if (is_dir($mediaDir)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($mediaDir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) { if (!$f->isDir()) $s['media']++; }
    }

    $users = DOKU_INC . 'conf/users.auth.php';
    if (is_file($users)) {
        foreach (file($users, FILE_IGNORE_NEW_LINES) as $l) {
            $l = trim($l);
            if ($l !== '' && $l[0] !== '#') $s['users']++;
        }
    }
    return $s;
}

$isOverview = ($ACT === 'admin') && empty($_GET['page']);
?><!DOCTYPE html>
<html lang="<?php echo $conf['lang'] ?>" dir="<?php echo $lang['direction'] ?>" class="no-js">
<head>
    <meta charset="utf-8" />
    <title><?php tpl_pagetitle() ?> [Admin · <?php echo strip_tags(plainself_publication_name()) ?>]</title>
    <?php tpl_metaheaders() ?>
    <link rel="stylesheet" href="<?php echo DOKU_BASE ?>lib/tpl/plainself/css/admin.css" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <?php echo tpl_favicon(['favicon', 'mobile']) ?>
</head>
<body>
<div id="dokuwiki__site"><div id="dokuwiki__top" class="site <?php echo tpl_classes(); ?>">

    <header id="dokuwiki__header"><div class="pad group">
        <div class="headings">
            <h1><a href="<?php echo wl($conf['start']) ?>"><?php echo hsc(plainself_publication_name()) ?></a></h1>
        </div>
    </div></header>

    <?php include __DIR__ . '/admin-menu.php'; ?>

    <div class="wrapper group">
        <main id="dokuwiki__content"><div class="pad group">
            <?php html_msgarea() ?>
            <div class="page group">
<?php if ($isOverview) :
    $s = plainself_admin_stats();
?>
                <div class="dash">
                    <h1>Overview</h1>
                      <h2>Publication title</h2>
                    <?php if (isset($_GET['saved'])) : ?>
                        <p><?php echo $_GET['saved'] === '1' ? 'Publication name saved.' : 'Name is empty or too long.' ?></p>
                    <?php endif ?>
                    <?php if (isset($_GET['order_saved'])) : ?>
                        <p><?php echo $_GET['order_saved'] === '1' ? 'Article order saved.' : 'Article order was not saved. Reload the page and try again.' ?></p>
                    <?php endif ?>
                    <?php if (isset($_GET['order_reset'])) : ?>
                        <p><?php echo $_GET['order_reset'] === '1' ? 'Original newest-changed-first order restored.' : 'Article order could not be reset.' ?></p>
                    <?php endif ?>
                    <form method="post" action="<?php echo DOKU_BASE ?>doku.php?do=admin" class="settings-form">
                        <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
                        <input type="hidden" name="plainself" value="publication-name" />
                        <label>Name shown as heading and on print<br />
                            <input type="text" name="publication_name" maxlength="120" value="<?php echo hsc(plainself_publication_name()) ?>" />
                        </label>
                        <button type="submit">Save name</button>
                    </form>
                    <h2>DokuWiki settings</h2>
                    <ul class="dash-actions">
                        <li><a href="<?php echo DOKU_BASE ?>doku.php?do=admin&amp;page=config">Configuration</a></li>
                        <li><a href="<?php echo DOKU_BASE ?>doku.php?do=admin&amp;page=usermanager">User manager</a></li>
                        <li><a href="<?php echo DOKU_BASE ?>doku.php?do=admin&amp;page=acl">Access rights</a></li>
                    </ul>

                    <div class="dash-stats">
                        <div class="stat"><span class="num"><?php echo $s['pages'] ?></span><span class="lbl">Wiki pages</span></div>
                        <div class="stat"><span class="num"><?php echo $s['media'] ?></span><span class="lbl">Media files</span></div>
                        <div class="stat"><span class="num"><?php echo $s['users'] ?></span><span class="lbl">Accounts</span></div>
                        <div class="stat"><span class="num"><?php echo $s['last'] ? date('Y-m-d', $s['last']) : '–' ?></span><span class="lbl">Last change</span></div>
                    </div>

                    <?php $articles = plainself_pagelist(); ?>
                    <h2>Articles (<?php echo count($articles) ?>)</h2>
                    <p>Drag rows or use Up and Down to set publication order. Use the other actions to edit, view versions, or delete an article.</p>
                    <?php if ($articles) : ?>
                    <form method="post" action="<?php echo DOKU_BASE ?>doku.php?do=admin" id="article-order-form">
                        <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
                        <input type="hidden" name="plainself" value="article-order" />
                    </form>
                    <ol class="article-order-list" id="article-order-list" aria-label="Articles in publication order">
                        <?php foreach ($articles as $position => $p) : ?>
                            <li class="article-order-item" draggable="true" data-page-id="<?php echo hsc($p['id']) ?>">
                                <input type="hidden" form="article-order-form" name="article_order[]" value="<?php echo hsc($p['id']) ?>" />
                                <span class="article-order-index"><?php echo $position + 1 ?></span>
                                <a class="article-order-title" href="<?php echo wl($p['id']) ?>"><?php echo hsc(p_get_first_heading($p['id']) ?: $p['id']) ?></a>
                                <time class="article-order-changed" datetime="<?php echo date('c', $p['mtime']) ?>">Changed <?php echo date('Y-m-d H:i', $p['mtime']) ?></time>
                                <span class="article-order-actions">
                                    <a href="<?php echo DOKU_BASE ?>doku.php?id=<?php echo rawurlencode($p['id']) ?>&amp;do=edit">edit</a>
                                    <a href="<?php echo wl($p['id'], ['do' => 'revisions']) ?>">versions</a>
                                    <form method="post" action="<?php echo DOKU_BASE ?>admin-delete.php" class="inline-delete"
                                          onsubmit="return confirm('Delete this page and all its versions? This cannot be undone.');">
                                        <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
                                        <input type="hidden" name="id" value="<?php echo hsc($p['id']) ?>" />
                                        <input type="hidden" name="back" value="admin" />
                                        <button type="submit">delete</button>
                                    </form>
                                </span>
                                <span class="article-order-controls">
                                    <button type="button" class="article-order-up" aria-label="Move <?php echo hsc(p_get_first_heading($p['id']) ?: $p['id']) ?> up">Up</button>
                                    <button type="button" class="article-order-down" aria-label="Move <?php echo hsc(p_get_first_heading($p['id']) ?: $p['id']) ?> down">Down</button>
                                </span>
                            </li>
                        <?php endforeach ?>
                    </ol>
                    <p id="article-order-status" class="visually-hidden" aria-live="polite"></p>
                    <div class="article-order-buttons">
                        <button type="submit" form="article-order-form">Save article order</button>
                        <form method="post" action="<?php echo DOKU_BASE ?>doku.php?do=admin">
                            <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
                            <input type="hidden" name="plainself" value="article-order-reset" />
                            <button type="submit">Reset to newest-changed-first order</button>
                        </form>
                    </div>
                    <script>
                    (function () {
                        var list = document.getElementById('article-order-list');
                        var form = document.getElementById('article-order-form');
                        var status = document.getElementById('article-order-status');
                        if (!list || !form) return;

                        var draggedItem = null;

                        function announceOrder() {
                            var items = Array.from(list.children);
                            items.forEach(function (item, index) {
                                item.querySelector('.article-order-index').textContent = index + 1;
                                item.querySelector('.article-order-up').disabled = index === 0;
                                item.querySelector('.article-order-down').disabled = index === items.length - 1;
                            });
                            status.textContent = 'Order updated.';
                        }

                        list.addEventListener('click', function (event) {
                            var button = event.target.closest('button');
                            if (!button) return;
                            var item = button.closest('.article-order-item');
                            if (!item) return;

                            if (button.classList.contains('article-order-up') && item.previousElementSibling) {
                                list.insertBefore(item, item.previousElementSibling);
                            } else if (button.classList.contains('article-order-down') && item.nextElementSibling) {
                                list.insertBefore(item.nextElementSibling, item);
                            } else {
                                return;
                            }
                            announceOrder();
                            button.focus();
                        });

                        list.addEventListener('dragstart', function (event) {
                            var item = event.target.closest('.article-order-item');
                            if (!item || event.target.closest('button, form')) {
                                event.preventDefault();
                                return;
                            }
                            draggedItem = item;
                            event.dataTransfer.effectAllowed = 'move';
                            event.dataTransfer.setData('text/plain', draggedItem.dataset.pageId);
                            draggedItem.classList.add('is-dragging');
                        });

                        list.addEventListener('dragover', function (event) {
                            if (!draggedItem) return;
                            event.preventDefault();
                            var target = event.target.closest('.article-order-item');
                            if (!target || target === draggedItem) return;
                            var bounds = target.getBoundingClientRect();
                            var insertAfter = event.clientY > bounds.top + bounds.height / 2;
                            list.insertBefore(draggedItem, insertAfter ? target.nextElementSibling : target);
                        });

                        list.addEventListener('drop', function (event) {
                            if (!draggedItem) return;
                            event.preventDefault();
                            announceOrder();
                        });

                        list.addEventListener('dragend', function () {
                            if (draggedItem) draggedItem.classList.remove('is-dragging');
                            draggedItem = null;
                            announceOrder();
                        });

                        form.addEventListener('submit', function () {
                            Array.from(list.children).forEach(function (item) {
                                item.querySelector('input[name="article_order[]"]').value = item.dataset.pageId;
                            });
                        });

                        announceOrder();
                    })();
                    </script>
                    <?php else : ?>
                        <p>No articles yet.</p>
                    <?php endif ?>

                    <section class="static-export">
                        <h2>Static site</h2>
                        <?php if (isset($_GET['static_export'])) : ?>
                            <p>Static site ZIP download failed. Check the server error log.</p>
                        <?php endif ?>
                        <p>Build and download a ZIP containing a read-only static copy of the site. The export is built in a temporary directory; <code>public/</code> is left unchanged.</p>
                        <form method="post" action="<?php echo DOKU_BASE ?>doku.php?do=admin">
                            <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
                            <input type="hidden" name="plainself" value="static-export" />
                            <button type="submit">Build static site</button>
                        </form>
                    </section>
                </div>
<?php else :
    tpl_content();
    if ($ACT === 'edit' && page_exists($ID)) : ?>
        <form method="post" action="<?php echo DOKU_BASE ?>admin-delete.php" class="delete-article"
              onsubmit="return confirm('Delete this article and all its versions? This cannot be undone.');">
            <input type="hidden" name="sectok" value="<?php echo getSecurityToken() ?>" />
            <input type="hidden" name="id" value="<?php echo hsc($ID) ?>" />
            <button type="submit">Delete article and all versions</button>
        </form>
    <?php endif;
endif ?>
            </div>
        </div></main>
    </div>

</div></div>
</body>
</html>
