<?php

/**
 * Format a numeric price value as a currency string (e.g., "Rs. 850").
 */
function formatPrice($price) {
    return "Rs. " . $price;
}

/**
 * Return only products whose price is at or below the given maximum price.
 */
function getProductsUnderPrice($products, $maxPrice) {
    return array_filter($products, function ($product) use ($maxPrice) {
        return $product["price"] <= $maxPrice;
    });
}
