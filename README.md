# 🚀 КосмоСвіт Store — Full-Stack проєкт (PHP 8 REST API + SQLite + Vue 3)

Комплексний навчальний full-stack проєкт із курсу «Вебтехнології» (продовження КП № 1 «КосмоСвіт» та КП № 2 «КосмоСвіт Store»): інтернет-магазин космічних постерів, 3D-моделей, сувенірів та астрономічних послуг.

Фронтенд-застосунок на **Vue 3 (Composition API) + Vite** повністю переключено зі статичного `catalog.json` на власний **бекенд REST API на PHP 8 + SQLite (PDO)**.

![Скриншот full-stack застосунку КосмоСвіт Store](./docs/screenshot.png)

---

## Архітектура проєкту

```text
Space_Catalog_Fullstack/
├── backend/                     # PHP 8 REST API + SQLite (PDO)
│   ├── config/
│   │   └── database.php         # Підключення PDO SQLite, UTF-8 UDF MB_LOWER, автоініціалізація
│   ├── database/
│   │   ├── schema.sql           # Реляційна схема БД (categories, products, promo_codes, orders, order_items)
│   │   ├── seed.php             # CLI-скрипт заповнення БД (ідемпотентний, підтримує --fresh)
│   │   └── catalog.sqlite       # Заповнена база даних SQLite (16 позицій, 4 категорії, 3 промокоди)
│   ├── public/
│   │   ├── index.php            # Front controller, маршрутизація REST API, CORS-заголовки
│   │   └── .htaccess            # Правила mod_rewrite для Apache / XAMPP / OpenServer
│   └── src/
│       ├── Response.php         # JSON-відповіді, CORS, обробка тіла запиту та помилок
│       ├── ProductRepository.php # SQL-запити каталогу, пошук, фільтрація, сортування, створення товарів
│       ├── PromoRepository.php  # Перевірка промокодів у базі даних
│       └── OrderRepository.php  # Транзакційне збереження замовлень із серверною перевіркою цін
├── frontend/                    # Vue 3 + Vite (переключено з КП № 2 на PHP API)
│   ├── public/images/           # Зображення товарів і послуг із КП № 1
│   ├── src/
│   │   ├── api/client.js        # Fetch API-клієнт (AbortController, таймаут, обробка помилок HTTP)
│   │   ├── components/          # SiteHeader, ProductCard, CartItem, CheckoutModal, OrdersModal
│   │   ├── assets/main.css      # Адаптивна темна космічна тема
│   │   └── App.vue              # Реактивний інтерфейс, підключений до PHP REST API
│   └── vite.config.js           # Проксі /api -> http://127.0.0.1:8000 для dev та preview
├── scripts/
│   └── start-dev.ps1            # Запуск PHP API + Vue 3 однією командою у PowerShell
└── docs/
    └── screenshot.png
```

---

## Реалізований функціонал

### 1. Бекенд REST API на PHP 8 + SQLite
- **Реляційна база даних SQLite** (`backend/database/schema.sql`, `PRAGMA foreign_keys = ON`):
  - `categories` — 4 категорії (`Постери`, `3D-моделі`, `Сувеніри`, `Астро-послуги`);
  - `products` — 16 товарів та астрономічних послуг (12 позицій із КП № 2 + 4 нові позиції з артикулами SKU, залишками та рейтингом);
  - `promo_codes` — 3 активні промокоди (`COSMOS10`, `ASTRO15`, `MARS20`);
  - `orders` та `order_items` — збереження оформлених замовлень і їх позицій у транзакції PDO.
- **Автоматизоване заповнення БД** (`backend/database/seed.php`): підтримує повторний запуск без дублювання записів та прапорець `--fresh` для повного перестворення таблиць.
- **Підтримка кириличного пошуку в SQLite**: зареєстрована користувацька функція `MB_LOWER` через `PDO::sqliteCreateFunction` для коректного регістронезалежного пошуку українською мовою.
- **Повна підтримка CORS** (`Access-Control-Allow-Origin`, `OPTIONS` preflight) та коректні HTTP-статуси (`200`, `201`, `204`, `400`, `404`, `409`, `422`, `500`).
- **Захист від SQL-ін'єкцій**: усі запити виконуються виключно через підготовлені вирази PDO (`prepare` / `execute`).

