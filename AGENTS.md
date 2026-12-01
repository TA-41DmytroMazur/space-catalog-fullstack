# Правила для агента · КосмоСвіт Store (PHP API + SQLite + Vue 3)

## Стек
- Бекенд: PHP 8.2+, без важких фреймворків; PSR-4 автозавантаження (`App\` → `backend/src/`), сумісне з `composer.json` і вбудованим fallback-автозавантажувачем.
- База даних: PDO (`SQLite` за замовчуванням у `backend/database/catalog.sqlite`, підтримка `MySQL` через змінні середовища `DB_DSN`, `DB_USER`, `DB_PASS`).
- Фронтенд: Vue 3 (`<script setup>`, Composition API) + Vite (`frontend/`), усі дані завантажуються через PHP API.

## Хто за що відповідає (правила шарів)
- `backend/public/index.php` — точка входу: збирає залежності, реєструє маршрути та перехоплює непередбачені винятки (без бізнес-логіки й SQL).
- `backend/src/Http/` (`Request`, `Response`, `Router`) — розбір HTTP-запитів, маршрутизація (404 / 405 / 204 CORS), формування JSON-відповідей.
- `backend/src/Controller/` — читає `Request`, валідує вхідні дані, викликає репозиторії та обирає HTTP-код відповіді. **SQL тут заборонено.**
- `backend/src/Repository/` — увесь SQL зосереджено виключно тут. **Про HTTP, `Response`, `header()` і `echo` цей шар нічого не знає.**
- `backend/src/Database.php` — єдина точка створення PDO-з'єднання (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`).

## Заборонено
- Склеювати SQL-рядки з даними користувача — використовувати виключно `prepare()` + `execute()` з параметрами.
- Викликати `echo`, `header()`, `http_response_code()` поза `App\Http\Response`.
- Віддавати клієнту текст внутрішніх винятків, стек викликів, SQL-запити чи шляхи файлів (усі деталі 500 — лише через `error_log()`).
- Довіряти ціні товару або загальній сумі, переданій із фронтенду в `POST /api/orders` — ціни завжди зчитуються з бази даних.
- Повертати статичний `catalog.json` у фронтенді замість запитів до PHP API.
- Комітити паролі, `.env` або `node_modules/`.

## Готово, коли
- Контракт у `docs/API.md` актуальний і відповідає реалізації.
- Автоматичні smoke-тести зелені: `php backend/tests/smoke.php` (або `composer test` у `backend/`).
- Фронтенд успішно збирається (`cd frontend && npm run build`) і працює в браузері без помилок консолі.
