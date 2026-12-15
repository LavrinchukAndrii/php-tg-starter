# php-tg-starter

[![CI](https://github.com/LavrinchukAndrii/php-tg-starter/actions/workflows/ci.yml/badge.svg)](https://github.com/LavrinchukAndrii/php-tg-starter/actions/workflows/ci.yml)
[![Packagist Version](https://img.shields.io/packagist/v/lavrinchukandrii/php-tg-starter)](https://packagist.org/packages/lavrinchukandrii/php-tg-starter)
[![Downloads](https://img.shields.io/packagist/dt/lavrinchukandrii/php-tg-starter)](https://packagist.org/packages/lavrinchukandrii/php-tg-starter)
![PHP](https://img.shields.io/badge/php-8.2%20%7C%208.3%20%7C%208.4-777bb4)
![PHPStan](https://img.shields.io/badge/phpstan-level%208-brightgreen)
![Docker](https://img.shields.io/badge/docker-ready-2496ed)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

[English](README.md) · **Українська**

Шаблон Telegram-бота на чистому PHP: вебхук, маршрутизатор команд, long polling для локальної розробки, логування й Docker. Без фреймворку і без нічого зайвого.

Щоразу, коли я починав нового бота, доводилося заново писати одне й те саме: перевірку секрету вебхука, розбір `/command@botname args`, захист від того, щоб один зламаний апдейт не валив усього бота, скрипт для реєстрації вебхука... Тож я зібрав це в одному місці. Клонуєте, вписуєте токен і пишете команди.

## Що всередині

- **Вебхук** (`public/index.php`) з перевіркою секретного токена, щоб ніхто не міг надіслати на вашу адресу підроблені апдейти.
- **Long polling** (`composer polling`) для розробки на своєму комп'ютері, без публічної адреси, HTTPS чи ngrok.
- **Маршрутизатор команд**, який розуміє `/cmd`, `/cmd args` і `/cmd@your_bot args` та ігнорує в групах команди для інших ботів.
- **Три команди для прикладу:** `/start` (вітається українською чи англійською залежно від мови користувача), `/help` (список формується з зареєстрованих команд) і `/echo`.
- **Обробка збоїв.** Апдейт, на якому сталася помилка, записується в лог, але Telegram однаково отримує `200`. Інакше він надсилав би той самий апдейт знову й знову, і решта апдейтів стояли б у черзі за ним.
- **Логування** через Monolog у `logs/bot.log` і в stderr (тож працює `docker compose logs`).
- **Docker:** PHP 8.3 + Apache, health check і окремий сервіс `polling` для розробки.
- **Керування вебхуком:** `composer webhook:set|info|delete`. `set` заодно оновлює меню команд у Telegram.
- Тести (PHPUnit), PHPStan рівня 8 і CI, який ще й збирає та перевіряє Docker-образ.

## Швидкий старт (локально, 2 хвилини)

1. Створіть бота в [@BotFather](https://t.me/BotFather) і скопіюйте токен.
2. Створіть проєкт і налаштуйте:

   ```bash
   composer create-project lavrinchukandrii/php-tg-starter my-bot
   cd my-bot
   cp .env.example .env      # впишіть BOT_TOKEN у .env
   ```

   Або клонуйте через `git clone https://github.com/LavrinchukAndrii/php-tg-starter.git my-bot` і виконайте `composer install`.

3. Запустіть polling:

   ```bash
   composer polling
   ```

   ```
   [2026-12-15 19:02:11] INFO: Polling as @my_test_bot. Ctrl+C to stop.
   [2026-12-15 19:02:15] INFO: Command {"command":"start","chat_id":111222333,"user_id":111222333}
   ```

4. Відкрийте бота в Telegram і надішліть `/start`.

## Розгортання з вебхуком

Потрібен сервер з HTTPS (на звичайний HTTP Telegram не стукатиме).

```bash
# .env
BOT_TOKEN=123456789:AA...
WEBHOOK_URL=https://bot.example.com/
WEBHOOK_SECRET=$(php -r 'echo bin2hex(random_bytes(24));')

docker compose up -d --build     # бот на порту 8080, перед ним nginx/Caddy з TLS
composer webhook:set             # або: docker compose exec bot php bin/webhook.php set
composer webhook:info            # перевірити pending_update_count і last_error_message
```

Без Docker налаштуйте будь-який вебсервер з PHP 8.2+ на папку `public/`. Усі запити мають іти в `public/index.php`.

## Як додати команду

Створіть клас у `src/Commands`:

```php
namespace App\Commands;

use App\Context;

final class DiceCommand implements Command
{
    public function name(): string
    {
        return 'dice';
    }

    public function description(): string
    {
        return 'Кинути кубик: /dice або /dice 20';
    }

    public function handle(Context $ctx): void
    {
        $sides = max(2, (int) $ctx->args ?: 6);

        $ctx->reply("🎲 " . random_int(1, $sides));
    }
}
```

Зареєструйте її в `App::bot()`:

```php
->addCommand(new DiceCommand())
```

І все. Команда одразу з'явиться в `/help`, а в меню Telegram — після наступного `composer webhook:set`.

`Context` містить розібране повідомлення `message` (id чату, користувач, мова, текст), `args` (текст після команди), `api` для будь-яких інших викликів Bot API і `logger`. `$ctx->reply()` відповідає в той самий чат, а в групах робить це як відповідь на вихідне повідомлення.

Для методів, яких немає в обгортці, є прямий виклик:

```php
$ctx->api->call('sendPhoto', ['chat_id' => $ctx->message->chatId, 'photo' => 'https://...']);
```

## Структура

```
public/index.php            точка входу вебхука, зв'язок між глобальними змінними PHP і WebhookHandler
bin/polling.php             цикл long polling для розробки
bin/webhook.php             set / info / delete вебхука
src/
├── App.php                 збирає все разом: конфіг, логер, API-клієнт, команди
├── Bot.php                 передає Update потрібній команді
├── CommandParser.php       "/echo@bot hi" -> ["echo", "hi"]
├── Context.php             що отримує обробник команди
├── Config.php              читає й перевіряє .env
├── Commands/               Start, Help, Echo
├── Http/WebhookHandler.php (метод, секрет, тіло) -> (статус, тіло)
└── Telegram/               API-клієнт, Update і Message
```

Два рішення, які варто пояснити:

- **`WebhookHandler` не чіпає `$_SERVER` і `php://input`.** Він приймає три прості значення й повертає статус і тіло відповіді. Тому його можна повністю покрити тестами, а для переходу на інше середовище (RoadRunner, контролер фреймворку) досить змінити лише `public/index.php`.
- **`Bot` не знає, звідки прийшов апдейт.** Вебхук і polling передають йому однакові об'єкти `Update`, тож команда поводиться однаково і локально, і на сервері.

## Тести

```bash
composer test     # PHPUnit
composer stan     # PHPStan, рівень 8
```

Тести використовують фейковий Telegram API, який запам'ятовує, що бот намагався надіслати, і правдоподібні апдейти з `tests/fixtures`. Тести вебхука перевіряють секрет, зламані запити, health check і поведінку «завжди відповідати 200».

CI також збирає Docker-образ, запускає його й перевіряє, що він відповідає на health check і відхиляє запит з неправильним секретом.

## Ліцензія

[MIT](LICENSE). Беріть за основу для власних ботів.
