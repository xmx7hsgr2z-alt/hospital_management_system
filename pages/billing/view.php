<?php
require_once '../../config/database.php';
if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    redirect(appUrl('pages/bills/view.php?id=' . $_GET['id']));
}

redirect(appUrl('pages/bills/'));
