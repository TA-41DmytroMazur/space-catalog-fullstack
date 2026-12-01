# 🚀 КосмоСвіт Store — Full-Stack проєкт (PHP 8 REST API + SQLite + Vue 3)

Комплексний навчальний full-stack проєкт із курсу «Вебтехнології» (КП № 3, продовження КП № 1 «КосмоСвіт» та КП № 2 «КосмоСвіт Store»): інтернет-магазин космічних постерів, 3D-моделей, сувенірів та астрономічних послуг.

Фронтенд-застосунок на **Vue 3 (Composition API) + Vite** повністю переключено зі статичного `catalog.json` на власний **бекенд REST API на PHP 8 + PDO (SQLite / MySQL)** із шаровою архітектурою (`Router → Controller → Repository → PDO → SQLite`), контрактом у [docs/API.md](./docs/API.md), правилами для агента в [AGENTS.md](./AGENTS.md) та автоматичними smoke-тестами.

![Скриншот full-stack застосунку КосмоСвіт Store](./docs/screenshot.png)

---

## Архітектура проєкту (шари)

```text
Space_Catalog_Fullstack/
├── AGENTS.md                        # Правила харнесу для агента (стек, шари, заборони, критерії готовності)
├── docs/
│   ├── API.md                       # Контракт REST API (маршрути, JSON-формати, HTTP-коди)
│   └── screenshot.png               # Скриншот працюючого full-stack застосунку
├── backend/                         # PHP 8 REST API + PDO (SQLite / MySQL)
│   ├── composer.json                # PSR-4 автозавантаження (App\ -> src/) та скрипти db / serve / test
│   ├── config/
│   │   └── database.php             # Сумісна обгортка підключення PDO
│   ├── database/
│   │   ├── schema.sql               # Реляційна схема БД (categories, products, promo_codes, orders, order_items)
│   │   ├── seed.php                 # CLI-скрипт заповнення БД (ідемпотентний, підтримує --fresh)
│   │   └── catalog.sqlite           # Готова заповнена база SQLite (16 позицій, 4 категорії, 3 промокоди)
│   ├── public/
│   │   ├── index.php                # Точка входу: збирає залежності, реєструє маршрути, ловить винятки (500 без стеку)
│   │   └── .htaccess                # Правила mod_rewrite для Apache / XAMPP / OpenServer
│   ├── src/
│   │   ├── Database.php             # Підключення PDO (SQLite за замовчуванням або MySQL через DB_DSN), UDF MB_LOWER
│   │   ├── Http/
│   │   │   ├── Request.php          # Розбір HTTP-методу, шляху, query-параметрів та JSON-тіла
│   │   │   ├── Response.php         # Єдине місце з header(), http_response_code(), echo та CORS
│   │   │   └── Router.php           # Маршрутизація (200/201/204/404/405 Method Not Allowed)
│   │   ├── Controller/              # Читає запит, валідує дані, обирає HTTP-код (без SQL)
│   │   │   ├── HealthController.php
│   │   │   ├── ProductController.php
│   │   │   ├── PromoController.php
│   │   │   └── OrderController.php
│   │   └── Repository/              # Увесь SQL лише тут, скрізь prepare() + execute() (без HTTP)
│   │       ├── ProductRepository.php
│   │       ├── PromoRepository.php
│   │       └── OrderRepository.php
│   └── tests/
│       └── smoke.php                # Автоматичні smoke-тести контракту (12 перевірок, включно з SQL-ін'єкцією й 405)
├── frontend/                        # Vue 3 + Vite (переключено з КП № 2 на PHP API)
│   ├── public/images/               # Зображення товарів і послуг із КП № 1
│   ├── src/
│   │   ├── api/client.js            # Fetch API-клієнт (AbortController, таймаут, перевірка res.ok)
│   │   ├── components/              # SiteHeader, ProductCard, CartItem, CheckoutModal, OrdersModal
│   │   ├── assets/main.css          # Адаптивна темна космічна тема
│   │   └── App.vue                  # Реактивний інтерфейс, підключений до PHP REST API
│   └── vite.config.js               # Проксі /api -> http://127.0.0.1:8000 для dev та preview
└── scripts/
    └── start-dev.ps1                # Запуск PHP API + Vue 3 однією командою у PowerShell
```

---

## Реалізований функціонал

### 1. Бекенд REST API на PHP 8 + PDO (SQLite / MySQL)
- **Чітке розділення шарів:**
  - `Controller` — читає `Request`, валідує поля, обирає статус-код (`200`, `201`, `404`, `422`), не містить SQL.
  - `Repository` — виконує увесь SQL через підготовлені запити (`prepare()` + `execute()`), не містить HTTP-логіки.
  - `Response` — єдина точка виводу JSON, заголовків CORS та кодів відповіді.
  - `public/index.php` — збирає об'єкти й перехоплює винятки (`500` повертає лише узагальнений JSON, деталі пишуться в `error_log`).
