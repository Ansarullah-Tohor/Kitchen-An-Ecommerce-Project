<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/media_helper.php';

$featured_recipes = $pdo->query("
    SELECT r.*, c.name AS category_name, c.region_tag,
           (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.recipe_id = r.recipe_id) AS ing_count
    FROM recipes r
    JOIN categories c ON r.category_id = c.category_id
    ORDER BY r.recipe_id DESC
    LIMIT 6
")->fetchAll();

$featured_products = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.product_id DESC
    LIMIT 8
")->fetchAll();

$divisions = [
    ['name' => 'Dhaka', 'icon' => '🏰'],
    ['name' => 'Chattogram', 'icon' => '🌊'],
    ['name' => 'Rajshahi', 'icon' => '🥭'],
    ['name' => 'Khulna', 'icon' => '🦐'],
    ['name' => 'Sylhet', 'icon' => '🍃'],
    ['name' => 'Barishal', 'icon' => '🐟'],
    ['name' => 'Rangpur', 'icon' => '🌾'],
    ['name' => 'Mymensingh', 'icon' => '🍯'],
];
?>

<style>
    /* Theme-aware tokens for Storefront Home */
    :root,
    html[data-theme="light"] {
        --home-hero-bg: linear-gradient(135deg, #f2fbf5 0%, #ffffff 55%, #fff7ed 100%);
        --home-showcase-bg: rgba(255, 255, 255, 0.88);
        --home-surface: #ffffff;
        --home-surface-alt: #f3f7f4;
        --home-text: #0f172a;
        --home-text-muted: #475569;
        --home-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --home-hero-bg: linear-gradient(135deg, #0f1c18 0%, #131b2b 55%, #231710 100%);
        --home-showcase-bg: rgba(19, 27, 43, 0.88);
        --home-surface: #131b2b;
        --home-surface-alt: #1b2538;
        --home-text: #f8fafc;
        --home-text-muted: #cbd5e1;
        --home-border: #263349;
    }

    /* Hero Section */
    .home-hero {
        position: relative;
        overflow: hidden;
        background: var(--home-hero-bg) !important;
        border: 1px solid var(--home-border) !important;
        border-radius: 24px;
        color: var(--home-text) !important;
    }

    .home-hero .text-muted,
    html[data-theme="dark"] .home-hero .text-muted {
        color: var(--home-text-muted) !important;
    }

    .home-hero .btn-brand,
    html[data-theme="light"] .home-hero .btn-brand,
    html[data-theme="dark"] .home-hero .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .home-hero .btn-brand:hover,
    .home-hero .btn-brand:focus,
    html[data-theme="light"] .home-hero .btn-brand:hover,
    html[data-theme="light"] .home-hero .btn-brand:focus,
    html[data-theme="dark"] .home-hero .btn-brand:hover,
    html[data-theme="dark"] .home-hero .btn-brand:focus {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }

    .home-hero .btn-light,
    html[data-theme="dark"] .home-hero .btn-light {
        background-color: var(--home-surface) !important;
        color: var(--home-text) !important;
        border-color: var(--home-border) !important;
    }

    /* Contained Floating Grocery Showcase */
    .hero-showcase-box {
        background: var(--home-showcase-bg) !important;
        border: 1px solid var(--home-border) !important;
        border-radius: 20px;
        padding: 20px;
        overflow: hidden;
    }

    .hero-showcase-box .text-muted,
    html[data-theme="dark"] .hero-showcase-box .text-muted {
        color: var(--home-text-muted) !important;
    }

    .float-pill-list {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: center;
    }

    .float-grocery,
    html[data-theme="dark"] .float-grocery {
        max-width: 100%;
        background: var(--home-surface) !important;
        border: 1px solid var(--home-border) !important;
        border-radius: 14px;
        padding: 10px 14px;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--home-text) !important;
        animation: gentleFloat 6.5s ease-in-out infinite;
    }

    .float-grocery:nth-child(2n) {
        animation-delay: 1.4s;
    }
    .float-grocery:nth-child(3n) {
        animation-delay: 2.8s;
    }

    @keyframes gentleFloat {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-6px); }
    }

    /* Grocery Strip + Left/Right Arrows */
    .grocery-strip-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .grocery-marquee {
        flex: 1 1 auto;
        min-width: 0;
        overflow-x: auto;
        overflow-y: hidden;
        scrollbar-width: none;
        padding: 6px 2px;
    }

    .grocery-marquee::-webkit-scrollbar {
        display: none;
    }

    .grocery-track {
        display: flex;
        gap: 14px;
        width: max-content;
    }

    .strip-arrow-btn,
    html[data-theme="dark"] .strip-arrow-btn {
        flex-shrink: 0;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: 1px solid var(--home-border) !important;
        background: var(--home-surface) !important;
        color: var(--home-text) !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.10);
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .strip-arrow-btn:hover {
        border-color: var(--accent-primary, #16a34a) !important;
        background: var(--accent-primary, #16a34a) !important;
        color: #ffffff !important;
    }

    html[data-theme="dark"] .strip-arrow-btn:hover {
        color: #052e16 !important;
    }

    .marquee-card,
    html[data-theme="dark"] .marquee-card {
        width: 215px;
        max-width: 100%;
        flex-shrink: 0;
        border: 1px solid var(--home-border) !important;
        border-radius: 14px;
        background: var(--home-surface) !important;
        padding: 11px;
        display: flex;
        align-items: center;
        gap: 11px;
        text-decoration: none;
        color: var(--home-text) !important;
        overflow: hidden;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }

    .marquee-card > div {
        min-width: 0;
        flex: 1;
    }

    .marquee-card:hover {
        transform: translateY(-2px);
        border-color: var(--accent-primary, #16a34a) !important;
    }

    .marquee-card .marquee-title,
    html[data-theme="dark"] .marquee-card .marquee-title {
        color: var(--home-text) !important;
    }

    .marquee-card .text-muted,
    html[data-theme="dark"] .marquee-card .text-muted {
        color: var(--home-text-muted) !important;
    }

    .marquee-card img {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        object-fit: cover;
        flex-shrink: 0;
        border: 1px solid var(--home-border);
    }

    /* Division Cards */
    .division-card,
    html[data-theme="dark"] .division-card {
        border: 1px solid var(--home-border) !important;
        border-radius: 14px;
        background: var(--home-surface) !important;
        padding: 14px 8px;
        text-align: center;
        text-decoration: none;
        color: var(--home-text) !important;
        display: block;
        overflow: hidden;
        transition: all 0.18s ease;
    }

    .division-card:hover,
    html[data-theme="dark"] .division-card:hover {
        border-color: var(--accent-primary, #16a34a) !important;
        background: var(--home-surface-alt) !important;
        color: var(--accent-primary, #16a34a) !important;
        transform: translateY(-2px);
    }

    /* Compact & Fresh Recipe Cards */
    .recipe-compact-card,
    html[data-theme="dark"] .recipe-compact-card {
        border: 1px solid var(--home-border) !important;
        border-radius: 15px;
        overflow: hidden;
        background-color: var(--home-surface) !important;
        color: var(--home-text) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .recipe-compact-card:hover {
        transform: translateY(-3px);
        border-color: var(--accent-secondary, #ea580c) !important;
        box-shadow: 0 10px 22px rgba(24, 32, 44, 0.12) !important;
    }

    .recipe-thumb-wrap {
        height: 148px;
        overflow: hidden;
        position: relative;
        background-color: var(--home-surface-alt) !important;
    }

    .recipe-compact-card img {
        transition: transform 0.3s ease;
    }

    .recipe-compact-card:hover img {
        transform: scale(1.04);
    }

    .recipe-title-link,
    html[data-theme="dark"] .recipe-title-link {
        color: var(--home-text) !important;
    }

    .recipe-title-link:hover {
        color: var(--accent-primary, #16a34a) !important;
    }

    .recipe-compact-card .text-muted,
    html[data-theme="dark"] .recipe-compact-card .text-muted {
        color: var(--home-text-muted) !important;
    }

    .recipe-region-tag {
        background-color: var(--spice-soft, rgba(234, 88, 12, 0.14)) !important;
        color: var(--accent-secondary, #fb923c) !important;
        border: 1px solid rgba(234, 88, 12, 0.28);
        font-size: 0.72rem;
        font-weight: 600;
    }

    html[data-theme="light"] .recipe-region-tag {
        color: #c2410c !important;
    }

    .recipe-action-btn {
        background-color: var(--accent-soft, rgba(22, 163, 74, 0.14)) !important;
        color: var(--accent-primary, #4ade80) !important;
        border: 1px solid rgba(74, 222, 128, 0.30) !important;
        font-size: 0.8rem;
        font-weight: 600;
        transition: all 0.16s ease;
    }

    html[data-theme="light"] .recipe-action-btn {
        color: #15803d !important;
        border-color: rgba(22, 163, 74, 0.28) !important;
    }

    .recipe-action-btn:hover {
        background-color: var(--accent-primary, #16a34a) !important;
        color: #ffffff !important;
        border-color: var(--accent-primary, #16a34a) !important;
    }

    html[data-theme="dark"] .recipe-action-btn:hover {
        color: #052e16 !important;
    }

    /* Modern Pantry Matcher Banner with Graphic & Color */
    .pantry-cta-banner {
        position: relative;
        overflow: hidden;
        border-radius: 24px;
        border: 1px solid rgba(251, 146, 60, 0.32);
        background:
            radial-gradient(circle at 88% 18%, rgba(250, 204, 21, 0.24) 0%, transparent 42%),
            radial-gradient(circle at 12% 85%, rgba(234, 88, 12, 0.34) 0%, transparent 48%),
            linear-gradient(125deg, #15803d 0%, #16a34a 45%, #ea580c 100%);
        color: #ffffff !important;
    }

    .pantry-cta-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 600;
        background: rgba(15, 23, 42, 0.26);
        border: 1px solid rgba(255, 255, 255, 0.28);
        backdrop-filter: blur(6px);
        color: #ffffff !important;
    }

    .pantry-cta-graphic {
        background: rgba(15, 23, 42, 0.22);
        border: 1px solid rgba(255, 255, 255, 0.26);
        border-radius: 20px;
        padding: 14px;
        backdrop-filter: blur(8px);
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22);
    }

    .pantry-cta-btn {
        background-color: #ffffff !important;
        color: #0f172a !important;
        border: 0 !important;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.22);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .pantry-cta-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.28);
    }
</style>

<!-- 1. Hero Section -->
<section class="home-hero p-4 p-md-5 shadow-sm mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-6">
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 mb-3">
                Bangladeshi Digital Cookbook &amp; Grocery Hub
            </span>
            <h1 class="display-5 fw-bold lh-sm mb-3">
                Cook Authentic Dishes. <span class="text-success">Shop Ingredients</span> Instantly.
            </h1>
            <p class="text-muted fs-6 mb-4">
                Discover traditional recipes from all 8 divisions of Bangladesh, match meals with what’s in your kitchen, and add missing groceries to your cart in one click.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="ingredient_search.php"
                   class="btn btn-brand btn-lg rounded-pill px-4 fs-6 fw-semibold"
                   style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
                    Match My Ingredients
                </a>
                <a href="recipes.php" class="btn btn-outline-success btn-lg rounded-pill px-4 fs-6 fw-semibold">
                    Explore Recipes
                </a>
                <a href="shop.php" class="btn btn-light border btn-lg rounded-pill px-4 fs-6 fw-semibold">
                    Grocery Shop
                </a>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="hero-showcase-box">
                <div class="small fw-semibold text-muted text-center mb-3">Popular Kitchen &amp; Grocery Picks</div>
                <div class="float-pill-list">
                    <div class="float-grocery"><span>🍗</span> <span>Broiler Chicken</span></div>
                    <div class="float-grocery"><span>🍚</span> <span>Chinigura Rice</span></div>
                    <div class="float-grocery"><span>🦐</span> <span>Fresh Chingri</span></div>
                    <div class="float-grocery"><span>🍋</span> <span>Sylheti Shatkora</span></div>
                    <div class="float-grocery"><span>🛢️</span> <span>Pure Mustard Oil</span></div>
                    <div class="float-grocery border-success text-success"><span>🥘</span> <span>Match ALL / ANY</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Smooth Grocery Strip with Left & Right Arrows -->
<?php if (!empty($featured_products)): ?>
<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <span class="section-kicker">Fresh Stock</span>
            <h4 class="fw-bold mb-0">Trending Grocery Essentials</h4>
        </div>
        <a href="shop.php" class="btn btn-outline-success btn-sm rounded-pill px-3">View All →</a>
    </div>

    <div class="grocery-strip-wrapper">
        <button type="button" id="groceryPrevBtn" class="strip-arrow-btn" aria-label="Previous items" title="Previous">‹</button>

        <div class="grocery-marquee" id="groceryMarqueeBox">
            <div class="grocery-track">
                <?php foreach ($featured_products as $mp): ?>
                    <a href="product_details.php?id=<?= (int)$mp['product_id'] ?>" class="marquee-card shadow-sm">
                        <img src="<?= htmlspecialchars(get_product_image_url($mp['image'] ?? null)) ?>"
                             alt="<?= htmlspecialchars($mp['name']) ?>">
                        <div>
                            <div class="fw-bold small text-truncate marquee-title"><?= htmlspecialchars($mp['name']) ?></div>
                            <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= htmlspecialchars($mp['pack_size']) ?></div>
                            <div class="text-success fw-bold small">৳<?= number_format((float)$mp['price'], 0) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" id="groceryNextBtn" class="strip-arrow-btn" aria-label="Next items" title="Next">›</button>
    </div>
</section>
<?php endif; ?>

<!-- 3. Browse by 8 Divisions -->
<section class="mb-5">
    <div class="text-center mb-4">
        <span class="section-kicker">Regional Heritage</span>
        <h3 class="fw-bold mb-1">Explore by Division</h3>
        <p class="text-muted small mb-0">Authentic flavors from every corner of Bangladesh</p>
    </div>

    <div class="row g-2 g-md-3">
        <?php foreach ($divisions as $div): ?>
            <div class="col-6 col-sm-4 col-md-3 col-lg">
                <a href="recipes.php?region=<?= urlencode($div['name']) ?>" class="division-card shadow-sm h-100">
                    <div class="fs-4 mb-1"><?= $div['icon'] ?></div>
                    <div class="small fw-semibold text-truncate"><?= htmlspecialchars($div['name']) ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 4. Featured Traditional Recipes (Compact Cards + Terracotta & Fresh Mint Accents) -->
<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <span class="section-kicker">Digital Cookbook</span>
            <h3 class="fw-bold mb-0">Featured Traditional Recipes</h3>
        </div>
        <a href="recipes.php" class="btn btn-outline-success btn-sm rounded-pill px-3">All Recipes →</a>
    </div>

    <div class="row g-3 g-md-4">
        <?php foreach ($featured_recipes as $r): ?>
            <div class="col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm recipe-compact-card">
                    <div class="recipe-thumb-wrap">
                        <a href="recipe_details.php?id=<?= (int)$r['recipe_id'] ?>">
                            <img src="<?= htmlspecialchars(get_recipe_image_url($r['image'] ?? null)) ?>"
                                 alt="<?= htmlspecialchars($r['title']) ?>"
                                 class="w-100 h-100" style="object-fit: cover;">
                        </a>
                    </div>
                    <div class="card-body p-3 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="badge recipe-region-tag rounded-pill px-2 py-1 text-truncate">
                                <?= htmlspecialchars($r['region_tag'] ?? $r['category_name']) ?>
                            </span>
                            <span class="text-muted flex-shrink-0" style="font-size: 0.75rem;">
                                <?= (int)$r['ing_count'] ?> items • <?= htmlspecialchars($r['prep_time'] ?? '45 mins') ?>
                            </span>
                        </div>
                        <h6 class="fw-bold mb-1 text-truncate">
                            <a href="recipe_details.php?id=<?= (int)$r['recipe_id'] ?>" class="recipe-title-link text-decoration-none">
                                <?= htmlspecialchars($r['title']) ?>
                            </a>
                        </h6>
                        <p class="text-muted mb-3" style="font-size: 0.78rem;">
                            <?= htmlspecialchars($r['category_name']) ?> • Serves <strong><?= (int)$r['base_servings'] ?></strong>
                        </p>
                        <a href="recipe_details.php?id=<?= (int)$r['recipe_id'] ?>" class="btn recipe-action-btn rounded-3 py-1.5 mt-auto">
                            View Recipe &amp; Budget →
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 5. Modern Pantry Matcher Banner with Graphic & Color -->
<section class="pantry-cta-banner shadow-sm p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="pantry-cta-pill mb-3">
                <span>✨</span>
                <span>Smart Pantry Discovery</span>
            </span>
            <h2 class="fw-bold mb-2 text-white">Not sure what to cook today?</h2>
            <p class="mb-3" style="color: rgba(255, 255, 255, 0.94); line-height: 1.65;">
                Pick the ingredients sitting in your kitchen right now—get instant recipe matches, see missing items at a glance, and add groceries to your cart in one click.
            </p>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <span class="pantry-cta-pill">🥦 Instant Match</span>
                <span class="pantry-cta-pill">🧾 Missing Item List</span>
                <span class="pantry-cta-pill">🛒 1-Click Cart</span>
            </div>
            <a href="ingredient_search.php" class="btn pantry-cta-btn fw-bold rounded-pill px-4 py-2.5">
                Open Pantry Matcher →
            </a>
        </div>

        <div class="col-lg-5">
            <div class="pantry-cta-graphic text-center">
                <svg viewBox="0 0 360 190" width="100%" height="175" role="img" aria-label="Pantry recipe matching illustration">
                    <defs>
                        <linearGradient id="panGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#fef08a"/>
                            <stop offset="100%" stop-color="#fdba74"/>
                        </linearGradient>
                    </defs>
                    <circle cx="62" cy="42" r="24" fill="rgba(255,255,255,0.18)"/>
                    <circle cx="305" cy="148" r="32" fill="rgba(255,255,255,0.16)"/>

                    <rect x="28" y="68" width="94" height="32" rx="16" fill="#ffffff" fill-opacity="0.96"/>
                    <text x="75" y="89" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="700" fill="#15803d">🧅 Onion &amp; Dal</text>

                    <rect x="236" y="34" width="96" height="32" rx="16" fill="#ffffff" fill-opacity="0.96"/>
                    <text x="284" y="55" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="700" fill="#c2410c">🌶️ Spices &amp; Oil</text>

                    <ellipse cx="180" cy="128" rx="68" ry="26" fill="url(#panGrad)" stroke="#ffffff" stroke-width="3"/>
                    <path d="M116 112 C116 154, 244 154, 244 112 Z" fill="#ffffff" fill-opacity="0.95"/>
                    <ellipse cx="180" cy="112" rx="64" ry="16" fill="#fef3c7" stroke="#ea580c" stroke-width="2.5"/>

                    <path d="M158 84 Q152 70 160 58" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" opacity="0.85"/>
                    <path d="M180 78 Q174 62 182 48" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" opacity="0.95"/>
                    <path d="M202 84 Q196 70 204 58" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" opacity="0.85"/>

                    <rect x="125" y="156" width="110" height="26" rx="13" fill="#14532d"/>
                    <text x="180" y="173" text-anchor="middle" font-family="Arial, sans-serif" font-size="11.5" font-weight="700" fill="#ffffff">✓ Recipe Ready!</text>
                </svg>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const marqueeBox = document.getElementById('groceryMarqueeBox');
    const prevBtn = document.getElementById('groceryPrevBtn');
    const nextBtn = document.getElementById('groceryNextBtn');

    if (marqueeBox && prevBtn && nextBtn) {
        let isPaused = false;
        let pauseTimer = null;

        function pauseAutoTemporarily() {
            isPaused = true;
            clearTimeout(pauseTimer);
            pauseTimer = setTimeout(() => {
                isPaused = false;
            }, 3500);
        }

        marqueeBox.addEventListener('mouseenter', () => { isPaused = true; });
        marqueeBox.addEventListener('mouseleave', () => {
            if (!pauseTimer) isPaused = false;
        });

        prevBtn.addEventListener('click', () => {
            pauseAutoTemporarily();
            if (marqueeBox.scrollLeft <= 2) {
                marqueeBox.scrollLeft = Math.max(0, marqueeBox.scrollWidth - marqueeBox.clientWidth);
            } else {
                marqueeBox.scrollBy({ left: -230, behavior: 'smooth' });
            }
        });

        nextBtn.addEventListener('click', () => {
            pauseAutoTemporarily();
            const maxScroll = marqueeBox.scrollWidth - marqueeBox.clientWidth;
            if (marqueeBox.scrollLeft >= maxScroll - 2) {
                marqueeBox.scrollLeft = 0;
            } else {
                marqueeBox.scrollBy({ left: 230, behavior: 'smooth' });
            }
        });

        setInterval(() => {
            if (isPaused) return;
            const maxScroll = marqueeBox.scrollWidth - marqueeBox.clientWidth;
            if (maxScroll <= 0) return;

            if (marqueeBox.scrollLeft >= maxScroll - 1) {
                marqueeBox.scrollLeft = 0;
            } else {
                marqueeBox.scrollLeft += 1;
            }
        }, 28);
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>