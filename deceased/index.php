<?php
require_once __DIR__ . '/../config/config.php'; require_login();
$pageTitle = 'Deceased Records'; $error = '';
$q = trim((string)($_GET['q'] ?? ''));
try {
    $path = 'deceased?select=*&order=created_at.desc&limit=200';
    if ($q !== '') {
        $safe = str_replace(['%', '_', ',', '(', ')'], '', $q);
        $path .= '&or=(first_name.ilike.*' . rawurlencode($safe) . '*,last_name.ilike.*' . rawurlencode($safe) . '*)';
    }
    $records = supabase_request('GET', $path);
} catch (Throwable $e) { $records = []; $error = $e->getMessage(); }
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading"><div><p class="eyebrow">RECORDS</p><h1>Deceased Records</h1></div><a class="button" href="<?= h(app_url('deceased/add.php')) ?>">+ Add record</a></section>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<form class="search-form" method="get"><input name="q" placeholder="Search first or last name" value="<?= h($q) ?>"><button class="button secondary">Search</button></form>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Gender</th><th>Date of birth</th><th>Date of death</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($records as $r): ?><tr><td><?= h($r['first_name'].' '.$r['last_name']) ?></td><td><?= h($r['gender'] ?? '') ?></td><td><?= h($r['date_of_birth'] ?? '') ?></td><td><?= h($r['date_of_death'] ?? '') ?></td><td class="actions"><a href="<?= h(app_url('deceased/edit.php?id=' . rawurlencode((string)$r['id']))) ?>">Edit</a><form method="post" action="<?= h(app_url('deceased/delete.php')) ?>" onsubmit="return confirm('Delete this record?')"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= h($r['id']) ?>"><button class="link danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
<?php if (!$records): ?><tr><td colspan="5" class="muted">No records found.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
