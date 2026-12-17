<?php

declare(strict_types=1);

use CasperLab\Client;
use CasperLab\Response;
use CasperLab\Transport;
use PHPUnit\Framework\TestCase;

final class OperationsTest extends TestCase
{
    public function test_operations(): void
    {
        $catalog = json_decode(file_get_contents(__DIR__.'/../src/operations.json'), true);
        $hosting = json_decode(file_get_contents(__DIR__.'/hosting.json'), true);
        $hosting += json_decode(file_get_contents(__DIR__.'/portal.json'), true);
        $transport = $this->createMock(Transport::class);
        $expected = [];
        $transport->expects($this->exactly(count($catalog)))->method('send')->willReturnCallback(function ($method, $url, $token, $timeout, $body) use (&$expected) {
            self::assertSame(str_contains($url, 'signature=') ? '' : 'dummy', $token);
            self::assertSame($expected, [$method, $url, $body]);

            return new Response(200, '{}');
        });
        $client = new Client('dummy', transport: $transport);
        foreach ($catalog as $name => $spec) {
            $params = $body = [];
            $path = $spec['path'];
            if (isset($hosting[$name])) {
                $params = $body = $hosting[$name];
                foreach ($params as $key => $value) {
                    if (str_contains($path, '{'.$key.'}')) {
                        $path = str_replace('{'.$key.'}', $key === 'filename' ? rawurlencode($value) : (string) $value, $path);
                        unset($body[$key]);
                    }
                }
                $url = 'https://lk.casperlab.ru/api/'.$path;
                if (isset($params['url'])) {
                    $url = $params['url'];
                    $body = [];
                } elseif (($spec['method'] === 'GET' || $name === 'delete_file') && $body) {
                    $url .= '?'.http_build_query($body, '', '&', PHP_QUERY_RFC3986);
                    $body = [];
                }
                $expected = [$spec['method'], $url, $body ?: null];
                $response = $client->execute($name, $params, $name);
                if (str_starts_with($name, 'download_')) {
                    self::assertSame(base64_encode('{}'), $response->base64);
                }

                continue;
            }
            foreach ($spec['required'] as $key) {
                $value = $params[$key] = ['cpu' => 80, 'mem' => 85, 'disk' => 90, 'mode' => 'hourly', 'billing_period' => 3][$key] ?? ['s' => 'demo', 'i' => 7, 'a' => [], 'o' => new stdClass, 'b' => true][$spec['fields'][$key]];
                if (str_contains($path, '{'.$key.'}')) {
                    $path = str_replace('{'.$key.'}', $key === 'filename' ? rawurlencode($value) : (string) $value, $path);
                } else {
                    $body[$key] = $value;
                }
            }
            $extras = match ($name) {
                'reinstall_vps' => ['iso_image_id' => 2, 'ssh_keys' => 'public-test-key'],
                'clone_vps' => ['ssh_keys' => 'public-test-key'],
                'enter_rescue' => ['iso_image_id' => 2],
                'format_disk' => ['mount' => '/mnt/data'],
                'set_speed' => ['mbps' => 500],
                'import_iso' => ['url' => 'https://example.org/demo.iso'],
                default => [],
            };
            $params = array_replace($params, $extras);
            $body = array_replace($body, $extras);
            if ($name === 'disk_quote') {
                $path .= '?size_gb=7';
                $body = [];
            }
            $expected = [$spec['method'], 'https://lk.casperlab.ru/api/'.$path, $body ?: null];
            $client->execute($name, $params, $name);
        }
        $this->expectException(InvalidArgumentException::class);
        $client->execute('delete_snapshot', ['vm_id' => 7, 'snapshot' => 'demo']);
    }
}
