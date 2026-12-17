# CasperLab PHP SDK

[Релиз 1.0.0](CHANGELOG.md) · [Безопасность](SECURITY.md) · [MIT](LICENSE)

Клиент [API кабинета CasperLab](https://lk.casperlab.ru/docs/api) для PHP 8.3 и новее. Для работы нужны Composer и расширение cURL.

## Быстрый старт

Распакуйте исходники и выполните `composer install` в каталоге SDK. Создайте в кабинете токен с правом `vps:read`, передайте его через переменную окружения `CASPERLAB_API_TOKEN` и запустите `php examples/list-vms.php`.

Для подключения к существующему проекту распакуйте библиотеку в каталог `casperlab-php` рядом с каталогом приложения. Из приложения выполните следующие команды.

```sh
composer config repositories.casperlab path ../casperlab-php
composer require "casperlab/sdk:@dev"
```

```php
<?php

require __DIR__.'/vendor/autoload.php';

$client = new CasperLab\Client();
foreach ($client->vps()->list() as $vm) {
    echo "$vm->id $vm->name $vm->status\n";
}
```

В Laravel передайте токен из конфигурации приложения через `new CasperLab\Client(token: config('services.casperlab.token'))`, предварительно настроив соответствующий параметр.

[Все методы и права токена](README.md#methods) · [Примеры](examples/)

Списки VPS, услуг и транзакций загружаются постранично по мере обхода. Услуги и транзакции поддерживают фильтры `status` и `search`. Списки доменов и счетов ограничены последними 500 записями. Старый счёт можно найти через `$client->billing()->invoices(number: $number)`. Метод `$client->account()->balance()` возвращает сумму строкой.

Команды питания отправляются сразу. Используйте ID из списка VPS. Если соединение прервалось, перед повтором проверьте состояние через `$client->vps()->live($vmId)`.

Для локальных тестов выполните `composer test`. Команда `composer test:live` обращается к кабинету с правами `billing:read`, `vps:read`, `services:read`, `domains:read` и выполняет только запросы чтения.

## Изменения и удаление (1.0.0)

Отмена услуги VPS уничтожает привязанную машину. Удаление VPS также может отменить услугу. Выберите одну операцию. Сначала проверьте расчёт возврата. После сетевого сбоя проверьте результат перед повтором. Ниже приведены независимые вызовы. Для отмены услуги и удаления VPS повторите соответствующий ID. Автопродление и отмена требуют `services:write`, предпросмотр — `services:read`. Для удаления VPS нужен `vps:write`, для чтения и записи DNS — `domains:read` и `domains:write`.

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

Для поиска DNS-записи используйте исходные type, subdomain и content. При записи можно передать ttl и priority. Пример JSON `{"type":"A","subdomain":"www","content":"192.0.2.1"}`.

В пользовательские реализации Transport добавьте пятый необязательный аргумент `?array $body = null`.

## Операции в 1.0.0

[Каталог операций и прав токена](OPERATIONS.md) охватывает заказ VPS и смену тарифа, резервные копии, снапшоты, Firewall, базы и почту хостинга, домены, SSL, тикеты и вебхуки. Для записи подтвердите точное имя операции. Проверьте ID и стоимость перед заказом. Восстановление перезаписывает данные. После тайм-аута проверьте состояние до повтора. Ответы могут содержать секреты, не записывайте их в журнал.



```php
$client->execute('list_backups', ['vm_id' => 7]);
// $client->execute('create_snapshot', ['vm_id' => 7, 'name' => 'before'], 'create_snapshot');
```

## Инфраструктура в 0.4.0

Добавлены 30 операций. В [каталоге](OPERATIONS.md) указаны параметры и права для мониторинга, дисков, IP и PTR, копий в другом дата-центре, управления оплатой услуг и проверки скидок. Для disk_quote укажите прибавку в ГБ, для grow_disk и grow_system_disk задайте итоговый размер. Расширение необратимо. set_alerts заменяет все пять настроек. Удаление диска и восстановление копии требуют confirm=true и подтверждения имени операции. Перед списанием проверьте цену, после сбоя проверьте состояние услуги.

```php
$client->execute('disk_quote', ['vm_id' => 7, 'size_gb' => 20]);
```

## Управление VPS в 0.5.0

[Каталог](OPERATIONS.md) включает 18 новых операций. Перед переустановкой или Rescue выберите один источник из node_images или node_iso_images. Для клона и переустановки нужен публичный SSH-ключ или пароль. Переустановка уничтожает данные. Сброс сети и переустановка требуют confirm=true и имени операции. Сверяйте стоимость клона и хранения образа. Для set_speed скопируйте mbps, monthly и charge из одного предложения vps_traffic. Не записывайте в журнал пароли, user_data, вывод приложения или данные консоли.



```php
$client->execute('node_images', ['vm_id' => 7]);
// $session = $client->execute('vps_console', ['vm_id' => 7], 'vps_console');
```

## Хостинг в 0.6.0

Добавлены 84 маршрута. См. [каталог](OPERATIONS.md) для прав и параметров. Укажите service_id хостинга. Для записи повторите имя операции. Перед восстановлением явно выберите web, db, mail, cron и dns. Проверьте стоимость тарифа и опций. Git-деплой и загрузка могут перезаписать файлы. Используйте пути внутри web/. Файлы передаются в памяти, содержимое кодируется в base64. Временные ссылки и пароли храните вне журналов.



```php
$client->execute('hosting_domains', ['service_id' => 7]);
// $client->execute('deploy_git', ['service_id' => 7, 'domain' => 'example.org'], 'deploy_git');
```

## Домены, мониторинг, финансы и поддержка в 0.7.0

В [каталог](OPERATIONS.md) добавлены 52 операции. Для записи укажите точное имя операции в подтверждении. Перед оплатой проверьте счёт и платёжный профиль. После тайм-аута проверьте invoice_status до повтора. Перенос домена и приватность WHOIS могут быть платными.

Для download_attachment используйте stored_name из сообщения. Скачивания в SDK возвращают base64. Архив download_ssl может содержать закрытый ключ. Для webhook_secret нужен доступ webhooks:write. Храните файлы и пароли вне журналов.



```php
$client = new \CasperLab\Client(getenv('CASPERLAB_API_TOKEN'));
$report = $client->execute('spend_report', ['months' => 3, 'group' => 'category']);
```
