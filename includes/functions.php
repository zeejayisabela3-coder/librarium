<?php
// Shared helper functions. Included by includes/header.php.

// Total number of books in a customer's cart (shown on the cart icon in the header).
if (!function_exists('getCartCount')) {
    function getCartCount(PDO $pdo, int $userId): int
    {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }
}