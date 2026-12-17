<?php

declare(strict_types=1);

namespace CasperLab;

use CasperLab\Data\Profile;
use CasperLab\Internal\Http;

final readonly class Account
{
    public function __construct(private Http $http) {}

    public function get(): Profile
    {
        $profile = Profile::from(Http::object($this->http->get('auth/user')->userData ?? null));
        if (! preg_match('/^-?\d+(?:\.\d+)?$/D', $profile->balance)) {
            throw new ResponseException;
        }

        return $profile;
    }

    public function balance(): string
    {
        return $this->get()->balance;
    }
}
