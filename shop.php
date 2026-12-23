<?php
require_once __DIR__ . '/config/db.php';

$search = trim($_GET['q'] ?? '');
$cat_id = (int)($_GET['cat'] ?? 0);

function kitchen_shop_product_cols(PDO $pdo): array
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

function kitchen_shop_stock_col(PDO $pdo): ?string
{
    $cols = kitchen_shop_product_cols($pdo);
    foreach (['stock', 'stock_qty', 'quantity', 'qty', 'available_stock'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            return $candidate;
        }
    }
    return null;
}

function kitchen_shop_format_per_unit(array $product): string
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

// Handle AJAX Live Search Suggestions for Shop
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ajax_suggest'])) {
    header('Content-Type: application/json; charset=utf-8');
    $term = trim($_GET['q'] ?? '');
    $filterCat = (int)($_GET['cat'] ?? 0);

    if ($term === '') {
        echo json_encode(['suggestions' => []]);
        exit;
    }

    try {
        $pCols = kitchen_shop_product_cols($pdo);
        $hasPack = in_array('pack_size', $pCols, true);
        $hasUnit = in_array('unit', $pCols, true);

        $selectFields = "p.product_id, p.name, p.price, c.name AS category_name";
        $whereParts = ["p.name LIKE ?", "c.name LIKE ?"];
        $like = '%' . $term . '%';
        $params = [$like, $like];

        if ($hasPack) {
            $selectFields .= ", p.pack_size";
            $whereParts[] = "p.pack_size LIKE ?";
            $params[] = $like;
        }
        if ($hasUnit) {
            $selectFields .= ", p.unit";
            $whereParts[] = "p.unit LIKE ?";
            $params[] = $like;
        }

        $sql = "SELECT {$selectFields}
                FROM products p
                JOIN categories c ON p.category_id = c.category_id
                WHERE (" . implode(' OR ', $whereParts) . ")";

        if ($filterCat > 0) {
            $sql .= " AND p.category_id = ?";
            $params[] = $filterCat;
        }

        $sql .= " ORDER BY p.name ASC LIMIT 6";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $suggestions = [];
        foreach ($rows as $row) {
            $suggestions[] = [
                'product_id'    => (int)$row['product_id'],
                'name'          => (string)$row['name'],
                'pack_size'     => kitchen_shop_format_per_unit($row),
                'price'         => number_format((float)$row['price'], 0),
                'category_name' => (string)$row['category_name'],
                'url'           => 'product_details.php?id=' . (int)$row['product_id'],
            ];
        }

        echo json_encode(['suggestions' => $suggestions]);
    } catch (Throwable $e) {
        echo json_encode(['suggestions' => []]);
    }
    exit;
}

