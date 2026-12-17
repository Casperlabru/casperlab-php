<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class Transaction
{
    public function __construct(
        public int $id,
        public string $type,
        public float $amount,
        public string $status,
        public string $createdAt,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->id ?? throw new ResponseException,
                $row->type ?? throw new ResponseException,
                $row->amount ?? throw new ResponseException,
                $row->status ?? throw new ResponseException,
                $row->created_at ?? throw new ResponseException,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
