-- Alva Resto Silog House — Idempotent Seed Data
-- Safe to run multiple times without creating duplicate menu_items or promotions.
-- Admin accounts are provisioned separately via CLI: php scripts/create_admin.php

BEGIN;

WITH seed_menu (name, category, description, price, image_url, is_available, is_featured) AS (
    VALUES
        -- Silog Meals (7)
        ('Hotsilog', 'Silog Meals', 'Classic hotdog served with fragrant garlic rice and sunny-side-up egg.', 60.00, '/assets/menu/hotsilog.webp', TRUE, FALSE),
        ('Cansilog', 'Silog Meals', 'Savory luncheon meat with garlic fried rice and egg.', 55.00, '/assets/menu/cansilog.webp', TRUE, FALSE),
        ('Cornsilog', 'Silog Meals', 'Hearty corned beef paired with garlic rice and fried egg.', 55.00, '/assets/menu/cornsilog.webp', TRUE, FALSE),
        ('Loafsilog', 'Silog Meals', 'Crispy meatloaf slices served with garlic rice and fried egg.', 55.00, '/assets/menu/loafsilog.webp', TRUE, FALSE),
        ('Sisilog', 'Silog Meals', 'Sizzling pork sisig served silog-style with garlic rice and egg.', 65.00, '/assets/menu/sisilog.webp', TRUE, TRUE),
        ('Tapsilog (Pork)', 'Silog Meals', 'Tender marinated pork tapa with garlic rice and fried egg.', 65.00, '/assets/menu/tapsilog.webp', TRUE, TRUE),
        ('Tapsilog (Beef)', 'Silog Meals', 'Signature beef tapa served with garlic rice and fried egg.', 85.00, '/assets/menu/tapsilog.webp', TRUE, TRUE),

        -- Unli Meals (5)
        ('Super Sisig', 'Unli Meals', 'Unli Sisig, Unli Rice, and Unli Juice. Strictly NO LEFTOVERS & SHARING.', 249.00, '/assets/menu/supersisig.webp', TRUE, TRUE),
        ('Inasal (PAA Solo)', 'Unli Meals', 'Char-grilled chicken leg quarter (Paa) served solo with rice.', 90.00, '/assets/menu/inasal.webp', TRUE, FALSE),
        ('Inasal (Pecho Solo)', 'Unli Meals', 'Char-grilled chicken breast quarter (Pecho) served solo with rice.', 100.00, '/assets/menu/inasal.webp', TRUE, FALSE),
        ('Inasal (PAA w/ Unli Rice)', 'Unli Meals', 'Char-grilled chicken leg quarter (Paa) with unlimited rice.', 119.00, '/assets/menu/inasal.webp', TRUE, TRUE),
        ('Inasal (Pecho w/ Unli Rice)', 'Unli Meals', 'Char-grilled chicken breast quarter (Pecho) with unlimited rice.', 129.00, '/assets/menu/inasal.webp', TRUE, FALSE),

        -- Soup Meals (9)
        ('Arroz Caldo', 'Soup Meals', 'Warm ginger-infused Filipino rice porridge topped with egg and toasted garlic.', 40.00, '/assets/menu/arroz.webp', TRUE, FALSE),
        ('Pares (Ordinary)', 'Soup Meals', 'Braised beef pares with aromatic star-anise broth and rice.', 49.00, '/assets/menu/pares.webp', TRUE, FALSE),
        ('Pares (Mami)', 'Soup Meals', 'Beef pares noodle soup loaded with tender beef and savory broth.', 59.00, '/assets/menu/pares.webp', TRUE, FALSE),
        ('Pares (Overload)', 'Soup Meals', 'Loaded beef pares bowl with generous toppings and rich broth.', 109.00, '/assets/menu/pares.webp', TRUE, TRUE),
        ('Lomi (Ordinary)', 'Soup Meals', 'Thick egg noodles in rich savory gravy with classic toppings.', 60.00, '/assets/menu/lomi.webp', TRUE, FALSE),
        ('Lomi (Barkada)', 'Soup Meals', 'Generous barkada-size lomi bowl made for sharing.', 159.00, '/assets/menu/lomi.webp', TRUE, FALSE),
        ('Batchoy (Special)', 'Soup Meals', 'Authentic Ilonggo-style batchoy with pork, chicharon, and noodles.', 59.00, '/assets/menu/batchoy.webp', TRUE, FALSE),
        ('Batchoy (Extra)', 'Soup Meals', 'Extra-loaded batchoy bowl with additional pork and toppings.', 79.00, '/assets/menu/batchoy.webp', TRUE, FALSE),
        ('Batchoy (Super)', 'Soup Meals', 'Super-sized batchoy feast packed with hearty toppings.', 89.00, '/assets/menu/batchoy.webp', TRUE, FALSE),

        -- Kare-Kare (5)
        ('Beef Kare-Kare (Unli Rice)', 'Kare-Kare', 'Rich peanut-sauce beef kare-kare served with bagoong and unlimited rice.', 169.00, '/assets/menu/kare.webp', TRUE, TRUE),
        ('Bagnet Kare-Kare (Unli Rice)', 'Kare-Kare', 'Crispy pork bagnet kare-kare with bagoong and unlimited rice.', 159.00, '/assets/menu/kare.webp', TRUE, TRUE),
        ('Bagnet Kare-Kare (Good for 2 w/o Rice)', 'Kare-Kare', 'Crispy bagnet kare-kare sharing platter good for two (without rice).', 150.00, '/assets/menu/kare.webp', TRUE, FALSE),
        ('Beef Kare-Kare (Single Serving)', 'Kare-Kare', 'Single-serving beef kare-kare with savory peanut sauce and bagoong.', 99.00, '/assets/menu/kare.webp', TRUE, FALSE),
        ('Bagnet Kare-Kare (Single Serving)', 'Kare-Kare', 'Single-serving crispy bagnet kare-kare with peanut sauce and bagoong.', 99.00, '/assets/menu/kare.webp', TRUE, FALSE),

        -- Snacks (4)
        ('Burrito (Solo)', 'Snacks', 'Savory stuffed flour tortilla burrito freshly grilled to order.', 99.00, '/assets/menu/burrito.webp', TRUE, FALSE),
        ('Cheese Burger', 'Snacks', 'Classic grilled patty with melted cheese on a toasted bun.', 40.00, '/assets/menu/burger.webp', TRUE, FALSE),
        ('Egg Burger', 'Snacks', 'Juicy burger patty topped with a freshly fried egg.', 50.00, '/assets/menu/burger.webp', TRUE, FALSE),
        ('Chicken Burger', 'Snacks', 'Crispy seasoned chicken fillet burger with fresh dressing.', 69.00, '/assets/menu/burger.webp', TRUE, FALSE),

        -- 99ers Combo (5)
        ('99ers Set A', '99ers Combo', '2 Java Rice, 2 Chicken, 3 Lumpia, 3 Siomai.', 99.00, '/assets/menu/seta.webp', TRUE, TRUE),
        ('99ers Set B', '99ers Combo', '2 Java Rice, 1 Sisig, 3 Lumpia, 3 Siomai.', 99.00, '/assets/menu/setb.webp', TRUE, FALSE),
        ('99ers Set C', '99ers Combo', 'Spaghetti/Carbonara, 2 Chicken, 4 Lumpia.', 99.00, '/assets/menu/setc.webp', TRUE, FALSE),
        ('99ers Set D', '99ers Combo', '2 Java Rice, 1 Tapa (Pork), 3 Lumpia, 3 Siomai.', 99.00, '/assets/menu/setd.webp', TRUE, FALSE),
        ('99ers Set E', '99ers Combo', '2 Pastil Plain Rice, 3 Lumpia, 3 Siomai, 2 Chicken.', 99.00, '/assets/menu/sete.webp', TRUE, FALSE)
)
INSERT INTO menu_items (name, category, description, price, image_url, is_available, is_featured)
SELECT s.name, s.category, s.description, s.price, s.image_url, s.is_available, s.is_featured
FROM seed_menu s
WHERE NOT EXISTS (
    SELECT 1 FROM menu_items m WHERE LOWER(m.name) = LOWER(s.name)
);

