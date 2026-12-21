<?php
/* Publication settings. The name is shown as the page heading and on the print version.
 * Stored in conf/plainself.json; falls back to the DokuWiki title when unset. */
if (!defined('DOKU_INC')) die();

/** the publication name */
function plainself_publication_name()
{
    global $conf;
    $data = plainself_settings_data();
    if (!empty($data['publication_name'])) {
        return (string) $data['publication_name'];
    }
    return $conf['title'];
}

/** Read the Plain Self settings file. */
function plainself_settings_data()
{
    $file = DOKU_INC . 'conf/plainself.json';
    if (!is_file($file)) return [];

    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

/** Article IDs in their saved display order. */
function plainself_article_order()
{
    $data = plainself_settings_data();
    $stored = $data['article_order'] ?? [];
    if (!is_array($stored)) return [];

    if (array_is_list($stored)) {
        return array_values(array_filter($stored, 'is_string'));
    }

    // Keep existing numeric article ranks when upgrading from the earlier order editor.
    $ranks = [];
    foreach ($stored as $id => $rank) {
        if (is_numeric($rank)) $ranks[(string) $id] = (int) $rank;
    }
    uksort($ranks, function ($a, $b) use ($ranks) {
        return ($ranks[$a] <=> $ranks[$b]) ?: strcmp($a, $b);
    });

    return array_keys($ranks);
}

/** Sort pages by saved order, with new or unranked pages after them. */
function plainself_sort_articles($articles)
{
    $positions = array_flip(plainself_article_order());
    usort($articles, function ($a, $b) use ($positions) {
        $aPosition = $positions[$a['id']] ?? null;
        $bPosition = $positions[$b['id']] ?? null;

        if ($aPosition === null && $bPosition !== null) return 1;
        if ($aPosition !== null && $bPosition === null) return -1;
        if ($aPosition !== null && $bPosition !== null && $aPosition !== $bPosition) {
            return $aPosition <=> $bPosition;
        }

        if (($a['mtime'] ?? null) !== ($b['mtime'] ?? null)) {
            return ($b['mtime'] ?? 0) <=> ($a['mtime'] ?? 0);
        }
        return strcmp($a['id'], $b['id']);
    });

    return $articles;
}

/** Store article IDs in display order; false if input is invalid or cannot be written. */
function plainself_save_article_order($submitted)
{
    global $conf;
    if (!is_array($submitted) || !array_is_list($submitted)) return false;

    $order = [];
    foreach ($submitted as $rawId) {
        if (!is_string($rawId)) return false;
        $id = $rawId;
        if (
            $id === '' ||
            cleanID($id) !== $id ||
            $id === $conf['start'] ||
            !page_exists($id) ||
            in_array($id, $order, true)
        ) {
            return false;
        }

        $order[] = $id;
    }

    $data = plainself_settings_data();
    $data['article_order'] = $order;
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return $json !== false &&
        file_put_contents(DOKU_INC . 'conf/plainself.json', $json, LOCK_EX) !== false;
}

/** Remove the saved article order so pages return to newest-changed-first order. */
function plainself_reset_article_order()
{
    $data = plainself_settings_data();
    unset($data['article_order']);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return $json !== false &&
        file_put_contents(DOKU_INC . 'conf/plainself.json', $json, LOCK_EX) !== false;
}

/** store the publication name; false if it is empty or too long */
function plainself_save_publication_name($name)
{
    $name = trim(preg_replace('/\s+/u', ' ', (string) $name));
    if ($name === '' || mb_strlen($name) > 120) return false;
    $data = plainself_settings_data();
    $data['publication_name'] = $name;
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) return false;
    return file_put_contents(DOKU_INC . 'conf/plainself.json', $json, LOCK_EX) !== false;
}
