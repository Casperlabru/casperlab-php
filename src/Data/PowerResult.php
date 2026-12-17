<?php

declare(strict_types=1);

namespace CasperLab\Data;

use CasperLab\ResponseException;

final readonly class PowerResult
{
    public function __construct(
        public string $message,
    ) {}

    /** @internal */
    public static function from(\stdClass $row): self
    {
        try {
            return new self(
                $row->message ?? throw new ResponseException,
            );
        } catch (\TypeError) {
            throw new ResponseException;
        }
    }
}
