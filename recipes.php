<?php
require_once __DIR__ . '/config/db.php';

function kitchen_get_table_cols(PDO $pdo, string $table): array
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

$rCols = kitchen_get_table_cols($pdo, 'recipes');
$cCols = kitchen_get_table_cols($pdo, 'categories');

$rIdCol    = in_array('recipe_id', $rCols, true) ? 'recipe_id' : (in_array('id', $rCols, true) ? 'id' : 'recipe_id');
$rTitleCol = in_array('title', $rCols, true) ? 'title' : (in_array('name', $rCols, true) ? 'name' : 'title');
$rCatCol   = in_array('category_id', $rCols, true) ? 'category_id' : 'category_id';
$hasRDesc  = in_array('description', $rCols, true);
$hasRPrep  = in_array('prep_time', $rCols, true);
$hasRServ  = in_array('base_servings', $rCols, true);
$hasRImg   = in_array('image', $rCols, true);

$cIdCol     = in_array('category_id', $cCols, true) ? 'category_id' : (in_array('id', $cCols, true) ? 'id' : 'category_id');
$cNameCol   = in_array('name', $cCols, true) ? 'name' : (in_array('title', $cCols, true) ? 'title' : 'name');
$hasCRegion = in_array('region_tag', $cCols, true);

$regionExpr = $hasCRegion ? "COALESCE(NULLIF(c.region_tag, ''), c.{$cNameCol})" : "c.{$cNameCol}";
$descExpr   = $hasRDesc ? "COALESCE(r.description, '')" : "''";
$prepExpr   = $hasRPrep ? "COALESCE(NULLIF(r.prep_time, ''), '45 mins')" : "'45 mins'";
$servExpr   = $hasRServ ? "COALESCE(r.base_servings, 4)" : "4";
$imgExpr    = $hasRImg ? "r.image" : "NULL";

$search = trim($_GET['q'] ?? '');
$region = trim($_GET['region'] ?? '');
$sort   = trim($_GET['sort'] ?? 'newest');

