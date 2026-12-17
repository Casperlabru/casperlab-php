<?php

declare(strict_types=1);

use CasperLab\Client;

require dirname(__DIR__).'/vendor/autoload.php';

$client = new Client;
echo $client->account()->balance().PHP_EOL;
