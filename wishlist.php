<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    header('Location: /kitchen/auth.php?tab=login');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pageError = '';
$pageSuccess = '';

function kitchen_ensure_wishlist_table(PDO $pdo): array
{
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS wishlist (
                wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                recipe_id INT NULL,
                product_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_wishlist_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $e) {
        // Ignore if table already exists with another structure
    }

    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM wishlist");
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string)$row['Field'];
            }
        }
    } catch (Throwable $e) {
        // Table may not exist
    }

    return $cols;
}

$wCols = kitchen_ensure_wishlist_table($pdo);
$hasWishlistTable = !empty($wCols);
$wIdCol = in_array('wishlist_id', $wCols, true) ? 'wishlist_id' : (in_array('id', $wCols, true) ? 'id' : ($wCols[0] ?? 'wishlist_id'));
$hasUserCol = in_array('user_id', $wCols, true);
$hasRecipeCol = in_array('recipe_id', $wCols, true);
$hasProductCol = in_array('product_id', $wCols, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_wishlist' && $hasWishlistTable) {
    $removeId = (int)($_POST['item_id'] ?? 0);
    if ($removeId > 0) {
        try {
            $sql = "DELETE FROM wishlist WHERE {$wIdCol} = ?";
            $params = [$removeId];
            if ($hasUserCol) {
                $sql .= " AND user_id = ?";
                $params[] = $userId;
            }
            $delStmt = $pdo->prepare($sql);
            $delStmt->execute($params);
            $pageSuccess = 'Removed item from your wishlist.';
        } catch (Throwable $e) {
            $pageError = 'Could not remove item: ' . $e->getMessage();
        }
    }
}

$wishlistRecipes = [];
$wishlistProducts = [];

