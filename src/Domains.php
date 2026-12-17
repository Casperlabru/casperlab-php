<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Data\Availability;
use CasperLab\Data\Domain;
use CasperLab\Internal\Http;

final readonly class Domains
{
    public function __construct(private Http $http) {}

    /** @return list<Domain> */
    public function list(): array
    {
        return array_map(Domain::from(...), $this->http->rows('domains'));
    }

    /** @return list<Availability> */
    public function check(string $query): array
    {
        return array_map(Availability::from(...), $this->http->rows('domains/check', ['q' => $query], 'results'));
    }
}
