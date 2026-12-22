<?php
if (!defined('DOKU_INC') || !function_exists('auth_isadmin') || !auth_isadmin()) {
    return;
}

$plainselfFrontendAuthActions = [
    'login',
    'logout',
    'profile',
    'register',
    'resendpwd',
    'denied',
];

if (in_array($ACT ?? '', $plainselfFrontendAuthActions, true)) {
    return;
}

$plainselfFrontendCanEdit = isset($ID, $ACT)
    && $ACT === 'show'
    && $ID !== $conf['start'];
?>
<nav class="admin-frontend" aria-label="Admin">
    <a href="<?php echo DOKU_BASE ?>admin.php">Admin Panel</a>
    <?php if ($plainselfFrontendCanEdit) : ?>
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
