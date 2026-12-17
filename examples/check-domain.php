<?php

declare(strict_types=1);

use CasperLab\Client;

require dirname(__DIR__).'/vendor/autoload.php';

$client = new Client;
foreach ($client->domains()->check($argv[1] ?? 'example.ru') as $result) {
    echo $result->name.' '.($result->error ?? ($result->available ? 'available' : 'unavailable')).PHP_EOL;
}
