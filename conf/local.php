<?php
/*
 * Private/plain setup. Overrides dokuwiki.php defaults.
 * Anonymous visitors: read only. Only members of @admin can edit.
 */
$conf['title']           = 'My Publication';
$conf['start']           = 'start';
$conf['lang']            = 'en';
$conf['template']        = 'plainself';
$conf['useacl']          = 1;
$conf['superuser']       = '@admin';
$conf['disableactions']  = 'register,resendpwd';
$conf['autopasswd']      = 0;
$conf['userewrite']      = 0;
$conf['showuseras']      = 'username';
$conf['tocminheads']     = 2;
$conf['breadcrumbs']     = 0;
$conf['htmlok']          = 0;
