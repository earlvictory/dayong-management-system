<?php
require_once __DIR__ . '/config/config.php';
header('Location: ' . app_url(!empty($_SESSION['user']) ? 'dashboard.php' : 'signin.php'));
exit;