if ($hasWishlistTable) {
    try {
        if ($hasRecipeCol) {
            $sql = "
                SELECT w.{$wIdCol} AS wid, r.recipe_id, r.title, r.image, r.prep_time, r.base_servings,
                       c.name AS category_name, c.region_tag
                FROM wishlist w
                JOIN recipes r ON w.recipe_id = r.recipe_id
                LEFT JOIN categories c ON r.category_id = c.category_id
                WHERE w.recipe_id IS NOT NULL AND w.recipe_id > 0
            ";
            $params = [];
            if ($hasUserCol) {
                $sql .= " AND w.user_id = ?";
                $params[] = $userId;
            }
            $sql .= " ORDER BY w.{$wIdCol} DESC";
            $rStmt = $pdo->prepare($sql);
            $rStmt->execute($params);
            $wishlistRecipes = $rStmt->fetchAll();
        }

        if ($hasProductCol) {
            $sql = "
                SELECT w.{$wIdCol} AS wid, p.product_id, p.name, p.pack_size, p.price, p.image,
                       c.name AS category_name
                FROM wishlist w
                JOIN products p ON w.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE w.product_id IS NOT NULL AND w.product_id > 0
            ";
            $params = [];
            if ($hasUserCol) {
                $sql .= " AND w.user_id = ?";
                $params[] = $userId;
            }
            $sql .= " ORDER BY w.{$wIdCol} DESC";
            $pStmt = $pdo->prepare($sql);
            $pStmt->execute($params);
            $wishlistProducts = $pStmt->fetchAll();
        }
    } catch (Throwable $e) {
        $pageError = 'Could not load wishlist items: ' . $e->getMessage();
    }
} else {
    $pageError = 'Wishlist storage could not be initialized.';
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media_helper.php';
?>

<style>
    .wishlist-hero {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 22px;
        background-image: linear-gradient(135deg, var(--accent-soft, rgba(22, 163, 74, 0.10)) 0%, var(--bg-surface, #ffffff) 58%, var(--spice-soft, rgba(234, 88, 12, 0.11)) 100%);
    }
    .wishlist-card {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 16px;
        overflow: hidden;
        background-color: var(--bg-surface, #ffffff);
    }
    .wishlist-thumb {
        height: 145px;
        overflow: hidden;
        background-color: var(--bg-surface-alt, #f1f5f1);
    }
</style>

<section class="wishlist-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">Saved Favorites</span>
            <h2 class="fw-bold mb-1">My Wishlist</h2>
            <p class="text-muted small mb-0">Your saved recipes and grocery items ready whenever you cook or shop.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/kitchen/recipes.php" class="btn btn-outline-success rounded-pill px-3 fw-semibold">Explore Recipes</a>
            <a href="/kitchen/shop.php" class="btn btn-brand rounded-pill px-4 fw-semibold">Grocery Shop →</a>
        </div>
    </div>
</section>

<?php if ($pageError !== ''): ?>
    <div class="alert alert-warning rounded-3 small py-2"><?= htmlspecialchars($pageError) ?></div>
<?php endif; ?>
<?php if ($pageSuccess !== ''): ?>
    <div class="alert alert-success rounded-3 small py-2"><?= htmlspecialchars($pageSuccess) ?></div>
<?php endif; ?>

<?php if (empty($wishlistRecipes) && empty($wishlistProducts)): ?>
    <div class="card p-5 text-center rounded-4 shadow-sm">
        <div class="fs-2 mb-2">💚</div>
        <h5 class="fw-bold mb-1">Your wishlist is empty</h5>
        <p class="text-muted small mb-3">Browse traditional recipes or grocery items to keep your favorites here.</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="/kitchen/recipes.php" class="btn btn-outline-success btn-sm rounded-pill px-4">Browse Recipes</a>
            <a href="/kitchen/shop.php" class="btn btn-brand btn-sm rounded-pill px-4">Browse Groceries</a>
        </div>
    </div>
<?php else: ?>
    <?php if (!empty($wishlistRecipes)): ?>
        <h4 class="fw-bold mb-3">Saved Recipes</h4>
        <div class="row g-3 g-md-4 mb-5">
            <?php foreach ($wishlistRecipes as $wr): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="wishlist-thumb">
                            <img src="<?= htmlspecialchars(get_recipe_image_url($wr['image'] ?? null)) ?>"
                                 alt="<?= htmlspecialchars((string)$wr['title']) ?>"
                                 class="w-100 h-100" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <h6 class="fw-bold mb-1 text-truncate">
                                <a href="recipe_details.php?id=<?= (int)$wr['recipe_id'] ?>" class="text-dark text-decoration-none">
                                    <?= htmlspecialchars((string)$wr['title']) ?>
                                </a>
                            </h6>
                            <div class="text-muted small mb-3">
                                <?= htmlspecialchars((string)($wr['region_tag'] ?: $wr['category_name'] ?: 'Traditional')) ?>
                                • <?= htmlspecialchars((string)($wr['prep_time'] ?? '45 mins')) ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mt-auto">
                                <a href="recipe_details.php?id=<?= (int)$wr['recipe_id'] ?>" class="btn btn-brand btn-sm rounded-pill px-3 fw-semibold">
                                    Open Recipe →
                                </a>
                                <form method="POST" action="wishlist.php" class="m-0">
                                    <input type="hidden" name="action" value="remove_wishlist">
                                    <input type="hidden" name="item_id" value="<?= (int)$wr['wid'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($wishlistProducts)): ?>
        <h4 class="fw-bold mb-3">Saved Groceries</h4>
        <div class="row g-3 g-md-4">
            <?php foreach ($wishlistProducts as $wp): ?>
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card h-100 shadow-sm wishlist-card">
                        <div class="wishlist-thumb">
                            <img src="<?= htmlspecialchars(get_product_image_url($wp['image'] ?? null)) ?>"
                                 alt="<?= htmlspecialchars((string)$wp['name']) ?>"
                                 class="w-100 h-100" style="object-fit: cover;">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <h6 class="fw-bold mb-1 text-truncate">
                                <a href="product_details.php?id=<?= (int)$wp['product_id'] ?>" class="text-dark text-decoration-none">
                                    <?= htmlspecialchars((string)$wp['name']) ?>
                                </a>
                            </h6>
                            <div class="text-success fw-bold small mb-3">৳<?= number_format((float)($wp['price'] ?? 0), 0) ?></div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mt-auto">
                                <a href="product_details.php?id=<?= (int)$wp['product_id'] ?>" class="btn btn-brand btn-sm rounded-pill px-3 fw-semibold">
                                    View Item
                                </a>
                                <form method="POST" action="wishlist.php" class="m-0">
                                    <input type="hidden" name="action" value="remove_wishlist">
                                    <input type="hidden" name="item_id" value="<?= (int)$wp['wid'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Remove</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>