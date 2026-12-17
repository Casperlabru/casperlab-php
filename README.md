# CasperLab PHP SDK

[Release 1.0.0](CHANGELOG.md) · [Security](SECURITY.md) · [MIT](LICENSE)

A PHP 8.3+ client for the [CasperLab API](https://lk.casperlab.ru/docs/api). Requires Composer and the cURL extension. Works with plain PHP and Laravel.

[Русская версия](README.ru.md) · [Examples](examples/)

## Quick start

From the SDK directory run `composer install`. Supply a personal API token with `vps:read` through the environment variable `CASPERLAB_API_TOKEN` and run `php examples/list-vms.php`.

To use the unpublished SDK from another project, unpack the source into a sibling directory named `casperlab-php`. From your project run:

```sh
composer config repositories.casperlab path ../casperlab-php
composer require "casperlab/sdk:@dev"
```

```php
<?php

require __DIR__.'/vendor/autoload.php';

$client = new CasperLab\Client();
foreach ($client->vps()->list() as $vm) {
    printf("%d %s %s\n", $vm->id, $vm->name, $vm->status);
}
```

## Methods

| Group | Methods | Scope |
| --- | --- | --- |
| `$client->account()` | `get()`, `balance()` | `billing:read` |
| `$client->billing()` | `invoices(number: '...')`, `transactions()` | `billing:read` |
| `$client->services()` | `list()`, `get($serviceId)` | `services:read` |
| `$client->vps()` | `list()`, `get($vmId)`, `live($vmId)` | `vps:read` |
| `$client->domains()` | `list()`, `check('example.ru')` | `domains:read` |
| `$client->vps()` | `start($vmId)`, `stop($vmId)`, `restart($vmId)` | `vps:write` |

Service, VPS and transaction lists are lazy generators of readonly objects. Iterate inside your error handler. Services and transactions accept named `status` and `search` filters. Domains and invoices return arrays of up to 500 latest entries. Use an invoice number for older invoices. Balance is a decimal string.

Use `new CasperLab\Client(token: $token, timeout: 30)` for explicit configuration. Timeout is in seconds per request. In Laravel, pass the token from your application's configuration.

Catch `CasperLab\ApiException` for HTTP failures (see `$status` and `$retryAfter`), `CasperLab\TransportException` for network errors and `CasperLab\ResponseException` for invalid data. Power commands execute immediately. After a timeout check live status before sending another command. The SDK never follows redirects or retries automatically.

## Testing

`composer test` runs offline PHPUnit tests. `composer test:live` checks the real API using the four read scopes above and skips detail calls for empty inventories. It prints only check names, outcomes and error codes.

## Changes and deletion (1.0.0)

Cancellation of a VPS service destroys the linked VM. Deleting a VM can also cancel its service. Use one operation only. Check the cancellation preview first. Never automatically retry a write after a timeout. The calls below are independent. For cancellation or VM deletion supply the same ID twice. Autopay and cancellation need `services:write`, the preview needs `services:read`. VM deletion requires `vps:write`. DNS reads and changes use `domains:read` and `domains:write`.

```
$client->services()->setAutoRenew($serviceId, false);
$client->services()->cancelPreview($serviceId);
$client->services()->cancel($serviceId, $confirmedServiceId);
$client->vps()->delete($vmId, $confirmedVmId);
$client->dns()->list($domainId);
$client->dns()->create($domainId, $record);
$client->dns()->update($domainId, $old, $record);
$client->dns()->delete($domainId, $record);
```

Use the exact original DNS type, subdomain and content for matching. New records can include ttl and priority. Example JSON `{"type":"A","subdomain":"www","content":"192.0.2.1"}`.

Custom Transport implementations must accept the new optional fifth argument `?array $body = null`.

## Operations in 1.0.0

See the [operation and token scope reference](OPERATIONS.md) for VPS orders and plans, backups, snapshots, firewall, hosting databases and email, domains, SSL, tickets and webhooks. Confirm writes with the exact operation name. Check IDs and prices before ordering. Restores overwrite data. Check state after timeouts before retrying. Keep responses out of logs as they can contain secrets.



```php
$client->execute('list_backups', ['vm_id' => 7]);
// $client->execute('create_snapshot', ['vm_id' => 7, 'name' => 'before'], 'create_snapshot');
```

## Infrastructure in 0.4.0

The [catalog](OPERATIONS.md) adds 30 operations for monitoring, disks, IPs, PTR, offsite backups, billing and offers. Use additional GB for disk_quote and the final size for grow_disk or grow_system_disk. Growth is irreversible. set_alerts replaces all five settings. Disk deletion and offsite restore require confirm=true and operation confirmation. Verify prices and check remote state before retrying.

```php
$client->execute('disk_quote', ['vm_id' => 7, 'size_gb' => 20]);
```

## VPS management in 0.5.0

See the [catalog](OPERATIONS.md) for 18 new operations. Choose one node image for reinstall or rescue. Provide a public SSH key or password for clones and reinstalls. Reinstallation erases data. Both reinstall and network reset require confirm=true and operation confirmation. Check clone and image storage fees. Pass mbps, monthly and charge from one vps_traffic offer to set_speed. Keep passwords, user_data, app output and console sessions out of logs.



```php
$client->execute('node_images', ['vm_id' => 7]);
// $session = $client->execute('vps_console', ['vm_id' => 7], 'vps_console');
```

## Hosting in 0.6.0

See the [catalog](OPERATIONS.md) for all 84 additions. Use the hosting service_id and confirm writes by name. Select web, db, mail, cron and dns explicitly for restores. Review plan and add-on charges. Deployment and uploads can overwrite files. Use paths under web/. File transfers are buffered in memory with base64 content. Keep passwords and signed links out of logs.



```php
$client->execute('hosting_domains', ['service_id' => 7]);
// $client->execute('deploy_git', ['service_id' => 7, 'domain' => 'example.org'], 'deploy_git');
```

## Domains, monitoring, billing and support in 0.7.0

The [catalog](OPERATIONS.md) adds 52 operations. Confirm writes with the exact operation name. Review the invoice and billing profile before paying. After a timeout check invoice_status before retrying. Domain transfer and WHOIS privacy can incur charges.

Use the message attachment's stored_name for download_attachment. SDK downloads return base64. The download_ssl archive may include a private key. Reading webhook_secret requires webhooks:write. Keep files and passwords out of logs.



```php
$client = new \CasperLab\Client(getenv('CASPERLAB_API_TOKEN'));
$report = $client->execute('spend_report', ['months' => 3, 'group' => 'category']);
```
