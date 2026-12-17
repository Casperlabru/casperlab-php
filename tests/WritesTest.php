<?php

declare(strict_types=1);

use CasperLab\Client;
use CasperLab\Response;
use CasperLab\Transport;
use PHPUnit\Framework\TestCase;

final class WritesTest extends TestCase
{
    public function test_writes(): void
    {
        $identity = ['type' => 'A', 'subdomain' => '@', 'content' => '192.0.2.1'];
        $record = $identity + ['ttl' => 600];
        $requests = [
            ['PUT', 'services/2', ['auto_renew' => false]],
            ['GET', 'services/2/cancel', null],
            ['DELETE', 'services/2', null],
            ['DELETE', 'vms/3', null],
            ['GET', 'domains/1/dns', null],
            ['POST', 'domains/1/dns', $record],
            ['PUT', 'domains/1/dns', $record + ['old' => $identity]],
            ['DELETE', 'domains/1/dns', $identity],
        ];
        $transport = $this->createMock(Transport::class);
        $transport->expects($this->exactly(8))->method('send')
            ->willReturnCallback(function ($method, $url, $token, $timeout, $body) use (&$requests) {
                [$verb, $path, $expected] = array_shift($requests);
                self::assertSame([$verb, 'https://lk.casperlab.ru/api/'.$path, $expected], [$method, $url, $body]);

                return new Response(200, '{"message":"ok","records":[],"id":2,"name":"x","type":"vps","status":"active","auto_renew":false}');
            });
        $c = new Client('dummy', transport: $transport);
        self::assertFalse($c->services()->setAutoRenew(2, false)->autoRenew);
        $c->services()->cancelPreview(2);
        $c->services()->cancel(2, 2);
        $c->vps()->delete(3, 3);
        $c->dns()->list(1);
        $c->dns()->create(1, $record);
        $c->dns()->update(1, $record, $record);
        $c->dns()->delete(1, $record);
    }

    public function test_confirmation(): void
    {
        $transport = $this->createMock(Transport::class);
        $transport->expects(self::never())->method('send');
        $this->expectException(InvalidArgumentException::class);
        (new Client('dummy', transport: $transport))->vps()->delete(3, 4);
    }
}
