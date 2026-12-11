<?php
declare(strict_types=1);

const SUPABASE_URL = 'https://hapbjefgvwemvggjwvsb.supabase.co/rest/v1/';
const SUPABASE_SERVICE_ROLE_KEY = 'sb_publishable_aCffsalOq1WHqFuqpKSw5w_g4-cU5md';

const APP_NAME = 'Death Management System';
const SESSION_NAME = 'dms_session';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name(SESSION_NAME);
    session_start();
}

function supabase_request(string $method, string $path, ?array $payload = null, array $extraHeaders = []): array
{
    if (SUPABASE_URL === 'https://hapbjefgvwemvggjwvsb.supabase.co/rest/v1/' ||
        SUPABASE_SERVICE_ROLE_KEY === 'sb_publishable_aCffsalOq1WHqFuqpKSw5w_g4-cU5md') {
        throw new RuntimeException('Configure Supabase URL and service-role key in config/config.php first.');
    }

    $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . ltrim($path, '/');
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
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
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

function require_login(): void
{
    if (empty($_SESSION['access_token']) || empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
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
