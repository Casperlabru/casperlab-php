<?php

declare(strict_types=1);

namespace CasperLab;

interface Transport
{
    public function send(string $method, #[\SensitiveParameter] string $url, #[\SensitiveParameter] string $token, int $timeout, #[\SensitiveParameter] ?array $body = null): Response;
}
