<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header('Location: /kitchen/auth.php?tab=login');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pageError = '';
$pageSuccess = '';

function kitchen_table_columns(PDO $pdo, string $tableName): array
{
    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$tableName}`");
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string)$row['Field'];
            }
        }
    } catch (Throwable $e) {
        // Ignore if table does not exist
    }
    return $cols;
}

function kitchen_ensure_cart_tables(PDO $pdo): void
{
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS cart (
                cart_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_cart_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS cart_items (
                cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
                cart_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                INDEX idx_ci_cart (cart_id),
                INDEX idx_ci_product (product_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $e) {
        // Ignore if already exists with custom columns
    }
}

kitchen_ensure_cart_tables($pdo);

$cartCols = kitchen_table_columns($pdo, 'cart');
$ciCols   = kitchen_table_columns($pdo, 'cart_items');
$pCols    = kitchen_table_columns($pdo, 'products');

$cartIdCol = in_array('cart_id', $cartCols, true) ? 'cart_id' : (in_array('id', $cartCols, true) ? 'id' : 'cart_id');
$ciIdCol   = in_array('cart_item_id', $ciCols, true) ? 'cart_item_id' : (in_array('id', $ciCols, true) ? 'id' : 'cart_item_id');
$ciCartCol = in_array('cart_id', $ciCols, true) ? 'cart_id' : null;
$ciProdCol = in_array('product_id', $ciCols, true) ? 'product_id' : null;
$ciQtyCol  = in_array('quantity', $ciCols, true) ? 'quantity' : (in_array('qty', $ciCols, true) ? 'qty' : null);

$pIdCol    = in_array('product_id', $pCols, true) ? 'product_id' : (in_array('id', $pCols, true) ? 'id' : 'product_id');
$pNameCol  = in_array('name', $pCols, true) ? 'name' : (in_array('title', $pCols, true) ? 'title' : 'name');
$pPriceCol = in_array('price', $pCols, true) ? 'price' : (in_array('unit_price', $pCols, true) ? 'unit_price' : '0');
$pPackCol  = in_array('pack_size', $pCols, true) ? 'pack_size' : (in_array('unit', $pCols, true) ? 'unit' : null);
$pImgCol   = in_array('image', $pCols, true) ? 'image' : (in_array('image_url', $pCols, true) ? 'image_url' : null);

$userCartId = 0;
if (!empty($cartCols) && in_array('user_id', $cartCols, true)) {
    try {
        $cStmt = $pdo->prepare("SELECT {$cartIdCol} FROM cart WHERE user_id = ? LIMIT 1");
        $cStmt->execute([$userId]);
        $userCartId = (int)$cStmt->fetchColumn();
    } catch (Throwable $e) {
        $userCartId = 0;
    }
}

// Handle POST actions (update qty, remove item)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ciCartCol && $ciProdCol && $ciQtyCol) {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'update_qty' && $userCartId > 0) {
            $itemId = (int)($_POST['cart_item_id'] ?? 0);
            $newQty = (int)($_POST['quantity'] ?? 1);
            if ($itemId > 0) {
                if ($newQty <= 0) {
                    $del = $pdo->prepare("DELETE FROM cart_items WHERE {$ciIdCol} = ? AND {$ciCartCol} = ?");
                    $del->execute([$itemId, $userCartId]);
                    $pageSuccess = 'Item removed from basket.';
                } else {
                    $upd = $pdo->prepare("UPDATE cart_items SET {$ciQtyCol} = ? WHERE {$ciIdCol} = ? AND {$ciCartCol} = ?");
                    $upd->execute([$newQty, $itemId, $userCartId]);
                    $pageSuccess = 'Basket quantity updated.';
                }
            }
        } elseif ($action === 'remove_item' && $userCartId > 0) {
            $itemId = (int)($_POST['cart_item_id'] ?? 0);
            if ($itemId > 0) {
                $del = $pdo->prepare("DELETE FROM cart_items WHERE {$ciIdCol} = ? AND {$ciCartCol} = ?");
                $del->execute([$itemId, $userCartId]);
                $pageSuccess = 'Item removed from basket.';
            }
        }
    } catch (Throwable $e) {
        $pageError = 'Basket action failed: ' . $e->getMessage();
    }
}

$cartItems = [];
$subtotal = 0.0;
$totalUnits = 0;

if ($userCartId > 0 && $ciCartCol && $ciProdCol && $ciQtyCol && !empty($pCols)) {
    try {
        $packSelect = $pPackCol ? "p.{$pPackCol} AS pack_size" : "'Standard Pack' AS pack_size";
        $imgSelect  = $pImgCol ? "p.{$pImgCol} AS image" : "NULL AS image";
        $priceSelect = in_array($pPriceCol, ['price', 'unit_price'], true) ? "p.{$pPriceCol} AS unit_price" : "0 AS unit_price";

        $sql = "
            SELECT ci.{$ciIdCol} AS item_id,
                   ci.{$ciProdCol} AS product_id,
                   ci.{$ciQtyCol} AS quantity,
                   p.{$pNameCol} AS name,
                   {$packSelect},
                   {$imgSelect},
                   {$priceSelect}
            FROM cart_items ci
            JOIN products p ON ci.{$ciProdCol} = p.{$pIdCol}
            WHERE ci.{$ciCartCol} = ?
            ORDER BY ci.{$ciIdCol} DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userCartId]);
        $cartItems = $stmt->fetchAll();

        foreach ($cartItems as $item) {
            $q = max(1, (int)($item['quantity'] ?? 1));
            $pr = (float)($item['unit_price'] ?? 0);
            $totalUnits += $q;
            $subtotal += ($q * $pr);
        }
    } catch (Throwable $e) {
        $pageError = 'Could not load cart items: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media_helper.php';
?>

<style>
    :root,
    html[data-theme="light"] {
        --cart-hero-bg: linear-gradient(135deg, #f2fbf5 0%, #ffffff 58%, #fff7ed 100%);
        --cart-surface: #ffffff;
        --cart-surface-alt: #f3f7f4;
        --cart-text: #0f172a;
        --cart-text-muted: #475569;
        --cart-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --cart-hero-bg: linear-gradient(135deg, #10201a 0%, #131b2b 58%, #231811 100%);
        --cart-surface: #131b2b;
        --cart-surface-alt: #1b2538;
        --cart-text: #f8fafc;
        --cart-text-muted: #cbd5e1;
        --cart-border: #263349;
    }

    .cart-hero,
    html[data-theme="dark"] .cart-hero {
        border: 1px solid var(--cart-border) !important;
        border-radius: 22px;
        background: var(--cart-hero-bg) !important;
        color: var(--cart-text) !important;
    }

    .cart-panel,
    html[data-theme="dark"] .cart-panel {
        border: 1px solid var(--cart-border) !important;
        border-radius: 18px;
        background-color: var(--cart-surface) !important;
        color: var(--cart-text) !important;
    }

    .cart-panel .text-muted,
    .cart-hero .text-muted,
    html[data-theme="dark"] .cart-panel .text-muted,
    html[data-theme="dark"] .cart-hero .text-muted {
        color: var(--cart-text-muted) !important;
    }

    .cart-panel .table,
    .cart-panel .table > :not(caption) > * > *,
    html[data-theme="dark"] .cart-panel .table,
    html[data-theme="dark"] .cart-panel .table > :not(caption) > * > * {
        background-color: transparent !important;
        color: var(--cart-text) !important;
        border-color: var(--cart-border) !important;
    }

    html[data-theme="dark"] .cart-panel .text-dark {
        color: var(--cart-text) !important;
    }

    html[data-theme="dark"] .cart-panel .form-control {
        background-color: var(--cart-surface-alt) !important;
        border-color: #2d3c56 !important;
        color: var(--cart-text) !important;
    }

    .cart-panel .btn-brand,
    html[data-theme="light"] .cart-panel .btn-brand,
    html[data-theme="dark"] .cart-panel .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .cart-panel .btn-brand:hover,
    .cart-panel .btn-brand:focus,
    html[data-theme="light"] .cart-panel .btn-brand:hover,
    html[data-theme="dark"] .cart-panel .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }
</style>

<section class="cart-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">Grocery Basket</span>
            <h2 class="fw-bold mb-1">My Shopping Cart</h2>
            <p class="text-muted small mb-0">Review your selected groceries, update quantities, or proceed to checkout information.</p>
        </div>
        <a href="/kitchen/shop.php" class="btn btn-outline-success rounded-pill px-4 fw-semibold">
            ← Continue Shopping
        </a>
    </div>
</section>

<?php if ($pageError !== ''): ?>
    <div class="alert alert-danger rounded-3 small py-2"><?= htmlspecialchars($pageError) ?></div>
<?php endif; ?>
<?php if ($pageSuccess !== ''): ?>
    <div class="alert alert-success rounded-3 small py-2"><?= htmlspecialchars($pageSuccess) ?></div>
<?php endif; ?>

<?php if (empty($cartItems)): ?>
    <div class="cart-panel p-5 text-center shadow-sm">
        <div class="fs-2 mb-2">🧺</div>
        <h5 class="fw-bold mb-1">Your basket is currently empty</h5>
        <p class="text-muted small mb-3">Pick fresh ingredients or daily staples from the shop to get started.</p>
        <a href="/kitchen/shop.php" class="btn btn-brand btn-sm rounded-pill px-4 fw-semibold">Go to Grocery Shop</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="cart-panel p-3 p-md-4 shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th class="text-end">Line Total</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <?php
                                $qty = max(1, (int)($item['quantity'] ?? 1));
                                $price = (float)($item['unit_price'] ?? 0);
                                $lineTotal = $qty * $price;
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= htmlspecialchars(get_product_image_url($item['image'] ?? null)) ?>"
                                                 alt="<?= htmlspecialchars((string)($item['name'] ?? 'Item')) ?>"
                                                 style="width: 52px; height: 52px; object-fit: cover; border-radius: 12px;">
                                            <div>
                                                <a href="product_details.php?id=<?= (int)($item['product_id'] ?? 0) ?>"
                                                   class="fw-bold text-dark text-decoration-none">
                                                    <?= htmlspecialchars((string)($item['name'] ?? 'Item')) ?>
                                                </a>
                                                <div class="text-muted small"><?= htmlspecialchars((string)($item['pack_size'] ?? 'Standard Pack')) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-semibold">৳<?= number_format($price, 0) ?></td>
                                    <td>
                                        <form method="POST" action="cart.php" class="d-inline-flex align-items-center gap-1">
                                            <input type="hidden" name="action" value="update_qty">
                                            <input type="hidden" name="cart_item_id" value="<?= (int)($item['item_id'] ?? 0) ?>">
                                            <input type="number"
                                                   name="quantity"
                                                   value="<?= $qty ?>"
                                                   min="1"
                                                   max="99"
                                                   class="form-control form-control-sm text-center"
                                                   style="width: 64px;">
                                            <button type="submit" class="btn btn-outline-success btn-sm rounded-pill px-2">Update</button>
                                        </form>
                                    </td>
                                    <td class="text-end fw-bold text-success">৳<?= number_format($lineTotal, 0) ?></td>
                                    <td class="text-end">
                                        <form method="POST" action="cart.php" class="d-inline">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="cart_item_id" value="<?= (int)($item['item_id'] ?? 0) ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="cart-panel p-4 shadow-sm">
                <h5 class="fw-bold mb-3">Order Summary</h5>
                <div class="d-flex justify-content-between small text-muted mb-2">
                    <span>Total Items</span>
                    <span><?= $totalUnits ?></span>
                </div>
                <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-3 mb-4">
                    <span>Subtotal</span>
                    <span class="text-success">৳<?= number_format($subtotal, 0) ?></span>
                </div>

                <a href="/kitchen/checkout.php"
                   class="btn btn-brand w-100 rounded-pill py-2.5 fw-bold text-decoration-none"
                   style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
                    Proceed to Checkout →
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>