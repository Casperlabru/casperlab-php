<?php

declare(strict_types=1);

use CasperLab\ApiException;
use CasperLab\Client;

require dirname(__DIR__).'/vendor/autoload.php';

$client = new Client;
$failed = false;
$check = static function (string $name, callable $call) use (&$failed): mixed {
    try {
        $result = $call();
        echo "$name OK\n";

        return $result;
    } catch (Throwable $e) {
        $failed = true;
        echo $name.' '.$e::class.' '.$e->getCode().PHP_EOL;
        if ($e instanceof ApiException && $e->status === 401) {
            exit(1);
        }

        return null;
    }
};

$check('account', $client->account()->get(...));
$check('balance', $client->account()->balance(...));
$service = $check('services', fn () => $client->services()->list()->current());
if ($service) {
    $check('service', fn () => $client->services()->get($service->id));
}
$vm = $check('vps', fn () => $client->vps()->list()->current());
if ($vm) {
    $check('vm', fn () => $client->vps()->get($vm->id));
    $check('live', fn () => $client->vps()->live($vm->id));
}
$check('domains', $client->domains()->list(...));
$check('availability', fn () => $client->domains()->check('example.ru'));
$invoices = $check('invoices', $client->billing()->invoices(...));
if ($invoices) {
    $check('invoice', fn () => $client->billing()->invoices($invoices[0]->number));
}
$check('transactions', fn () => $client->billing()->transactions()->current());
exit((int) $failed);
