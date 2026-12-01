<?php
require_once __DIR__ . '/../config/database.php';
$path = $_GET['path'] ?? '';
$path = ltrim(rawurldecode($path), '/');
if (!preg_match('~^assets/img_(product|logo|temp)/[^/]+$~', $path)) { http_response_code(404); exit; }
$result = pg_query_params(getConnection(), 'SELECT mime, content FROM demo_images WHERE path=$1', [$path]);
$row = $result ? pg_fetch_assoc($result) : false;
if (!$row) { http_response_code(404); exit; }
header('Content-Type: ' . $row['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=60');
echo base64_decode($row['content']);
