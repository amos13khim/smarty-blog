# Blogy

Блог на PHP 8.4, MySQL 8.4 и Smarty 5. Стили написаны на SCSS. Для запуска нужен Docker с Compose.

## Запуск

Запустите приложение и базу данных из корня проекта.

```sh
docker compose up -d --build --wait
```

Откройте [localhost:8081](http://localhost:8081/). При первом запуске на главной появится сообщение «Пока нет статей».

Если порт занят, создайте рядом с `compose.yaml` файл `.env` со строкой `APP_PORT=8085` и повторите команду. Сайт откроется на выбранном порту.

## Стили

Исходник стилей лежит в [assets/scss/blog.scss](assets/scss/blog.scss). При сборке Docker запускает Dart Sass и копирует готовый `public/blog.css` в образ приложения. Устанавливать Node.js на компьютер не нужно.

После правок снова выполните `docker compose up -d --build --wait` и обновите страницу.

## Проверки

PHPStan проверяет типы на уровне `max`, а PHP-CS-Fixer сверяет код с PSR-12.

```sh
docker compose exec -T app composer check
```

## Остановка

```sh
docker compose down
```

Данные MySQL останутся в томе Docker.
