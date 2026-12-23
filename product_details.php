<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media_helper.php';

function kitchen_pdp_product_cols(PDO $pdo): array
{
    static $cols = null;
    if ($cols !== null) {
        return $cols;
    }
    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `products`");
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string)$row['Field'];
            }
        }
    } catch (Throwable $e) {
        // Fallback if SHOW COLUMNS is restricted
    }
    return $cols;
}

function kitchen_pdp_stock_col(PDO $pdo): ?string
{
    $cols = kitchen_pdp_product_cols($pdo);
    foreach (['stock', 'stock_qty', 'quantity', 'qty', 'available_stock'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            return $candidate;
        }
    }
    return null;
}

function kitchen_pdp_format_per_unit(array $product): string
{
    $raw = trim((string)($product['pack_size'] ?? ''));
    if ($raw === '') {
        $raw = trim((string)($product['unit'] ?? ''));
    }
    if ($raw === '') {
        $nameLower = strtolower((string)($product['name'] ?? ''));
        if (str_contains($nameLower, 'egg')) {
            $raw = 'dozen';
        } elseif (str_contains($nameLower, 'spinach') || str_contains($nameLower, 'palong')) {
            $raw = 'bunch';
        } elseif (str_contains($nameLower, 'cauliflower')) {
            $raw = 'pc';
        } elseif (str_contains($nameLower, 'garam masala') || str_contains($nameLower, 'cardamom') || str_contains($nameLower, 'cinnamon')) {
            $raw = '100 g';
        } elseif (str_contains($nameLower, 'ghee') || str_contains($nameLower, 'chili powder') || str_contains($nameLower, 'turmeric')) {
            $raw = '200 g';
        } elseif (str_contains($nameLower, 'tea') || str_contains($nameLower, 'cumin') || str_contains($nameLower, 'coriander')) {
            $raw = '250 g';
        } elseif (str_contains($nameLower, 'garlic')) {
            $raw = '500 g';
        } else {
            $raw = 'kg';
        }
    }

    $normalized = preg_replace('/^1\s+/i', '', $raw);
    $normalized = preg_replace('/^per\s+/i', '', trim((string)$normalized));
    return 'per ' . ($normalized !== '' ? $normalized : 'kg');
}

$pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($pid <= 0) {
    header("Location: shop.php");
    exit;
}

$msg = '';
$error = '';
$stockCol = kitchen_pdp_stock_col($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    if (!isset($_SESSION['user_id'])) {
        header("Location: auth.php");
        exit;
    }

    $uid = (int)$_SESSION['user_id'];
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    $stockSelect = $stockCol ? "`{$stockCol}`" : "0";
    $pStmt = $pdo->prepare("SELECT {$stockSelect} AS stock_val FROM products WHERE product_id = ? LIMIT 1");
    $pStmt->execute([$pid]);
    $stockRow = $pStmt->fetch();

    if (!$stockRow || ($stockCol !== null && (int)($stockRow['stock_val'] ?? 0) <= 0)) {
        $error = "Out of stock.";
    } else {
        if ($stockCol !== null) {
            $qty = min($qty, max(1, (int)$stockRow['stock_val']));
        }
        $cStmt = $pdo->prepare("SELECT cart_id FROM cart WHERE user_id = ? LIMIT 1");
        $cStmt->execute([$uid]);
        $cart_id = (int)$cStmt->fetchColumn();

        if ($cart_id <= 0) {
            $pdo->prepare("INSERT INTO cart (user_id) VALUES (?)")->execute([$uid]);
            $cart_id = (int)$pdo->lastInsertId();
        }

        $itemStmt = $pdo->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1");
        $itemStmt->execute([$cart_id, $pid]);
        $existing = $itemStmt->fetch();

        if ($existing) {
            $newQty = (int)$existing['quantity'] + $qty;
            $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?")->execute([$newQty, (int)$existing['cart_item_id']]);
        } else {
            $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)")->execute([$cart_id, $pid, $qty]);
        }
        $msg = "Added $qty item(s) to cart!";
    }
}

