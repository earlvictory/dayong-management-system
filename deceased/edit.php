<?php
require_once __DIR__ . '/../config/config.php'; require_login();
$id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) { http_response_code(400); exit('Invalid record ID.'); }
$pageTitle = 'Edit Deceased Record'; $error = '';
try { $found = supabase_request('GET', 'deceased?id=eq.' . rawurlencode($id) . '&select=*&limit=1'); $record = $found[0] ?? null; }
catch (Throwable $e) { $record = null; $error = $e->getMessage(); }
if (!$record && !$error) $error = 'Record not found.';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $record) {
    verify_csrf();
    $data = [
        'first_name' => trim((string)($_POST['first_name'] ?? '')),
        'middle_name' => trim((string)($_POST['middle_name'] ?? '')) ?: null,
        'last_name' => trim((string)($_POST['last_name'] ?? '')),
        'gender' => $_POST['gender'] ?? null,
        'date_of_birth' => $_POST['date_of_birth'] ?: null,
        'date_of_death' => $_POST['date_of_death'] ?: null,
        'place_of_death' => trim((string)($_POST['place_of_death'] ?? '')) ?: null,
        'cause_of_death' => trim((string)($_POST['cause_of_death'] ?? '')) ?: null,
        'notes' => trim((string)($_POST['notes'] ?? '')) ?: null,
    ];
    if ($data['first_name'] === '' || $data['last_name'] === '') $error = 'First name and last name are required.';
    else { try { supabase_request('PATCH', 'deceased?id=eq.' . rawurlencode($id), $data, ['Prefer: return=minimal']); header('Location: ' . app_url('deceased/index.php')); exit; } catch (Throwable $e) { $error = $e->getMessage(); } }
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading"><div><p class="eyebrow">RECORDS</p><h1>Edit deceased record</h1></div><a href="<?= h(app_url('deceased/index.php')) ?>">← Back</a></section>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($record): ?><form method="post" class="panel form-grid"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= h($id) ?>">
<div><label>First name *</label><input name="first_name" required value="<?= h($record['first_name']) ?>"></div><div><label>Middle name</label><input name="middle_name" value="<?= h($record['middle_name'] ?? '') ?>"></div>
<div><label>Last name *</label><input name="last_name" required value="<?= h($record['last_name']) ?>"></div><div><label>Gender</label><select name="gender"><option value="">Select</option><?php foreach (['Male','Female','Other','Prefer not to say'] as $g): ?><option <?= ($record['gender'] ?? '') === $g ? 'selected' : '' ?>><?= h($g) ?></option><?php endforeach; ?></select></div>
<div><label>Date of birth</label><input type="date" name="date_of_birth" value="<?= h($record['date_of_birth'] ?? '') ?>"></div><div><label>Date of death</label><input type="date" name="date_of_death" value="<?= h($record['date_of_death'] ?? '') ?>"></div>
<div><label>Place of death</label><input name="place_of_death" value="<?= h($record['place_of_death'] ?? '') ?>"></div><div><label>Cause of death</label><input name="cause_of_death" value="<?= h($record['cause_of_death'] ?? '') ?>"></div>
<div class="wide"><label>Notes</label><textarea name="notes" rows="3"><?= h($record['notes'] ?? '') ?></textarea></div><div class="wide"><button class="button">Update record</button></div></form><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
