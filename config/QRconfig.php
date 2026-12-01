<?php
require_once __DIR__ . '/env.php';

$scheme = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
return ['BASE_URL' => appEnv('QR_BASE_URL', $scheme . '://' . $host . '/')];
