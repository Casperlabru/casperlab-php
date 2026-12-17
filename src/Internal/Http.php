<?php

declare(strict_types=1);

namespace CasperLab\Internal;

use CasperLab\ApiException;
use CasperLab\ResponseException;
use CasperLab\Transport;
use Generator;
use stdClass;

/** @internal */
final readonly class Http
{
    public function __construct(
        #[\SensitiveParameter] private string $token,
        private int $timeout,
        private Transport $transport,
    ) {}

    public function __debugInfo(): array
    {
        return ['timeout' => $this->timeout];
    }

    public function __serialize(): array
    {
        throw new \LogicException('Cannot serialize an authenticated client');
    }

    private function request(#[\SensitiveParameter] string $path, #[\SensitiveParameter] array $query = [], string $method = 'GET', #[\SensitiveParameter] ?array $body = null): mixed
    {
        $params = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $url = 'https://lk.casperlab.ru/api/'.$path.($params === '' ? '' : '?'.$params);
        $response = $this->transport->send($method, $url, $this->token, $this->timeout, $body);
        if ($response->status < 200 || $response->status >= 300) {
            throw new ApiException($response->status, $response->retryAfter);
        }

        $value = json_decode($response->body);
        if ($value === null) {
            throw new ResponseException;
        }

        return $value;
    }

    public function execute(string $name, #[\SensitiveParameter] array $params, ?string $confirmation): mixed
    {
        $catalog = json_decode(file_get_contents(__DIR__.'/../operations.json'), true, flags: JSON_THROW_ON_ERROR);
        $spec = $catalog[$name] ?? null;
        if (! $spec || ($spec['method'] !== 'GET' && $confirmation !== $name)) {
            throw new \InvalidArgumentException('Unknown or unconfirmed operation');
        }
        if (array_diff($spec['required'], array_keys($params))) {
            throw new \InvalidArgumentException('Missing required parameters');
        }
        $path = $spec['path'];
        foreach ($params as $key => $value) {
            $valid = match ($spec['fields'][$key] ?? null) {
                'I' => $value === null || is_int($value),
                'B' => $value === null || is_bool($value),
                'r' => is_bool($value) || (is_array($value) && array_is_list($value)),
                's' => is_string($value),
                'b' => is_bool($value),
                'i' => is_int($value) && (! str_ends_with($key, '_id') || $value > 0),
                'a' => is_array($value) && array_is_list($value),
                'o' => $value instanceof stdClass || (is_array($value) && ! array_is_list($value)),
                default => false,
            };
            if (! $valid || (isset($spec['patterns'][$key]) && ! preg_match('~^'.$spec['patterns'][$key].'$~D', (string) $value))) {
                throw new \InvalidArgumentException('Invalid parameter');
            }
            $marker = '{'.$key.'}';
            if (str_contains($path, $marker)) {
                if ($name === 'download_attachment' && $key === 'filename') {
                    if (in_array($value, ['', '.', '..'], true) || preg_match('~[/\\\\\x00-\x1f]~', $value)) {
                        throw new \InvalidArgumentException('Invalid attachment name');
                    }
                    $value = rawurlencode($value);
                } elseif (! preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9._@+-]*$/D', (string) $value)) {
                    throw new \InvalidArgumentException('Invalid path parameter');
                }
                $path = str_replace($marker, (string) $value, $path);
                unset($params[$key]);
            }
        }
        if (in_array($name, ['reinstall_vps', 'enter_rescue'], true) && isset($params['image_id']) === isset($params['iso_image_id'])) {
            throw new \InvalidArgumentException('Select exactly one image');
        }
        if (in_array($name, ['reinstall_vps', 'clone_vps'], true) && trim($params['password'] ?? '') === '' && trim($params['ssh_keys'] ?? '') === '') {
            throw new \InvalidArgumentException('Provide a password or public SSH key');
        }
        if ($name === 'format_disk' && str_contains($params['mount'], '..')) {
            throw new \InvalidArgumentException('Invalid mount path');
        }
        if (isset($params['confirm']) && ! $params['confirm']) {
            throw new \InvalidArgumentException('Operation requires confirm=true');
        }

        $signed = in_array($name, ['download_hosting_backup', 'download_database_dump', 'download_site_export'], true);
        if ($name === 'set_dnssec' && count($params) !== 1) {
            throw new \InvalidArgumentException('Specify enabled or records');
        }
        if (str_starts_with($name, 'download_')) {
            $base = 'https://lk.casperlab.ru/api/';
            $url = $signed ? $params['url'] : $base.$path.($params ? '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');
            if ($signed && ! str_starts_with($url, $base.implode('/', array_slice(explode('/', $path), 0, 2)).'/')) {
                throw new \InvalidArgumentException('Different hosting service');
            }
            $response = $this->transport->send('GET', $url, $signed ? '' : $this->token, $this->timeout);
            if ($response->status < 200 || $response->status >= 300) {
                throw new ApiException($response->status, $response->retryAfter);
            }

            return (object) ['base64' => base64_encode($response->body)];
        }
        if ($name === 'delete_file') {
            return $this->request($path, $params, 'DELETE');
        }
        if ($name === 'upload_files') {
            if (! $params['files'] || count($params['files']) > 20) {
                throw new \InvalidArgumentException('Expected 1 to 20 files');
            }
            foreach ($params['files'] as $item) {
                if (! is_array($item) || ! is_string($item['name'] ?? null) || ! preg_match('~^[^/\\\\\x00-\x1f"]+$~D', $item['name']) ||
                   in_array($item['name'], ['.', '..'], true) || ! is_string($item['base64'] ?? null) || base64_decode($item['base64'], true) === false) {
                    throw new \InvalidArgumentException('Invalid file');
                }
            }
        }

        return $spec['method'] === 'GET' ? $this->request($path, $params)
            : $this->request($path, [], $spec['method'], $params ?: null);
    }

    public static function object(mixed $row): stdClass
    {
        if (! $row instanceof stdClass) {
            throw new ResponseException;
        }

        return $row;
    }

    public function get(string $path, array $query = []): stdClass
    {
        return self::object($this->request($path, $query));
    }

    public function byId(string $group, int $id, string $suffix = '', string $method = 'GET', ?array $body = null): stdClass
    {
        if ($id < 1) {
            throw new \InvalidArgumentException('Expected a positive ID');
        }

        return self::object($this->request("{$group}/{$id}{$suffix}", [], $method, $body));
    }

    public function rows(string $path, array $query = [], ?string $key = null): array
    {
        $data = $this->request($path, $query);
        if ($key !== null) {
            $data = self::object($data)->{$key} ?? null;
        }
        if (! is_array($data)) {
            throw new ResponseException;
        }

        return array_map(self::object(...), $data);
    }

    /** @return Generator<int, stdClass> */
    public function pages(string $path, array $filters = []): Generator
    {
        for ($page = 1; ; $page++) {
            $result = $this->get($path, ['page' => $page] + $filters);
            $last = $result->last_page ?? null;
            $items = $result->data ?? null;
            if (($result->current_page ?? null) !== $page || ! is_int($last) || $last < 1
                || ! is_array($items) || ($items === [] && $page < $last)) {
                throw new ResponseException;
            }
            foreach ($items as $item) {
                yield self::object($item);
            }
            if ($page >= $last) {
                return;
            }
        }
    }
}