$stockSelectFull = $stockCol ? ", p.`{$stockCol}` AS stock_qty_val" : "";
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name{$stockSelectFull}
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.product_id = ?
");
$stmt->execute([$pid]);
$product = $stmt->fetch();

if (!$product) {
    echo "<div class='alert alert-danger'>Product not found.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$perUnitText = kitchen_pdp_format_per_unit($product);
$unitDisplay = ucfirst($perUnitText);
$stockQty = ($stockCol !== null) ? (int)($product['stock_qty_val'] ?? 0) : 99;
?>

<style>
    :root,
    html[data-theme="light"] {
        --pdp-surface: #ffffff;
        --pdp-surface-alt: #f3f7f4;
        --pdp-text: #0f172a;
        --pdp-text-muted: #475569;
        --pdp-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --pdp-surface: #131b2b;
        --pdp-surface-alt: #1b2538;
        --pdp-text: #f8fafc;
        --pdp-text-muted: #cbd5e1;
        --pdp-border: #263349;
    }

    .product-detail-card,
    html[data-theme="dark"] .product-detail-card {
        background-color: var(--pdp-surface) !important;
        color: var(--pdp-text) !important;
        border: 1px solid var(--pdp-border) !important;
        border-radius: 20px;
    }

    .product-detail-card .text-muted,
    html[data-theme="dark"] .product-detail-card .text-muted {
        color: var(--pdp-text-muted) !important;
    }

    .price-unit-tag {
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--pdp-text-muted);
        margin-left: 6px;
    }

    .product-detail-card .btn-brand,
    html[data-theme="light"] .product-detail-card .btn-brand,
    html[data-theme="dark"] .product-detail-card .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .product-detail-card .btn-brand:hover,
    .product-detail-card .btn-brand:focus,
    html[data-theme="light"] .product-detail-card .btn-brand:hover,
    html[data-theme="dark"] .product-detail-card .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }
</style>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="shop.php">Grocery Shop</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars($product['name']) ?></li>
    </ol>
</nav>

<?php if ($msg): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars($msg) ?> <a href="cart.php" class="alert-link ms-2">View Cart →</a></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card product-detail-card shadow-sm">
    <div class="card-body p-4 p-md-5">
        <span class="badge bg-success-subtle text-success mb-2"><?= htmlspecialchars($product['category_name']) ?></span>
        <h2 class="fw-bold"><?= htmlspecialchars($product['name']) ?></h2>
        <p class="text-muted mb-2">
            Unit / Pack: <strong><?= htmlspecialchars($unitDisplay) ?></strong>
        </p>

        <div class="d-flex align-items-baseline flex-wrap my-3">
            <h3 class="text-success fw-bold mb-0">৳<?= number_format((float)$product['price'], 2) ?></h3>
            <span class="price-unit-tag">(<?= htmlspecialchars($perUnitText) ?>)</span>
        </div>

        <p class="mb-3">
            Availability:
            <?php if ($stockQty > 0): ?>
                <span class="badge bg-success">In Stock<?= $stockCol !== null ? ' (' . $stockQty . ' available)' : '' ?></span>
            <?php else: ?>
                <span class="badge bg-danger">Out of Stock</span>
            <?php endif; ?>
        </p>

        <p class="text-muted mb-4"><?= nl2br(htmlspecialchars($product['description'] ?? 'Fresh quality grocery item.')) ?></p>

        <form method="POST" class="d-flex gap-3 align-items-center" style="max-width: 340px;">
            <input type="hidden" name="action" value="add_to_cart">
            <input type="number"
                   name="quantity"
                   value="1"
                   min="1"
                   max="<?= max(1, $stockQty) ?>"
                   class="form-control"
                   <?= $stockQty <= 0 ? 'disabled' : '' ?>>
            <button type="submit"
                    class="btn btn-brand px-4"
                    style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;"
                    <?= $stockQty <= 0 ? 'disabled' : '' ?>>
                Add to Cart
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>