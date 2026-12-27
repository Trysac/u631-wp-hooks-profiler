<?php

declare(strict_types=1);

namespace Trysac\WpHooksProfiler;

/**
 * Base error of the library; `errorCode` is a stable machine-readable code.
 */
final class ProfilerException extends \RuntimeException
{
    /**
     * Creates the error.
     *
     * @param string $errorCode stable code such as already_started or invalid_hook
     * @param string $message short message, capped at 200 characters
     */
    public function __construct(
        /** Stable machine-readable error code. */
        public readonly string $errorCode,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(substr($message, 0, 200), 0, $previous);
    }
}
