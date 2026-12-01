<?php

declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

/**
 * Повертає початкові дані для заповнення каталогу «КосмоСвіт Store».
 */
function getSeedPayload(): array
{
    return [
        'categories' => [
            [
                'slug' => 'posters',
                'name' => 'Постери',
                'description' => 'Арт-постери та широкоформатні принти планет, туманностей і галактик.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'models-3d',
                'name' => '3D-моделі',
                'description' => 'Деталізовані колекційні 3D-моделі планет, ракет, світильників і діорам.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'souvenirs',
                'name' => 'Сувеніри',
                'description' => 'Тематичні космічні подарунки: чашки-хамелеони, кришталеві сфери, пазли та стікери.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'astro-services',
                'name' => 'Астро-послуги',
                'description' => 'Нічні спостереження в телескоп, VR-екскурсії на МКС та майстер-класи з астрофотографії.',
                'sort_order' => 4,
            ],
        ],
        'products' => [
            [
                'slug' => 'poster-mars',
                'sku' => 'KS-PST-001',
                'name' => 'Постер «Червоний Марс та Долина Марінера»',
                'price' => 390,
                'category_slug' => 'posters',
                'image' => 'images/mars.jpg',
                'badge' => 'Хіт продажів',
                'description' => 'Щільний матовий арт-постер формату А2 із деталізованою панорамою Марса та Долини Марінера.',
                'spec' => 'Формат А2 (42×59.4 см) · Матовий папір 250 г/м²',
                'stock' => 24,
                'rating' => 4.9,
            ],
            [
                'slug' => 'model-saturn',
                'sku' => 'KS-3DM-002',
                'name' => '3D-модель «Сатурн із крижаними кільцями»',
                'price' => 1250,
                'category_slug' => 'models-3d',
                'image' => 'images/saturn.jpg',
                'badge' => 'Топ рейтингу',
                'description' => 'Деталізована колекційна модель шостої планети з напівпрозорими кільцями та металевою підставкою.',
                'spec' => 'Діаметр з кільцями 22 см · PLA-полімер та сталь',
                'stock' => 11,
                'rating' => 5.0,
            ],
            [
                'slug' => 'poster-andromeda',
                'sku' => 'KS-PST-003',
                'name' => 'Колекційний постер «Галактика Андромеди M31»',
                'price' => 460,
                'category_slug' => 'posters',
                'image' => 'images/andromeda.jpg',
                'badge' => '',
                'description' => 'Глибококонтрастний знімок сусідньої спіральної галактики на архівному папері з насиченим чорним тоном.',
                'spec' => 'Формат А2 (42×59.4 см) · Архівний друк',
                'stock' => 18,
                'rating' => 4.8,
            ],
            [
                'slug' => 'model-moon-lamp',
                'sku' => 'KS-3DM-004',
                'name' => 'Світильник-нічник «Рельєф Місяця 3D»',
                'price' => 890,
                'category_slug' => 'models-3d',
                'image' => 'images/moon.jpg',
                'badge' => 'Хіт продажів',
                'description' => 'Надрукована за даними місії LRO 3D-лампа з точним рельєфом місячних кратерів та теплим/холодним світлом.',
                'spec' => "Діаметр 15 см · USB-C, дерев'яна підставка",
                'stock' => 16,
                'rating' => 4.9,
            ],
            [
                'slug' => 'souvenir-nebula-mug',
                'sku' => 'KS-SUV-005',
                'name' => 'Чашка-хамелеон «Туманність Бульбашка»',
                'price' => 340,
                'category_slug' => 'souvenirs',
                'image' => 'images/nebula.jpg',
                'badge' => '',
                'description' => 'Термочутлива керамічна чашка: у холодному стані темна, а від гарячого напою проявляє космічну туманність.',
                'spec' => "Об'єм 330 мл · Кераміка з термопринтом",
                'stock' => 32,
                'rating' => 4.7,
            ],
            [
                'slug' => 'model-falcon-heavy',
                'sku' => 'KS-3DM-006',
                'name' => 'Збірна модель ракети «Falcon Heavy (1:200)»',
                'price' => 1650,
                'category_slug' => 'models-3d',
                'image' => 'images/rocket.jpg',
                'badge' => 'Лімітована серія',
                'description' => 'Реалістична модель надважкої ракети з трьома відокремлюваними прискорювачами та стартовим стендом.',
                'spec' => 'Висота 35 см · 48 деталей для складання',
                'stock' => 7,
                'rating' => 4.9,
            ],
            [
                'slug' => 'souvenir-iss-pack',
                'sku' => 'KS-SUV-007',
                'name' => 'Набір значків і стікерів «Місія МКС»',
                'price' => 260,
                'category_slug' => 'souvenirs',
                'image' => 'images/iss.jpg',
                'badge' => 'Новинка',
                'description' => 'Металевий емальований значок орбітальної станції та 8 вологостійких вінілових наліпок для ноутбука.',
                'spec' => 'Емаль + вініл · 9 предметів у комплекті',
                'stock' => 40,
                'rating' => 4.8,
            ],
            [
                'slug' => 'poster-jupiter-spot',
                'sku' => 'KS-PST-008',
                'name' => 'Металевий постер «Шторми Юпітера»',
                'price' => 620,
                'category_slug' => 'posters',
                'image' => 'images/jupiter_spot.jpg',
                'badge' => '',
                'description' => 'Довговічна картина на тонкій алюмінієвій пластині із зображенням Великої Червоної Плями та вихорів.',
                'spec' => 'Розмір 30×40 см · Магнітне кріплення в наборі',
                'stock' => 13,
                'rating' => 4.8,
            ],
            [
                'slug' => 'souvenir-neptune-orb',
                'sku' => 'KS-SUV-009',
                'name' => 'Кристалічна куля «Лазуровий Нептун»',
                'price' => 740,
                'category_slug' => 'souvenirs',
                'image' => 'images/neptune.jpg',
                'badge' => 'Новинка',
                'description' => 'Скляна кришталева сфера з внутрішнім 3D-гравіюванням крижаного гіганта та LED-підсвіткою.',
                'spec' => 'Діаметр 8 см · Оптичне скло K9',
                'stock' => 15,
                'rating' => 4.9,
            ],
            [
                'slug' => 'souvenir-earth-puzzle',
                'sku' => 'KS-SUV-010',
                'name' => 'Пазл «Нічна Земля з орбіти» (1000 ел.)',
                'price' => 520,
                'category_slug' => 'souvenirs',
                'image' => 'images/hero.jpg',
                'badge' => '',
                'description' => 'Космічний пазл підвищеної складності з панорамою вогнів нічних мегаполісів та орбітального горизонту.',
                'spec' => '1000 елементів · Розмір у зібраному вигляді 68×48 см',
                'stock' => 21,
                'rating' => 4.7,
            ],
            [
                'slug' => 'model-mars-rover',
                'sku' => 'KS-3DM-011',
                'name' => 'Діорама «Марсохід у кратері Єзеро»',
                'price' => 1890,
                'category_slug' => 'models-3d',
                'image' => 'images/mars_surface.jpg',
                'badge' => 'Лімітована серія',
                'description' => 'Деталізована міні-діорама дослідницького ровера на рельєфі червоного ґрунту з акриловим пилозахистом.',
                'spec' => 'Основа 18×18 см · Ручне тонування',
                'stock' => 5,
                'rating' => 5.0,
            ],
            [
                'slug' => 'poster-jupiter-juno',
                'sku' => 'KS-PST-012',
                'name' => 'Арт-принт «Хмари Юпітера (Juno)»',
                'price' => 490,
                'category_slug' => 'posters',
                'image' => 'images/jupiter_clouds.jpg',
                'badge' => '',
                'description' => 'Широкоформатний принт на бавовняному полотні, створений за науковими фотографіями зонда NASA Juno.',
                'spec' => 'Розмір 40×50 см · Щільне полотно на підрамнику',
                'stock' => 19,
                'rating' => 4.8,
            ],
            [
                'slug' => 'poster-saturn-rings',
                'sku' => 'KS-PST-013',
                'name' => 'Панорамний постер «Кільця Сатурна (Cassini)»',
                'price' => 540,
                'category_slug' => 'posters',
                'image' => 'images/saturn_rings.jpg',
                'badge' => 'Новинка',
                'description' => 'Широкоформатна панорама крижаних кілець Сатурна у контровому світлі Сонця за архівним кадром місії Cassini.',
                'spec' => 'Формат 60×30 см · Сатиновий фотопапір 260 г/м²',
                'stock' => 14,
                'rating' => 4.9,
            ],
            [
                'slug' => 'service-telescope-night',
                'sku' => 'KS-SRV-014',
                'name' => 'Нічне спостереження в телескоп «Місяць і планети»',
                'price' => 950,
                'category_slug' => 'astro-services',
                'image' => 'images/moon_earthrise.jpg',
                'badge' => 'Хіт продажів',
                'description' => 'Виїзна вечірня сесія з астрономом на 250-мм рефлекторі Добсона: огляд місячних кратерів, Сатурна та Юпітера.',
                'spec' => 'Тривалість 2 год · До 4 учасників · Київ та передмістя',
                'stock' => 8,
                'rating' => 5.0,
            ],
            [
                'slug' => 'service-vr-iss-tour',
                'sku' => 'KS-SRV-015',
                'name' => 'Інтерактивний VR-тур «Оглядовий купол МКС»',
                'price' => 680,
                'category_slug' => 'astro-services',
                'image' => 'images/iss_cupola.jpg',
                'badge' => 'Новинка',
                'description' => 'Індивідуальний сеанс у 4K VR-шоломі: вихід у відкритий космос та споглядання Землі з модуля Cupola.',
                'spec' => 'Тривалість 60 хв · Обсерваторія «КосмоСвіт»',
                'stock' => 12,
                'rating' => 4.8,
            ],
            [
                'slug' => 'service-astrophoto-workshop',
                'sku' => 'KS-SRV-016',
                'name' => 'Майстер-клас «Астрофотографія глибокого космосу»',
                'price' => 1450,
                'category_slug' => 'astro-services',
                'image' => 'images/nebula_wide.jpg',
                'badge' => 'Лімітована серія',
                'description' => 'Практичне заняття зі зйомки туманностей і галактик із зоряним трекером та обробки стеків у Siril.',
                'spec' => 'Тривалість 3 год · Обладнання та пресети надаються',
                'stock' => 6,
                'rating' => 4.9,
            ],
        ],
        'promo_codes' => [
            [
                'code' => 'COSMOS10',
                'discount_percent' => 10,
                'description' => 'Базова знижка 10% на весь космічний каталог',
            ],
            [
                'code' => 'MARS20',
                'discount_percent' => 20,
                'description' => 'Святкова знижка 20% для учасників місії на Марс',
            ],
            [
                'code' => 'ASTRO15',
                'discount_percent' => 15,
                'description' => 'Студентська знижка 15% на товари та астро-послуги',
            ],
        ],
    ];
}

