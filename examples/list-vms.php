<?php

declare(strict_types=1);

use CasperLab\Client;

require dirname(__DIR__).'/vendor/autoload.php';

$client = new Client;
foreach ($client->vps()->list() as $vm) {
    printf("%d %s %s\n", $vm->id, $vm->name, $vm->status);
}
