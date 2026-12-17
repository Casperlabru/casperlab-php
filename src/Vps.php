<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Data\LiveStatus;
use CasperLab\Data\PowerResult;
use CasperLab\Data\Vm;
use CasperLab\Internal\Http;

final readonly class Vps
{
    public function __construct(private Http $http) {}

    /** @return \Generator<int, Vm> */
    public function list(): \Generator
    {
        foreach ($this->http->pages('vms') as $row) {
            yield Vm::from($row);
        }
    }

    public function delete(int $vmId, int $confirmId): ChangeResult
    {
        if ($vmId !== $confirmId) {
            throw new \InvalidArgumentException('VM ID confirmation mismatch');
        }

        return new ChangeResult($this->http->byId('vms', $vmId, method: 'DELETE'));
    }

    public function get(int $vmId): Vm
    {
        return Vm::from($this->http->byId('vms', $vmId));
    }

    public function live(int $vmId): LiveStatus
    {
        $live = LiveStatus::from($this->http->byId('vms', $vmId, '/live'));
        if ($live->available && ($live->status === null || $live->uptime === null)) {
            throw new ResponseException;
        }

        return $live;
    }

    public function start(int $vmId): PowerResult
    {
        return PowerResult::from($this->http->byId('vms', $vmId, '/start', 'POST'));
    }

    public function stop(int $vmId): PowerResult
    {
        return PowerResult::from($this->http->byId('vms', $vmId, '/stop', 'POST'));
    }

    public function restart(int $vmId): PowerResult
    {
        return PowerResult::from($this->http->byId('vms', $vmId, '/restart', 'POST'));
    }
}
