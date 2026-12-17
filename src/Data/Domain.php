<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class Domain
{
    public function __construct(
        public int $id,
        public string $name,
        public string $status,
        public ?string $expiresAt,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->id ?? throw new ResponseException,
                $row->name ?? throw new ResponseException,
                $row->status ?? throw new ResponseException,
                $row->expires_at ?? null,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
