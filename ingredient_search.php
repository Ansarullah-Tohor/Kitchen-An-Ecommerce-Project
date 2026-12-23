<?php
require_once __DIR__ . '/config/db.php';

function kitchen_pantry_table_cols(PDO $pdo, string $table): array
{
    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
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

function kitchen_is_supporting_ingredient(string $name): bool
{
    $n = strtolower(trim($name));
    if ($n === '') {
        return false;
    }

    $supportingKeywords = [
        'garlic', 'ginger', 'onion', 'chili', 'chilli', 'pepper',
        'turmeric', 'cumin', 'coriander', 'cardamom', 'cinnamon', 'clove',
        'bay leaf', 'garam masala', 'masala', 'spice', 'salt', 'sugar',
        'oil', 'ghee', 'butter', 'water', 'paste', 'powder', 'sauce',
        'vinegar', 'lemon', 'coriander leaf', 'cilantro', 'mint'
    ];

    foreach ($supportingKeywords as $kw) {
        if (str_contains($n, $kw)) {
            return true;
        }
    }
    return false;
}

$rCols = kitchen_pantry_table_cols($pdo, 'recipes');
$cCols = kitchen_pantry_table_cols($pdo, 'categories');

$rIdCol     = in_array('recipe_id', $rCols, true) ? 'recipe_id' : (in_array('id', $rCols, true) ? 'id' : 'recipe_id');
$rTitleCol  = in_array('title', $rCols, true) ? 'title' : (in_array('name', $rCols, true) ? 'name' : 'title');
$rCatCol    = in_array('category_id', $rCols, true) ? 'category_id' : 'category_id';
$hasRPrep   = in_array('prep_time', $rCols, true);
$hasRServ   = in_array('base_servings', $rCols, true);
$hasRImg    = in_array('image', $rCols, true);

$cIdCol     = in_array('category_id', $cCols, true) ? 'category_id' : (in_array('id', $cCols, true) ? 'id' : 'category_id');
$cNameCol   = in_array('name', $cCols, true) ? 'name' : (in_array('title', $cCols, true) ? 'title' : 'name');
$hasCRegion = in_array('region_tag', $cCols, true);

$prepExpr   = $hasRPrep ? "COALESCE(NULLIF(r.prep_time, ''), '45 mins')" : "'45 mins'";
$servExpr   = $hasRServ ? "COALESCE(r.base_servings, 4)" : "4";
$imgExpr    = $hasRImg ? "r.image" : "NULL";
$regionExpr = $hasCRegion ? "COALESCE(NULLIF(c.region_tag, ''), c.{$cNameCol})" : "c.{$cNameCol}";

function kitchen_match_recipes_by_ingredients(PDO $pdo, array $selectedIds, string $mode, string $rIdCol, string $rTitleCol, string $rCatCol, string $prepExpr, string $servExpr, string $imgExpr, string $cIdCol, string $cNameCol, string $regionExpr): array
{
    $cleanIds = [];
    foreach ($selectedIds as $rawId) {
        $id = (int)$rawId;
        if ($id > 0) {
            $cleanIds[$id] = $id;
        }
    }
    $cleanIds = array_values($cleanIds);
    if (empty($cleanIds)) {
        return [];
    }

    $mode = strtoupper(trim($mode)) === 'ALL' ? 'ALL' : 'ANY';
    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $selectedCount = count($cleanIds);

    // Split selected IDs into Primary (main) vs Supporting (spices/pastes/staples)
    $ingStmt = $pdo->prepare("SELECT ingredient_id, name FROM ingredients WHERE ingredient_id IN ($placeholders)");
    $ingStmt->execute($cleanIds);
    $ingRows = $ingStmt->fetchAll();

    $primaryIds = [];
    foreach ($ingRows as $row) {
        $id = (int)$row['ingredient_id'];
        $name = (string)$row['name'];
        if (!kitchen_is_supporting_ingredient($name)) {
            $primaryIds[] = $id;
        }
    }

    $hasPrimary = !empty($primaryIds);
    $primaryFilterSql = '';
    $primaryParams = [];

    if ($hasPrimary) {
        $pPlaceholders = implode(',', array_fill(0, count($primaryIds), '?'));
        $primaryFilterSql = " AND EXISTS (
            SELECT 1 FROM recipe_ingredients ri_p
            WHERE ri_p.recipe_id = r.{$rIdCol}
              AND ri_p.ingredient_id IN ($pPlaceholders)
        )";
        $primaryParams = $primaryIds;
    }

    if ($mode === 'ALL') {
        if ($hasPrimary) {
            // Require ALL primary ingredients + any supporting ingredients (supporting acts as bonus/ranker)
            $pCount = count($primaryIds);
            $sql = "
                SELECT r.{$rIdCol} AS recipe_id,
                       r.{$rTitleCol} AS title,
                       {$prepExpr} AS prep_time,
                       {$servExpr} AS base_servings,
                       {$imgExpr} AS image,
                       c.{$cNameCol} AS category_name,
                       {$regionExpr} AS region_tag,
                       COUNT(DISTINCT ri.ingredient_id) AS matched_count,
                       (SELECT COUNT(*) FROM recipe_ingredients ri_all WHERE ri_all.recipe_id = r.{$rIdCol}) AS total_ing_count
                FROM recipes r
                JOIN categories c ON r.{$rCatCol} = c.{$cIdCol}
                JOIN recipe_ingredients ri ON r.{$rIdCol} = ri.recipe_id AND ri.ingredient_id IN ($placeholders)
                WHERE r.{$rIdCol} IN (
                    SELECT ri_req.recipe_id
                    FROM recipe_ingredients ri_req
                    WHERE ri_req.ingredient_id IN ($pPlaceholders)
                    GROUP BY ri_req.recipe_id
                    HAVING COUNT(DISTINCT ri_req.ingredient_id) = ?
                )
                GROUP BY r.{$rIdCol}
                ORDER BY matched_count DESC, r.{$rIdCol} DESC
            ";
            $params = array_merge($cleanIds, $primaryIds, [$pCount]);
        } else {
            $sql = "
                SELECT r.{$rIdCol} AS recipe_id,
                       r.{$rTitleCol} AS title,
                       {$prepExpr} AS prep_time,
                       {$servExpr} AS base_servings,
                       {$imgExpr} AS image,
                       c.{$cNameCol} AS category_name,
                       {$regionExpr} AS region_tag,
                       COUNT(DISTINCT ri.ingredient_id) AS matched_count,
                       (SELECT COUNT(*) FROM recipe_ingredients ri_all WHERE ri_all.recipe_id = r.{$rIdCol}) AS total_ing_count
                FROM recipes r
                JOIN categories c ON r.{$rCatCol} = c.{$cIdCol}
                JOIN recipe_ingredients ri ON r.{$rIdCol} = ri.recipe_id
                WHERE ri.ingredient_id IN ($placeholders)
                GROUP BY r.{$rIdCol}
                HAVING COUNT(DISTINCT ri.ingredient_id) = ?
                ORDER BY r.{$rIdCol} DESC
            ";
            $params = array_merge($cleanIds, [$selectedCount]);
        }
    } else {
        // ANY mode: if primary ingredient(s) are chosen, enforce at least one primary match and rank by total matched count
        $sql = "
            SELECT r.{$rIdCol} AS recipe_id,
                   r.{$rTitleCol} AS title,
                   {$prepExpr} AS prep_time,
                   {$servExpr} AS base_servings,
                   {$imgExpr} AS image,
                   c.{$cNameCol} AS category_name,
                   {$regionExpr} AS region_tag,
                   COUNT(DISTINCT ri.ingredient_id) AS matched_count,
                   (SELECT COUNT(*) FROM recipe_ingredients ri_all WHERE ri_all.recipe_id = r.{$rIdCol}) AS total_ing_count
            FROM recipes r
            JOIN categories c ON r.{$rCatCol} = c.{$cIdCol}
            JOIN recipe_ingredients ri ON r.{$rIdCol} = ri.recipe_id
            WHERE ri.ingredient_id IN ($placeholders)
            {$primaryFilterSql}
            GROUP BY r.{$rIdCol}
            ORDER BY matched_count DESC, r.{$rIdCol} DESC
        ";
        $params = array_merge($cleanIds, $primaryParams);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

require_once __DIR__ . '/includes/media_helper.php';

$selected_ids = [];
if (isset($_GET['ing']) && is_array($_GET['ing'])) {
    foreach ($_GET['ing'] as $rawId) {
        $id = (int)$rawId;
        if ($id > 0) {
            $selected_ids[$id] = $id;
        }
    }
}
$selected_ids = array_values($selected_ids);

$match_mode = strtoupper(trim($_GET['mode'] ?? 'ANY'));
if (!in_array($match_mode, ['ANY', 'ALL'], true)) {
    $match_mode = 'ANY';
}

function kitchen_render_pantry_results(array $selectedIds, string $matchMode, array $matchedRecipes): string
{
    ob_start();
    if (empty($selectedIds)) {
        ?>
        <div class="card p-4 p-md-5 text-center rounded-4 shadow-sm">
            <div class="fs-2 mb-2">🧺</div>
            <h5 class="fw-bold mb-1">Select ingredients to toss into your pan</h5>
            <p class="text-muted small mb-0">
                Main ingredients (like Beef, Chicken, Fish) lead the match while spices &amp; pastes refine the ranking.
            </p>
        </div>
        <?php
    } elseif (empty($matchedRecipes)) {
        ?>
        <div class="card p-4 p-md-5 text-center rounded-4 shadow-sm">
            <div class="fs-2 mb-2">🔎</div>
            <h5 class="fw-bold mb-1">No recipes matched your selection</h5>
            <p class="text-muted small mb-3">
                Try switching from <strong>Match ALL</strong> to <strong>Match ANY</strong> or pick fewer ingredients.
            </p>
            <div>
                <button type="button" id="resetFromEmptyBtn" class="btn btn-brand btn-sm rounded-pill px-4">Clear Pan</button>
            </div>
        </div>
        <?php
    } else {
        ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <span class="section-kicker">Matched Dishes</span>
                <h4 class="fw-bold mb-0">
                    <?= count($matchedRecipes) ?> <?= count($matchedRecipes) === 1 ? 'Recipe' : 'Recipes' ?> Found
                </h4>
            </div>
            <span class="badge bg-success-subtle rounded-pill px-3 py-2">
                Mode: <?= htmlspecialchars($matchMode) ?> • Main-First
            </span>
        </div>

        <div class="row g-3 g-md-4">
            <?php foreach ($matchedRecipes as $mr): ?>
                <?php
                $matchedCnt = (int)($mr['matched_count'] ?? 0);
                $totalCnt = max(1, (int)($mr['total_ing_count'] ?? 1));
                $tagLabel = trim((string)($mr['region_tag'] ?? '')) !== '' ? $mr['region_tag'] : $mr['category_name'];
                ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="card h-100 shadow-sm match-recipe-card">
                        <div class="match-recipe-thumb">
                            <a href="recipe_details.php?id=<?= (int)$mr['recipe_id'] ?>">
                                <img src="<?= htmlspecialchars(get_recipe_image_url($mr['image'] ?? null)) ?>"
                                     alt="<?= htmlspecialchars((string)$mr['title']) ?>"
                                     class="w-100 h-100"
                                     style="object-fit: cover;">
                            </a>
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-success-subtle rounded-pill px-2.5 py-1 text-truncate">
                                    <?= $matchedCnt ?> / <?= $totalCnt ?> matched
                                </span>
                                <span class="text-muted small text-truncate"><?= htmlspecialchars((string)$tagLabel) ?></span>
                            </div>

                            <h6 class="fw-bold mb-1 text-truncate">
                                <a href="recipe_details.php?id=<?= (int)$mr['recipe_id'] ?>" class="text-dark text-decoration-none">
                                    <?= htmlspecialchars((string)$mr['title']) ?>
                                </a>
                            </h6>

                            <div class="text-muted small mb-3">
                                ⏱ <?= htmlspecialchars((string)($mr['prep_time'] ?? '45 mins')) ?> • Serves <?= (int)($mr['base_servings'] ?? 4) ?>
                            </div>

                            <a href="recipe_details.php?id=<?= (int)$mr['recipe_id'] ?>" class="btn btn-brand btn-sm rounded-3 py-1.5 mt-auto fw-semibold">
                                View Recipe &amp; Missing Items →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }
    return (string)ob_get_clean();
}

// AJAX Live Match Endpoint (no full-page reload)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ajax_match_recipes'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $matched = kitchen_match_recipes_by_ingredients(
            $pdo,
            $selected_ids,
            $match_mode,
            $rIdCol,
            $rTitleCol,
            $rCatCol,
            $prepExpr,
            $servExpr,
            $imgExpr,
            $cIdCol,
            $cNameCol,
            $regionExpr
        );
        echo json_encode([
            'ok' => true,
            'count' => count($matched),
            'html' => kitchen_render_pantry_results($selected_ids, $match_mode, $matched),
        ]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'count' => 0, 'html' => '']);
    }
    exit;
}

