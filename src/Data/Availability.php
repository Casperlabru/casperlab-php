<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class Availability
{
    public function __construct(
        public string $name,
        public bool $available,
        public ?int $price,
        public ?string $error,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->name ?? throw new ResponseException,
                $row->available ?? throw new ResponseException,
                $row->price ?? null,
                $row->error ?? null,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
