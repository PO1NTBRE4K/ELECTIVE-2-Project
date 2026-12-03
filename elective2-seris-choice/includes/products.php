<?php
// POS products grouped by category. Each product: name, price, picture path.
// Add a product by copying one line. Add a category's products later by filling its array.
return [
'utensils' => array_map(
    fn($n, $price) => ['name' => "Utensils $n", 'price' => $price, 'img' => "img/products/utensils/Utensils-$n.jpg"],
    range(1, 24),
    // Prices in pesos, in order: Utensils 1, Utensils 2, ... Utensils 24.
    [
        450.00, 320.00, 1250.00, 380.00, 520.00, 650.00,
        299.00, 175.00, 480.00, 899.00, 245.00, 560.00,
        135.00, 720.00, 395.00, 1100.00, 260.00, 340.00,
        599.00, 185.00, 425.00, 950.00, 275.00, 499.00,
    ]
),
'bags' => array_map(
    fn($n, $price) => ['name' => "LP Bag $n", 'price' => $price, 'img' => "img/products/bags/lp-bag-$n.jpg"],
    range(1, 24),
    // Prices in pesos, in order: LP Bag 1 ... LP Bag 24.
    [
        1450.00, 980.00, 2250.00, 1199.00, 1750.00, 850.00,
        2899.00, 1350.00, 1599.00, 950.00, 3200.00, 1250.00,
        1899.00, 799.00, 2499.00, 1150.00, 1699.00, 2050.00,
        899.00, 1399.00, 2750.00, 1050.00, 1950.00, 1299.00,
    ]
),
'perfumes' => array_map(
    fn($n, $price) => ['name' => "Perfume $n", 'price' => $price, 'img' => "img/products/perfumes/Perfume-$n.jpg"],
    range(1, 24),
    // Prices in pesos, in order: Perfume 1 ... Perfume 24.
    [
        899.00, 1250.00, 650.00, 1899.00, 1450.00, 799.00,
        2350.00, 1099.00, 549.00, 1650.00, 2999.00, 950.00,
        1299.00, 699.00, 2150.00, 1150.00, 850.00, 1750.00,
        3250.00, 999.00, 1399.00, 599.00, 2499.00, 1199.00,
    ]
),
'lights' => array_map(
    fn($n, $price) => ['name' => "Light $n", 'price' => $price, 'img' => "img/products/lights/light-$n.jpg"],
    range(1, 24),
    // Prices in pesos, in order: Light 1 ... Light 24.
    [
        350.00, 899.00, 1450.00, 275.00, 650.00, 1999.00,
        499.00, 1250.00, 399.00, 799.00, 2450.00, 199.00,
        1150.00, 550.00, 1750.00, 325.00, 950.00, 2199.00,
        449.00, 1350.00, 699.00, 249.00, 1599.00, 850.00,
    ]
),
'shoes' => array_map(
    fn($n, $price) => ['name' => "Shoe $n", 'price' => $price, 'img' => "img/products/shoes/shoe-$n.jpg"],
    range(1, 24),
    // Prices in pesos, in order: Shoe 1 ... Shoe 24.
    [
        1899.00, 2450.00, 1299.00, 3250.00, 1650.00, 2799.00,
        999.00, 2199.00, 3599.00, 1450.00, 2650.00, 1199.00,
        4250.00, 1750.00, 2350.00, 1550.00, 2999.00, 1099.00,
        3850.00, 1950.00, 2550.00, 1399.00, 3150.00, 2099.00,
    ]
),
];
