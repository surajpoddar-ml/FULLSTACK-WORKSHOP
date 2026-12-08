<?php
require_once 'functions.php';

// Exercise 1: Indexed Array
$categories = ["Laptops", "Phones", "Accessories", "Audio"];

// Exercise 2: Associative Array
$product = [
    "name" => "Wireless Mouse",
    "price" => 850,
    "stock" => 12
];

// Exercise 3: Multi-dimensional Array (Catalogue of at least 5 products)
$products = [
    ["id" => 101, "name" => "Wireless Mouse", "category" => "Accessories", "price" => 850, "stock" => 12],
    ["id" => 102, "name" => "USB-C Cable", "category" => "Accessories", "price" => 350, "stock" => 25],
    ["id" => 103, "name" => "Mechanical Keyboard", "category" => "Accessories", "price" => 2400, "stock" => 7],
    ["id" => 104, "name" => "Bluetooth Speaker", "category" => "Audio", "price" => 1800, "stock" => 4],
    ["id" => 105, "name" => "Laptop Stand", "category" => "Laptops", "price" => 950, "stock" => 0],
    ["id" => 106, "name" => "Phone Screen Protector", "category" => "Phones", "price" => 250, "stock" => 15]
];

// Exercise 5: array_filter() - products with price > 500
$expensiveProducts = array_filter($products, function ($item) {
    return $item["price"] > 500;
});

// Exercise 6: array_filter() - products with stock < 10
$lowStockProducts = array_filter($products, function ($item) {
    return $item["stock"] < 10;
});

// Exercise 7: array_map() - product names
$productNames = array_map(function ($item) {
    return $item["name"];
}, $products);

// Exercise 8: array_map() - display strings without modifying $products
$productDisplayStrings = array_map(function ($item) {
    return $item["name"] . " - " . formatPrice($item["price"]);
}, $products);

// Exercise 9: array_reduce() - total value of all stock (price * stock)
$totalStockValue = array_reduce($products, function ($carry, $item) {
    return $carry + ($item["price"] * $item["stock"]);
}, 0);

// Exercise 10: array_reduce() - count products with stock > 0
$inStockCount = array_reduce($products, function ($carry, $item) {
    return $carry + ($item["stock"] > 0 ? 1 : 0);
}, 0);

// Exercise 11: array_reverse() - reversed copy without overwriting $products
$reversedProducts = array_reverse($products);

// Exercise 13: getProductsUnderPrice() with limit of 1000
$affordableProducts = getProductsUnderPrice($products, 1000);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Week 2 - Advanced PHP</title>
<style>
  body { font-family: system-ui, -apple-system, sans-serif; line-height: 1.5; max-width: 820px; margin: 2rem auto; padding: 0 1rem; color: #1e293b; }
  section { margin-bottom: 1.5rem; padding: 1rem 1.25rem; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
  h2 { margin-top: 0; font-size: 1.1rem; color: #0f172a; }
  ul { margin: 0.5rem 0 0; padding-left: 1.25rem; }
  table { width: 100%; border-collapse: collapse; margin-top: 0.5rem; background: #fff; }
  th, td { text-align: left; padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; }
  th { background: #e2e8f0; }
</style>
</head>
<body>
<h1>Week 2 - Advanced PHP</h1>
<p>Full Stack Web Development - Week 2 Tutorial</p>

<section>
  <h2>Exercise 1: Indexed Array (Product Categories)</h2>
  <ul>
    <?php foreach ($categories as $category): ?>
      <li><?= htmlspecialchars($category) ?></li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 2: Associative Array (Single Product)</h2>
  <p>
    Name: <?= htmlspecialchars($product["name"]) ?><br>
    Price: <?= htmlspecialchars(formatPrice($product["price"])) ?><br>
    Stock: <?= htmlspecialchars((string) $product["stock"]) ?>
  </p>
</section>

<section>
  <h2>Exercise 3 &amp; 4: Multi-dimensional Catalogue &amp; Product List</h2>
  <ul>
    <?php foreach ($products as $item): ?>
      <li>
        <?= htmlspecialchars($item["name"]) ?>
        (Category: <?= htmlspecialchars($item["category"]) ?>) —
        Price: <?= htmlspecialchars(formatPrice($item["price"])) ?>,
        Stock: <?= htmlspecialchars((string) $item["stock"]) ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 5: Products with Price &gt; 500 (<code>array_filter</code>)</h2>
  <ul>
    <?php foreach ($expensiveProducts as $item): ?>
      <li><?= htmlspecialchars($item["name"]) ?> — <?= htmlspecialchars(formatPrice($item["price"])) ?></li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 6: Products with Stock &lt; 10 (<code>array_filter</code>)</h2>
  <ul>
    <?php foreach ($lowStockProducts as $item): ?>
      <li><?= htmlspecialchars($item["name"]) ?> — Stock: <?= htmlspecialchars((string) $item["stock"]) ?></li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 7: Product Names (<code>array_map</code>)</h2>
  <ul>
    <?php foreach ($productNames as $name): ?>
      <li><?= htmlspecialchars($name) ?></li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 8: Product Display Strings (<code>array_map</code>)</h2>
  <ul>
    <?php foreach ($productDisplayStrings as $displayString): ?>
      <li><?= htmlspecialchars($displayString) ?></li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 9: Total Stock Value (<code>array_reduce</code>)</h2>
  <p>Total value of all stock held: <strong><?= htmlspecialchars(formatPrice($totalStockValue)) ?></strong></p>
</section>

<section>
  <h2>Exercise 10: Products with Stock &gt; 0 (<code>array_reduce</code>)</h2>
  <p>In-stock products count: <strong><?= htmlspecialchars((string) $inStockCount) ?></strong> out of <?= count($products) ?></p>
</section>

<section>
  <h2>Exercise 11: Reversed Catalogue vs Original Order (<code>array_reverse</code>)</h2>
  <p><strong>Original Order (IDs):</strong>
    <?= htmlspecialchars(implode(", ", array_map(fn($p) => $p["id"] . " (" . $p["name"] . ")", $products))) ?>
  </p>
  <p><strong>Reversed Catalogue:</strong></p>
  <ul>
    <?php foreach ($reversedProducts as $item): ?>
      <li>#<?= htmlspecialchars((string) $item["id"]) ?> — <?= htmlspecialchars($item["name"]) ?> (<?= htmlspecialchars(formatPrice($item["price"])) ?>, Stock: <?= htmlspecialchars((string) $item["stock"]) ?>)</li>
    <?php endforeach; ?>
  </ul>
</section>

<section>
  <h2>Exercise 12, 13 &amp; 14: Functions in <code>functions.php</code> (<code>formatPrice</code> &amp; <code>getProductsUnderPrice</code>)</h2>
  <p>Products priced at or below <?= htmlspecialchars(formatPrice(1000)) ?>:</p>
  <ul>
    <?php foreach ($affordableProducts as $item): ?>
      <li><?= htmlspecialchars($item["name"]) ?> — <?= htmlspecialchars(formatPrice($item["price"])) ?> (Stock: <?= htmlspecialchars((string) $item["stock"]) ?>)</li>
    <?php endforeach; ?>
  </ul>
</section>

</body>
</html>
