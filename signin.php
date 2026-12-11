<?php
require_once __DIR__ . '/config/config.php';
$error = '';
$email = '';
if (!empty($_SESSION['access_token']) && !empty($_SESSION['user'])) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}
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
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sign in | Dayong Management System</title>
    <link rel="stylesheet" href="<?= h(app_url('assets/css/style.css')) ?>">
</head>

<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-showcase" aria-label="Dayong Management System overview">
            <div class="brand-mark">DMS</div>
            <div>
                <p class="eyebrow">Secure records portal</p>
                <h1>Dayong Management System</h1>
                <p>Manage sensitive records, approvals, and reporting from one focused workspace.</p>
            </div>
        </section>
        <section class="auth-card">
            <div class="auth-card-heading">
                <div class="brand-mark brand-mark-mobile">DMS</div>
                <h2>Welcome back</h2>
                <p class="muted">Sign in to continue to your account</p>
            </div>
            <?php if ($error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <label for="email">Email address</label><input id="email" type="email" name="email" required autocomplete="username" value="<?= h($email) ?>" autofocus>
                <label for="password">Password</label>
                <div class="password-field">
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                    <button class="password-toggle" type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <button class="button full" type="submit">Sign in</button>
            </form>
            <p class="auth-footer small muted">Need an account? <a href="<?= h(app_url('signup.php')) ?>">Request registration</a></p>
        </section>
    </main>
    <script src="<?= h(app_url('assets/js/app.js')) ?>" defer></script>
</body>

</html>