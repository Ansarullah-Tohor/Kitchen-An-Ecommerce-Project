<?php
require_once __DIR__ . '/../config/db.php';

$current_page = basename($_SERVER['PHP_SELF'] ?? '');

$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ci.quantity), 0) AS total
        FROM cart c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $cart_count = (int)$stmt->fetchColumn();
}

$navDisplayName = (string)($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'User');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen — Digital Cookbook & Smart Grocery</title>
    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('kitchen_theme') || 'light';
                document.documentElement.setAttribute('data-theme', savedTheme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/kitchen/assets/css/style.css">
    <style>
        /* ================= MODERN GROCERY COLOR TOKENS ================= */
        :root,
        html[data-theme="light"] {
            --bg-page: #f8faf7;
            --bg-surface: #ffffff;
            --bg-surface-alt: #f1f5f1;
            --bg-navbar: #ffffff;
            --text-primary: #111827;
            --text-secondary: #526071;
            --border-color: #e2e8e2;
            --accent-primary: #16a34a;
            --accent-primary-hover: #15803d;
            --accent-secondary: #ea580c;
            --accent-secondary-hover: #c2410c;
            --accent-soft: rgba(22, 163, 74, 0.10);
            --spice-soft: rgba(234, 88, 12, 0.10);
            --shadow-soft: 0 6px 20px rgba(15, 23, 42, 0.05);
        }

        html[data-theme="dark"] {
            --bg-page: #0b0f17;
            --bg-surface: #131b2b;
            --bg-surface-alt: #1b2538;
            --bg-navbar: #0f1522;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --border-color: #222e42;
            --accent-primary: #4ade80;
            --accent-primary-hover: #22c55e;
            --accent-secondary: #fb923c;
            --accent-secondary-hover: #f97316;
            --accent-soft: rgba(74, 222, 128, 0.14);
            --spice-soft: rgba(251, 146, 60, 0.14);
            --shadow-soft: 0 10px 26px rgba(0, 0, 0, 0.38);
        }

        html {
            scroll-padding-top: 86px;
        }

        body {
            background-color: var(--bg-page) !important;
            color: var(--text-primary) !important;
            transition: background-color 0.22s ease, color 0.22s ease;
        }

        /* Keep Navbar 100% Solid Above All Page Content */
        nav.navbar,
        .navbar.sticky-top,
        .navbar.fixed-top {
            position: sticky !important;
            top: 0 !important;
            z-index: 1050 !important;
            background-color: var(--bg-navbar) !important;
            opacity: 1 !important;
            border-bottom: 1px solid var(--border-color) !important;
            box-shadow: var(--shadow-soft) !important;
            transition: background-color 0.22s ease, border-color 0.22s ease;
        }

        .navbar .navbar-brand,
        .navbar .navbar-brand:hover,
        .navbar .navbar-brand:focus {
            color: var(--text-primary) !important;
            white-space: nowrap;
            text-decoration: none;
        }

        /* Rich Culinary Brand Mark (Skillet + Chamuch + Aroma) */
        .kitchen-brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .kitchen-logo-badge {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: linear-gradient(145deg, #fff7ed 0%, #f0fdf4 100%);
            border: 1.5px solid rgba(22, 163, 74, 0.24);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(234, 88, 12, 0.14);
            flex-shrink: 0;
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.22s ease, border-color 0.22s ease;
        }

        html[data-theme="dark"] .kitchen-logo-badge {
            background: linear-gradient(145deg, #231811 0%, #10201a 100%);
            border-color: rgba(74, 222, 128, 0.30);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.35);
        }

        .navbar-brand:hover .kitchen-logo-badge {
            transform: translateY(-1px) scale(1.04);
            border-color: #ea580c;
            box-shadow: 0 10px 22px rgba(234, 88, 12, 0.24);
        }

        .kitchen-logo-wordmark {
            font-size: 1.32rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            line-height: 1;
            color: var(--text-primary);
        }

        .kitchen-logo-dot {
            color: #ea580c;
        }

        .navbar .nav-link,
        .navbar-light .navbar-nav .nav-link {
            color: var(--text-primary) !important;
            white-space: nowrap;
            border-radius: 999px;
            padding: 6px 12px !important;
            transition: color 0.16s ease, background-color 0.16s ease;
        }

        .navbar .nav-link:hover,
        .navbar .nav-link:focus,
        .navbar-light .navbar-nav .nav-link:hover,
        .navbar-light .navbar-nav .nav-link:focus {
            color: var(--accent-primary) !important;
            background-color: var(--accent-soft) !important;
        }

        .navbar .nav-link.text-success,
        .navbar .nav-link.active,
        .navbar-light .navbar-nav .nav-link.active {
            color: var(--accent-primary) !important;
            background-color: var(--accent-soft) !important;
            font-weight: 700 !important;
        }

        html[data-theme="dark"] .navbar-toggler {
            border-color: var(--border-color) !important;
            background-color: var(--bg-surface-alt) !important;
        }

        html[data-theme="dark"] .navbar-toggler-icon {
            filter: invert(1) brightness(1.6);
        }

        .nav-right-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
        }

        @media (max-width: 991.98px) {
            .nav-right-actions {
                flex-wrap: wrap;
                padding-top: 8px;
            }
        }

        .nav-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            border: 1px solid var(--border-color) !important;
            background-color: var(--bg-surface-alt) !important;
            color: var(--text-primary) !important;
            transition: all 0.16s ease;
        }

        .nav-user-pill:hover,
        .nav-user-pill:focus,
        .nav-user-pill.show,
        .nav-user-pill.is-active {
            border-color: var(--accent-primary) !important;
            background-color: var(--accent-soft) !important;
            color: var(--accent-primary) !important;
        }

        .nav-user-menu {
            background-color: var(--bg-surface) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 14px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.24);
            min-width: 185px;
            padding: 6px;
        }

        .nav-user-menu .dropdown-item {
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-primary) !important;
            padding: 7px 12px;
        }

        .nav-user-menu .dropdown-item:hover,
        .nav-user-menu .dropdown-item:focus {
            background-color: var(--accent-soft) !important;
            color: var(--accent-primary) !important;
        }

        .nav-user-menu .dropdown-item.logout-red,
        .nav-user-menu .dropdown-item.logout-red:hover,
        .nav-user-menu .dropdown-item.logout-red:focus {
            color: #dc3545 !important;
            background-color: rgba(220, 53, 69, 0.12) !important;
        }

        html[data-theme="dark"] .nav-user-menu .dropdown-item.logout-red,
        html[data-theme="dark"] .nav-user-menu .dropdown-item.logout-red:hover,
        html[data-theme="dark"] .nav-user-menu .dropdown-item.logout-red:focus {
            color: #f87171 !important;
            background-color: rgba(248, 113, 113, 0.16) !important;
        }

        .theme-icon-btn {
            order: 99;
            width: 34px;
            height: 34px;
            border-radius: 999px;
            border: 1px solid var(--border-color) !important;
            background-color: var(--bg-surface-alt) !important;
            color: var(--text-primary) !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            padding: 0;
            flex-shrink: 0;
            cursor: pointer;
            transition: all 0.16s ease;
        }

        .theme-icon-btn:hover,
        .theme-icon-btn:focus {
            border-color: var(--accent-secondary) !important;
            color: var(--accent-secondary) !important;
            background-color: var(--spice-soft) !important;
        }

        .sticky-top:not(nav):not(.navbar) {
            z-index: 1020 !important;
        }

        /* Brand Buttons & Accents */
        .btn-brand,
        html[data-theme="light"] .btn-brand,
        html[data-theme="dark"] .btn-brand {
            background-color: #22c55e !important;
            border-color: #22c55e !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            white-space: nowrap;
        }

        .btn-brand:hover,
        .btn-brand:focus,
        html[data-theme="light"] .btn-brand:hover,
        html[data-theme="dark"] .btn-brand:hover {
            background-color: #16a34a !important;
            border-color: #16a34a !important;
            color: #ffffff !important;
        }

        .text-success {
            color: var(--accent-primary) !important;
        }

        .btn-outline-success {
            border-color: var(--accent-primary) !important;
            color: var(--accent-primary) !important;
            white-space: nowrap;
        }

        .btn-outline-success:hover,
        .btn-outline-success:focus {
            background-color: var(--accent-primary) !important;
            color: #ffffff !important;
        }

        html[data-theme="dark"] .btn-outline-success:hover,
        html[data-theme="dark"] .btn-outline-success:focus {
            color: #052e16 !important;
        }

        .bg-success {
            background-color: var(--accent-primary) !important;
        }

        .bg-success-subtle {
            background-color: var(--accent-soft) !important;
            color: var(--accent-primary) !important;
            border-color: var(--accent-soft) !important;
        }

        /* Surfaces, Cards, Heroes & Pills */
        .card,
        .home-hero,
        .pantry-hero,
        .shop-hero,
        .recipes-hero,
        .marquee-card,
        .division-card,
        .ing-tile,
        .float-grocery,
        .hero-showcase-box,
        .cat-pill,
        .region-pill,
        .quick-pill,
        .strip-arrow-btn {
            background-color: var(--bg-surface) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .home-hero,
        .pantry-hero,
        .shop-hero,
        .recipes-hero {
            background-image: linear-gradient(135deg, var(--accent-soft) 0%, var(--bg-surface) 56%, var(--spice-soft) 100%) !important;
        }

        .ing-tile.is-selected {
            background-color: var(--accent-soft) !important;
            border-color: var(--accent-primary) !important;
        }

        .cat-pill.active,
        .cat-pill.active:hover,
        .region-pill.active,
        .region-pill.active:hover,
        .quick-pill.is-active,
        .quick-pill.is-active:hover {
            background-color: var(--accent-primary) !important;
            border-color: var(--accent-primary) !important;
            color: #ffffff !important;
        }

        html[data-theme="dark"] .cat-pill.active,
        html[data-theme="dark"] .region-pill.active,
        html[data-theme="dark"] .quick-pill.is-active {
            color: #052e16 !important;
        }

        .cat-pill:hover,
        .region-pill:hover,
        .quick-pill:hover,
        .division-card:hover,
        .strip-arrow-btn:hover {
            border-color: var(--accent-secondary) !important;
            color: var(--accent-secondary) !important;
        }

        .text-dark {
            color: var(--text-primary) !important;
        }

        .text-muted,
        .step-preview {
            color: var(--text-secondary) !important;
        }

        .bg-light,
        .bg-white,
        .input-group-text,
        .form-control,
        .form-select,
        .btn-light {
            background-color: var(--bg-surface-alt) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
        }

        .form-control::placeholder {
            color: var(--text-secondary) !important;
        }

        .border-top,
        .border-bottom,
        .border {
            border-color: var(--border-color) !important;
        }

        .cat-badge-overlay,
        .recipe-time-badge {
            background-color: var(--bg-surface) !important;
            color: var(--text-primary) !important;
        }

        .theme-toggle-btn {
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 5px 12px;
            border: 1px solid var(--border-color) !important;
            background-color: var(--bg-surface-alt) !important;
            color: var(--text-primary) !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.16s ease;
        }

        .theme-toggle-btn:hover {
            border-color: var(--accent-secondary) !important;
            color: var(--accent-secondary) !important;
        }

        footer {
            background-color: var(--bg-navbar) !important;
            color: var(--text-secondary) !important;
            border-top: 1px solid var(--border-color) !important;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-light sticky-top py-2">
    <div class="container">
        <a class="navbar-brand kitchen-brand-mark" href="/kitchen/index.php">
            <span class="kitchen-logo-badge" aria-hidden="true">
                <svg viewBox="0 0 40 40" width="28" height="28" fill="none">
                    <defs>
                        <linearGradient id="navSkilletGrad" x1="8" y1="18" x2="26" y2="30" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#f97316"/>
                            <stop offset="100%" stop-color="#c2410c"/>
                        </linearGradient>
                        <linearGradient id="navRimGrad" x1="7" y1="16" x2="26" y2="16" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#22c55e"/>
                            <stop offset="100%" stop-color="#15803d"/>
                        </linearGradient>
                    </defs>

                    <!-- Steam / Recipe Aroma Lines -->
                    <path d="M12.5 11.5C11.3 9.4 12.2 7.2 13.4 5.5" stroke="#22c55e" stroke-width="2" stroke-linecap="round"/>
                    <path d="M17.5 10.5C16.3 8.2 17.2 5.8 18.4 4" stroke="#ea580c" stroke-width="2" stroke-linecap="round"/>

                    <!-- Chamuch (Spoon) Resting Across the Pan -->
                    <line x1="7.5" y1="9.5" x2="17.5" y2="20.5" stroke="#94a3b8" stroke-width="2.2" stroke-linecap="round"/>
                    <ellipse cx="6.6" cy="8.4" rx="2.7" ry="3.8" transform="rotate(-42 6.6 8.4)" fill="#cbd5e1" stroke="#64748b" stroke-width="1"/>

                    <!-- Pan Handle -->
                    <line x1="25.5" y1="22.5" x2="35.5" y2="16.5" stroke="#7c2d12" stroke-width="3.4" stroke-linecap="round"/>

                    <!-- Skillet / Pan Body -->
                    <path d="M8.5 19.5H25.5V25.5C25.5 29.2 22.6 32 19 32H15C11.4 32 8.5 29.2 8.5 25.5V19.5Z" fill="url(#navSkilletGrad)"/>

                    <!-- Subtle Inner Highlight -->
                    <path d="M11.8 22V25.6C11.8 27.2 12.8 28.4 14.3 28.7" stroke="#fed7aa" stroke-width="1.6" stroke-linecap="round" opacity="0.7"/>

                    <!-- Green Rim -->
                    <rect x="7" y="16.5" width="20" height="3.6" rx="1.8" fill="url(#navRimGrad)"/>
                </svg>
            </span>
            <span class="kitchen-logo-wordmark">Kitchen<span class="kitchen-logo-dot">.</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'index.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'recipes.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/recipes.php">Recipes</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'ingredient_search.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/ingredient_search.php">Ingredient Search</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'shop.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/shop.php">Grocery Shop</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page === 'about.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/about.php">About</a>
                </li>
            </ul>

            <div class="nav-right-actions">
                <button type="button" id="themeToggleBtn" class="theme-icon-btn" aria-label="Toggle theme" title="Switch Light / Dark Theme">
                    <span id="themeToggleIcon">🌙</span>
                </button>

                <a class="btn btn-outline-success btn-sm rounded-3 px-3" href="/kitchen/cart.php">
                    🛒 Cart <span class="badge bg-success ms-1"><?= $cart_count ?></span>
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a class="btn btn-dark btn-sm rounded-3 px-3" href="/kitchen/admin/dashboard.php">Admin Panel</a>
                    <?php else: ?>
                        <a class="nav-link px-2 <?= $current_page === 'wishlist.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/wishlist.php">Wishlist</a>
                        <a class="nav-link px-2 <?= $current_page === 'my_orders.php' ? 'fw-bold text-success' : '' ?>" href="/kitchen/my_orders.php">My Orders</a>
                    <?php endif; ?>

                    <div class="dropdown">
                        <button type="button"
                                class="nav-user-pill dropdown-toggle <?= $current_page === 'account.php' ? 'is-active' : '' ?>"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            <span>👤</span>
                            <span><?= htmlspecialchars($navDisplayName) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end nav-user-menu">
                            <li>
                                <a class="dropdown-item" href="/kitchen/account.php">Account Details</a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item logout-red" href="/kitchen/logout.php">Logout</a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-brand btn-sm px-3"
                       style="background-color: #22c55e !important; border-color: #22c55e !important; color: #ffffff !important; font-weight: 700 !important;"
                       href="/kitchen/auth.php">Login / Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('themeToggleBtn');
    const iconEl = document.getElementById('themeToggleIcon');

    function applyThemeUI(theme) {
        const isDark = theme === 'dark';
        document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        if (iconEl) iconEl.textContent = isDark ? '☀️' : '🌙';
        if (toggleBtn) {
            toggleBtn.setAttribute('title', isDark ? 'Switch to Light Theme' : 'Switch to Dark Theme');
        }
    }

    let currentTheme = 'light';
    try {
        currentTheme = localStorage.getItem('kitchen_theme') || 'light';
    } catch (e) {
        currentTheme = 'light';
    }
    applyThemeUI(currentTheme);

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            currentTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            try {
                localStorage.setItem('kitchen_theme', currentTheme);
            } catch (e) {}
            applyThemeUI(currentTheme);
        });
    }
});
</script>

<main class="container my-4 flex-grow-1">