/**
 * Застосовує схему БД та ідемпотентно заповнює таблиці даними.
 */
function seedDatabase(PDO $pdo, bool $fresh = false): array
{
    $schemaPath = __DIR__ . DIRECTORY_SEPARATOR . 'schema.sql';
    $schemaSql = file_get_contents($schemaPath);
    if ($schemaSql === false) {
        throw new RuntimeException('Не вдалося прочитати schema.sql');
    }

    if ($fresh) {
        $pdo->exec('PRAGMA foreign_keys = OFF;');
        $pdo->exec('DROP TABLE IF EXISTS order_items;');
        $pdo->exec('DROP TABLE IF EXISTS orders;');
        $pdo->exec('DROP TABLE IF EXISTS products;');
        $pdo->exec('DROP TABLE IF EXISTS promo_codes;');
        $pdo->exec('DROP TABLE IF EXISTS categories;');
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }

    $pdo->exec($schemaSql);
    $payload = getSeedPayload();

    $pdo->beginTransaction();

    try {
        $upsertCategory = $pdo->prepare(
            'INSERT INTO categories (slug, name, description, sort_order)
             VALUES (:slug, :name, :description, :sort_order)
             ON CONFLICT(slug) DO UPDATE SET
                name = excluded.name,
                description = excluded.description,
                sort_order = excluded.sort_order'
        );

        foreach ($payload['categories'] as $category) {
            $upsertCategory->execute([
                ':slug' => $category['slug'],
                ':name' => $category['name'],
                ':description' => $category['description'],
                ':sort_order' => $category['sort_order'],
            ]);
        }

        $categoryMap = [];
        $rows = $pdo->query('SELECT id, slug FROM categories')->fetchAll();
        foreach ($rows as $row) {
            $categoryMap[$row['slug']] = (int) $row['id'];
        }

        $upsertProduct = $pdo->prepare(
            'INSERT INTO products (slug, sku, name, price, category_id, image, badge, description, spec, stock, rating)
             VALUES (:slug, :sku, :name, :price, :category_id, :image, :badge, :description, :spec, :stock, :rating)
             ON CONFLICT(slug) DO UPDATE SET
                sku = excluded.sku,
                name = excluded.name,
                price = excluded.price,
                category_id = excluded.category_id,
                image = excluded.image,
                badge = excluded.badge,
                description = excluded.description,
                spec = excluded.spec,
                stock = excluded.stock,
                rating = excluded.rating'
        );

        foreach ($payload['products'] as $product) {
            $categoryId = $categoryMap[$product['category_slug']] ?? null;
            if ($categoryId === null) {
                throw new RuntimeException('Невідома категорія: ' . $product['category_slug']);
            }

            $upsertProduct->execute([
                ':slug' => $product['slug'],
                ':sku' => $product['sku'],
                ':name' => $product['name'],
                ':price' => $product['price'],
                ':category_id' => $categoryId,
                ':image' => $product['image'],
                ':badge' => $product['badge'],
                ':description' => $product['description'],
                ':spec' => $product['spec'],
                ':stock' => $product['stock'],
                ':rating' => $product['rating'],
            ]);
        }

        $upsertPromo = $pdo->prepare(
            'INSERT INTO promo_codes (code, discount_percent, description, is_active)
             VALUES (:code, :discount_percent, :description, 1)
             ON CONFLICT(code) DO UPDATE SET
                discount_percent = excluded.discount_percent,
                description = excluded.description,
                is_active = 1'
        );

        foreach ($payload['promo_codes'] as $promo) {
            $upsertPromo->execute([
                ':code' => $promo['code'],
                ':discount_percent' => $promo['discount_percent'],
                ':description' => $promo['description'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return [
        'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
        'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
        'promo_codes' => (int) $pdo->query('SELECT COUNT(*) FROM promo_codes')->fetchColumn(),
        'database_path' => getDatabasePath(),
    ];
}

// Якщо скрипт викликано напряму через CLI: php backend/database/seed.php [--fresh]
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $fresh = in_array('--fresh', $argv ?? [], true);
    $pdo = getDatabaseConnection(false);
    $stats = seedDatabase($pdo, $fresh);

    echo "=== КосмоСвіт Store — SQLite Seeder ===" . PHP_EOL;
    echo "Режим: " . ($fresh ? 'повне перестворення (--fresh)' : 'ідемпотентне оновлення') . PHP_EOL;
    echo "Файл БД: " . $stats['database_path'] . PHP_EOL;
    echo "Категорій: " . $stats['categories'] . PHP_EOL;
    echo "Товарів і послуг: " . $stats['products'] . PHP_EOL;
    echo "Промокодів: " . $stats['promo_codes'] . PHP_EOL;
}
