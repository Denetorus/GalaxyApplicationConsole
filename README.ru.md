# GalaxyApplicationConsole

Запускает действия PHP-контроллеров из консоли. Выбранный контроллер получает разобранные аргументы и опции.

[English](README.md) · [Архитектура](docs/adr/ADR-001-GalaxyApplicationConsole.ru.md) · [MIT](LICENSE)

## Начало работы

Требуется PHP 8.4 или новее. Установите версию **0.1.0** через [Packagist](https://packagist.org/packages/denetorus/galaxy-application-console).

```sh
composer require denetorus/galaxy-application-console:0.1.0
```

Из каталога исходников после установки зависимостей запустите

```sh
composer install
php examples/console.php hello
```

Полный пример [examples/console.php](examples/console.php).

Контроллеры размещаются в `src/Controller/Console` с пространством имён `App\Controller\Console`. Пустой `routingPrefix` в настройках точки входа разрешает команды `hello` и `tools:hello@alternate`. По умолчанию используется префикс `console:`. В прямом режиме доступны `list` и `help hello`. Справка читает метаданные без создания контроллера и его сервисов. Передавайте опции как `--name=value` или `--flag`. Повторы образуют массив, `--` завершает разбор опций. Действие возвращает GResult, его консольный код определяет код завершения процесса.

## Проверка обязательной опции

В действии, которое принимает `CommandInput $input`, проверьте целочисленную опцию и прочитайте преобразованное значение.

```php
use Galaxy\Validation\Rule\IntegerRule;

// Внутри действия контроллера
$this->requireOption($input, 'count', new IntegerRule(strict: false, options: ['min' => 1]));
if (!$this->result->isSuccess()) {
    return $this->result;
}

$count = $input->getOption('count');
```

При `--count=3` переменная `$count` содержит целое число 3. Отсутствие обязательной опции даёт бизнес-код 4, недопустимое значение даёт бизнес-код 5. Консольный код в обоих случаях 4.

Стандартные этапы подготавливают вход, запускают действие и выводят общий результат. Настройки приложения и необязательного журнала передаются через `applicationConfig`. Маршрутизация и область поиска контроллеров настраиваются через `entryConfig`.
