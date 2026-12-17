<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Data\Service;
use CasperLab\Internal\Http;

final readonly class Services
{
    public function __construct(private Http $http) {}

    /** @return \Generator<int, Service> */
    public function list(?string $status = null, ?string $search = null): \Generator
    {
        foreach ($this->http->pages('services', compact('status', 'search')) as $row) {
            yield Service::from($row);
        }
    }

    public function setAutoRenew(int $serviceId, bool $enabled): Service
    {
        return Service::from($this->http->byId('services', $serviceId, '', 'PUT', ['auto_renew' => $enabled]));
    }

    public function cancelPreview(int $serviceId): \stdClass
    {
        return $this->http->byId('services', $serviceId, '/cancel');
    }

    public function cancel(int $serviceId, int $confirmId): ChangeResult
    {
        if ($serviceId !== $confirmId) {
            throw new \InvalidArgumentException('Service ID confirmation mismatch');
        }

        return new ChangeResult($this->http->byId('services', $serviceId, method: 'DELETE'));
    }

    public function get(int $serviceId): Service
    {
        return Service::from($this->http->byId('services', $serviceId));
    }
}
