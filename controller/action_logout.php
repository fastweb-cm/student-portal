<?php

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../model/rcs_config.php';

use App\Auth\AuthManager;

$auth = new AuthManager($link);
$auth->logout();

header('Location: ../index.php?emsg=' . urlencode('You have been logged out.'));
exit;
