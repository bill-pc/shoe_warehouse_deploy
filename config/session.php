<?php
require_once __DIR__ . '/env.php';
if (appEnv('SESSION_REDIS_URL', '') !== '') {
    ini_set('session.save_handler', 'redis');
    ini_set('session.save_path', appEnv('SESSION_REDIS_URL'));
    ini_set('redis.session.locking_enabled', '1');
    ini_set('session.cookie_secure', '1');
}
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