WITH seed_promos (title, subtitle, badge_text, discount_label, is_active, starts_at, ends_at) AS (
    VALUES
        (
            '99ers Barkada Combo Deals',
            'Five loaded value sets (Sets A–E) with Java Rice, Chicken, Sisig, Tapa, Lumpia & Siomai for only ₱99 each.',
            'ALL-DAY VALUE',
            'ONLY ₱99',
            TRUE,
            NOW(),
            NULL::TIMESTAMPTZ
        ),
        (
            'Super Sisig Unli Feast',
            'Unlimited sizzling pork sisig, unlimited rice, and unlimited juice — cooked hot upon order daily (8:00 AM – 10:00 PM).',
            'MOST LOVED',
            'UNLI ₱249',
            TRUE,
            NOW(),
            NULL::TIMESTAMPTZ
        ),
        (
            'All-Day Silog & Soup Cravings',
            'Freshly cooked Tapsilog, Sisilog, Pares Overload, and Batchoy served fresh daily from 8:00 AM – 10:00 PM on Rodriguez St., San Jose.',
            '8AM – 10PM',
            'STARTS AT ₱40',
            TRUE,
            NOW(),
            NULL::TIMESTAMPTZ
        )
)
INSERT INTO promotions (title, subtitle, badge_text, discount_label, is_active, starts_at, ends_at)
SELECT p.title, p.subtitle, p.badge_text, p.discount_label, p.is_active, p.starts_at, p.ends_at
FROM seed_promos p
WHERE NOT EXISTS (
    SELECT 1 FROM promotions existing WHERE LOWER(existing.title) = LOWER(p.title)
);

COMMIT;