### 2. Фронтенд на Vue 3 (переключений на PHP-бекенд)
- Статичний файл `catalog.json` повністю видалено — каталог і категорії завантажуються виключно з PHP API (`GET /api/products`, `GET /api/health`).
- **Пошук, фільтрація за категоріями та сортування** виконуються запитами до PHP + SQLite із скасуванням застарілих запитів через `AbortController` та debounce.
- **Перевірка промокодів** (`COSMOS10` −10%, `ASTRO15` −15%, `MARS20` −20%) виконується на сервері через `POST /api/promo/validate`.
- **Оформлення замовлення** (`POST /api/orders`) передає кошик на бекенд, де PHP повторно перевіряє поля, ціни в БД та промокод і зберігає замовлення у SQLite.
- **Історія замовлень** (`📦 Замовлення` у шапці) підвантажує збережені замовлення з SQLite (`GET /api/orders`).
- **Кошик у `localStorage`**, індикатор підключення до бекенду (`PHP 8.4 + SQLite`), обробка помилок мережі та адаптивна верстка (`360px`+).

---

## Ендпоїнти REST API

| Метод | Маршрут | Опис |
|-------|---------|------|
| `GET` | `/api` | Огляд усіх маршрутів API |
| `GET` | `/api/health` | Стан PHP-сервера, версія SQLite та статистика таблиць |
| `GET` | `/api/products` | Каталог у JSON (`?category=...&search=...&sort=price-asc\|price-desc\|rating-desc`) |
| `GET` | `/api/products/{id\|slug}` | Один товар за числовим ID або slug (`404`, якщо не знайдено) |
| `POST` | `/api/products` | Додавання нового товару в БД SQLite (`201 Created`) |
| `GET` | `/api/categories` | Список категорій із підрахунком кількості позицій (`GROUP BY`) |
| `GET` | `/api/promo` | Список активних промокодів |
| `POST` | `/api/promo/validate` | Серверна перевірка промокоду (`{ "code": "COSMOS10" }`) |
| `GET` | `/api/orders` | Список останніх замовлень із бази даних SQLite |
| `POST` | `/api/orders` | Створення та збереження замовлення у SQLite (`201 Created`) |

---

## Швидкий запуск локально

### Вимоги
- **PHP 8.2+** із увімкненим розширенням `pdo_sqlite` (`extension=pdo_sqlite` у `php.ini`)
- **Node.js 22+** та **npm**

### Варіант 1: Запуск однією командою (Windows PowerShell)
```powershell
.\scripts\start-dev.ps1
```
Скрипт перевірить/заповнить БД SQLite, запустить PHP API на `http://127.0.0.1:8000` та фронтенд на `http://localhost:5173`.

### Варіант 2: Ручний запуск у двох терміналах

1. **Заповнити (або перестворити) базу даних SQLite:**
   ```bash
   php backend/database/seed.php --fresh
   ```
2. **Термінал 1 — запустити PHP REST API:**
   ```bash
   php -S 127.0.0.1:8000 -t backend/public backend/public/index.php
   ```
   Перевірка API у браузері або через `curl`:
   ```bash
   curl http://127.0.0.1:8000/api/health
   curl http://127.0.0.1:8000/api/products
   ```
3. **Термінал 2 — запустити фронтенд на Vue 3:**
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
4. Відкрийте **`http://localhost:5173/`** у браузері (Vite автоматично проксує `/api/*` на `http://127.0.0.1:8000`).

> **Примітка для окремого хостингу:** якщо фронтенд і бекенд розміщено на різних доменах/портах, створіть `frontend/.env` на основі `frontend/.env.example` і задайте `VITE_API_BASE_URL=http://127.0.0.1:8000/api` (CORS у PHP уже налаштовано).

---

## Приклади перевірки API через `curl`

```bash
# Отримати весь каталог (16 позицій)
curl http://127.0.0.1:8000/api/products

# Фільтрація та пошук із сортуванням
curl "http://127.0.0.1:8000/api/products?category=%D0%9F%D0%BE%D1%81%D1%82%D0%B5%D1%80%D0%B8&sort=price-asc"

# Деталі одного товару
curl http://127.0.0.1:8000/api/products/poster-mars

# Перевірка промокоду
curl -X POST http://127.0.0.1:8000/api/promo/validate \
  -H "Content-Type: application/json" \
  -d "{\"code\":\"ASTRO15\"}"
```
