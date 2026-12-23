<?php
require_once __DIR__ . '/admin_header.php';
require_once __DIR__ . '/../includes/media_helper.php';

$msg = '';
$error = '';

// Safely load recipe categories even if `type` column is absent
$hasCategoryTypeCol = false;
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM `categories` LIKE 'type'");
    $hasCategoryTypeCol = (bool)$colStmt->fetch();
} catch (Throwable $e) {
    $hasCategoryTypeCol = false;
}

if ($hasCategoryTypeCol) {
    $recipe_categories = $pdo->query("SELECT * FROM categories WHERE type = 'recipe' ORDER BY name ASC")->fetchAll();
    if (empty($recipe_categories)) {
        $recipe_categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
    }
} else {
    $recipe_categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
}

$all_ingredients = $pdo->query("SELECT * FROM ingredients ORDER BY name ASC")->fetchAll();
$all_products = $pdo->query("SELECT product_id, name, price FROM products ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_recipe') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $base_servings = max(1, (int)($_POST['base_servings'] ?? 4));
        $prep_time = trim($_POST['prep_time'] ?? '30 mins');
        $instructions = trim($_POST['instructions'] ?? '');

        $map_ing_ids = $_POST['map_ingredient_id'] ?? [];
        $map_prod_ids = $_POST['map_product_id'] ?? [];
        $map_qtys = $_POST['map_qty'] ?? [];
        $map_units = $_POST['map_unit'] ?? [];

        if ($category_id <= 0 || $title === '' || $instructions === '') {
            $error = "Please fill in category, title, and cooking instructions.";
        } else {
            try {
                // Upload photo (returns null if no photo selected)
                $image_name = handle_image_upload(
                    $_FILES['recipe_image'] ?? [],
                    __DIR__ . '/../assets/images/recipes',
                    'recipe'
                );

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO recipes (category_id, title, instructions, base_servings, prep_time, image)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$category_id, $title, $instructions, $base_servings, $prep_time, $image_name]);
                $new_recipe_id = (int)$pdo->lastInsertId();

                $riStmt = $pdo->prepare("
                    INSERT INTO recipe_ingredients (recipe_id, ingredient_id, product_id, qty_per_serving, unit)
                    VALUES (?, ?, ?, ?, ?)
                ");
                for ($idx = 0; $idx < count($map_ing_ids); $idx++) {
                    $iid = (int)($map_ing_ids[$idx] ?? 0);
                    $pid = (int)($map_prod_ids[$idx] ?? 0);
                    $qty = (float)($map_qtys[$idx] ?? 0);
                    $unit = trim($map_units[$idx] ?? 'g');

                    if ($iid > 0 && $pid > 0 && $qty > 0 && $unit !== '') {
                        $riStmt->execute([$new_recipe_id, $iid, $pid, $qty, $unit]);
                    }
                }

                $pdo->commit();
                $msg = "Recipe '$title' created successfully!";
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Error saving recipe: " . $e->getMessage();
            }
        }
    }

    if ($action === 'delete_recipe') {
        $rid = (int)($_POST['recipe_id'] ?? 0);
        $pdo->prepare("DELETE FROM recipes WHERE recipe_id = ?")->execute([$rid]);
        $msg = "Recipe deleted.";
    }
}

$recipes = $pdo->query("
    SELECT r.*, c.name AS category_name, c.region_tag,
           (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.recipe_id = r.recipe_id) AS mapped_count
    FROM recipes r
    JOIN categories c ON r.category_id = c.category_id
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<style>
    .adm-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .adm-modern-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .adm-mapping-box {
        border: 1px solid var(--adm-border) !important;
        border-radius: 12px;
        padding: 10px 12px;
        margin-bottom: 10px;
        background-color: var(--adm-bg-surface-alt) !important;
    }

    /* Explicit Bootstrap Table Overrides for Light & Dark Modes */
    .adm-table,
    html[data-theme="light"] .adm-table,
    html[data-theme="dark"] .adm-table {
        --bs-table-bg: var(--adm-bg-surface) !important;
        --bs-table-color: var(--adm-text-primary) !important;
        --bs-table-striped-bg: var(--adm-bg-surface-alt) !important;
        --bs-table-striped-color: var(--adm-text-primary) !important;
        --bs-table-hover-bg: var(--adm-accent-soft) !important;
        --bs-table-hover-color: var(--adm-text-primary) !important;
        --bs-table-border-color: var(--adm-border) !important;
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
    }

    .adm-table thead th,
    html[data-theme="dark"] .adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }

    .adm-table tbody td,
    html[data-theme="dark"] .adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }

    .adm-table tbody tr:hover td,
    html[data-theme="dark"] .adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }

    .adm-recipe-title,
    html[data-theme="dark"] .adm-recipe-title {
        color: var(--adm-text-primary) !important;
        font-weight: 600;
    }

    .adm-recipe-cat,
    html[data-theme="dark"] .adm-recipe-cat {
        color: var(--adm-text-secondary) !important;
        font-size: 0.85rem;
    }

    .adm-thumb-img {
        width: 64px;
        height: 46px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid var(--adm-border);
    }
    .adm-region-pill {
        display: inline-block;
        margin-top: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        background-color: var(--adm-spice-soft);
        color: var(--adm-spice) !important;
    }
    .adm-mapped-badge {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-accent) !important;
        border: 1px solid var(--adm-border);
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 999px;
    }
    .adm-submit-btn {
        background-color: var(--adm-accent) !important;
        border-color: var(--adm-accent) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 12px;
        padding: 10px 16px;
    }
    html[data-theme="dark"] .adm-submit-btn {
        color: #052e16 !important;
    }
    .adm-submit-btn:hover {
        background-color: var(--adm-accent-hover) !important;
        border-color: var(--adm-accent-hover) !important;
    }
