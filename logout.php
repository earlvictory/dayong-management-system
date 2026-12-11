<?php
require_once __DIR__ . '/config/config.php';
$_SESSION = [];
session_regenerate_id(true);
session_destroy();
header('Location: ' . app_url('signin.php'));
exit;
