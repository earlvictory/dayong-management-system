<?php
require_once __DIR__ . '/config/config.php';
require_login();
$pageTitle = 'Dashboard';
$total = 0;
$recent = [];
$error = '';
$connected = false;
try {
    $rows = supabase_request('GET', 'deceased?select=id&limit=1000');
    $total = count($rows);
    $recent = supabase_request('GET', 'deceased?select=id,first_name,last_name,date_of_death,created_at&order=created_at.desc&limit=5');
    $connected = true;
} catch (Throwable $e) {
    $error = $e->getMessage();
}
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">OVERVIEW</p>
        <h1>Dashboard</h1>
        <p class="muted">Welcome, <?= h($_SESSION['user']['email'] ?? 'User') ?></p>
    </div>
    <a class="button" href="<?= h(app_url('deceased/add.php')) ?>">+ Add deceased record</a>
</section>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<section class="stats">
    <article class="stat-card"><span class="muted">Deceased records</span><strong><?= (int)$total ?></strong></article>
    <article class="stat-card"><span class="muted">Supabase status</span><strong class="status<?= $connected ? '' : ' disconnected' ?>"><?= $connected ? 'Connected' : 'Not connected' ?></strong></article>
</section>
<section class="panel">
    <div class="panel-heading">
        <h2>Recently added records</h2><a href="<?= h(app_url('deceased/index.php')) ?>">View all</a>
    </div>
    <?php if (!$recent): ?><p class="muted">No records found yet.</p><?php else: ?><div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Date of death</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $r): ?><tr>
                            <td><?= h(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></td>
                            <td><?= h($r['date_of_death'] ?? '') ?></td>
                        </tr><?php endforeach; ?>
                </tbody>
            </table>
        </div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>