- **Реляційна база даних SQLite** (`backend/database/schema.sql`, `PRAGMA foreign_keys = ON`):
  - `categories` — 4 категорії (`Постери`, `3D-моделі`, `Сувеніри`, `Астро-послуги`);
  - `products` — 16 товарів та астрономічних послуг (12 із КП № 2 + 4 нові позиції з SKU, залишками та рейтингом);
  - `promo_codes` — 3 активні промокоди (`COSMOS10`, `ASTRO15`, `MARS20`);
  - `orders` та `order_items` — транзакційне збереження замовлень із **серверним перерахунком цін із БД** (підроблені ціни з клієнта ігноруються).
- **Підтримка кириличного пошуку в SQLite**: зареєстрована UDF `MB_LOWER` через `PDO::sqliteCreateFunction`.
- **Готовність до MySQL**: достатньо задати змінні середовища `DB_DSN`, `DB_USER`, `DB_PASS` — репозиторії й контролери не змінюються.

### 2. Фронтенд на Vue 3 (переключений на PHP-бекенд)
- Статичний файл `catalog.json` повністю видалено — каталог і категорії завантажуються виключно з PHP API (`GET /api/products`, `GET /api/health`).
- **Пошук, фільтрація за категоріями та сортування** працюють через запити до PHP + SQLite зі скасуванням застарілих запитів (`AbortController` + debounce).
- **Перевірка промокодів** (`COSMOS10` −10%, `ASTRO15` −15%, `MARS20` −20%) — через `POST /api/promo/validate`.
- **Оформлення замовлення** — через `POST /api/orders` із збереженням у SQLite та переглядом збережених замовлень у вікні **«📦 Замовлення»** (`GET /api/orders`).
- **Кошик у `localStorage`**, індикатор підключення до бекенду (`PHP 8.4 + SQLite`), адаптивна верстка (`360px`+).

---

## Ендпоїнти REST API

Повний контракт із прикладами запитів і відповідей описано у [docs/API.md](./docs/API.md).

| Метод | Маршрут | Опис |
|-------|---------|------|
| `GET` | `/api` | Огляд усіх маршрутів API |
| `GET` | `/api/health` | Стан PHP-сервера, версія SQLite та статистика таблиць |
| `GET` | `/api/products` | Каталог у JSON (`?category=...&search=...&sort=price-asc\|price-desc\|rating-desc`) |
| `GET` | `/api/products/{id}` | Один товар за числовим ID або slug (`404`, якщо не знайдено) |
| `GET` | `/api/products/{id}/related` | До 3 схожих товарів тієї ж категорії (без самого товару) |
| `POST` | `/api/products` | Додавання нового товару в БД SQLite (`201 Created`) |
| `GET` | `/api/categories` | Список категорій із підрахунком кількості позицій (`GROUP BY`) |
| `GET` | `/api/promo` | Список активних промокодів |
| `POST` | `/api/promo/validate` | Серверна перевірка промокоду (`{ "code": "COSMOS10" }`) |
| `GET` | `/api/orders` | Список останніх замовлень із бази даних SQLite |
| `POST` | `/api/orders` | Створення та збереження замовлення у SQLite в транзакції (`201 Created`) |

---

## Швидкий запуск і перевірка

### Вимоги
- **PHP 8.2+** із увімкненим розширенням `pdo_sqlite` (`extension=pdo_sqlite` у `php.ini`)
- **Node.js 22+** та **npm**
- *(Опційно)* **Composer** — проєкт має `backend/composer.json`, але працює і без нього завдяки вбудованому PSR-4 автозавантажувачу.

### Автоматичні smoke-тести контракту (12 перевірок)
```bash
# Без Composer:
php backend/tests/smoke.php

# Або через Composer (у папці backend/):
cd backend
composer dump-autoload
composer test
```

### Запуск сайту (Front + Back)

**Варіант 1 — однією командою (Windows PowerShell):**
```powershell
.\scripts\start-dev.ps1
```

**Варіант 2 — вручну у двох терміналах:**
```bash
# 1. (Опційно) перестворити й заповнити БД SQLite
php backend/database/seed.php --fresh

# 2. Термінал 1 — PHP REST API (http://127.0.0.1:8000)
php -S 127.0.0.1:8000 -t backend/public backend/public/index.php

# 3. Термінал 2 — Vue 3 фронтенд (http://localhost:5173)
cd frontend
npm install
npm run dev
```

Після запуску відкрийте **`http://localhost:5173/`** у браузері (Vite автоматично проксує `/api/*` на `http://127.0.0.1:8000`).  
Для окремого хостингу створіть `frontend/.env` на основі `frontend/.env.example` і задайте `VITE_API_BASE_URL=http://127.0.0.1:8000/api`.
