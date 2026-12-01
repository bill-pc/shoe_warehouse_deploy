<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/database.php';
$connection = getConnection();
foreach (['ADMIN', 'MANAGER', 'STAFF'] as $role) {
    fwrite(STDERR, "Password for demo $role (input via stdin): ");
    $password = rtrim(fgets(STDIN), "\r\n");
    if (strlen($password) < 12) { throw new RuntimeException('Use at least 12 characters.'); }
    $userId = random_int(100000, 999999);
    $result = pg_query_params($connection,
        'INSERT INTO users (user_id, full_name, role, password_hash) VALUES ($1, $2, $3, $4)',
        [$userId, 'Demo ' . $role, $role, password_hash($password, PASSWORD_BCRYPT)]);
    if (!$result) { throw new RuntimeException('User creation failed.'); }
    unset($password);
    echo "Created demo $role; login ID: $userId.\n";
}
