<?php
/* Admin bar: under the header for logged-in admins, in both views.
 * Sections: Articles, New article, Media, Pages, Recent changes, Overview. Logout at the far right. */
if (!defined('DOKU_INC')) die();
if (empty($isAdmin)) return;

/** "active" when the current action is one of $names */
$adminActive = function ($names) use ($ACT) {
    return in_array($ACT, (array) $names, true) ? ' class="active" aria-current="page"' : '';
};
?>
<nav class="admin-bar" aria-label="Admin navigation">
    <a class="admin-bar-brand" href="<?php echo wl($conf['start']) ?>"></a>


    <a href="<?php echo DOKU_BASE ?>doku.php?do=admin"<?php echo $adminActive(['admin']) ?>>Overview</a>
    <a href="<?php echo DOKU_BASE ?>doku.php?do=media&amp;ns="<?php echo $adminActive(['media']) ?>>Media Manager</a>


        <form id="newarticle" class="admin-bar-new" action="#">
        <input type="text" id="newtitle" placeholder="New article title" autocomplete="off" required />
        <button type="submit">Create new article</button>
    </form>
       <form
                    action="<?php echo DOKU_BASE ?>doku.php"
                    method="get"
                    class="logout-form"
                >
                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo hsc($conf['start']) ?>"
                    />

                    <input type="hidden" name="do" value="logout" />

                    <input
                        type="hidden"
                        name="sectok"
                        value="<?php echo getSecurityToken() ?>"
                    />

                    <button type="submit">Logout</button>
                </form>
</nav>
<br>
<script>
(function () {
    var DOKU_BASE_URL = <?php echo json_encode(DOKU_BASE) ?>;
    var form = document.getElementById('newarticle');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var title = document.getElementById('newtitle').value.trim();
        var slug = title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        if (!slug) return;
        window.location.href = DOKU_BASE_URL + 'doku.php?id=' + encodeURIComponent(slug) + '&do=edit';
    });
})();
</script>
