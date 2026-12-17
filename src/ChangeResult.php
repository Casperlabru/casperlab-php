<?php

declare(strict_types=1);

namespace CasperLab;

final readonly class ChangeResult
{
    public string $message;

    public ?int $refund;

    public function __construct(\stdClass $row)
    {
        if (! is_string($row->message ?? null) || (isset($row->refund) && ! is_int($row->refund))) {
            throw new ResponseException;
        }
        $this->message = $row->message;
        $this->refund = $row->refund ?? null;
    }
}
