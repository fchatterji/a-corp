<?php

/**
 * Escape a value for safe output in HTML text and attributes.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Read a setting from the environment (.env is loaded by the front controller).
 */
function env(string $name, ?string $default = null): ?string
{
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

    return $value === false || $value === '' || is_array($value) ? $default : (string) $value;
}

/**
 * Send a redirect to a path of this site and stop.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit();
}
