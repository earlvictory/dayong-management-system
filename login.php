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
            if (SUPABASE_URL === '' || SUPABASE_SERVICE_ROLE_KEY === '') {
                throw new RuntimeException('Configure SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY server environment variables.');
            }
            $baseUrl = preg_replace('#/rest/v1/?$#', '', SUPABASE_URL) ?? SUPABASE_URL;
            $ch = curl_init(rtrim($baseUrl, '/') . '/auth/v1/token?grant_type=password');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode(['email' => $email, 'password' => $password]),
                CURLOPT_TIMEOUT => 20,
            ]);
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $data = json_decode((string)$body, true);
            if ($status >= 200 && $status < 300 && !empty($data['access_token'])) {
                session_regenerate_id(true);
                $_SESSION['access_token'] = $data['access_token'];
                $_SESSION['user'] = $data['user'];
                header('Location: ' . app_url('dashboard.php'));
                exit;
            }
            $error = $data['msg'] ?? $data['message'] ?? 'Login failed. Check your credentials and Supabase configuration.';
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
</form><p class="small muted">User accounts are managed in Supabase Authentication.</p>
</main></body></html>
