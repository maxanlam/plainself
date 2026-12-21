<?php
/* Extra media manager field: copyright notice. Stored as IPTC Copyright in image files (JPEG).
 * Shown on the media detail page when filled in. */
if (!isset($fields)) $fields = array();
$fields[90] = array('Iptc.Copyright', 'Copyright', 'text');