// Handle AJAX +Cart without page refresh or scroll jump
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_add_to_cart'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'ok' => false,
            'require_login' => true,
            'message' => 'Please log in first to add items to your cart.'
        ]);
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if ($product_id <= 0) {
        echo json_encode(['ok' => false, 'message' => 'Invalid product selected.']);
        exit;
    }

    try {
        $stockCol = kitchen_shop_stock_col($pdo);
        $stockSelect = $stockCol ? ", `{$stockCol}` AS stock_val" : "";
        $prodStmt = $pdo->prepare("SELECT product_id, name{$stockSelect} FROM products WHERE product_id = ? LIMIT 1");
        $prodStmt->execute([$product_id]);
        $product = $prodStmt->fetch();

        if (!$product) {
            echo json_encode(['ok' => false, 'message' => 'Product not found.']);
            exit;
        }

        if ($stockCol !== null && (int)($product['stock_val'] ?? 0) <= 0) {
            echo json_encode(['ok' => false, 'message' => '"' . $product['name'] . '" is currently out of stock.']);
            exit;
        }

        $cartStmt = $pdo->prepare("SELECT cart_id FROM cart WHERE user_id = ? LIMIT 1");
        $cartStmt->execute([$user_id]);
        $cart_id = (int)$cartStmt->fetchColumn();

        if ($cart_id <= 0) {
            $insCart = $pdo->prepare("INSERT INTO cart (user_id) VALUES (?)");
            $insCart->execute([$user_id]);
            $cart_id = (int)$pdo->lastInsertId();
        }

        $itemStmt = $pdo->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? LIMIT 1");
        $itemStmt->execute([$cart_id, $product_id]);
        $existing = $itemStmt->fetch();

        if ($existing) {
            $newQty = (int)$existing['quantity'] + $quantity;
            $upd = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
            $upd->execute([$newQty, (int)$existing['cart_item_id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)");
            $ins->execute([$cart_id, $product_id, $quantity]);
        }

        $countStmt = $pdo->prepare("
            SELECT COALESCE(SUM(ci.quantity), 0)
            FROM cart c
            JOIN cart_items ci ON c.cart_id = ci.cart_id
            WHERE c.user_id = ?
        ");
        $countStmt->execute([$user_id]);
        $newCartCount = (int)$countStmt->fetchColumn();

        echo json_encode([
            'ok' => true,
            'cart_count' => $newCartCount,
            'message' => '"' . $product['name'] . '" (x' . $quantity . ') added to cart.'
        ]);
    } catch (Throwable $e) {
        echo json_encode([
            'ok' => false,
            'message' => 'Could not add item: ' . $e->getMessage()
        ]);
    }
    exit;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media_helper.php';

// Show only categories that actually have grocery products
$categories = $pdo->query("
    SELECT DISTINCT c.*
    FROM categories c
    INNER JOIN products p ON p.category_id = c.category_id
    ORDER BY c.name ASC
")->fetchAll();

// If user opened a URL with a category ID that has no products, reset to All Items
$validCatIds = array_map(fn($row) => (int)$row['category_id'], $categories);
if ($cat_id > 0 && !in_array($cat_id, $validCatIds, true)) {
    $cat_id = 0;
}

$pCols = kitchen_shop_product_cols($pdo);
$stockCol = kitchen_shop_stock_col($pdo);
$hasPack = in_array('pack_size', $pCols, true);
$hasUnit = in_array('unit', $pCols, true);

$sql = "SELECT p.*, c.name AS category_name" . ($stockCol ? ", p.`{$stockCol}` AS stock_qty_val" : "") . "
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $searchConds = ["p.name LIKE ?", "c.name LIKE ?"];
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    if ($hasPack) {
        $searchConds[] = "p.pack_size LIKE ?";
        $params[] = $like;
    }
    if ($hasUnit) {
        $searchConds[] = "p.unit LIKE ?";
        $params[] = $like;
    }
    $sql .= " AND (" . implode(' OR ', $searchConds) . ")";
}

if ($cat_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $cat_id;
}

$sql .= " ORDER BY p.product_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<style>
    :root,
    html[data-theme="light"] {
        --shop-hero-bg: linear-gradient(135deg, #f2fbf5 0%, #ffffff 58%, #fff7ed 100%);
        --shop-surface: #ffffff;
        --shop-surface-alt: #f3f7f4;
        --shop-text: #0f172a;
        --shop-text-muted: #475569;
        --shop-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --shop-hero-bg: linear-gradient(135deg, #10201a 0%, #131b2b 58%, #231811 100%);
        --shop-surface: #131b2b;
        --shop-surface-alt: #1b2538;
        --shop-text: #f8fafc;
        --shop-text-muted: #cbd5e1;
        --shop-border: #263349;
    }

    .shop-hero,
    html[data-theme="dark"] .shop-hero {
        border: 1px solid var(--shop-border) !important;
        border-radius: 20px;
        background: var(--shop-hero-bg) !important;
        color: var(--shop-text) !important;
        position: relative;
        z-index: 25;
        overflow: visible;
    }

    .shop-hero .text-muted,
    html[data-theme="dark"] .shop-hero .text-muted {
        color: var(--shop-text-muted) !important;
    }

    html[data-theme="dark"] .shop-hero .form-control {
        background-color: var(--shop-surface-alt) !important;
        border-color: #2d3c56 !important;
        color: var(--shop-text) !important;
    }

    html[data-theme="dark"] .shop-hero .form-control::placeholder {
        color: #94a3b8 !important;
    }

    .shop-hero .btn-brand,
    .product-card .btn-brand,
    html[data-theme="light"] .shop-hero .btn-brand,
    html[data-theme="light"] .product-card .btn-brand,
    html[data-theme="dark"] .shop-hero .btn-brand,
    html[data-theme="dark"] .product-card .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .shop-hero .btn-brand:hover,
    .shop-hero .btn-brand:focus,
    .product-card .btn-brand:hover,
    .product-card .btn-brand:focus,
    html[data-theme="light"] .shop-hero .btn-brand:hover,
    html[data-theme="light"] .product-card .btn-brand:hover,
    html[data-theme="dark"] .shop-hero .btn-brand:hover,
    html[data-theme="dark"] .product-card .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }

    .shop-search-wrap {
        position: relative;
    }
    .shop-suggest-box {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        background-color: var(--shop-surface);
        border: 1px solid var(--shop-border);
        border-radius: 14px;
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.22);
        z-index: 1060;
        display: none;
        overflow: hidden;
    }
    .shop-suggest-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 9px 14px;
        text-decoration: none;
        color: var(--shop-text);
        border-bottom: 1px solid var(--shop-border);
        font-size: 0.84rem;
        transition: background-color 0.14s ease;
    }
    .shop-suggest-item:last-child {
        border-bottom: 0;
    }
    .shop-suggest-item:hover {
        background-color: var(--accent-soft, rgba(22, 163, 74, 0.14));
    }
    .cat-pill {
        border: 1px solid var(--shop-border);
        background-color: var(--shop-surface);
        color: var(--shop-text);
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-block;
        transition: all 0.16s ease;
    }
    .cat-pill:hover,
    .cat-pill.active {
        border-color: #22c55e;
        background-color: #22c55e;
        color: #ffffff;
    }
    .product-card {
        border: 1px solid var(--shop-border) !important;
        border-radius: 16px;
        overflow: hidden;
        background-color: var(--shop-surface) !important;
        color: var(--shop-text) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .product-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16) !important;
    }
    html[data-theme="dark"] .product-card .text-dark {
        color: var(--shop-text) !important;
    }
    html[data-theme="dark"] .product-card .text-muted {
        color: var(--shop-text-muted) !important;
    }
    .product-thumb {
        height: 155px;
        overflow: hidden;
        position: relative;
        background-color: var(--shop-surface-alt);
    }
    .cat-badge-overlay {
        position: absolute;
        top: 10px;
        left: 10px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        background-color: rgba(15, 23, 42, 0.78);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.18);
    }
    .stock-badge-overlay {
        position: absolute;
        top: 10px;
        right: 10px;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 999px;
    }
    .unit-price-line {
        display: inline-flex;
        align-items: baseline;
        gap: 4px;
        flex-wrap: wrap;
    }
    .unit-suffix {
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--shop-text-muted);
    }
    .qty-box {
        display: inline-flex;
        align-items: center;
        border: 1px solid var(--shop-border);
        border-radius: 999px;
        background-color: var(--shop-surface-alt);
        height: 30px;
        overflow: hidden;
    }
    .qty-btn {
        border: 0;
        background: transparent;
        color: var(--shop-text);
        width: 24px;
        height: 100%;
        font-weight: 700;
        font-size: 0.85rem;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }
    .qty-input {
        width: 28px;
        border: 0;
        background: transparent;
        color: var(--shop-text);
        text-align: center;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 0;
        -moz-appearance: textfield;
    }
    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .card-cart-status {
        font-size: 0.76rem;
        font-weight: 600;
        min-height: 18px;
        margin-top: 6px;
    }

    /* Flying Grocery Item Into Basket */
    .fly-to-basket-item {
        position: fixed;
        left: 0;
        top: 0;
        z-index: 2000;
        pointer-events: none;
        padding: 6px 12px;
        border-radius: 999px;
        background: linear-gradient(135deg, #ea580c 0%, #16a34a 100%);
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.28);
    }
    .cart-basket-pop {
        animation: cartBasketPop 0.34s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    @keyframes cartBasketPop {
        0% { transform: scale(1); }
        45% { transform: scale(1.14); }
        100% { transform: scale(1); }
    }

    /* Floating Mini Basket Pill (Always Available Target) */
    .floating-basket-pill {
        position: fixed;
        right: 20px;
        bottom: 68px;
        z-index: 1075;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border-radius: 999px;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 700;
        background-color: var(--shop-surface);
        color: var(--shop-text);
        border: 1.5px solid #22c55e;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.20);
    }

    .shop-toast {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 1080;
        max-width: 340px;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 0.84rem;
        font-weight: 600;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.18);
        display: none;
    }
