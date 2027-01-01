<?php

declare(strict_types=1);

function syarch_load_env(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $values = [];

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if ($name !== '') {
            $values[$name] = $value;
        }
    }

    return $values;
}

/**
 * Resolve the SQLite database path from the environment or .env.
 * Relative paths are resolved from this directory.
 */
function syarch_db_path(): string
{
    $env = syarch_load_env(__DIR__ . '/.env');

    $path = getenv('DB_PATH');
    if ($path === false || $path === '') {
        $path = $env['DB_PATH'] ?? 'data.db';
    }

    if (!preg_match('#^(?:[A-Za-z]:[\\\\/]|/)#', $path)) {
        $path = __DIR__ . DIRECTORY_SEPARATOR . $path;
    }

    return $path;
}
