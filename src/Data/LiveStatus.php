<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class LiveStatus
{
    public function __construct(
        public bool $available,
        public ?string $status,
        public ?int $uptime,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->available ?? throw new ResponseException,
                $row->status ?? null,
                $row->uptime ?? null,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
