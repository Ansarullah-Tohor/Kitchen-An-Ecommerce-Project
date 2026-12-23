<?php
require_once __DIR__ . '/includes/header.php';

$recipe_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($recipe_id <= 0) {
    header("Location: recipes.php");
    exit;
}

$msg = '';
$error = '';

// Handle Wishlist Toggle or Review Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_wishlist') {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth.php");
            exit;
        }
        $uid = (int)$_SESSION['user_id'];
        $chk = $pdo->prepare("SELECT wishlist_id FROM wishlist WHERE user_id = ? AND recipe_id = ?");
        $chk->execute([$uid, $recipe_id]);
        if ($chk->fetch()) {
            $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND recipe_id = ?")->execute([$uid, $recipe_id]);
            $msg = "Removed from your wishlist.";
        } else {
            $pdo->prepare("INSERT INTO wishlist (user_id, recipe_id) VALUES (?, ?)")->execute([$uid, $recipe_id]);
            $msg = "Saved to your wishlist!";
        }
    }

    if ($action === 'add_review') {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth.php");
            exit;
        }
        $uid = (int)$_SESSION['user_id'];
        $rating = (int)($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');

        if ($rating < 1 || $rating > 5 || $comment === '') {
            $error = "Please select a rating (1-5) and write a comment.";
        } else {
            $ins = $pdo->prepare("INSERT INTO reviews (recipe_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
            $ins->execute([$recipe_id, $uid, $rating, $comment]);
            $msg = "Thank you! Your review has been submitted.";
        }
    }

    // Recipe-to-Cart Handler
    if ($action === 'recipe_to_cart') {
        if (!isset($_SESSION['user_id'])) {
            header("Location: auth.php");
            exit;
        }
        $uid = (int)$_SESSION['user_id'];
        $selected_products = $_POST['selected_products'] ?? [];
        $quantities = $_POST['quantities'] ?? [];

        if (empty($selected_products)) {
            $error = "Please select at least one grocery product to add to cart.";
        } else {
            // Ensure user has a cart row
            $cStmt = $pdo->prepare("SELECT cart_id FROM cart WHERE user_id = ? LIMIT 1");
            $cStmt->execute([$uid]);
            $cart_id = $cStmt->fetchColumn();

            if (!$cart_id) {
                $pdo->prepare("INSERT INTO cart (user_id) VALUES (?)")->execute([$uid]);
                $cart_id = (int)$pdo->lastInsertId();
            }

            $added_count = 0;
            foreach ($selected_products as $pid_raw) {
                $pid = (int)$pid_raw;
                $qty = max(1, (int)($quantities[$pid] ?? 1));

                // Verify product & stock
                $pStmt = $pdo->prepare("SELECT stock_qty FROM products WHERE product_id = ? LIMIT 1");
                $pStmt->execute([$pid]);
                $stock = $pStmt->fetchColumn();

                if ($stock !== false && $stock > 0) {
                    $qty = min($qty, (int)$stock);
                    $upsert = $pdo->prepare("
                        INSERT INTO cart_items (cart_id, product_id, quantity)
                        VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
                    ");
                    $upsert->execute([$cart_id, $pid, $qty]);
                    $added_count++;
                }
            }

            if ($added_count > 0) {
                $msg = "$added_count grocery item(s) added to your cart!";
                // Refresh cart badge count cleanly by redirecting with message or reloading
                header("Location: recipe_details.php?id=$recipe_id&added=$added_count");
                exit;
            } else {
                $error = "Selected items are currently out of stock.";
            }
        }
    }
}

if (isset($_GET['added'])) {
    $msg = (int)$_GET['added'] . " grocery item(s) added to your cart!";
}

// Fetch Recipe
$rStmt = $pdo->prepare("
    SELECT r.*, c.name AS category_name, c.region_tag
    FROM recipes r
    JOIN categories c ON r.category_id = c.category_id
    WHERE r.recipe_id = ?
");
$rStmt->execute([$recipe_id]);
$recipe = $rStmt->fetch();

if (!$recipe) {
    echo "<div class='alert alert-danger'>Recipe not found.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch Mapped Ingredients & Grocery Products
$iStmt = $pdo->prepare("
    SELECT
        ri.id,
        ri.qty_per_serving,
        ri.unit,
        i.name AS ingredient_name,
        p.product_id,
        p.name AS product_name,
        p.pack_size,
        p.price,
        p.stock_qty
    FROM recipe_ingredients ri
    JOIN ingredients i ON ri.ingredient_id = i.ingredient_id
    JOIN products p ON ri.product_id = p.product_id
    WHERE ri.recipe_id = ?
    ORDER BY ri.id ASC
");
$iStmt->execute([$recipe_id]);
$items = $iStmt->fetchAll();

// Check wishlist status
$in_wishlist = false;
if (isset($_SESSION['user_id'])) {
    $wStmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND recipe_id = ?");
    $wStmt->execute([(int)$_SESSION['user_id'], $recipe_id]);
    $in_wishlist = (bool)$wStmt->fetchColumn();
}

// Fetch Reviews
$revStmt = $pdo->prepare("
    SELECT rv.*, u.name AS user_name
    FROM reviews rv
    JOIN users u ON rv.user_id = u.user_id
    WHERE rv.recipe_id = ?
    ORDER BY rv.created_at DESC
");
$revStmt->execute([$recipe_id]);
$reviews = $revStmt->fetchAll();
?>

<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($msg) ?>
        <a href="cart.php" class="alert-link ms-2">View Cart →</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4 mb-5">
    <!-- Left Column: Recipe Info & Cooking Steps -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <?php if ($recipe['region_tag']): ?>
                            <span class="badge badge-region"><?= htmlspecialchars($recipe['region_tag']) ?></span>
                        <?php endif; ?>
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($recipe['prep_time'] ?? 'N/A') ?></span>
                    </div>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="toggle_wishlist">
                        <button type="submit" class="btn btn-sm <?= $in_wishlist ? 'btn-danger' : 'btn-outline-danger' ?>">
                            <?= $in_wishlist ? '♥ Saved' : '♡ Save Wishlist' ?>
                        </button>
                    </form>
                </div>

                <h2 class="fw-bold mb-1"><?= htmlspecialchars($recipe['title']) ?></h2>
                <p class="text-muted small mb-4">
                    Category: <?= htmlspecialchars($recipe['category_name']) ?> • Base Servings: <?= (int)$recipe['base_servings'] ?>
                </p>

                <h5 class="fw-bold">Cooking Instructions</h5>
                <div class="bg-light p-3 rounded" style="white-space: pre-line;"><?= htmlspecialchars($recipe['instructions']) ?></div>
            </div>
        </div>
    </div>

    <!-- Right Column: Serving/Budget Calculator & Recipe-to-Cart -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h4 class="fw-bold mb-0">Ingredients & Grocery Cart</h4>
                    <div class="d-flex align-items-center gap-2">
                        <label for="servingCount" class="form-label mb-0 fw-semibold">Servings:</label>
                        <input type="number" id="servingCount" min="1" max="50"
                               value="<?= (int)$recipe['base_servings'] ?>"
                               data-base-servings="<?= (int)$recipe['base_servings'] ?>"
                               class="form-control form-control-sm" style="width: 80px;">
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="action" value="recipe_to_cart">

                    <div class="table-responsive">
                        <table class="table align-middle table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Buy</th>
                                    <th>Ingredient</th>
                                    <th>Needed</th>
                                    <th>Grocery Pack</th>
                                    <th>Packs</th>
                                    <th class="text-end">Est. Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr class="ingredient-row"
                                        data-qty-per-serving="<?= (float)$item['qty_per_serving'] ?>"
                                        data-unit="<?= htmlspecialchars($item['unit']) ?>"
                                        data-product-price="<?= (float)$item['price'] ?>"
                                        data-pack-size="<?= htmlspecialchars($item['pack_size']) ?>">
                                        <td>
                                            <input type="checkbox" class="form-check-input product-check"
                                                   name="selected_products[]"
                                                   value="<?= (int)$item['product_id'] ?>"
                                                   <?= (int)$item['stock_qty'] > 0 ? 'checked' : 'disabled' ?>>
                                        </td>
                                        <td class="fw-semibold"><?= htmlspecialchars($item['ingredient_name']) ?></td>
                                        <td class="needed-qty text-nowrap"><?= (float)$item['qty_per_serving'] . ' ' . htmlspecialchars($item['unit']) ?></td>
                                        <td>
                                            <div class="small fw-semibold"><?= htmlspecialchars($item['product_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.78rem;">
                                                <?= htmlspecialchars($item['pack_size']) ?> • ৳<?= number_format($item['price'], 2) ?>
                                                <?php if ((int)$item['stock_qty'] <= 0): ?>
                                                    <span class="text-danger fw-bold">(Out of Stock)</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td style="width: 72px;">
                                            <input type="number" min="1" max="<?= max(1, (int)$item['stock_qty']) ?>"
                                                   name="quantities[<?= (int)$item['product_id'] ?>]"
                                                   value="1"
                                                   class="form-control form-control-sm pack-qty-input">
                                        </td>
                                        <td class="text-end row-cost fw-semibold text-nowrap">৳<?= number_format($item['price'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded mb-3">
                        <span class="fw-bold">Estimated Grocery Budget:</span>
                        <span id="estimatedBudget" class="fs-5 fw-bold text-success">৳0.00</span>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold">
                        Add Selected Ingredients to Cart
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Reviews Section -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">Customer Reviews (<?= count($reviews) ?>)</h4>
                <?php if (empty($reviews)): ?>
                    <p class="text-muted">No reviews yet. Be the first to review this recipe!</p>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong><?= htmlspecialchars($rev['user_name']) ?></strong>
                                <span class="text-warning"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?></span>
                            </div>
                            <p class="mb-1 mt-1"><?= htmlspecialchars($rev['comment']) ?></p>
                            <small class="text-muted"><?= htmlspecialchars($rev['created_at']) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">Write a Review</h4>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_review">
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <select name="rating" class="form-select" required>
                                <option value="5">5 ★ — Excellent</option>
                                <option value="4">4 ★ — Very Good</option>
                                <option value="3">3 ★ — Good</option>
                                <option value="2">2 ★ — Fair</option>
                                <option value="1">1 ★ — Poor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Your Comment</label>
                            <textarea name="comment" rows="3" class="form-control" required placeholder="Share your cooking experience..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-success">Submit Review</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted">Please <a href="auth.php">login</a> to submit a rating or review.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="/kitchen/assets/js/serving_calc.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>