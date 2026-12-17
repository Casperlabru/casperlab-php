<?php

declare(strict_types=1);

namespace CasperLab;

final class ApiException extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly ?string $retryAfter)
    {
        parent::__construct("CasperLab API returned HTTP {$status}", $status);
    }
}
