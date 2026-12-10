<?php
// Cart actions: add, update and remove. POST only, always for the logged-in customer.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

// Admins can't buy
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = "Admin accounts can't buy books.";
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Only POST can change the cart
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$success = '';
$error = '';

// After adding, go back to the shop page the customer came from (our own pages only)
$backUrl = BASE_URL . '/cart.php';
if ($action === 'add' && !empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    $page = basename($ref['path'] ?? '');
    if ($page === '' || substr($page, -4) !== '.php') {
        $page = 'index.php';
    }
    if (in_array($page, ['index.php', 'shop.php', 'book.php', 'cart.php'], true)) {
        $query = isset($ref['query']) ? '?' . preg_replace('/[\r\n]/', '', $ref['query']) : '';
        $backUrl = BASE_URL . '/' . $page . $query;
    }
}

try {
    if ($action === 'add') {
        // Add a book, or increase its quantity if it is already in the cart
        $bookId = filter_var($_POST['book_id'] ?? '', FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);

        if (!$bookId || !$quantity || $quantity < 1) {
            $error = 'Please choose a valid book and quantity.';
        } else {
            $stmt = $pdo->prepare('SELECT title, quantity FROM v_book_catalog WHERE book_id = ?');
            $stmt->execute([$bookId]);
            $book = $stmt->fetch();

            if (!$book) {
                $error = 'That book is not available.';
            } else {
                $stock = (int) $book['quantity'];

                $stmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND book_id = ?');
                $stmt->execute([$userId, $bookId]);
                $inCart = (int) $stmt->fetchColumn();
                $newQuantity = $inCart + $quantity;

                if ($stock <= 0) {
                    $error = '"' . $book['title'] . '" is out of stock.';
                } elseif ($newQuantity > $stock) {
                    $error = 'Only ' . $stock . ' copies of "' . $book['title'] . '" are in stock'
                        . ($inCart > 0 ? ' (you already have ' . $inCart . ' in your cart).' : '.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO cart_items (user_id, book_id, quantity) VALUES (?, ?, ?)
                         ON CONFLICT (user_id, book_id) DO UPDATE SET quantity = EXCLUDED.quantity'
                    );
                    $stmt->execute([$userId, $bookId, $newQuantity]);
                    $success = '"' . $book['title'] . '" was added to your cart.';
                }
            }
        }
    } elseif ($action === 'update') {
        // Change the quantity of one cart item (must be at least 1 and within the stock)