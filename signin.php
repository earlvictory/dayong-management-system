<?php
require_once __DIR__ . '/config/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email and password.';
    } else {
        try {
            $data = supabase_auth_request('token?grant_type=password', [
                'email' => $email,
                'password' => $password,
            ]);
            if (!empty($data['access_token']) && !empty($data['user']['id'])) {
                $profile = supabase_user_profile((string)$data['user']['id']);
                if ($profile === null) {
                    throw new RuntimeException('Your account profile is missing. Contact an administrator.');
                }
                if (empty($profile['approved'])) {
                    $error = 'Your account is awaiting administrator approval.';
                } else {
                    session_regenerate_id(true);
                    $data['user']['role'] = $profile['role'];
                    $data['user']['approved'] = true;
                    $_SESSION['access_token'] = $data['access_token'];
                    $_SESSION['user'] = $data['user'];
                    header('Location: ' . app_url('dashboard.php'));
                    exit;
                }
            }
            if ($error === '') {
                $error = 'Login failed. Check your credentials and Supabase configuration.';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in | Death Management System</title><link rel="stylesheet" href="<?= h(app_url('assets/css/style.css')) ?>"></head>
<body class="auth-page"><main class="auth-card">
<div class="brand-mark">DMS</div><h1>Death Management System</h1><p class="muted">Sign in to manage records</p>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label>Email address</label><input type="email" name="email" required autocomplete="username">
<label>Password</label><input type="password" name="password" required autocomplete="current-password">
<button class="button full" type="submit">Sign in</button>
</form><p class="small muted">Need an account? <a href="<?= h(app_url('signup.php')) ?>">Request registration</a>.</p>
</main></body></html>
