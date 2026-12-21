<?php
/**
 * Dedicated administration entry point for the Plain Self DokuWiki setup.
 *
 * The actual administration UI and permission checks remain DokuWiki-native.
 * Non-admin users are denied by DokuWiki when they reach the admin action.
 */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: doku.php?do=admin', true, 302);
exit;

