<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class Invoice
{
    public function __construct(
        public int $id,
        public string $number,
        public int $amount,
        public string $status,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->id ?? throw new ResponseException,
                $row->number ?? throw new ResponseException,
                $row->amount ?? throw new ResponseException,
                $row->status ?? throw new ResponseException,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
