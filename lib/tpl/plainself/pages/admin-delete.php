<?php
/* Delete a wiki page with all its versions and change log. Admins only, POST with a security token. */
if (!defined('DOKU_INC')) define('DOKU_INC', dirname(__DIR__, 4) . '/');   // lib/tpl/plainself/pages -> wiki root
require_once DOKU_INC . 'inc/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !auth_isadmin() || !checkSecurityToken()) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Not allowed.';
    exit;
}

$id = cleanID($_POST['id'] ?? '');
if ($id !== '' && page_exists($id)) {
    $base  = str_replace(':', '/', $id);
    $files = array_merge(
        [DOKU_INC . 'data/pages/' . $base . '.txt'],
        glob(DOKU_INC . 'data/attic/' . $base . '.*') ?: [],
        glob(DOKU_INC . 'data/meta/' . $base . '.*') ?: []
    );
    foreach ($files as $f) {
        if (is_file($f)) @unlink($f);
    }
}
header('Location: ' . DOKU_BASE . 'doku.php?do=index');
exit;
