<?php
require_once 'config/database.php';

if (isLoggedIn()) {
    redirect(appUrl('pages/dashboard.php'));
} else {
    redirect(appUrl('pages/login.php'));
}
