# Контракт REST API — КосмоСвіт Store

Базова адреса локально: `http://127.0.0.1:8000` (через Vite-проксі у dev-режимі: `/api`).  
Усі відповіді повертаються у форматі `application/json; charset=utf-8` (окрім `204 No Content` для `OPTIONS`).

---

## Загальні правила

- **CORS:** сервер повертає заголовки `Access-Control-Allow-Origin`, `Access-Control-Allow-Methods`, `Access-Control-Allow-Headers`. Preflight-запит `OPTIONS` на будь-який маршрут повертає `204 No Content`.
- **Помилки:** завжди повертаються у єдиному JSON-форматі без стеку викликів, SQL-запитів та шляхів файлової системи:
  ```json
  {
    "error": {
      "message": "Опис помилки",
      "status": 404
    }
  }
  ```
- **Коди відповідей:**
  - `200 OK` — успішне читання або перевірка
  - `201 Created` — успішне створення ресурсу (`POST /api/products`, `POST /api/orders`)
  - `204 No Content` — успішний CORS preflight (`OPTIONS`)
  - `400 Bad Request` — некоректний JSON у тілі запиту
  - `404 Not Found` — ресурс або маршрут не знайдено
  - `405 Method Not Allowed` — маршрут існує, але HTTP-метод не підтримується (з заголовком `Allow`)
  - `409 Conflict` — конфлікт унікальності (`slug` або `sku`)
  - `422 Unprocessable Entity` — помилка валідації вхідних полів (містить `error.details`)
  - `500 Internal Server Error` — внутрішня помилка сервера (деталі лише в серверному лозі)

---

## Ендпоїнти

### 1. `GET /api/health`
Перевірка працездатності сервера, версії PHP/БД та кількості записів у таблицях.

- **Успіх (`200 OK`):**
  ```json
  {
    "status": "ok",
    "service": "cosmosvit-php-api",
    "phpVersion": "8.4.28",
    "database": {
      "engine": "SQLite",
      "version": "3.54.1",
      "file": "catalog.sqlite"
    },
    "stats": {
      "products": 16,
      "categories": 4,
      "promoCodes": 3,
      "orders": 0
    },
    "timestamp": "2026-12-01T15:00:00+00:00"
  }
  ```

---

### 2. `GET /api/products`
Повертає каталог товарів і послуг із бази даних.

- **Query-параметри (усі опційні):**
  - `category` — назва (`Постери`, `3D-моделі`, `Сувеніри`, `Астро-послуги`) або slug (`posters`, `models-3d`, `souvenirs`, `astro-services`); значення `Усі` / `all` повертає весь каталог.
  - `search` — регістронезалежний UTF-8 пошук за назвою, описом або артикулом SKU.
  - `sort` — `default` | `price-asc` | `price-desc` | `rating-desc` | `name-asc`.
- **Успіх (`200 OK`):**
  ```json
  {
    "data": [
      {
        "id": 1,
        "slug": "poster-mars",
        "sku": "KS-PST-001",
        "name": "Постер «Червоний Марс та Долина Марінера»",
        "price": 390,
        "category": "Постери",
        "categorySlug": "posters",
        "image": "images/mars.jpg",
        "badge": "Хіт продажів",
        "description": "Щільний матовий арт-постер формату А2...",
        "spec": "Формат А2 (42×59.4 см) · Матовий папір 250 г/м²",
        "stock": 24,
        "rating": 4.9,
        "createdAt": "2026-12-01 15:00:00"
      }
    ],
    "meta": {
      "total": 16,
      "filtered": 16,
      "category": "Усі",
      "search": "",
      "sort": "default",
      "categories": [
        { "id": 1, "slug": "posters", "name": "Постери", "description": "...", "count": 5 }
      ],
      "source": "PHP 8.4 + SQLite"
    }
  }
  ```
- **Помилки:** `405 Method Not Allowed` (наприклад, для `DELETE /api/products`).

---

### 3. `GET /api/products/{id}`
Повертає один товар за числовим `id` (наприклад, `/api/products/1`) або рядковим `slug` (наприклад, `/api/products/poster-mars`).

- **Успіх (`200 OK`):** `{ "data": { ...product } }`
- **Помилки:** `404 Not Found` — якщо товар не знайдено.

---

### 4. `GET /api/products/{id}/related`
Повертає до 3 схожих товарів тієї ж категорії (без самого товару), відсортованих за рейтингом.

- **Query-параметри:** `limit` (за замовчуванням `3`, діапазон `1..10`).
- **Успіх (`200 OK`):**
  ```json
  {
    "data": [ { "...": "..." } ],
    "meta": {
      "productId": 1,
      "category": "Постери",
      "count": 3
    }
  }
  ```
- **Помилки:** `404 Not Found` — якщо базовий товар не існує.

---

### 5. `POST /api/products`
Створює новий товар у таблиці `products`.

- **Тіло запиту (JSON):**
  ```json
  {
    "name": "Постер «Туманність Оріона»",
    "price": 450,
    "category": "Постери",
    "description": "Деталізований принт туманності M42.",
    "spec": "Формат А2 · Матовий папір 250 г/м²",
    "image": "images/nebula.jpg",
    "stock": 10,
    "rating": 4.9
  }
  ```
- **Успіх (`201 Created`):** `{ "data": { ...createdProduct }, "message": "..." }`
- **Помилки:** `400 Bad Request`, `409 Conflict`, `422 Unprocessable Entity`.

---

### 6. `GET /api/categories`
Повертає список категорій із підрахунком товарів у кожній (`LEFT JOIN` + `GROUP BY`).

- **Успіх (`200 OK`):** `{ "data": [...], "meta": { "totalCategories": 4, "totalProducts": 16 } }`

---

### 7. `GET /api/promo` та `POST /api/promo/validate`
- `GET /api/promo` (`200 OK`) — список активних промокодів.
- `POST /api/promo/validate` — перевірка промокоду у БД (`{ "code": "COSMOS10" }`):
  - **Успіх (`200 OK`):** `{ "data": { "id": 1, "code": "COSMOS10", "discountPercent": 10, "discountRate": 0.1, "description": "..." }, "message": "..." }`
  - **Помилки:** `422` (порожній код), `404` (код не знайдено або неактивний).

---

### 8. `GET /api/orders` та `POST /api/orders`
- `GET /api/orders?limit=20` (`200 OK`) — останні замовлення з їхніми позиціями.
- `POST /api/orders` — оформлення замовлення. **Сервер завжди бере ціни з бази даних і не довіряє цінам чи сумі з клієнта.** Запис у таблиці `orders` та `order_items` виконується в одній транзакції PDO.
  - **Тіло запиту (JSON):**
    ```json
    {
      "fullName": "Дмитро Мазур",
      "email": "dmytro@example.com",
      "phone": "+380 67 123 45 67",
      "deliveryMethod": "nova-poshta",
      "address": "м. Київ, відділення № 12",
      "comment": "",
      "promoCode": "COSMOS10",
      "items": [
        { "id": 1, "quantity": 2 }
      ]
    }
    ```
  - **Успіх (`201 Created`):** `{ "data": { "id": 1, "orderNumber": "KS-2026-0001", "subtotal": 780, "discountAmount": 78, "finalTotal": 702, "items": [...], ... }, "message": "..." }`
  - **Помилки:** `400 Bad Request`, `422 Unprocessable Entity` (з об'єктом `error.details` по полях).
