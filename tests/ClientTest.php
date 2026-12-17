<?php

declare(strict_types=1);

use CasperLab\ApiException;
use CasperLab\Client;
use CasperLab\Response;
use CasperLab\ResponseException;
use CasperLab\Transport;
use CasperLab\TransportException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private function client(array $requests): Client
    {
        $transport = $this->createMock(Transport::class);
        $transport->expects($this->exactly(count($requests)))->method('send')
            ->willReturnCallback(function ($method, $url, $token, $timeout) use (&$requests) {
                [$verb, $path, $result] = array_shift($requests);
                self::assertSame($verb, $method);
                self::assertSame('https://lk.casperlab.ru/api/'.$path, $url);
                self::assertSame('dummy', $token);
                self::assertSame(7, $timeout);
                if ($result instanceof Throwable) {
                    throw $result;
                }

                return $result instanceof Response ? $result : new Response(200, json_encode($result, JSON_THROW_ON_ERROR));
            });

        return new Client('dummy', 7, $transport);
    }

    public function test_balance_preserves_precision(): void
    {
        $client = $this->client([['GET', 'auth/user', ['userData' => ['id' => 1, 'name' => 'demo', 'balance' => '123.40']]]]);
        self::assertSame('123.40', $client->account()->balance());
    }

    public function test_lazy_pagination_and_filters(): void
    {
        $requests = [];
        foreach ([1, 2] as $page) {
            $requests[] = ['GET', "services?page={$page}&status=active&search=a%2Bb%20%26", [
                'current_page' => $page, 'last_page' => 2, 'next_page_url' => 'https://example.org',
                'data' => [['id' => $page, 'name' => 'demo', 'status' => 'active', 'type' => 'vps', 'access_details' => 'private']],
            ]];
        }
        $items = iterator_to_array($this->client($requests)->services()->list('active', 'a+b &'));
        self::assertSame([1, 2], array_column($items, 'id'));
        self::assertStringNotContainsString('private', json_encode($items));
    }

    public function test_break_does_not_fetch_next_page(): void
    {
        $client = $this->client([['GET', 'vms?page=1', [
            'current_page' => 1, 'last_page' => 2,
            'data' => [['id' => 2, 'name' => 'test', 'status' => 'running']],
        ]]]);
        self::assertSame(2, $client->vps()->list()->current()->id);
    }

    public function test_queries(): void
    {
        $client = $this->client([
            ['GET', 'domains/check?q=example.ru', ['results' => [['name' => 'example.ru', 'available' => false]]]],
            ['GET', 'invoices?number=A%231', []],
            ['GET', 'vms/42/live', ['available' => false]],
        ]);
        self::assertFalse($client->domains()->check('example.ru')[0]->available);
        self::assertSame([], $client->billing()->invoices('A#1'));
        self::assertFalse($client->vps()->live(42)->available);
    }

    public function test_power_commands(): void
    {
        foreach (['start', 'stop', 'restart'] as $action) {
            $client = $this->client([['POST', "vms/42/{$action}", ['message' => 'ok']]]);
            self::assertSame('ok', $client->vps()->{$action}(42)->message);
        }
    }

    public function test_invalid_id(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->client([])->vps()->restart(0);
    }

    public function test_invalid_token(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Client("test\nheader");
    }

    public function test_no_retry_after_transport_failure(): void
    {
        $client = $this->client([['POST', 'vms/7/stop', new TransportException]]);
        $this->expectException(TransportException::class);
        $client->vps()->stop(7);
    }

    public function test_http_errors_do_not_expose_body(): void
    {
        foreach ([302, 401, 403, 422, 429, 500] as $status) {
            $client = $this->client([['GET', 'vms/1', new Response($status, 'private', '30')]]);
            try {
                $client->vps()->get(1);
                self::fail('Expected HTTP failure');
            } catch (ApiException $error) {
                self::assertSame($status, $error->status);
                self::assertSame('30', $error->retryAfter);
                self::assertStringNotContainsString('private', $error->getMessage());
            }
        }
    }

    public static function invalidPages(): iterable
    {
        yield ['html'];
        yield ['null'];
        yield ['{"current_page":2,"last_page":2,"data":[]}'];
        yield ['{"current_page":1,"last_page":2,"data":[]}'];
        yield ['{"current_page":1,"last_page":1,"data":[{}]}'];
        yield ['{"current_page":1,"last_page":1,"data":[{"id":"invalid","name":"x","status":"x"}]}'];
    }

    #[DataProvider('invalidPages')]
    public function test_rejects_malformed_results(string $body): void
    {
        $this->expectException(ResponseException::class);
        $this->client([['GET', 'vms?page=1', new Response(200, $body)]])->vps()->list()->current();
    }
}
