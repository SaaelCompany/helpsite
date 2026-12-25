<?php
require_once dirname(__DIR__) . '/lib/auth.php';
logoutAdmin();
header('Location: login.php');
exit;
