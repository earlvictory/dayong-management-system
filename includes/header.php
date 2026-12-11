<?php require_once __DIR__ . '/../config/config.php';
require_login(); ?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($pageTitle ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= h(app_url('assets/css/style.css')) ?>">
</head>

<body>
    <header class="topbar"><a class="brand" href="<?= h(app_url('dashboard.php')) ?>">DMS <span>Dayong Management System</span></a>
        <nav><a href="<?= h(app_url('dashboard.php')) ?>">Dashboard</a><a href="<?= h(app_url('deceased/index.php')) ?>">Deceased Records</a><?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?><a href="<?= h(app_url('admin.php')) ?>">Approvals</a><?php endif; ?><a href="<?= h(app_url('logout.php')) ?>">Logout</a></nav>
    </header>
    <main class="container">