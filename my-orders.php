<?php
// My Orders: the logged-in customer's orders, newest first.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

// Admins can't buy
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = "Admin accounts don't have orders.";
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$statusLabels = ['pending' => 'Pending', 'processing' => 'Processing', 'ready' => 'Ready',
                 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
$paymentLabels = ['cod' => 'Cash on delivery', 'pickup' => 'Store pickup'];

$orders = [];
try {
    $stmt = $pdo->prepare('SELECT * FROM v_order_summary WHERE user_id = ? ORDER BY order_date DESC, order_id DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$pageTitle = 'My Orders';
$pageCss = 'cart.css';
$activeNav = 'orders';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-band">
    <div class="container">
        <h1 class="page-title">My Orders</h1>
    </div>
</section>

<main class="container cart-page">
<?php if (!$orders): ?>
    <div class="empty-state">
        <p class="empty-title">No orders yet</p>
        <p class="muted">When you place an order, you can track it here.</p>
        <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary">Start shopping</a>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $order):
            $status = $order['status'];
            $date = (new DateTime($order['order_date']))->setTimezone(new DateTimeZone('Asia/Manila'));
        ?>
        <article class="order-card">
            <div class="order-card-main">
                <h2>Order #<?php echo (int) $order['order_id']; ?></h2>
                <p class="muted small"><?php echo h($date->format('M j, Y, g:i A')); ?></p>
            </div>
            <dl class="order-card-facts">
                <div><dt>Books</dt><dd><?php echo (int) $order['total_items']; ?></dd></div>
                <div><dt>Payment</dt><dd><?php echo h($paymentLabels[$order['payment_method']] ?? $order['payment_method']); ?></dd></div>
                <div><dt>Total</dt><dd>₱<?php echo number_format((float) $order['total_amount'], 2); ?></dd></div>
            </dl>
            <span class="status-badge status-<?php echo h($status); ?>"><?php echo h($statusLabels[$status] ?? $status); ?></span>
            <div class="order-card-actions">
                <a href="<?php echo BASE_URL; ?>/order-details.php?id=<?php echo (int) $order['order_id']; ?>" class="btn btn-light btn-sm">View details</a>
                <?php if ($status === 'pending'): ?>
                <form action="<?php echo BASE_URL; ?>/checkout-action.php" method="post"
                      onsubmit="return confirm('Cancel this order?');">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Cancel order</button>
                </form>
                <?php endif; ?>
            </div>
        </article>