</style>

<section class="shop-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-7">
            <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">Fresh Pantry &amp; Groceries</span>
            <h2 class="fw-bold mb-1">Grocery Storefront</h2>
            <p class="text-muted small mb-0">Daily cooking staples, spices, rice, oil, and fresh ingredients ready for your cart.</p>
        </div>
        <div class="col-lg-5">
            <div class="shop-search-wrap">
                <form method="GET" action="shop.php" class="input-group" autocomplete="off">
                    <input type="hidden" name="cat" id="shopCatHidden" value="<?= $cat_id > 0 ? $cat_id : 0 ?>">
                    <input type="text"
                           name="q"
                           id="shopSearchInput"
                           class="form-control rounded-start-pill px-3"
                           placeholder="Search rice, oil, spice, dal..."
                           value="<?= htmlspecialchars($search) ?>"
                           data-no-suggest="true">
                    <button type="submit"
                            class="btn btn-brand rounded-end-pill px-4 fw-bold"
                            style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">Search</button>
                </form>
                <div id="shopSuggestBox" class="shop-suggest-box"></div>
            </div>
        </div>
    </div>
</section>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="shop.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>"
       class="cat-pill <?= $cat_id === 0 ? 'active' : '' ?>">All Items</a>
    <?php foreach ($categories as $c): ?>
        <?php $isActive = ($cat_id === (int)$c['category_id']); ?>
        <a href="shop.php?cat=<?= (int)$c['category_id'] ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
           class="cat-pill <?= $isActive ? 'active' : '' ?>">
            <?= htmlspecialchars($c['name']) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
    <div class="card p-5 text-center rounded-4 shadow-sm">
        <h5 class="fw-bold mb-1">No grocery items found</h5>
        <p class="text-muted small mb-3">Try clearing your search or selecting another category.</p>
        <div>
            <a href="shop.php" class="btn btn-brand btn-sm rounded-pill px-4">Reset Filters</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 g-md-4">
        <?php foreach ($products as $p): ?>
            <?php
            $perUnitText = kitchen_shop_format_per_unit($p);
            $isOutOfStock = ($stockCol !== null) && ((int)($p['stock_qty_val'] ?? 0) <= 0);
            ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm product-card" data-product-name="<?= htmlspecialchars($p['name']) ?>">
                    <div class="product-thumb">
                        <a href="product_details.php?id=<?= (int)$p['product_id'] ?>">
                            <img src="<?= htmlspecialchars(get_product_image_url($p['image'] ?? null)) ?>"
                                 alt="<?= htmlspecialchars($p['name']) ?>"
                                 class="w-100 h-100" style="object-fit: cover;">
                        </a>
                        <span class="cat-badge-overlay"><?= htmlspecialchars($p['category_name']) ?></span>
                        <?php if ($isOutOfStock): ?>
                            <span class="stock-badge-overlay bg-danger text-white">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-3 d-flex flex-column">
                        <h6 class="fw-bold mb-1 text-truncate">
                            <a href="product_details.php?id=<?= (int)$p['product_id'] ?>" class="text-dark text-decoration-none">
                                <?= htmlspecialchars($p['name']) ?>
                            </a>
                        </h6>
                        <div class="text-muted small mb-2 text-truncate"><?= htmlspecialchars(ucfirst($perUnitText)) ?></div>

                        <div class="d-flex justify-content-between align-items-center gap-2 mt-auto pt-2 border-top">
                            <div class="unit-price-line">
                                <span class="fw-bold text-success fs-6">৳<?= number_format((float)$p['price'], 0) ?></span>
                                <span class="unit-suffix"><?= htmlspecialchars($perUnitText) ?></span>
                            </div>

                            <?php if ($isOutOfStock): ?>
                                <button type="button"
                                        class="btn btn-secondary btn-sm rounded-pill px-3 fw-semibold"
                                        disabled>Out of Stock</button>
                            <?php else: ?>
                                <div class="d-flex align-items-center gap-1">
                                    <div class="qty-box" aria-label="Quantity selector">
                                        <button type="button" class="qty-btn qty-minus" aria-label="Decrease quantity">−</button>
                                        <input type="number" class="qty-input" value="1" min="1" max="99" aria-label="Quantity">
                                        <button type="button" class="qty-btn qty-plus" aria-label="Increase quantity">+</button>
                                    </div>
                                    <button type="button"
                                            class="btn btn-brand btn-sm rounded-pill px-2.5 fw-bold ajax-add-btn"
                                            style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;"
                                            data-product-id="<?= (int)$p['product_id'] ?>">+ Cart</button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-cart-status <?= $isOutOfStock ? 'text-danger' : 'text-success' ?>" role="status">
                            <?= $isOutOfStock ? 'Currently unavailable' : '' ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<a href="/kitchen/cart.php" id="floatingBasketTarget" class="floating-basket-pill" title="Open Grocery Basket">
    <span>🧺</span>
    <span>Basket</span>
