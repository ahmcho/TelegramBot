<?php

declare(strict_types=1);

/**
 * PSR-4 autoloader for the AhmCho\Telegram namespace (src/).
 *
 * Works without Composer. The framework has no runtime dependencies, so this
 * is the only autoloader it needs.
 */

spl_autoload_register(function (string $class): void {
    $prefix = 'AhmCho\\Telegram\\';
    $len = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, $len)) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});
