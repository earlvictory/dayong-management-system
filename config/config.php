<?php
declare(strict_types=1);

// Load credentials from server environment variables. Never commit a service-role key.
define('SUPABASE_URL', rtrim((string)(getenv('SUPABASE_URL') ?: ''), '/'));
define('SUPABASE_ANON_KEY', (string)(getenv('SUPABASE_ANON_KEY') ?: ''));
define('SUPABASE_SERVICE_ROLE_KEY', (string)(getenv('SUPABASE_SERVICE_ROLE_KEY') ?: ''));

const APP_NAME = 'Death Management System';
const SESSION_NAME = 'dms_session';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    session_name(SESSION_NAME);
    session_start();
}

function supabase_request(string $method, string $path, ?array $payload = null, array $extraHeaders = []): array
{
    if (SUPABASE_URL === '' || SUPABASE_SERVICE_ROLE_KEY === '') {
        throw new RuntimeException('Configure SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY on the server.');
    }
    if (str_starts_with(SUPABASE_SERVICE_ROLE_KEY, 'sb_publishable_')) {
        throw new RuntimeException('SUPABASE_SERVICE_ROLE_KEY is a publishable key. Configure a server-side Supabase secret/service-role key; publishable keys cannot access this table.');
    }

    $baseUrl = preg_replace('#/rest/v1/?$#', '', SUPABASE_URL) ?? SUPABASE_URL;
    $url = rtrim($baseUrl, '/') . '/rest/v1/' . ltrim($path, '/');
    $headers = array_merge([
        'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
        'Authorization: Bearer ' . SUPABASE_SERVICE_ROLE_KEY,
        'Content-Type: application/json',
        'Accept: application/json',
    ], $extraHeaders);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($payload !== null) {
        $encodedPayload = json_encode($payload);
        if ($encodedPayload === false) {
            curl_close($ch);
            throw new RuntimeException('Could not encode Supabase request payload.');
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedPayload);
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException('Supabase request failed: ' . $error);
    }
    $decoded = $body === '' ? [] : json_decode($body, true);
    if ($status < 200 || $status >= 300) {
        $message = is_array($decoded) ? ($decoded['message'] ?? $decoded['error_description'] ?? $body) : $body;
        throw new RuntimeException('Supabase error (' . $status . '): ' . $message);
    }
    return is_array($decoded) ? $decoded : [];
}

function supabase_auth_request(string $path, array $payload): array
{
    $apiKey = SUPABASE_ANON_KEY !== '' ? SUPABASE_ANON_KEY : SUPABASE_SERVICE_ROLE_KEY;
    if (SUPABASE_URL === '' || $apiKey === '') {
        $missing = [];
        if (SUPABASE_URL === '') {
            $missing[] = 'SUPABASE_URL';
        }
        if ($apiKey === '') {
            $missing[] = 'SUPABASE_ANON_KEY or SUPABASE_SERVICE_ROLE_KEY';
        }
        throw new RuntimeException('Configure ' . implode(' and ', $missing) . ' on the server.');
    }

    $baseUrl = preg_replace('#/rest/v1/?$#', '', SUPABASE_URL) ?? SUPABASE_URL;
    $ch = curl_init(rtrim($baseUrl, '/') . '/auth/v1/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
        CURLOPT_TIMEOUT => 20,
    ]);

    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        throw new RuntimeException('Supabase authentication request failed: ' . $error);
    }

    $data = json_decode($body, true);
    if (!is_array($data)) {
        $data = [];
    }
    if ($status < 200 || $status >= 300) {
        $message = $data['msg'] ?? $data['message'] ?? $data['error_description'] ?? $data['error'] ?? 'Supabase authentication request failed.';
        throw new RuntimeException((string)$message);
    }
    return $data;
}

function supabase_user_profile(string $userId): ?array
{
    $rows = supabase_request(
        'GET',
        'profiles?select=id,email,role,approved&id=eq.' . rawurlencode($userId) . '&limit=1'
    );
    return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;
}

function require_login(): void
{
    if (empty($_SESSION['access_token']) || empty($_SESSION['user'])) {
        header('Location: ' . app_url('signin.php'));
        exit;
    }
}

function app_url(string $path = ''): string
{
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (preg_match('#/deceased$#', $scriptDirectory)) {
        $scriptDirectory = dirname($scriptDirectory);
    }

    $basePath = rtrim($scriptDirectory, '/.');
    return ($basePath === '' ? '' : $basePath) . '/' . ltrim($path, '/');
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request token. Please go back and try again.');
    }
}
