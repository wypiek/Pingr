<?php
declare(strict_types=1);

namespace Pingr;

/** Stops the request and shows $message to the visitor. Never put internal details in it. */
final class HttpError extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    public static function notFound(): self
    {
        return new self(404, 'We could not find that page. It may be gone, or it may be private.');
    }
}