// AJAX Live Search Suggestions for Recipes
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['ajax_recipe_suggest'])) {
    header('Content-Type: application/json; charset=utf-8');
    $term = trim($_GET['q'] ?? '');
    $filterRegion = trim($_GET['region'] ?? '');
    $filterSort = trim($_GET['sort'] ?? 'newest');

    if ($term === '') {
        echo json_encode(['suggestions' => []]);
        exit;
    }

    try {
        $sql = "SELECT r.{$rIdCol} AS recipe_id,
                       r.{$rTitleCol} AS title,
                       {$prepExpr} AS prep_time,
                       {$servExpr} AS base_servings,
                       c.{$cNameCol} AS category_name,
                       {$regionExpr} AS tag_label,
                       (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.recipe_id = r.{$rIdCol}) AS ing_count
                FROM recipes r
                JOIN categories c ON r.{$rCatCol} = c.{$cIdCol}
                WHERE (r.{$rTitleCol} LIKE ? OR {$descExpr} LIKE ? OR c.{$cNameCol} LIKE ? OR {$regionExpr} LIKE ?)";
        $like = '%' . $term . '%';
        $params = [$like, $like, $like, $like];

        if ($filterRegion !== '') {
            $sql .= " AND ({$regionExpr} LIKE ? OR c.{$cNameCol} LIKE ? OR r.{$rTitleCol} LIKE ?)";
            $regLike = '%' . $filterRegion . '%';
            $params[] = $regLike;
            $params[] = $regLike;
            $params[] = $regLike;
        }

        switch ($filterSort) {
            case 'ingredients':
                $sql .= " ORDER BY ing_count DESC, r.{$rTitleCol} ASC";
                break;
            case 'title':
                $sql .= " ORDER BY r.{$rTitleCol} ASC";
                break;
            default:
                $sql .= " ORDER BY r.{$rTitleCol} ASC, r.{$rIdCol} DESC";
                break;
        }

        $sql .= " LIMIT 6";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $suggestions = [];
        foreach ($rows as $row) {
            $rid = (int)$row['recipe_id'];
            $suggestions[] = [
                'recipe_id'     => $rid,
                'title'         => (string)$row['title'],
                'tag_label'     => (string)$row['tag_label'],
                'category_name' => (string)$row['category_name'],
                'prep_time'     => (string)$row['prep_time'],
                'ing_count'     => (int)$row['ing_count'],
                'url'           => 'recipe_details.php?id=' . $rid,
            ];
        }

        echo json_encode(['suggestions' => $suggestions]);
    } catch (Throwable $e) {
        echo json_encode(['suggestions' => []]);
    }
    exit;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media_helper.php';

$divisions = ['Dhaka', 'Chattogram', 'Rajshahi', 'Khulna', 'Sylhet', 'Barishal', 'Rangpur', 'Mymensingh'];

$sql = "SELECT r.{$rIdCol} AS recipe_id,
               r.{$rTitleCol} AS title,
               {$descExpr} AS description,
               {$prepExpr} AS prep_time,
               {$servExpr} AS base_servings,
               {$imgExpr} AS image,
               c.{$cNameCol} AS category_name,
               {$regionExpr} AS region_tag,
               (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.recipe_id = r.{$rIdCol}) AS ing_count
        FROM recipes r
        JOIN categories c ON r.{$rCatCol} = c.{$cIdCol}
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (r.{$rTitleCol} LIKE ? OR {$descExpr} LIKE ? OR c.{$cNameCol} LIKE ? OR {$regionExpr} LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($region !== '') {
    $sql .= " AND ({$regionExpr} LIKE ? OR c.{$cNameCol} LIKE ? OR r.{$rTitleCol} LIKE ?)";
    $regLike = '%' . $region . '%';
    $params[] = $regLike;
    $params[] = $regLike;
    $params[] = $regLike;
}

switch ($sort) {
    case 'ingredients':
        $sql .= " ORDER BY ing_count DESC, r.{$rIdCol} DESC";
        break;
    case 'title':
        $sql .= " ORDER BY r.{$rTitleCol} ASC";
        break;
    default:
        $sort = 'newest';
        $sql .= " ORDER BY r.{$rIdCol} DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recipes = $stmt->fetchAll();

function kitchen_recipes_url(array $overrides = []): string
{
    global $search, $region, $sort;
    $query = [
        'q'      => $overrides['q'] ?? $search,
        'region' => $overrides['region'] ?? $region,
        'sort'   => $overrides['sort'] ?? $sort,
    ];
    $clean = array_filter($query, static function ($v, $k) {
        if ($v === '' || $v === null) {
            return false;
        }
        if ($k === 'sort' && $v === 'newest') {
            return false;
        }
        return true;
    }, ARRAY_FILTER_USE_BOTH);

    return 'recipes.php' . (!empty($clean) ? '?' . http_build_query($clean) : '');
}
?>

<style>
    :root,
    html[data-theme="light"] {
        --rec-hero-bg: linear-gradient(135deg, #f2fbf5 0%, #ffffff 55%, #fff7ed 100%);
        --rec-hero-border: #dce6dc;
        --rec-surface: #ffffff;
        --rec-surface-alt: #f3f7f4;
        --rec-text: #0f172a;
        --rec-text-muted: #475569;
    }

    html[data-theme="dark"] {
        --rec-hero-bg: linear-gradient(135deg, #10201a 0%, #131b2b 55%, #231811 100%);
        --rec-hero-border: #263349;
        --rec-surface: #131b2b;
        --rec-surface-alt: #1b2538;
        --rec-text: #f8fafc;
        --rec-text-muted: #cbd5e1;
    }

    .recipes-hero,
    html[data-theme="dark"] .recipes-hero {
        border: 1px solid var(--rec-hero-border) !important;
        border-radius: 22px;
        background: var(--rec-hero-bg) !important;
        color: var(--rec-text) !important;
        position: relative;
        z-index: 25;
        overflow: visible;
    }

    .recipes-hero .text-muted,
    html[data-theme="dark"] .recipes-hero .text-muted {
        color: var(--rec-text-muted) !important;
    }

    html[data-theme="dark"] .recipes-hero .badge.bg-success-subtle {
        background-color: rgba(74, 222, 128, 0.16) !important;
        color: #4ade80 !important;
        border: 1px solid rgba(74, 222, 128, 0.32) !important;
    }

    html[data-theme="dark"] .recipes-hero .form-control,
    html[data-theme="dark"] .recipes-hero .form-select {
        background-color: var(--rec-surface-alt) !important;
        border-color: #2d3c56 !important;
        color: var(--rec-text) !important;
    }

    html[data-theme="dark"] .recipes-hero .form-control::placeholder {
        color: #94a3b8 !important;
    }

    .recipes-hero .btn-brand,
    html[data-theme="light"] .recipes-hero .btn-brand,
    html[data-theme="dark"] .recipes-hero .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .recipes-hero .btn-brand:hover,
    .recipes-hero .btn-brand:focus,
    html[data-theme="light"] .recipes-hero .btn-brand:hover,
    html[data-theme="light"] .recipes-hero .btn-brand:focus,
    html[data-theme="dark"] .recipes-hero .btn-brand:hover,
    html[data-theme="dark"] .recipes-hero .btn-brand:focus {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }

    html[data-theme="dark"] .recipes-hero .btn-brand {
        background-color: #4ade80 !important;
        border-color: #4ade80 !important;
        color: #052e16 !important;
        font-weight: 700 !important;
    }

    html[data-theme="dark"] .recipes-hero .btn-brand:hover,
    html[data-theme="dark"] .recipes-hero .btn-brand:focus {
        background-color: #86efac !important;
        border-color: #86efac !important;
        color: #052e16 !important;
    }

    html[data-theme="dark"] .recipe-card-modern .text-dark,
    html[data-theme="dark"] .text-dark {
        color: var(--rec-text) !important;
    }

    .recipe-suggest-wrap {
        position: relative;
    }
    .recipe-suggest-list {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        min-width: 100%;
        width: max-content;
        max-width: min(92vw, 460px);
        background-color: var(--rec-surface);
        border: 1px solid var(--rec-hero-border);
        border-radius: 14px;
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.24);
        z-index: 1065;
        display: none;
        overflow: hidden;
    }
    .recipe-suggest-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        padding: 9px 14px;
        text-decoration: none;
        color: var(--rec-text);
        border-bottom: 1px solid var(--rec-hero-border);
        font-size: 0.84rem;
        transition: background-color 0.14s ease;
    }
    .recipe-suggest-item:last-child {
        border-bottom: 0;
    }
    .recipe-suggest-item:hover,
    .recipe-suggest-item.is-active {
        background-color: var(--accent-soft, rgba(22, 163, 74, 0.14));
    }
    .recipe-suggest-badge {
        white-space: nowrap !important;
        flex-shrink: 0 !important;
    }
    .region-pill {
        border: 1px solid var(--rec-hero-border);
        background-color: var(--rec-surface);
        color: var(--rec-text);
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.16s ease;
    }
    .region-pill:hover,
    .region-pill.active {
        border-color: #16a34a;
        background-color: #16a34a;
        color: #ffffff;
    }
    html[data-theme="dark"] .region-pill:hover,
    html[data-theme="dark"] .region-pill.active {
        border-color: #4ade80;
        background-color: #4ade80;
        color: #052e16;
    }
    .recipe-card-modern {
        border: 1px solid var(--rec-hero-border);
        border-radius: 16px;
        overflow: hidden;
        background-color: var(--rec-surface);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .recipe-card-modern:hover {
        transform: translateY(-3px);
        border-color: var(--accent-secondary, #ea580c);
        box-shadow: var(--shadow-soft, 0 10px 24px rgba(15, 23, 42, 0.14));
    }
    .recipe-card-media {
        height: 154px;
        overflow: hidden;
        position: relative;
        background-color: var(--rec-surface-alt);
    }
    .recipe-card-media img {
        transition: transform 0.3s ease;
    }
    .recipe-card-modern:hover .recipe-card-media img {
        transform: scale(1.04);
    }
    .recipe-pill-tag {
        background-color: var(--spice-soft, rgba(234, 88, 12, 0.14)) !important;
        color: var(--accent-secondary, #fb923c) !important;
        border: 1px solid rgba(234, 88, 12, 0.28);
        font-size: 0.72rem;
        font-weight: 600;
    }
    html[data-theme="light"] .recipe-pill-tag {
        color: #c2410c !important;
    }
    .recipe-meta-chip {
        background-color: var(--rec-surface-alt);
        color: var(--rec-text-muted);
        border: 1px solid var(--rec-hero-border);
        border-radius: 999px;
        padding: 2px 9px;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .recipe-open-btn {
        background-color: var(--accent-soft, rgba(22, 163, 74, 0.14)) !important;
        color: var(--accent-primary, #4ade80) !important;
        border: 1px solid rgba(74, 222, 128, 0.30) !important;
        font-size: 0.8rem;
        font-weight: 600;
        transition: all 0.16s ease;
    }
    html[data-theme="light"] .recipe-open-btn {
        color: #15803d !important;
        border-color: rgba(22, 163, 74, 0.28) !important;
    }
    .recipe-open-btn:hover {
        background-color: var(--accent-primary, #16a34a) !important;
        color: #ffffff !important;
        border-color: var(--accent-primary, #16a34a) !important;
    }
    html[data-theme="dark"] .recipe-open-btn:hover {
        color: #052e16 !important;
    }
</style>

<!-- Header & Search Bar -->
<section class="recipes-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-6">
            <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-2">
                🍲 Regional Cookbook
            </span>
            <h2 class="fw-bold mb-1">Explore Bangladeshi Recipes</h2>
            <p class="text-muted small mb-0">
                Browse traditional curries, bhuna, biriyani, and everyday home dishes with ingredient &amp; budget views.
            </p>
        </div>

        <div class="col-lg-6">
            <form method="GET" action="recipes.php" class="row g-2" autocomplete="off">
                <input type="hidden" name="region" id="recipeSuggestRegion" value="<?= htmlspecialchars($region) ?>">
                <div class="col-sm-7">
                    <div class="recipe-suggest-wrap">
                        <input type="text"
                               name="q"
                               id="recipeSuggestInput"
                               class="form-control rounded-pill px-3"
                               placeholder="Search dish, spice, or region..."
                               value="<?= htmlspecialchars($search) ?>"
                               data-no-suggest="true">
                        <div id="recipeSuggestList" class="recipe-suggest-list"></div>
                    </div>
                </div>
                <div class="col-sm-5 d-flex gap-2">
                    <select name="sort" id="recipeSuggestSort" class="form-select rounded-pill" aria-label="Sort recipes">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="ingredients" <?= $sort === 'ingredients' ? 'selected' : '' ?>>Most Items</option>
                        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>A – Z</option>
                    </select>
                    <button type="submit" class="btn rounded-pill px-3 fw-bold flex-shrink-0" style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
                    Go
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Division Filter Pills -->
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="<?= htmlspecialchars(kitchen_recipes_url(['region' => ''])) ?>"
       class="region-pill <?= $region === '' ? 'active' : '' ?>">
        All Divisions
    </a>
    <?php foreach ($divisions as $div): ?>
        <?php $isRegActive = (strcasecmp($region, $div) === 0); ?>
        <a href="<?= htmlspecialchars(kitchen_recipes_url(['region' => $div])) ?>"
           class="region-pill <?= $isRegActive ? 'active' : '' ?>">
            <?= htmlspecialchars($div) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Results Summary Strip -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 small">
    <div class="text-muted">
        Showing <strong class="text-dark"><?= count($recipes) ?></strong>
        <?= count($recipes) === 1 ? 'recipe' : 'recipes' ?>
        <?php if ($region !== ''): ?>
            in <span class="badge recipe-pill-tag rounded-pill ms-1"><?= htmlspecialchars($region) ?></span>
        <?php endif; ?>
        <?php if ($search !== ''): ?>
            for <strong class="text-dark">"<?= htmlspecialchars($search) ?>"</strong>
        <?php endif; ?>
    </div>

    <?php if ($region !== '' || $search !== '' || $sort !== 'newest'): ?>
        <a href="recipes.php" class="text-decoration-none fw-semibold text-success">
            Clear filters ↺
        </a>
    <?php endif; ?>
</div>

<?php if (empty($recipes)): ?>
    <div class="card p-5 text-center rounded-4 shadow-sm">
        <div class="fs-2 mb-2">🍽️</div>
        <h5 class="fw-bold mb-1">No matching recipes found</h5>
        <p class="text-muted small mb-3">Try a different keyword, switch divisions, or match ingredients from your pantry.</p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <a href="recipes.php" class="btn btn-brand btn-sm rounded-pill px-4">Reset Filters</a>
            <a href="ingredient_search.php" class="btn btn-outline-success btn-sm rounded-pill px-4">Pantry Matcher</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 g-md-4">
        <?php foreach ($recipes as $r): ?>
            <?php
            $tagLabel = trim((string)($r['region_tag'] ?? '')) !== ''
                ? $r['region_tag']
                : $r['category_name'];
            $descText = trim((string)($r['description'] ?? ''));
            ?>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm recipe-card-modern">
                    <div class="recipe-card-media">
                        <a href="recipe_details.php?id=<?= (int)$r['recipe_id'] ?>">
                            <img src="<?= htmlspecialchars(get_recipe_image_url($r['image'] ?? null)) ?>"
                                 alt="<?= htmlspecialchars($r['title']) ?>"
                                 class="w-100 h-100"
                                 style="object-fit: cover;">
                        </a>
                    </div>

                    <div class="card-body p-3 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <span class="badge recipe-pill-tag rounded-pill px-2.5 py-1 text-truncate">
                                <?= htmlspecialchars($tagLabel) ?>
                            </span>
                            <span class="text-muted flex-shrink-0" style="font-size: 0.74rem;">
                                ⏱ <?= htmlspecialchars($r['prep_time'] ?? '45 mins') ?>
                            </span>
                        </div>

                        <h6 class="fw-bold mb-1 text-truncate">
                            <a href="recipe_details.php?id=<?= (int)$r['recipe_id'] ?>" class="text-dark text-decoration-none">
                                <?= htmlspecialchars($r['title']) ?>
                            </a>
                        </h6>

                        <?php if ($descText !== ''): ?>
                            <p class="text-muted mb-2" style="font-size: 0.78rem; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($descText) ?>
                            </p>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-1.5 mb-3">
                            <span class="recipe-meta-chip"><?= (int)$r['ing_count'] ?> ingredients</span>
                            <span class="recipe-meta-chip">Serves <?= (int)($r['base_servings'] ?? 4) ?></span>
                        </div>

                        <a href="recipe_details.php?id=<?= (int)$r['recipe_id'] ?>" class="btn recipe-open-btn rounded-3 py-1.5 mt-auto">
                            View Recipe &amp; Budget →
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const suggestInput = document.getElementById('recipeSuggestInput');
    const suggestList = document.getElementById('recipeSuggestList');
    const suggestRegion = document.getElementById('recipeSuggestRegion');
    const suggestSort = document.getElementById('recipeSuggestSort');

    if (!suggestInput || !suggestList) return;

    let timer = null;
    let activeIdx = -1;
    let items = [];

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    function hideList() {
        suggestList.style.display = 'none';
        suggestList.innerHTML = '';
        activeIdx = -1;
        items = [];
    }

    function updateActive() {
        const els = suggestList.querySelectorAll('.recipe-suggest-item');
        els.forEach((el, i) => el.classList.toggle('is-active', i === activeIdx));
    }

    suggestInput.addEventListener('input', () => {
        clearTimeout(timer);
        const q = suggestInput.value.trim();
        if (q.length < 1) {
            hideList();
            return;
        }

        timer = setTimeout(async () => {
            const params = new URLSearchParams({
                ajax_recipe_suggest: '1',
                q: q,
                region: suggestRegion ? suggestRegion.value : '',
                sort: suggestSort ? suggestSort.value : 'newest'
            });

            try {
                const res = await fetch('recipes.php?' + params.toString());
                const rawText = await res.text();
                const jsonStart = rawText.indexOf('{');
                const cleanJson = jsonStart >= 0 ? rawText.slice(jsonStart) : '{}';
                const data = JSON.parse(cleanJson);
                items = Array.isArray(data.suggestions) ? data.suggestions : [];
                activeIdx = -1;

                if (!items.length) {
                    suggestList.innerHTML = '<div class="px-3 py-2 small text-muted">No matching recipes</div>';
                    suggestList.style.display = 'block';
                    return;
                }

                suggestList.innerHTML = items.map((item, idx) => `
                    <a href="${esc(item.url)}" class="recipe-suggest-item" data-idx="${idx}">
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">${esc(item.title)}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                ${esc(item.category_name)} • ${esc(String(item.ing_count))} items • ${esc(item.prep_time)}
                            </div>
                        </div>
                        <span class="badge recipe-pill-tag recipe-suggest-badge rounded-pill px-2.5 py-1">${esc(item.tag_label)}</span>
                    </a>
                `).join('');
                suggestList.style.display = 'block';
            } catch (e) {
                hideList();
            }
        }, 160);
    });

    suggestInput.addEventListener('keydown', (e) => {
        if (suggestList.style.display !== 'block' || !items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIdx = (activeIdx + 1) % items.length;
            updateActive();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIdx = (activeIdx - 1 + items.length) % items.length;
            updateActive();
        } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
            e.preventDefault();
            window.location.href = items[activeIdx].url;
        } else if (e.key === 'Escape') {
            hideList();
        }
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.recipe-suggest-wrap')) {
            hideList();
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>