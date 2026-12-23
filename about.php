<?php
require_once __DIR__ . '/includes/header.php';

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
    :root,
    html[data-theme="light"] {
        --about-hero-bg: linear-gradient(135deg, #f2fbf5 0%, #ffffff 58%, #fff7ed 100%);
        --about-surface: #ffffff;
        --about-surface-alt: #f3f7f4;
        --about-text: #0f172a;
        --about-text-muted: #475569;
        --about-border: #dce6dc;
        --about-kicker: #15803d;
    }

    html[data-theme="dark"] {
        --about-hero-bg: linear-gradient(135deg, #10201a 0%, #131b2b 58%, #231811 100%);
        --about-surface: #131b2b;
        --about-surface-alt: #1b2538;
        --about-text: #f8fafc;
        --about-text-muted: #cbd5e1;
        --about-border: #263349;
        --about-kicker: #4ade80;
    }

    .about-hero,
    html[data-theme="dark"] .about-hero {
        border: 1px solid var(--about-border) !important;
        border-radius: 22px;
        background: var(--about-hero-bg) !important;
        color: var(--about-text) !important;
    }

    .about-hero .text-muted,
    .about-feature-card .text-muted,
    html[data-theme="dark"] .about-hero .text-muted,
    html[data-theme="dark"] .about-feature-card .text-muted {
        color: var(--about-text-muted) !important;
    }

    html[data-theme="dark"] .about-hero .btn-light {
        background-color: var(--about-surface-alt) !important;
        border-color: #2d3c56 !important;
        color: var(--about-text) !important;
    }

    .section-kicker,
    html[data-theme="dark"] .section-kicker {
        color: var(--about-kicker) !important;
        font-weight: 700 !important;
    }

    .about-hero .btn-brand,
    .about-feature-card .btn-brand,
    html[data-theme="light"] .about-hero .btn-brand,
    html[data-theme="light"] .about-feature-card .btn-brand,
    html[data-theme="dark"] .about-hero .btn-brand,
    html[data-theme="dark"] .about-feature-card .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    .about-hero .btn-brand:hover,
    .about-hero .btn-brand:focus,
    .about-feature-card .btn-brand:hover,
    .about-feature-card .btn-brand:focus,
    html[data-theme="light"] .about-hero .btn-brand:hover,
    html[data-theme="light"] .about-feature-card .btn-brand:hover,
    html[data-theme="dark"] .about-hero .btn-brand:hover,
    html[data-theme="dark"] .about-feature-card .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }

    .about-feature-card,
    html[data-theme="dark"] .about-feature-card {
        border: 1px solid var(--about-border) !important;
        border-radius: 16px;
        background-color: var(--about-surface) !important;
        color: var(--about-text) !important;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .about-feature-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16) !important;
        border-color: #22c55e !important;
    }
    .about-icon-badge {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background-color: rgba(34, 197, 94, 0.14);
        color: var(--about-kicker);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 12px;
    }
    .about-step-num {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: #22c55e;
        color: #ffffff;
        font-size: 0.85rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .about-div-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 500;
        text-decoration: none;
        border: 1px solid var(--about-border);
        background-color: var(--about-surface-alt);
        color: var(--about-text);
        transition: all 0.16s ease;
    }
    .about-div-pill:hover {
        border-color: #22c55e;
        color: #ffffff;
        background-color: #22c55e;
    }
</style>

<!-- 1. Hero Section -->
<section class="about-hero p-4 p-md-5 shadow-sm mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge bg-success-subtle rounded-pill px-3 py-2 mb-3">
                About Kitchen
            </span>
            <h1 class="fw-bold display-6 mb-2">
                Connecting Bangladeshi Recipes With Everyday Grocery Shopping
            </h1>
            <p class="text-muted mb-4" style="line-height: 1.7;">
                <strong>Kitchen</strong> is designed to make home cooking effortless—helping you discover authentic regional dishes, match recipes with ingredients already in your pantry, scale servings with budget clarity, and order missing groceries directly.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="recipes.php"
                   class="btn btn-brand rounded-pill px-4 fw-bold"
                   style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">Explore Recipes</a>
                <a href="ingredient_search.php" class="btn btn-outline-success rounded-pill px-4 fw-semibold">Pantry Matcher</a>
                <a href="shop.php" class="btn btn-light border rounded-pill px-4 fw-semibold">Browse Shop</a>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="about-feature-card p-4 shadow-sm">
                <div class="small text-muted fw-semibold mb-2">Platform Highlights</div>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Cuisine Coverage</span>
                    <span class="fw-bold">8 Divisions</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Pantry Matching</span>
                    <span class="fw-bold text-success">ALL / ANY Mode</span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Serving &amp; Cost</span>
                    <span class="fw-bold">Dynamic Scaling</span>
                </div>
                <div class="d-flex justify-content-between pt-2 small">
                    <span class="text-muted">Theme Support</span>
                    <span class="fw-bold">Light &amp; Dark</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Core Capabilities -->
