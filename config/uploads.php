<?php
require_once __DIR__ . '/database.php';

function persistDemoImage(string $path): bool
{
    if (appEnv('UPLOAD_STORAGE', 'local') !== 'postgres') return true;
    $started = microtime(true);
    $key = preg_replace('~^.*?(assets/)~', '$1', str_replace('\\', '/', $path));
    if (!preg_match('~^assets/img_(product|logo|temp)/[^/]+$~', $key)) return false;
    $bytes = file_get_contents($path);
    if ($bytes === false || strlen($bytes) > 16 * 1024 * 1024) return false;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return false;
    // Keep image writes independent from category/product transactions.
    $connection = getConnection(true);
    $ok = (bool) @pg_query($connection, 'BEGIN');
    if ($ok) {
        $ok = (bool) @pg_query_params($connection,
            'INSERT INTO demo_images (path, mime, content) VALUES ($1,$2,$3) ON CONFLICT (path) DO UPDATE SET mime=EXCLUDED.mime, content=EXCLUDED.content, created_at=now()',
            [$key, $mime, '']);
    }
    // This demo connection drops TLS sessions on multi-KB SQL packets. Keep
    // each parameter small and publish the image only after the final chunk.
    $encoded = base64_encode($bytes);
    for ($offset = 0, $length = strlen($encoded); $ok && $offset < $length; $offset += 1024) {
        $ok = (bool) @pg_query_params($connection,
            'UPDATE demo_images SET content = content || $2 WHERE path = $1',
            [$key, substr($encoded, $offset, 1024)]);
    }
    if ($ok) {
        $ok = (bool) @pg_query($connection, 'COMMIT');
    }
    if (!$ok) {
        $detail = pg_connection_status($connection) === PGSQL_CONNECTION_OK
            ? pg_last_error($connection) : 'PostgreSQL connection closed during image write';
        $safeDetail = preg_replace('/(password|token|secret)\s*=?\s*\S+/i', '$1=[redacted]', substr($detail, 0, 300));
        error_log('demo_images write failed at base64 offset ' . $offset . ', connection status ' . pg_connection_status($connection) . ': ' . $safeDetail);
        @pg_query($connection, 'ROLLBACK');
        $GLOBALS['demo_upload_error'] = 'Không lưu được ảnh. Vui lòng thử lại sau.';
    }
    pg_close($connection);
    error_log('demo_images write_ms=' . round((microtime(true) - $started) * 1000) . ' success=' . ($ok ? '1' : '0'));
    return $ok;
}

function demoUploadError(): string
{
    return $GLOBALS['demo_upload_error'] ?? 'Không lưu được ảnh: kiểm tra định dạng, kích thước và file tạm.';
}

function moveDemoUpload(string $source, string $target, bool $persist = true): bool
{
    if (!is_dir(dirname($target))) mkdir(dirname($target), 0770, true);
    unset($GLOBALS['demo_upload_error']);
    if (!move_uploaded_file($source, $target)) {
        $GLOBALS['demo_upload_error'] = 'Không chuyển được file upload từ thư mục tạm. Kiểm tra mã lỗi upload PHP và dung lượng.';
        return false;
    }
    return !$persist || persistDemoImage($target);
}
