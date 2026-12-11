<?php
require_once __DIR__ . '/../config/config.php'; require_login();
$pageTitle = 'Add Deceased Record'; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        'created_by' => $_SESSION['user']['id'] ?? null,
    ];
    if ($data['first_name'] === '' || $data['last_name'] === '') $error = 'First name and last name are required.';
    else {
        try { supabase_request('POST', 'deceased', $data, ['Prefer: return=minimal']); header('Location: ' . app_url('deceased/index.php')); exit; }
        catch (Throwable $e) { $error = $e->getMessage(); }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading"><div><p class="eyebrow">RECORDS</p><h1>Add deceased record</h1></div><a href="<?= h(app_url('deceased/index.php')) ?>">← Back</a></section>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<form method="post" class="panel form-grid"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<div><label>First name *</label><input name="first_name" required></div><div><label>Middle name</label><input name="middle_name"></div>
<div><label>Last name *</label><input name="last_name" required></div><div><label>Gender</label><select name="gender"><option value="">Select</option><option>Male</option><option>Female</option><option>Other</option><option>Prefer not to say</option></select></div>
<div><label>Date of birth</label><input type="date" name="date_of_birth"></div><div><label>Date of death</label><input type="date" name="date_of_death"></div>
<div><label>Place of death</label><input name="place_of_death"></div><div><label>Cause of death</label><input name="cause_of_death"></div>
<div class="wide"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
<div class="wide"><button class="button" type="submit">Save record</button></div></form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
