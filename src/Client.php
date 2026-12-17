<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Internal\CurlTransport;
use CasperLab\Internal\Http;

final readonly class Client
{
    private Http $http;

    public function execute(string $name, #[\SensitiveParameter] array $params = [], ?string $confirmation = null): mixed
    {
        return $this->http->execute($name, $params, $confirmation);
    }

    public function __construct(
        #[\SensitiveParameter] ?string $token = null,
        int $timeout = 30,
        ?Transport $transport = null,
    ) {
        $token ??= (string) getenv('CASPERLAB_API_TOKEN');
        if (! preg_match('/^[!-~]+$/D', $token)) {
            throw new \InvalidArgumentException('Provide a valid token or set CASPERLAB_API_TOKEN');
        }
        if ($timeout < 1) {
            throw new \InvalidArgumentException('Timeout must be positive');
        }
        $this->http = new Http($token, $timeout, $transport ?? new CurlTransport);
    }

    public function account(): Account
    {
        return new Account($this->http);
    }

    public function vps(): Vps
    {
        return new Vps($this->http);
    }

    public function services(): Services
    {
        return new Services($this->http);
    }

    public function billing(): Billing
    {
        return new Billing($this->http);
    }

    public function dns(): Dns
    {
        return new Dns($this->http);
    }

    public function domains(): Domains
    {
        return new Domains($this->http);
    }
}
