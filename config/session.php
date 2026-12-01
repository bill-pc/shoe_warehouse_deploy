<?php
require_once __DIR__ . '/env.php';
if (appEnv('SESSION_REDIS_URL', '') !== '') {
    $redisUrl = trim(appEnv('SESSION_REDIS_URL', ''), " \t\n\r\0\x0B\"'");
    $redisParts = parse_url($redisUrl);
    if (!$redisParts || empty($redisParts['host'])) {
        error_log('Session Redis configuration invalid');
    } else {
        $redisQuery = [];
        parse_str($redisParts['query'] ?? '', $redisQuery);
        $redisDatabase = ltrim($redisParts['path'] ?? '/0', '/') ?: '0';
        $redisPrefix = $redisQuery['prefix'] ?? 'shoe_session:';
        $redisAuth = [];
        if (isset($redisParts['user'])) $redisAuth[] = rawurldecode($redisParts['user']);
        if (isset($redisParts['pass'])) $redisAuth[] = rawurldecode($redisParts['pass']);
        $redisTls = ($redisParts['scheme'] ?? '') === 'rediss';
        $redisTransport = $redisTls ? 'tls://' : 'tcp://';
        $savePath = $redisTransport . $redisParts['host'] . ':' . ($redisParts['port'] ?? 6379)
            . '?database=' . rawurlencode($redisDatabase)
            . '&prefix=' . rawurlencode($redisPrefix);
        foreach ($redisAuth as $credential) $savePath .= '&auth[]=' . rawurlencode($credential);
        if ($redisTls) $savePath .= '&stream[verify_peer]=1&stream[verify_peer_name]=1';
        ini_set('session.save_handler', 'redis');
        ini_set('session.save_path', $savePath);
        unset($savePath, $redisAuth, $redisParts, $redisQuery, $redisUrl, $redisDatabase, $redisPrefix, $redisTls, $redisTransport, $credential);
    }
    ini_set('redis.session.locking_enabled', '1');
    ini_set('session.cookie_secure', '1');
}
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