<section class="mb-4">
    <div class="mb-3">
        <span class="section-kicker">What We Offer</span>
        <h3 class="fw-bold mb-0">Built for Practical Home Kitchens</h3>
    </div>

    <div class="row g-3 g-md-4">
        <div class="col-md-6 col-lg-3">
            <div class="about-feature-card p-4 h-100 shadow-sm">
                <div class="about-icon-badge">📖</div>
                <h6 class="fw-bold mb-1">Regional Cookbook</h6>
                <p class="small text-muted mb-0" style="line-height: 1.6;">
                    Curated traditional and everyday recipes organized by division and step-by-step instructions.
                </p>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="about-feature-card p-4 h-100 shadow-sm">
                <div class="about-icon-badge">🥕</div>
                <h6 class="fw-bold mb-1">Pantry Matcher</h6>
                <p class="small text-muted mb-0" style="line-height: 1.6;">
                    Pick available ingredients to find matching dishes and see what is missing at a glance.
                </p>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="about-feature-card p-4 h-100 shadow-sm">
                <div class="about-icon-badge">🧮</div>
                <h6 class="fw-bold mb-1">Serving &amp; Budget</h6>
                <p class="small text-muted mb-0" style="line-height: 1.6;">
                    Adjust serving sizes cleanly while estimating ingredient quantities and grocery costs.
                </p>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="about-feature-card p-4 h-100 shadow-sm">
                <div class="about-icon-badge">🛒</div>
                <h6 class="fw-bold mb-1">Unified Grocery Cart</h6>
                <p class="small text-muted mb-0" style="line-height: 1.6;">
                    Move from recipe inspiration to fresh pantry staples and cart checkout without friction.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- 3. How It Works & 8 Divisions -->
<section class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="about-feature-card p-4 h-100 shadow-sm">
            <h5 class="fw-bold mb-3">How It Works</h5>

            <div class="d-flex gap-3 mb-3">
                <span class="about-step-num">1</span>
                <div>
                    <div class="fw-semibold small">Select Ingredients or Pick a Dish</div>
                    <div class="small text-muted">Start from your pantry or browse traditional recipes by division.</div>
                </div>
            </div>

            <div class="d-flex gap-3 mb-3">
                <span class="about-step-num">2</span>
                <div>
                    <div class="fw-semibold small">Check Quantities &amp; Missing Items</div>
                    <div class="small text-muted">See required ingredients, prep time, and estimated market cost.</div>
                </div>
            </div>

            <div class="d-flex gap-3">
                <span class="about-step-num">3</span>
                <div>
                    <div class="fw-semibold small">Add to Cart &amp; Cook Confidently</div>
                    <div class="small text-muted">Add groceries directly to your cart and follow clear steps in your kitchen.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="about-feature-card p-4 h-100 shadow-sm d-flex flex-column justify-content-between">
            <div>
                <h5 class="fw-bold mb-2">8 Divisions of Bangladesh</h5>
                <p class="small text-muted mb-3">
                    Click any division below to filter recipes from that region:
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($divisions as $div): ?>
                        <a href="recipes.php?region=<?= urlencode($div['name']) ?>" class="about-div-pill">
                            <span><?= $div['icon'] ?></span>
                            <span><?= htmlspecialchars($div['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-3 mt-4 border-top d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                <span class="text-muted">Ready to cook today?</span>
                <a href="ingredient_search.php"
                   class="btn btn-brand btn-sm rounded-pill px-3 fw-bold"
                   style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important;">
                    Start Matching →
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>