</a>

<div id="shopToast" class="shop-toast bg-dark text-white"></div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Live Search Suggestions
    const searchInput = document.getElementById('shopSearchInput');
    const suggestBox = document.getElementById('shopSuggestBox');
    const catHidden = document.getElementById('shopCatHidden');
    let suggestTimer = null;

    function hideSuggestions() {
        if (suggestBox) {
            suggestBox.style.display = 'none';
            suggestBox.innerHTML = '';
        }
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    if (searchInput && suggestBox) {
        searchInput.addEventListener('input', () => {
            clearTimeout(suggestTimer);
            const q = searchInput.value.trim();
            if (q.length < 1) {
                hideSuggestions();
                return;
            }

            suggestTimer = setTimeout(async () => {
                const catVal = catHidden ? parseInt(catHidden.value, 10) || 0 : 0;
                const params = new URLSearchParams({
                    ajax_suggest: '1',
                    q: q,
                    cat: String(catVal)
                });

                try {
                    const res = await fetch('shop.php?' + params.toString());
                    const data = await res.json();
                    const list = Array.isArray(data.suggestions) ? data.suggestions : [];

                    if (list.length === 0) {
                        suggestBox.innerHTML = '<div class="px-3 py-2 small text-muted">No matching items</div>';
                        suggestBox.style.display = 'block';
                        return;
                    }

                    suggestBox.innerHTML = list.map(item => `
                        <a href="${escapeHtml(item.url)}" class="shop-suggest-item">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">${escapeHtml(item.name)}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                    ${escapeHtml(item.category_name)}${item.pack_size ? ' • ' + escapeHtml(item.pack_size) : ''}
                                </div>
                            </div>
                            <span class="fw-bold text-success flex-shrink-0">৳${escapeHtml(item.price)}</span>
                        </a>
                    `).join('');
                    suggestBox.style.display = 'block';
                } catch (e) {
                    hideSuggestions();
                }
            }, 180);
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.shop-search-wrap')) {
                hideSuggestions();
            }
        });
    }

    // Delegated Quantity + AJAX +Cart + Web Animations API Basket Flight
    const toastEl = document.getElementById('shopToast');
    const floatingBasket = document.getElementById('floatingBasketTarget');
    let toastTimer = null;

    function getBestBasketTarget() {
        const headerCart = document.querySelector('header a[href*="cart.php"], nav a[href*="cart.php"]');
        if (headerCart) {
            const r = headerCart.getBoundingClientRect();
            if (r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < window.innerHeight) {
                return headerCart;
            }
        }
        return floatingBasket;
    }

    function showToast(msg, isError = false) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.style.backgroundColor = isError ? '#dc2626' : '#15803d';
        toastEl.style.color = '#ffffff';
        toastEl.style.display = 'block';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.style.display = 'none';
        }, 2600);
    }

    function flyItemToBasket(fromBtn, itemName, qty) {
        const targetEl = getBestBasketTarget();
        if (!fromBtn || !targetEl) return;

        const srcRect = fromBtn.getBoundingClientRect();
        const dstRect = targetEl.getBoundingClientRect();

        const startX = srcRect.left + srcRect.width / 2;
        const startY = srcRect.top + srcRect.height / 2;
        const endX = dstRect.left + dstRect.width / 2;
        const endY = dstRect.top + dstRect.height / 2;

        const flyer = document.createElement('div');
        flyer.className = 'fly-to-basket-item';
        flyer.textContent = '🧺 ' + itemName + ' (x' + qty + ')';
        document.body.appendChild(flyer);

        const anim = flyer.animate([
            {
                transform: `translate(${startX}px, ${startY}px) translate(-50%, -50%) scale(1)`,
                opacity: 1
            },
            {
                transform: `translate(${(startX + endX) / 2}px, ${Math.min(startY, endY) - 42}px) translate(-50%, -50%) scale(1.06)`,
                opacity: 0.95
            },
            {
                transform: `translate(${endX}px, ${endY}px) translate(-50%, -50%) scale(0.45)`,
                opacity: 0.15
            }
        ], {
            duration: 620,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            fill: 'forwards'
        });

        anim.onfinish = () => {
            flyer.remove();
            targetEl.classList.remove('cart-basket-pop');
            void targetEl.offsetWidth;
            targetEl.classList.add('cart-basket-pop');
            setTimeout(() => targetEl.classList.remove('cart-basket-pop'), 360);
        };
    }

    document.addEventListener('click', async (e) => {
        const minusBtn = e.target.closest('.qty-minus');
        if (minusBtn) {
            const card = minusBtn.closest('.product-card');
            const qtyInput = card ? card.querySelector('.qty-input') : null;
            if (qtyInput) {
                const current = parseInt(qtyInput.value, 10) || 1;
                qtyInput.value = String(Math.max(1, current - 1));
            }
            return;
        }

        const plusBtn = e.target.closest('.qty-plus');
        if (plusBtn) {
            const card = plusBtn.closest('.product-card');
            const qtyInput = card ? card.querySelector('.qty-input') : null;
            if (qtyInput) {
                const current = parseInt(qtyInput.value, 10) || 1;
                qtyInput.value = String(Math.min(99, current + 1));
            }
            return;
        }

        const addBtn = e.target.closest('.ajax-add-btn');
        if (!addBtn || addBtn.disabled) return;

        const card = addBtn.closest('.product-card');
        const qtyInput = card ? card.querySelector('.qty-input') : null;
        const statusEl = card ? card.querySelector('.card-cart-status') : null;
        const cardItemName = card ? (card.getAttribute('data-product-name') || 'Grocery Item') : 'Grocery Item';

        const productId = parseInt(addBtn.getAttribute('data-product-id') || '0', 10);
        const qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;

        if (productId <= 0) {
            if (statusEl) {
                statusEl.className = 'card-cart-status text-danger';
                statusEl.textContent = 'Invalid product ID.';
            }
            return;
        }

        const formData = new URLSearchParams();
        formData.append('ajax_add_to_cart', '1');
        formData.append('product_id', String(productId));
        formData.append('quantity', String(qty));

        addBtn.disabled = true;
        try {
            const res = await fetch('shop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString()
            });

            const rawText = await res.text();
            let data = null;
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                throw new Error('Server returned unexpected response');
            }

            if (data && data.ok) {
                flyItemToBasket(addBtn, cardItemName, qty);

                const cartLink = document.querySelector('a[href*="cart.php"]');
                const cartBadge = cartLink ? cartLink.querySelector('.badge') : null;
                if (cartBadge && typeof data.cart_count !== 'undefined') {
                    cartBadge.textContent = data.cart_count;
                }
                if (statusEl) {
                    statusEl.className = 'card-cart-status text-success';
                    statusEl.textContent = '✓ ' + data.message;
                }
                showToast(data.message, false);
            } else {
                const errMsg = (data && data.message) ? data.message : 'Could not add item to cart.';
                if (statusEl) {
                    statusEl.className = 'card-cart-status text-danger';
                    statusEl.textContent = errMsg;
                }
                showToast(errMsg, true);
                if (data && data.require_login) {
                    setTimeout(() => {
                        window.location.href = '/kitchen/auth.php';
                    }, 900);
                }
            }
        } catch (err) {
            const msg = err && err.message ? err.message : 'Network error while adding to cart.';
            if (statusEl) {
                statusEl.className = 'card-cart-status text-danger';
                statusEl.textContent = msg;
            }
            showToast(msg, true);
        } finally {
            addBtn.disabled = false;
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>