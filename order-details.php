<?php
// Order details: one order with its items and a status tracker.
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
$trackerSteps = ['pending', 'processing', 'ready', 'completed'];

// Load the order only if it belongs to the logged-in customer
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = false;
$items = [];
try {
    if ($orderId) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
        $stmt->execute([$orderId, $_SESSION['user_id']]);
        $order = $stmt->fetch();
    }
    if ($order) {
        $stmt = $pdo->prepare(
            'SELECT oi.quantity, oi.unit_price, b.book_id, b.title, b.author, b.isbn, b.cover_image
             FROM order_items oi
             JOIN books b ON b.book_id = oi.book_id
             WHERE oi.order_id = ?
             ORDER BY oi.order_item_id'
        );
        $stmt->execute([$order['order_id']]);
        $items = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $order = false;
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$pageTitle = $order ? 'Order #' . (int) $order['order_id'] : 'Order not found';
$pageCss = 'cart.css';
$activeNav = 'orders';

// Not found, or not this customer's order
if (!$order) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    ?>
    <main class="container cart-page">
        <div class="empty-state">
            <p class="empty-title">Order not found</p>
            <p class="muted">We couldn't find that order in your account.</p>
            <a href="<?php echo BASE_URL; ?>/my-orders.php" class="btn btn-primary">Back to My Orders</a>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$status = $order['status'];
$currentStep = array_search($status, $trackerSteps, true);
$date = (new DateTime($order['order_date']))->setTimezone(new DateTimeZone('Asia/Manila'));

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-band">
    <div class="container">
        <p class="breadcrumb"><a href="<?php echo BASE_URL; ?>/my-orders.php">My Orders</a> / Order #<?php echo (int) $order['order_id']; ?></p>
        <h1 class="page-title">Order #<?php echo (int) $order['order_id']; ?></h1>
    </div>
</section>

<main class="container cart-page">
    <section class="tracker-card" aria-label="Order status">
        <div class="tracker-head">
            <p class="muted small">Placed on <?php echo h($date->format('M j, Y, g:i A')); ?></p>
            <span class="status-badge status-<?php echo h($status); ?>"><?php echo h($statusLabels[$status] ?? $status); ?></span>
        </div>