require_once __DIR__ . '/includes/header.php';

$ingredients = $pdo->query("
    SELECT i.*,
           (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.ingredient_id = i.ingredient_id) AS recipe_usage
    FROM ingredients i
    ORDER BY i.name ASC
")->fetchAll();

$matched_recipes = kitchen_match_recipes_by_ingredients(
    $pdo,
    $selected_ids,
    $match_mode,
    $rIdCol,
    $rTitleCol,
    $rCatCol,
    $prepExpr,
    $servExpr,
    $imgExpr,
    $cIdCol,
    $cNameCol,
    $regionExpr
);
?>

<style>
    .pantry-hero {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 22px;
        background-image: linear-gradient(135deg, var(--accent-soft, rgba(22, 163, 74, 0.10)) 0%, var(--bg-surface, #ffffff) 56%, var(--spice-soft, rgba(234, 88, 12, 0.11)) 100%);
    }

    /* Right-Side Mid-Height Sticky Pan Card */
    .right-pan-rail {
        position: sticky;
        top: 120px;
        min-height: calc(100vh - 210px);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sticky-pan-card {
        width: 100%;
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 20px;
        background-color: var(--bg-surface, #ffffff);
        box-shadow: var(--shadow-soft, 0 10px 24px rgba(15, 23, 42, 0.08));
        padding: 20px;
        text-align: center;
        transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .sticky-pan-card .btn-brand,
    html[data-theme="light"] .sticky-pan-card .btn-brand,
    html[data-theme="dark"] .sticky-pan-card .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }
    .sticky-pan-card .btn-brand:hover,
    .sticky-pan-card .btn-brand:focus,
    html[data-theme="light"] .sticky-pan-card .btn-brand:hover,
    html[data-theme="dark"] .sticky-pan-card .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }
    .sticky-pan-card.is-receiving {
        border-color: var(--accent-primary, #16a34a);
        box-shadow: 0 12px 28px rgba(22, 163, 74, 0.20);
    }
    .right-pan-svg {
        width: 96px;
        height: 72px;
        margin: 0 auto 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .right-pan-svg svg {
        width: 96px;
        height: 72px;
        overflow: visible;
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .sticky-pan-card.is-receiving .right-pan-svg svg {
        transform: scale(1.14) rotate(-6deg);
    }
    .pot-count-pill {
        background-color: var(--accent-primary, #16a34a);
        color: #ffffff;
        font-size: 0.76rem;
        font-weight: 700;
        padding: 3px 11px;
        border-radius: 999px;
        display: inline-block;
    }
    html[data-theme="dark"] .pot-count-pill {
        color: #052e16;
    }
    .right-pan-chips {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
        max-height: 112px;
        overflow-y: auto;
        margin: 12px 0;
        padding: 4px;
        scrollbar-width: none;
    }
    .right-pan-chips::-webkit-scrollbar {
        display: none;
    }
    .pot-mini-chip {
        background-color: var(--accent-soft, rgba(22, 163, 74, 0.12));
        color: var(--accent-primary, #16a34a);
        border: 1px solid rgba(22, 163, 74, 0.24);
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 0.72rem;
        font-weight: 600;
        white-space: nowrap;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media (max-width: 991.98px) {
        .right-pan-rail {
            position: static;
            min-height: 0;
            display: block;
        }
    }

    .pantry-panel {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 20px;
        background-color: var(--bg-surface, #ffffff);
        position: relative;
        overflow: visible;
    }

    /* Strictly Contained Ingredient Tile + Hover Full Name Tooltip */
    .ing-tile {
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        min-width: 0;
        padding: 10px 12px;
        border-radius: 14px;
        border: 1px solid var(--border-color, #e2e8e2);
        background-color: var(--bg-surface, #ffffff);
        color: var(--text-primary, #111827);
        cursor: pointer;
        user-select: none;
        transition: all 0.16s ease;
    }
    .ing-tile:hover {
        border-color: var(--accent-secondary, #ea580c);
        transform: translateY(-1px);
        z-index: 20;
    }
    .ing-tile.is-selected {
        border-color: var(--accent-primary, #16a34a) !important;
        background-color: var(--accent-soft, rgba(22, 163, 74, 0.12)) !important;
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.08);
    }
    .ing-tile input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .ing-check-indicator {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        border: 1.5px solid var(--border-color, #cbd5e1);
        background-color: var(--bg-surface-alt, #f1f5f1);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 700;
        flex-shrink: 0;
        color: #ffffff;
        transition: all 0.15s ease;
    }
    .ing-tile.is-selected .ing-check-indicator {
        background-color: var(--accent-primary, #16a34a);
        border-color: var(--accent-primary, #16a34a);
    }
    html[data-theme="dark"] .ing-tile.is-selected .ing-check-indicator {
        color: #052e16;
    }
    .ing-tile-content {
        min-width: 0;
        flex: 1;
        overflow: hidden;
    }
    .ing-tile-name {
        display: block;
        width: 100%;
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.3;
        color: var(--text-primary, #111827);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ing-tile-sub {
        display: block;
        font-size: 0.7rem;
        color: var(--text-secondary, #526071);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    /* Full Name Floating Popover on Hover */
    .ing-hover-name {
        position: absolute;
        left: 50%;
        bottom: calc(100% + 7px);
        transform: translateX(-50%) translateY(4px);
        background-color: #111827;
        color: #ffffff;
        padding: 5px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 600;
        white-space: nowrap;
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.22);
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.15s ease, transform 0.15s ease;
        z-index: 40;
    }
    html[data-theme="dark"] .ing-hover-name {
        background-color: #f8fafc;
        color: #0f172a;
    }
    .ing-tile:hover .ing-hover-name {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }

    /* Flying Ingredient Chip Into Right Pan */
    .fly-to-pot-chip {
        position: fixed;
        z-index: 1200;
        pointer-events: none;
        padding: 6px 12px;
        border-radius: 999px;
        background: linear-gradient(135deg, #16a34a 0%, #ea580c 100%);
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.24);
        transform: translate(-50%, -50%) scale(1);
        opacity: 1;
        transition: left 0.52s cubic-bezier(0.22, 1, 0.36, 1),
                    top 0.52s cubic-bezier(0.22, 1, 0.36, 1),
                    transform 0.52s cubic-bezier(0.22, 1, 0.36, 1),
                    opacity 0.52s ease;
    }

    /* Mode Segmented Buttons */
    .mode-pill-group {
        display: inline-flex;
        padding: 3px;
        border-radius: 999px;
        border: 1px solid var(--border-color, #e2e8e2);
        background-color: var(--bg-surface-alt, #f1f5f1);
    }
    .mode-pill-option {
        position: relative;
        margin: 0;
        cursor: pointer;
    }
    .mode-pill-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .mode-pill-option span {
        display: inline-block;
        padding: 5px 14px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--text-secondary, #526071);
        transition: all 0.15s ease;
    }
    .mode-pill-option input:checked + span {
        background-color: var(--accent-primary, #16a34a);
        color: #ffffff;
    }
    html[data-theme="dark"] .mode-pill-option input:checked + span {
        color: #052e16;
    }

    /* Matched Recipe Cards */
    .match-recipe-card {
        border: 1px solid var(--border-color, #e2e8e2);
        border-radius: 16px;
        overflow: hidden;
        background-color: var(--bg-surface, #ffffff);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .match-recipe-card:hover {
        transform: translateY(-3px);
        border-color: var(--accent-secondary, #ea580c);
        box-shadow: var(--shadow-soft, 0 10px 24px rgba(15, 23, 42, 0.08));
    }
    .match-recipe-thumb {
        height: 150px;
        overflow: hidden;
        background-color: var(--bg-surface-alt, #f1f5f1);
    }
</style>

<!-- Pantry Hero -->
<section class="pantry-hero p-4 p-md-5 shadow-sm mb-4">
    <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">
        🥕 Smart Pantry Matcher
    </span>
    <h2 class="fw-bold mb-1">Find Recipes From Your Ingredients</h2>
    <p class="text-muted small mb-0">
        Tap ingredients on the left—items fly straight into your cooking pan on the right with main-ingredient-first matching.
    </p>
</section>

<!-- Paired Ingredient Card + Right Mid-Height Sticky Pan Card -->
<form method="GET" action="ingredient_search.php" id="pantryMatcherForm" class="mb-4">
    <div class="row g-4 align-items-stretch">
        <div class="col-lg-8">
            <div class="pantry-panel p-4 shadow-sm">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">Choose Available Ingredients</h5>
                        <div class="text-muted small">Select main or supporting items • Hover to see full name</div>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <input type="text"
                               id="ingFilterInput"
                               class="form-control form-control-sm rounded-pill px-3"
                               style="width: 205px;"
                               placeholder="Filter ingredients..."
                               autocomplete="off"
                               data-no-suggest="true">

                        <div class="mode-pill-group" role="group" aria-label="Matching mode">
                            <label class="mode-pill-option">
                                <input type="radio" name="mode" value="ANY" <?= $match_mode === 'ANY' ? 'checked' : '' ?>>
                                <span>Match ANY</span>
                            </label>
                            <label class="mode-pill-option">
                                <input type="radio" name="mode" value="ALL" <?= $match_mode === 'ALL' ? 'checked' : '' ?>>
                                <span>Match ALL</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="row g-2 g-sm-3" id="ingredientsGrid">
                    <?php foreach ($ingredients as $ing): ?>
                        <?php
                        $ingId = (int)$ing['ingredient_id'];
                        $ingName = (string)$ing['name'];
                        $isChecked = in_array($ingId, $selected_ids, true);
                        $usageCount = (int)($ing['recipe_usage'] ?? 0);
                        $isSupporting = kitchen_is_supporting_ingredient($ingName);
                        ?>
                        <div class="col-6 col-sm-4 col-md-3 ing-col" data-name="<?= htmlspecialchars(strtolower($ingName)) ?>">
                            <label class="ing-tile <?= $isChecked ? 'is-selected' : '' ?>"
                                   title="<?= htmlspecialchars($ingName) ?>"
                                   data-ing-name="<?= htmlspecialchars($ingName) ?>">
                                <span class="ing-hover-name"><?= htmlspecialchars($ingName) ?></span>
                                <input type="checkbox"
                                       name="ing[]"
                                       value="<?= $ingId ?>"
                                       class="ing-checkbox"
                                       <?= $isChecked ? 'checked' : '' ?>>
                                <span class="ing-check-indicator"><?= $isChecked ? '✓' : '' ?></span>
                                <span class="ing-tile-content">
                                    <span class="ing-tile-name"><?= htmlspecialchars($ingName) ?></span>
                                    <span class="ing-tile-sub">
                                        <?= $isSupporting ? 'Staple / spice' : ($usageCount > 0 ? $usageCount . ' recipes' : 'Main item') ?>
                                    </span>
                                </span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="right-pan-rail">
                <aside id="cookingPotTarget" class="sticky-pan-card" aria-label="Cooking pan station">
                    <div class="right-pan-svg" aria-hidden="true">
                        <svg viewBox="0 0 156 105" role="img" aria-label="Cooking pan">
                            <defs>
                                <linearGradient id="pantryPanBody" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#ea580c"/>
                                    <stop offset="100%" stop-color="#c2410c"/>
                                </linearGradient>
                                <linearGradient id="pantryPanRim" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#16a34a"/>
                                    <stop offset="100%" stop-color="#22c55e"/>
                                </linearGradient>
                            </defs>
                            <!-- Steam -->
                            <path d="M44 24 Q40 14 45 6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.5"/>
                            <path d="M62 20 Q58 10 63 3" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.72"/>
                            <path d="M80 24 Q76 14 81 6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" opacity="0.5"/>
                            <!-- Pan Handle -->
                            <line x1="104" y1="62" x2="146" y2="44" stroke="#7c2d12" stroke-width="7" stroke-linecap="round"/>
                            <!-- Skillet / Pan Body -->
                            <path d="M18 46 H104 V72 C104 84, 94 92, 82 92 H40 C28 92, 18 84, 18 72 Z" fill="url(#pantryPanBody)"/>
                            <!-- Shine -->
                            <path d="M29 53 V72 C29 77, 32 80, 37 80" fill="none" stroke="#fed7aa" stroke-width="3" stroke-linecap="round" opacity="0.45"/>
                            <!-- Top Rim -->
                            <rect x="14" y="40" width="94" height="8.5" rx="4.25" fill="url(#pantryPanRim)"/>
                        </svg>
                    </div>

                    <h6 class="fw-bold mb-1">Cooking Pan</h6>
                    <span class="pot-count-pill"><span id="selectedCountBadge"><?= count($selected_ids) ?></span> items in pan</span>

                    <div id="potLastItemText" class="text-muted small mt-2">
                        <?= count($selected_ids) > 0 ? count($matched_recipes) . ' recipes matched' : 'Tap ingredients to toss in' ?>
                    </div>

                    <div id="rightPanChips" class="right-pan-chips"></div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit"
                                id="panJumpBtn"
                                class="btn btn-brand btn-sm rounded-pill py-2 fw-semibold"
                                style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
                            See <span id="panMatchNum"><?= count($matched_recipes) ?></span> Matched Recipes ↓
                        </button>
                        <button type="button" id="clearPanBtn" class="btn btn-outline-danger btn-sm rounded-pill py-1.5 fw-semibold">
                            Clear Pan
                        </button>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</form>

<!-- Results Section -->
<div id="matchedRecipesSection">
    <?= kitchen_render_pantry_results($selected_ids, $match_mode, $matched_recipes) ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const formEl = document.getElementById('pantryMatcherForm');
    const tiles = document.querySelectorAll('.ing-tile');
    const badgeEl = document.getElementById('selectedCountBadge');
    const potTarget = document.getElementById('cookingPotTarget');
    const potLastItem = document.getElementById('potLastItemText');
    const rightPanChips = document.getElementById('rightPanChips');
    const panMatchNum = document.getElementById('panMatchNum');
    const clearPanBtn = document.getElementById('clearPanBtn');
    const filterInput = document.getElementById('ingFilterInput');
    const cols = document.querySelectorAll('.ing-col');
    const resultsEl = document.getElementById('matchedRecipesSection');
    const modeInputs = document.querySelectorAll('input[name="mode"]');

    let fetchTimer = null;

    function escapeHtml(val) {
        return String(val || '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function applyIngredientFilter() {
        const term = filterInput ? filterInput.value.trim().toLowerCase() : '';
        cols.forEach(col => {
            const name = col.getAttribute('data-name') || '';
            col.style.display = (!term || name.includes(term)) ? '' : 'none';
        });
    }

    function resetIngredientSearch() {
        if (filterInput && filterInput.value !== '') {
            filterInput.value = '';
        }
        applyIngredientFilter();
    }

    function pulsePot(labelText) {
        if (potLastItem && labelText) {
            potLastItem.textContent = labelText;
        }
        if (!potTarget) return;
        potTarget.classList.remove('is-receiving');
        void potTarget.offsetWidth;
        potTarget.classList.add('is-receiving');
        setTimeout(() => {
            potTarget.classList.remove('is-receiving');
        }, 380);
    }

    function flyIngredientToPot(sourceEl, ingName) {
        if (!sourceEl || !potTarget) {
            pulsePot('Added: ' + ingName);
            return;
        }

        const srcRect = sourceEl.getBoundingClientRect();
        const dstRect = potTarget.getBoundingClientRect();

        const chip = document.createElement('div');
        chip.className = 'fly-to-pot-chip';
        chip.textContent = '🍳 ' + ingName;
        chip.style.left = (srcRect.left + srcRect.width / 2) + 'px';
        chip.style.top = (srcRect.top + srcRect.height / 2) + 'px';
        document.body.appendChild(chip);

        requestAnimationFrame(() => {
            chip.style.left = (dstRect.left + dstRect.width / 2) + 'px';
            chip.style.top = (dstRect.top + 48) + 'px';
            chip.style.transform = 'translate(-50%, -50%) scale(0.55)';
            chip.style.opacity = '0.35';
        });

        setTimeout(() => {
            chip.remove();
            pulsePot('In pan: ' + ingName);
        }, 520);
    }

    function getSelectedState() {
        const ids = [];
        const names = [];
        tiles.forEach(tile => {
            const cb = tile.querySelector('.ing-checkbox');
            if (cb && cb.checked) {
                ids.push(cb.value);
                names.push(tile.getAttribute('data-ing-name') || 'Item');
            }
        });
        let mode = 'ANY';
        modeInputs.forEach(r => {
            if (r.checked) mode = r.value;
        });
        return { ids, names, mode };
    }

    function syncUrlState(ids, mode) {
        const params = new URLSearchParams();
        ids.forEach(id => params.append('ing[]', id));
        if (ids.length > 0 && mode === 'ALL') {
            params.set('mode', 'ALL');
        }
        const qs = params.toString();
        const nextUrl = 'ingredient_search.php' + (qs ? '?' + qs : '');
        try {
            window.history.replaceState({}, '', nextUrl);
        } catch (e) {}
    }

    async function liveUpdateMatches() {
        const { ids, mode } = getSelectedState();
        syncUrlState(ids, mode);

        const params = new URLSearchParams({ ajax_match_recipes: '1', mode });
        ids.forEach(id => params.append('ing[]', id));

        try {
            const res = await fetch('ingredient_search.php?' + params.toString());
            const data = await res.json();
            if (!data || !data.ok) return;

            const matchCount = Number(data.count || 0);
            if (panMatchNum) panMatchNum.textContent = String(matchCount);
            if (potLastItem && ids.length > 0) {
                potLastItem.textContent = matchCount + (matchCount === 1 ? ' recipe matched' : ' recipes matched');
            }
            if (resultsEl && typeof data.html === 'string') {
                resultsEl.innerHTML = data.html;
                bindResetEmptyBtn();
            }
        } catch (e) {
            // Fallback silently; form submit still works
        }
    }

    function scheduleLiveMatch() {
        clearTimeout(fetchTimer);
        fetchTimer = setTimeout(liveUpdateMatches, 140);
    }

    function refreshSelectionUI() {
        let count = 0;
        const selectedNames = [];
        tiles.forEach(tile => {
            const cb = tile.querySelector('.ing-checkbox');
            const indicator = tile.querySelector('.ing-check-indicator');
            const checked = !!(cb && cb.checked);
            if (checked) {
                count++;
                selectedNames.push(tile.getAttribute('data-ing-name') || 'Item');
            }
            tile.classList.toggle('is-selected', checked);
            if (indicator) indicator.textContent = checked ? '✓' : '';
        });

        if (badgeEl) badgeEl.textContent = String(count);
        if (rightPanChips) {
            rightPanChips.innerHTML = selectedNames
                .map(n => `<span class="pot-mini-chip" title="${escapeHtml(n)}">${escapeHtml(n)}</span>`)
                .join('');
        }
        if (count === 0 && potLastItem) {
            potLastItem.textContent = 'Tap ingredients to toss in';
        }
    }

    tiles.forEach(tile => {
        const cb = tile.querySelector('.ing-checkbox');
        if (!cb) return;
        cb.addEventListener('change', () => {
            const ingName = tile.getAttribute('data-ing-name') || 'Ingredient';
            const wasChecked = cb.checked;
            refreshSelectionUI();
            if (wasChecked) {
                resetIngredientSearch();
                flyIngredientToPot(tile, ingName);
            } else {
                pulsePot('Removed: ' + ingName);
            }
            scheduleLiveMatch();
        });
    });

    modeInputs.forEach(radio => {
        radio.addEventListener('change', () => {
            scheduleLiveMatch();
        });
    });

    function clearAllSelections() {
        tiles.forEach(tile => {
            const cb = tile.querySelector('.ing-checkbox');
            if (cb) cb.checked = false;
        });
        resetIngredientSearch();
        refreshSelectionUI();
        pulsePot('Pan cleared');
        liveUpdateMatches();
    }

    if (clearPanBtn) {
        clearPanBtn.addEventListener('click', clearAllSelections);
    }

    function bindResetEmptyBtn() {
        const resetEmpty = document.getElementById('resetFromEmptyBtn');
        if (resetEmpty) {
            resetEmpty.addEventListener('click', clearAllSelections);
        }
    }

    if (formEl) {
        formEl.addEventListener('submit', (e) => {
            e.preventDefault();
            liveUpdateMatches().then(() => {
                if (resultsEl) {
                    resultsEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    }

    if (filterInput) {
        filterInput.addEventListener('input', applyIngredientFilter);
    }

    bindResetEmptyBtn();
    refreshSelectionUI();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>