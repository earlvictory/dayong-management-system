<?php
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['access_token']) && !empty($_SESSION['user'])) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$email = '';
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($fullName) > 120) {
        $error = 'Name must be 120 characters or fewer.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $data = supabase_auth_request('signup', [
                'email' => $email,
                'password' => $password,
                'data' => ['full_name' => $fullName],
            ]);
            $user = $data['user'] ?? $data;
            if (!is_array($user) || empty($user['id'])) {
                throw new RuntimeException('Registration could not be completed. Please try again or contact an administrator.');
            }
            $message = 'Registration submitted. Confirm your email if prompted. An administrator must approve your account before you can sign in.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Request registration | Dayong Management System</title>
    <link rel="stylesheet" href="<?= h(app_url('assets/css/style.css')) ?>">
</head>

<body class="auth-page">
    <main class="auth-card">
        <div class="brand-mark">DMS</div>
        <h1>Request registration</h1>
        <p class="muted">Create an account for administrator approval</p>
        <?php if ($error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if ($message): ?><p class="muted" role="status"><?= h($message) ?></p><?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <label for="full_name">Full name</label><input id="full_name" type="text" name="full_name" maxlength="120" autocomplete="name" value="<?= h($fullName ?? '') ?>">
                <label for="email">Email address</label><input id="email" type="email" name="email" required autocomplete="email" value="<?= h($email) ?>">
                <label for="password">Password</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
                <label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                <button class="button full" type="submit">Request account</button>
            </form>
        <?php endif; ?>
        <p class="small muted">Already have an account? <a href="<?= h(app_url('signin.php')) ?>">Sign in</a>.</p>
    </main>
</body>

</html>