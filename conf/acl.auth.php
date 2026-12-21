<?php exit()?>
# acl.auth.php
# none 0  read 1  edit 2  create 4  upload 8  delete 16
# Visitors: read only. Admin group: everything, including uploads.

*               @ALL        1
*               @admin      16
