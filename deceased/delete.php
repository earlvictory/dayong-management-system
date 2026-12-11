<?php
require_once __DIR__ . '/../config/config.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
verify_csrf();
$id = (string)($_POST['id'] ?? '');
if (!preg_match('/^[0-9a-fA-F-]{36}$/', $id)) { http_response_code(400); exit('Invalid record ID.'); }
try { supabase_request('DELETE', 'deceased?id=eq.' . rawurlencode($id), null, ['Prefer: return=minimal']); header('Location: ' . app_url('deceased/index.php')); exit; }
catch (Throwable $e) { http_response_code(500); exit(h($e->getMessage())); }