</style>

<div class="adm-page-header">
    <div>
        <h2 class="fw-bold mb-1">Manage Recipes &amp; Ingredient Mappings</h2>
        <p class="text-muted small mb-0">Create dishes, set serving sizes, and link ingredients directly to grocery products.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
        <?= count($recipes) ?> Total Recipes
    </span>
</div>

<?php if ($msg !== ''): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card adm-modern-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add New Recipe</h5>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_recipe">

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Recipe Title</label>
                        <input type="text" name="title" class="form-control rounded-3" required placeholder="e.g., Rajshahi Kala Bhuna">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Category</label>
                            <select name="category_id" class="form-select rounded-3" required>
                                <?php foreach ($recipe_categories as $rc): ?>
                                    <option value="<?= (int)$rc['category_id'] ?>">
                                        <?= htmlspecialchars($rc['name']) ?><?= !empty($rc['region_tag']) ? ' (' . htmlspecialchars($rc['region_tag']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Servings</label>
                            <input type="number" name="base_servings" class="form-control rounded-3" value="4" min="1" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Prep Time</label>
                            <input type="text" name="prep_time" class="form-control rounded-3" value="45 mins">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Cooking Instructions</label>
                        <textarea name="instructions" rows="4" class="form-control rounded-3" required placeholder="Step 1...&#10;Step 2..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Recipe Photo (JPG, PNG, WEBP — max 3MB)</label>
                        <input type="file" name="recipe_image" class="form-control rounded-3" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <hr>
                    <h6 class="fw-bold mb-1">Map Ingredients to Grocery Products (Optional)</h6>
                    <p class="small text-muted mb-2">Add up to 3 mapped rows now (you can also map more in SQL/DB).</p>

                    <?php for ($r = 0; $r < 3; $r++): ?>
                        <div class="adm-mapping-box">
                            <div class="row g-2">
                                <div class="col-6">
                                    <select name="map_ingredient_id[]" class="form-select form-select-sm rounded-3">
                                        <option value="0">-- Ingredient --</option>
                                        <?php foreach ($all_ingredients as $ing): ?>
                                            <option value="<?= (int)$ing['ingredient_id'] ?>"><?= htmlspecialchars($ing['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <select name="map_product_id[]" class="form-select form-select-sm rounded-3">
                                        <option value="0">-- Grocery Product --</option>
                                        <?php foreach ($all_products as $pr): ?>
                                            <option value="<?= (int)$pr['product_id'] ?>"><?= htmlspecialchars($pr['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <input type="number" step="0.01" name="map_qty[]" class="form-control form-control-sm rounded-3" placeholder="Qty / serving">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="map_unit[]" class="form-control form-control-sm rounded-3" value="g" placeholder="Unit (g, ml, tbsp)">
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>

                    <button type="submit" class="btn adm-submit-btn w-100 mt-2">Create Recipe</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card adm-modern-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">All Recipes (<?= count($recipes) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle adm-table mb-0">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Title</th>
                                <th>Category / Region</th>
                                <th>Mapped</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recipes as $rec): ?>
                                <tr>
                                    <td style="width: 76px;">
                                        <img src="<?= htmlspecialchars(get_recipe_image_url($rec['image'] ?? null)) ?>"
                                             alt="<?= htmlspecialchars($rec['title']) ?>"
                                             class="adm-thumb-img">
                                    </td>
                                    <td class="adm-recipe-title"><?= htmlspecialchars($rec['title']) ?></td>
                                    <td>
                                        <div class="adm-recipe-cat"><?= htmlspecialchars($rec['category_name']) ?></div>
                                        <?php if (!empty($rec['region_tag'])): ?>
                                            <span class="adm-region-pill"><?= htmlspecialchars($rec['region_tag']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge adm-mapped-badge"><?= (int)$rec['mapped_count'] ?></span></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="/kitchen/recipe_details.php?id=<?= (int)$rec['recipe_id'] ?>" class="btn btn-sm btn-outline-success rounded-pill px-2.5">View</a>
                                            <form method="POST" onsubmit="return confirm('Delete this recipe?');">
                                                <input type="hidden" name="action" value="delete_recipe">
                                                <input type="hidden" name="recipe_id" value="<?= (int)$rec['recipe_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>