<?php

require_once __DIR__ . '/env.php';

return [
    'app_id' => appEnv('PUSHER_APP_ID', ''),
    'key' => appEnv('PUSHER_APP_KEY', ''),
    'secret' => appEnv('PUSHER_APP_SECRET', ''),
    'cluster' => appEnv('PUSHER_APP_CLUSTER', 'ap1'),
];
