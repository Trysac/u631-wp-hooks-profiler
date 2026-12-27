<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Readable names and origins of callbacks.
 */
final class CallbackInfo
{
    /**
     * Returns a readable name: `my_function`, `My\Class::method` or `closure at plugin.php:12`.
     */
    public static function name(mixed $callback): string
    {
        if ($callback instanceof \Closure) {
            $reflection = new \ReflectionFunction($callback);
            $file = $reflection->getFileName();
            if (false === $file) {
                return $reflection->getName();
            }

            return self::closureName($file, (int) $reflection->getStartLine());
        }
        if (is_string($callback)) {
            return ltrim($callback, '\\');
        }
        if (is_array($callback) && isset($callback[0], $callback[1]) && is_string($callback[1]) && (is_object($callback[0]) || is_string($callback[0]))) {
            return self::className($callback[0]) . '::' . $callback[1];
        }
        if (is_object($callback)) {
            return self::className($callback) . '::__invoke';
        }

        return 'unknown';
    }

    /**
     * Builds the name of a closure from its file and line.
     */
    public static function closureName(string $file, int $line): string
    {
        return 'closure at ' . basename(str_replace('\\', '/', $file)) . ':' . $line;
    }

    /**
     * Returns the file that defines the callback, or null for internal or unknown callbacks.
     */
    public static function file(mixed $callback): ?string
    {
        try {
            if ($callback instanceof \Closure) {
                $reflection = new \ReflectionFunction($callback);
            } elseif (is_string($callback)) {
                $reflection = str_contains($callback, '::') ? \ReflectionMethod::createFromMethodName($callback) : new \ReflectionFunction($callback);
            } elseif (is_array($callback) && isset($callback[0], $callback[1]) && is_string($callback[1]) && (is_object($callback[0]) || is_string($callback[0]))) {
                $reflection = new \ReflectionMethod($callback[0], $callback[1]);
            } elseif (is_object($callback)) {
                $reflection = new \ReflectionMethod($callback, '__invoke');
            } else {
                return null;
            }
        } catch (\ReflectionException) {
            return null;
        }
        $file = $reflection->getFileName();

        return false === $file ? null : $file;
    }

    /**
     * Classifies a file path as `plugin: <folder>`, `theme: <folder>` or `core`.
     */
    public static function classify(?string $file): string
    {
        if (null === $file) {
            return 'core';
        }
        $path = str_replace('\\', '/', $file);
        if (1 === preg_match('#(?:^|/)wp-content/(plugins|themes)/([^/]+)/#', $path, $m)) {
            return ('plugins' === $m[1] ? 'plugin' : 'theme') . ': ' . $m[2];
        }

        return 'core';
    }

    private static function className(object|string $target): string
    {
        $name = is_object($target) ? $target::class : $target;
        $pos = strpos($name, chr(0));
        if (false !== $pos) {
            $name = substr($name, 0, $pos);
        }

        return ltrim($name, '\\');
    }
}
