<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class Profile
{
    public function __construct(
        public int $id,
        public string $name,
        public string $balance,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->id ?? throw new ResponseException,
                $row->name ?? throw new ResponseException,
                $row->balance ?? throw new ResponseException,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
