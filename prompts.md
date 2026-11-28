# Промпты сессии

Ниже сохранены сообщения пользователя в хронологическом порядке. Формулировки и опечатки сохранены. Служебные сообщения `environment_context` не включены; вложенное изображение указано ссылкой. Пометка «прервано» означает, что сообщение было прервано до ответа.

## 01

~~~text
.
~~~

## 02

~~~text
Generate a file named AGENTS.md that serves as a contributor guide for this repository.
Before writing, check whether AGENTS.md already exists in the current working directory. If it does, do not overwrite or modify it.
Your goal is to produce a clear, concise, and well-structured document with descriptive headings and actionable explanations for each section.
Follow the outline below, but adapt as needed — add sections if relevant, and omit those that do not apply to this project.

Document Requirements

- Title the document "Repository Guidelines".
- Use Markdown headings (#, ##, etc.) for structure.
- Keep the document concise. 200-400 words is optimal.
- Keep explanations short, direct, and specific to this repository.
- Provide examples where helpful (commands, directory paths, naming patterns).
- Maintain a professional, instructional tone.

Recommended Sections

Project Structure & Module Organization

- Outline the project structure, including where the source code, tests, and assets are located.

Build, Test, and Development Commands

- List key commands for building, testing, and running locally (e.g., npm test, make build).
- Briefly explain what each command does.

Coding Style & Naming Conventions

- Specify indentation rules, language-specific style preferences, and naming patterns.
- Include any formatting or linting tools used.

Testing Guidelines

- Identify testing frameworks and coverage requirements.
- State test naming conventions and how to run tests.

Commit & Pull Request Guidelines

- Summarize commit message conventions found in the project’s Git history.
- Outline pull request requirements (descriptions, linked issues, screenshots, etc.).

(Optional) Add other sections if relevant, such as Security & Configuration Tips, Architecture Overview, or Agent-Specific Instructions.
~~~

## 03

~~~text
изучи проект, посмотри как устроен фронт, бэк, а также посмотри структуру бд /Users/dmitriy/repo/stl_demo/trip-cost-starter/data
~~~

## 04

~~~text
создай новый demo_work.md, сформируем там задачи для исполнения, код пока не трогаем
~~~

## 05

~~~text
Давай добавим первую задачу по доработке. /Users/dmitriy/repo/stl_demo/trip-cost-starter/lib/billing.php calc_share считает стоимость исходя из веса, мне нужно изменить, нужно чтобы стоимость распределялась исходя из объема, думаю это поле volume_m3
~~~

## 06 — прервано

~~~text
давай доработаем схему данных и сиды, чтобы объем не мог быть NULL
~~~

## 07

~~~text
давай добавим в план доработки изменение схемы данных и сиды, чтобы объем не мог быть NULL
~~~

## 08

~~~text
давай добавим в план решение проблемы: при распределении стоимости на перевозку у нас присутствует округление /Users/dmitriy/repo/stl_demo/trip-cost-starter/lib/billing.php, в последствии при суммировании стоимостей мы можем терять копейки, предложи в плане решение этой проблемы
~~~

## 09

~~~text
также в план добавь ограничение - не менять тип полей, тк нашей БД могут пользоваться различные сервисы
~~~

## 10

~~~text
изучи проект, где идет работа с финансами. доработай план - если мы теперь оперируем копейками, а в бд храним в рублях, пусть получение средста проходит через общую функцию, например getMoney()
~~~

## 11

~~~text
возможно следует добавить и функцию для записи, если нужно
~~~

## 12

~~~text
Давай добавим зазачу 2.
~~~

## 13

~~~text
Задача 2.
/Users/dmitriy/repo/stl_demo/trip-cost-starter/public/trip.php

Добавь новую таблицу "Распределение стоимости", оформи ее визуально аналогично таблице "Доли клиентов"

Столбцы: клиент, число грузов, вес, объём, доля в процентах, сумма, аналогично "Доли клиентов"
Добавь последней строкой итоги с двумя значениями:
"Сумма по клиентам" и "Стоимость рейса", названия значений также выводи перед самим значением.
Блок будет получать данные из API, которое реализуем в Задаче 3.
~~~

## 14

~~~text
Если "Сумма по клиентам" и "Стоимость рейса" должны совпасть, до добавь это как критерий проверки при реализации задачи
~~~

## 15

~~~text
Добавь задачу 3.
Название задачи: API долей рейса

Для задачи №2 сделай api, вызывай с помощью. js функций аналогично существующим примерам, например как тут
/Users/dmitriy/repo/stl_demo/trip-cost-starter/public/js/trips.js

Нужен новый метод:
GET /api/trip_split.php?trip_id=11
Пример ответа:
{
  "trip_id": 11,
  "number": "МСК-1111",
  "cost": "48750.50",
  "clients": [
    { "client_id": 1, "name": "ООО «Хрустим»", "cargo_count": 2,
      "weight_kg": 120, "volume_m3": 8, "share": 0.8, "amount": "39000.40" },
    { "client_id": 2, "name": "ООО «Родник»", "cargo_count": 1,
      "weight_kg": 2000, "volume_m3": 2, "share": 0.2, "amount": "9750.10" }
  ]
}
Если рейс не найден, метод отвечает 404.
Если потребуется, можно добавить дополнительные поля.
~~~

## 16

~~~text
Добавь задачу 4.

Название: API счетов за месяц
Сейчас счета за месяц формирует кнопка «Сформировать счета за месяц» на странице счетов 
/Users/dmitriy/repo/stl_demo/trip-cost-starter/public/invoices.php. Она сразу пишет в базу. Нужны два метода: сначала посмотреть, что изменится, потом применить.

Нажно два эндпоинта:
1-й эндпоинт:
GET /api/billing_preview.php?period=2026-10
Пример ответа (числа условные):
{
  "period": "2026-10",
  "clients": [
    { "client_id": 1, "name": "ООО «Хрустим»", "invoice_id": 41,
      "before": "18200.00", "after": "31450.75", "diff": "13250.75" },
    { "client_id": 3, "name": "ООО «Молочный двор»", "invoice_id": 42,
      "before": "52400.00", "after": "39149.25", "diff": "-13250.75" }
  ],
  "total_before": "70600.00",
  "total_after": "70600.00"
}

2-й эндпоинт для записи

POST /api/billing_apply.php
period=2026-10
Формирует счета периода по новому правилу: создаёт недостающие, пересчитывает существующие.
Повторный вызов с тем же периодом не меняет данные и не создаёт дублей.
В ответе метод сообщает, что изменено.
Можно добавить дополнительные поля, если они нужны экрану.
~~~

## 17

~~~text
Добавь задачу №5.
Название задачи: "Счета за месяц"
Заголовок у страницы "Счета за месяц"
адрес: "/billing.php", добавь ссылку на нее в меню, последним пунктом, название пункта: "Счета за месяц".
На странице добавь селект выбора месяца, аналогично /Users/dmitriy/repo/stl_demo/trip-cost-starter/public/invoices.php и рядом кнопку "Показать"
После нажатия отобрази таблицу с заголовком «было / стало» по клиентам: сумма сейчас, сумма по новому правилу, разница, итоги.
Кнопка «Применить» должна вызвать alert с подтверждением, если подтвердили, отобрази изменения.
~~~

## 18

~~~text
в плане есть пункту "Приоритет 1", "Приоритет 2", "Приоритет 3" - если ты что-то туда добавил, чего я не просил на этапе init - убери
~~~

## 19 — прервано

~~~text
запиши ответы на вопросы из плана
~~~

## 20 — прервано

~~~text
/home/archive
~~~

## 21

~~~text
запищи ответы на вопросы из плана Можно ли пересчитывать счёт со статусом sent, если он ещё не выгружен, или он уже неизменяем?
реши сам
Что считается подтверждением успешной загрузки CSV в 1С?
реши сам
Нужна ли миграция существующей SQLite-базы или допустимо пересоздание из schema.sql и seed.sql?
допустимо пересоздать
Какие значения объёма внести для 11 грузов, где сейчас volume_m3 IS NULL, и допустим ли нулевой объём?
NULL не допустим, добавь какие-то логичные значения
~~~

## 22

~~~text
давай сделаем п 1 плана
~~~

## 23

~~~text
реализуй 2-й пункт плана
~~~

## 24

~~~text
релазиуй п 3 плана
~~~

## 25

~~~text
# AGENTS.md instructions for /Users/dmitriy/repo/stl_demo/trip-cost-starter

<INSTRUCTIONS>
# Repository Guidelines

## Project Structure & Module Organization

`public/` is the web root: PHP pages live at its top level, the trips endpoint is in `public/api/`, and browser assets are in `public/js/` and `public/css/`. Shared database access, page helpers, and invoice calculations live in `lib/`. `data/schema.sql` and `data/seed.sql` define the starter SQLite database. `bin/reset-db.php` recreates it. There is currently no `tests/` directory.

## Build, Test, and Development Commands

Use PHP 8.2+ with `pdo_sqlite`. No build or dependency installation step is required.

```bash
php bin/reset-db.php             # Recreate data/app.sqlite from schema and seed data
php -S localhost:8000 -t public  # Serve the app at http://localhost:8000
find lib public bin -name '*.php' -exec php -l {} \;  # Syntax-check PHP files
```

The reset command deletes the current local database; save any data you need first. `data/app.sqlite` and `vendor/` are ignored by Git.

## Coding Style & Naming Conventions

Follow the surrounding file's formatting: PHP and JavaScript use four-space indentation, and PHP pages mix small PHP blocks with HTML templates. Use `snake_case` for PHP functions and database columns, and descriptive lowercase filenames such as `load_report.php`. Bootstrap page and endpoint code through `lib/bootstrap.php`; keep reusable calculations in `lib/`. Escape dynamic HTML with the existing `h()` helper and use prepared statements for values supplied by users. No formatter or linter configuration is present.

## Testing Guidelines

There is no automated test framework or coverage target. Before submitting a change, run the PHP syntax check above, reset the database, and exercise the affected page or API route locally. For billing changes, verify invoice totals and the 1C export with the seed data. If you add automated tests, place them under `tests/` and document the command needed to run them.

## Commit & Pull Request Guidelines

This repository has no commits yet, so no established commit message convention exists. Use short, imperative subjects that describe the change, for example `Fix invoice total calculation`. In a pull request, describe the behavior changed, how you checked it, and any database or seed-data impact. Include screenshots for visible UI changes and link the relevant issue when one exists.

</INSTRUCTIONS>
~~~

## 26

~~~text
проверь, я дал права
~~~

## 27

~~~text
реализуй п 4 и 5 плана
~~~

## 28

Изображение: [скриншот расчётов](screenshots/count_result.png).

~~~text
сохрани в README сылки на скриншот по расчетам [Image #1]
~~~

## 29

~~~text
сохрани все промпты которые я использовал в рамках данной сессии в отдельный файл prompts.md для историчности
~~~
