<?php
// Checkout page: order summary and the shipping form. The form posts to checkout-action.php.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

// Admins can't buy
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = "Admin accounts can't buy books.";
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$cartItems = [];
$me = ['phone' => '', 'address' => ''];
try {
    $stmt = $pdo->prepare(
        'SELECT ci.quantity AS cart_quantity,
                b.book_id, b.title, b.author, b.isbn, b.cover_image, b.price, b.quantity AS stock
         FROM cart_items ci
         JOIN v_book_catalog b ON b.book_id = ci.book_id
         WHERE ci.user_id = ?
         ORDER BY ci.added_at DESC, ci.cart_item_id DESC'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll();

    // Prefill the form from the customer's account
    $stmt = $pdo->prepare('SELECT phone, address FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $me = $stmt->fetch() ?: $me;
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Nothing to check out
if (!$cartItems) {
    if (empty($_SESSION['error_msg'])) {
        $_SESSION['error_msg'] = 'Your cart is empty.';
    }
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += (float) $item['price'] * (int) $item['cart_quantity'];
}

$pageTitle = 'Checkout';
$pageCss = 'cart.css';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-band">
    <div class="container">
        <h1 class="page-title">Checkout</h1>
    </div>
</section>

<main class="container cart-page">
    <div class="cart-layout">
        <section class="checkout-card" aria-label="Delivery details">
            <h2>Delivery details</h2>
            <form action="<?php echo BASE_URL; ?>/checkout-action.php" method="post" class="checkout-form">
                <input type="hidden" name="action" value="place">

                <label for="shipping_address">Shipping address</label>
                <textarea id="shipping_address" name="shipping_address" rows="3" required
                          placeholder="House no., street, barangay, city"><?php echo h($me['address'] ?? ''); ?></textarea>
                <span class="field-hint">Required even for store pickup.</span>

                <label for="contact_number">Contact number</label>
                <input type="text" id="contact_number" name="contact_number" required maxlength="20"
                       inputmode="tel" placeholder="09XXXXXXXXX" value="<?php echo h($me['phone'] ?? ''); ?>">

                <fieldset class="pay-options">
                    <legend>Payment method</legend>
                    <label class="pay-option">
                        <input type="radio" name="payment_method" value="cod" checked>
                        <span><strong>Cash on delivery</strong><small>Pay the rider when your books arrive.</small></span>
                    </label>
                    <label class="pay-option">