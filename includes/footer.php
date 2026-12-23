</main>

<style>
    :root,
    html[data-theme="light"] {
        --footer-bg: #ffffff;
        --footer-surface-alt: #f3f7f4;
        --footer-text: #0f172a;
        --footer-text-muted: #475569;
        --footer-border: #dce6dc;
    }

    html[data-theme="dark"] {
        --footer-bg: #0f1623;
        --footer-surface-alt: #1b2538;
        --footer-text: #f8fafc;
        --footer-text-muted: #cbd5e1;
        --footer-border: #263349;
    }

    .kitchen-footer,
    html[data-theme="dark"] .kitchen-footer {
        position: relative;
        background-color: var(--footer-bg) !important;
        color: var(--footer-text-muted) !important;
        border-top: 1px solid var(--footer-border) !important;
        transition: background-color 0.22s ease, color 0.22s ease, border-color 0.22s ease;
    }
    .kitchen-footer::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg, transparent 0%, #22c55e 35%, #ea580c 68%, transparent 100%);
        opacity: 0.65;
    }
    .kitchen-footer .footer-brand-mark {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--footer-text) !important;
        font-weight: 800;
        letter-spacing: -0.02em;
    }
    .kitchen-footer .footer-brand-badge {
        width: 28px;
        height: 28px;
        border-radius: 9px;
        background: linear-gradient(135deg, #22c55e 0%, #ea580c 100%);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        box-shadow: 0 4px 10px rgba(34, 197, 94, 0.22);
    }
    .kitchen-footer .footer-heading {
        color: var(--footer-text) !important;
        font-weight: 700;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .kitchen-footer .footer-link {
        color: var(--footer-text-muted) !important;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 500;
        transition: color 0.16s ease, transform 0.16s ease;
    }
    .kitchen-footer .footer-link:hover {
        color: #22c55e !important;
    }
    html[data-theme="dark"] .kitchen-footer .footer-link:hover {
        color: #4ade80 !important;
    }
    .kitchen-footer .footer-region-chip {
        display: inline-flex;
        align-items: center;
        font-size: 0.72rem;
        font-weight: 500;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid var(--footer-border);
        background-color: var(--footer-surface-alt);
        color: var(--footer-text-muted);
        text-decoration: none;
        transition: all 0.16s ease;
    }
    .kitchen-footer .footer-region-chip:hover {
        border-color: #22c55e;
        background-color: #22c55e;
        color: #ffffff;
        transform: translateY(-1px);
    }
    .kitchen-footer .footer-bottom {
        border-top: 1px solid var(--footer-border) !important;
        color: var(--footer-text-muted) !important;
    }
    .kitchen-footer .btn-brand,
    html[data-theme="light"] .kitchen-footer .btn-brand,
    html[data-theme="dark"] .kitchen-footer .btn-brand {
        background-color: #22c55e !important;
        border-color: #22c55e !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }
    .kitchen-footer .btn-brand:hover,
    .kitchen-footer .btn-brand:focus,
    html[data-theme="light"] .kitchen-footer .btn-brand:hover,
    html[data-theme="dark"] .kitchen-footer .btn-brand:hover {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
    }
</style>

<footer class="kitchen-footer pt-4 pb-3 mt-auto">
    <div class="container">
        <div class="row g-4 pb-3 align-items-start">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand-mark fs-6 mb-2">
                    <span class="footer-brand-badge" aria-hidden="true">🍳</span>
                    <span>Kitchen<span style="color: #ea580c;">.</span></span>
                </div>
                <p class="small mb-3" style="line-height: 1.55; font-size: 0.8rem;">
                    Digital cookbook, pantry recipe matcher, budget estimator &amp; grocery shop for everyday home cooking.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/kitchen/ingredient_search.php"
                       class="btn btn-brand btn-sm rounded-pill px-3 py-1 fw-bold"
                       style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important; font-size: 0.76rem;">
                        Pantry Matcher
                    </a>
                    <a href="/kitchen/shop.php" class="btn btn-outline-success btn-sm rounded-pill px-3 py-1" style="font-size: 0.76rem;">
                        Grocery Shop
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <h6 class="footer-heading mb-2">Quick Links</h6>
                <div class="d-flex flex-wrap" style="column-gap: 16px; row-gap: 6px;">
                    <a href="/kitchen/index.php" class="footer-link">Home</a>
                    <a href="/kitchen/recipes.php" class="footer-link">Recipes</a>
                    <a href="/kitchen/ingredient_search.php" class="footer-link">Ingredients</a>
                    <a href="/kitchen/shop.php" class="footer-link">Shop</a>
                    <a href="/kitchen/cart.php" class="footer-link">Cart</a>
                    <a href="/kitchen/about.php" class="footer-link">About</a>
                </div>
            </div>

            <div class="col-lg-4 col-md-12">
                <h6 class="footer-heading mb-2">8 Divisions</h6>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach (['Dhaka', 'Chattogram', 'Rajshahi', 'Khulna', 'Sylhet', 'Barishal', 'Rangpur', 'Mymensingh'] as $fDiv): ?>
                        <a href="/kitchen/recipes.php?region=<?= urlencode($fDiv) ?>" class="footer-region-chip">
                            <?= htmlspecialchars($fDiv) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom pt-2 d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size: 0.76rem;">
            <span>&copy; <?= date('Y') ?> Kitchen. All rights reserved.</span>
            <span>Match • Shop • Cook</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/kitchen/assets/js/search_suggest.js"></script>
</body>
</html>