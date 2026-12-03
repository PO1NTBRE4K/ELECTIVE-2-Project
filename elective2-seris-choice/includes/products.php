<?php
// POS products grouped by category. Each product: name, price, picture path.
// Add a product by copying one line. Add a category's products later by filling its array.
return [
'utensils' => array_map(
    fn($n) => ['name' => "Utensils $n", 'price' => 0, 'img' => "img/products/utensils/Utensils-$n.jpg"],
    range(1, 24)
),
'bags' => array_map(
    fn($n) => ['name' => "LP Bag $n", 'price' => 0, 'img' => "img/products/bags/lp-bag-$n.jpg"],
    range(1, 24)
),
'perfumes' => array_map(
    fn($n) => ['name' => "Perfume $n", 'price' => 0, 'img' => "img/products/perfumes/perfume-$n.jpg"],
    range(1, 24)
),
'lights' => array_map(
    fn($n) => ['name' => "Light $n", 'price' => 0, 'img' => "img/products/lights/light-$n.jpg"],
    range(1, 24),
),
'shoes' => array_map(
    fn($n) => ['name' => "Shoe $n", 'price' => 0, 'img' => "img/products/shoes/shoe-$n.jpg"],
    range(1, 24),
),
];
