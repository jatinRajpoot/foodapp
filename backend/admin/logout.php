<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\SessionManager;

SessionManager::logout();
header('Location: index.php');
exit;
