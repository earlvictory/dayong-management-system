<?php
require_once __DIR__ . '/config/config.php';
require_login();

$userId = (string)($_SESSION['user']['id'] ?? '');
try {
    $currentProfile = $userId !== '' ? supabase_user_profile($userId) : null;
} catch (Throwable $e) {
    http_response_code(503);
    exit('Could not verify administrator access: ' . h($e->getMessage()));
}
if ($currentProfile === null || ($currentProfile['role'] ?? '') !== 'admin' || empty($currentProfile['approved'])) {
    http_response_code(403);
    exit('Administrator access required.');
}

$error = '';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pendingUserId = trim((string)($_POST['user_id'] ?? ''));
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $pendingUserId)) {
        $error = 'Invalid account identifier.';
    } else {
        try {
            $updated = supabase_request(
                'PATCH',
                'profiles?id=eq.' . rawurlencode($pendingUserId) . '&role=eq.staff&approved=eq.false',
                ['approved' => true],
                ['Prefer: return=representation']
            );
            $message = $updated ? 'Account approved.' : 'Account was not pending approval or no longer exists.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$pendingUsers = [];
try {
    $pendingUsers = supabase_request(
        'GET',
        'profiles?select=id,email,full_name,created_at&role=eq.staff&approved=eq.false&order=created_at.asc'
    );
} catch (Throwable $e) {
    $error = $error !== '' ? $error : $e->getMessage();
}

$pageTitle = 'Pending account approvals';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">ADMINISTRATION</p>
        <h1>Pending account approvals</h1>
    </div>
</section>
<?php if ($error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($message): ?><p class="muted" role="status"><?= h($message) ?></p><?php endif; ?>
<section class="panel">
    <?php if (!$pendingUsers): ?><p class="muted">No accounts are waiting for approval.</p><?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Requested</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingUsers as $pendingUser): ?><tr>
                            <td><?= h($pendingUser['full_name'] ?? '') ?></td>
                            <td><?= h($pendingUser['email'] ?? '') ?></td>
                            <td><?= h($pendingUser['created_at'] ?? '') ?></td>
                            <td>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="user_id" value="<?= h($pendingUser['id'] ?? '') ?>">
                                    <button class="button" type="submit">Approve</button>
                                </form>
                            </td>
                        </tr><?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>