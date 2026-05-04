<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    redirect(appUrl('pages/login.php'));
}

$_SESSION = [];

session_destroy();

redirect(appUrl('pages/login.php'));
