<?php

/**
 * Loads root .env values for local development without replacing process-level
 * environment variables supplied by the web server or deployment platform.
 */
function appEnv(string $name, ?string $default = null): ?string
{
    static $loaded = false;

    if (!$loaded) {
        $loaded = true;
        $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';

        if (is_file($envFile) && is_readable($envFile)) {
            $values = parse_ini_file($envFile, false, INI_SCANNER_RAW);

            if (is_array($values)) {
                foreach ($values as $key => $value) {
                    if (getenv($key) === false) {
                        putenv($key . '=' . $value);
                        $_ENV[$key] = $value;
                    }
                }
            }
        }
    }

    $value = getenv($name);
    return $value === false ? $default : $value;
}
