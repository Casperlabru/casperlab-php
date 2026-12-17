<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Data\Invoice;
use CasperLab\Data\Transaction;
use CasperLab\Internal\Http;

final readonly class Billing
{
    public function __construct(private Http $http) {}

    /** @return list<Invoice> */
    public function invoices(?string $number = null): array
    {
        return array_map(Invoice::from(...), $this->http->rows('invoices', compact('number')));
    }

    /** @return \Generator<int, Transaction> */
    public function transactions(?string $status = null, ?string $search = null): \Generator
    {
        foreach ($this->http->pages('transactions', compact('status', 'search')) as $row) {
            yield Transaction::from($row);
        }
    }
}
