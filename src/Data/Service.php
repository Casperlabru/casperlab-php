<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class Service
{
    public function __construct(
        public int $id,
        public string $name,
        public string $type,
        public string $status,
        public ?string $expiresAt,
        public ?bool $autoRenew = null,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->id ?? throw new ResponseException,
                $row->name ?? throw new ResponseException,
                $row->type ?? throw new ResponseException,
                $row->status ?? throw new ResponseException,
                $row->expires_at ?? null,
                $row->auto_renew ?? null,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
