<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Internal\Http;

final readonly class Dns
{
    public function __construct(private Http $http) {}

    private static function record(array $row, bool $identity = false): array
    {
        foreach (['type', 'subdomain', 'content'] as $key) {
            if (! is_string($row[$key] ?? null) || trim($row[$key]) === '') {
                throw new \InvalidArgumentException('Expected DNS type, subdomain and content');
            }
        }

        return array_intersect_key($row, array_flip($identity
            ? ['type', 'subdomain', 'content']
            : ['type', 'subdomain', 'content', 'ttl', 'priority']));
    }

    public function list(int $domainId): array
    {
        $records = $this->http->byId('domains', $domainId, '/dns')->records ?? null;
        if (! is_array($records)) {
            throw new ResponseException;
        }

        return array_map(fn ($row) => (array) Http::object($row), $records);
    }

    public function create(int $domainId, array $record): ChangeResult
    {
        return new ChangeResult($this->http->byId('domains', $domainId, '/dns', 'POST', self::record($record)));
    }

    public function update(int $domainId, array $old, array $record): ChangeResult
    {
        $body = self::record($record) + ['old' => self::record($old, true)];

        return new ChangeResult($this->http->byId('domains', $domainId, '/dns', 'PUT', $body));
    }

    public function delete(int $domainId, array $record): ChangeResult
    {
        return new ChangeResult($this->http->byId('domains', $domainId, '/dns', 'DELETE', self::record($record, true)));
    }
}
