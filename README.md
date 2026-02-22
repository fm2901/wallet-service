# Wallet Service (Laravel)

Простой тестовый модуль учета крипто-баланса пользователя на `PHP + Laravel`.

## Что умеет модуль

- Зачисление средств (`deposit`)
- Списание средств (`withdraw`)
- Идемпотентность операций по `idempotency_key`
- Защита от гонок через транзакции БД и `lockForUpdate`
- Проверка на недостаток средств при списании

## Структура данных

### Таблица `wallets`

- `user_id`
- `currency`
- `balance` (`decimal(24,8)`)
- уникальный индекс: `user_id + currency`

### Таблица `transactions`

- `wallet_id`
- `type` (`deposit | withdrawal | fee`)
- `amount`
- `status` (`pending | confirmed | failed`)
- `external_id` (опционально, например tx hash)
- `idempotency_key` (уникальный)

## Где находится логика

- Сервис: `src/app/Services/WalletService.php`
- Тесты: `src/tests/Feature/WalletServiceTest.php`

## Запуск проекта

1. Скопировать env-файл:

```bash
cp .env.example .env
```

2. Поднять контейнеры:

```bash
docker compose up -d --build
```

3. Установить зависимости:

```bash
docker compose exec app composer install
```

4. Сгенерировать ключ и применить миграции:

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

## Команда для предоставления прав

Если Laravel ругается на запись в `storage` или `bootstrap/cache`, выполните:

```bash
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
docker compose exec app chmod -R 775 storage bootstrap/cache
```

## Запуск тестов

```bash
docker compose exec app php artisan test
```

Ожидаемо: все тесты проходят (`Tests\\Feature\\WalletServiceTest`).

## Пример использования сервиса

```php
$service = app(\\App\\Services\\WalletService::class);

$service->deposit($wallet, 1.5, 'deposit-1', 'tx-abc');
$service->withdraw($wallet, 1.0, 'withdraw-1');
```
