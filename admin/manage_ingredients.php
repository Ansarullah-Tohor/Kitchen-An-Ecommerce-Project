<?php
require_once __DIR__ . '/admin_header.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_ingredient') {
        $name = trim($_POST['name'] ?? '');
        $default_unit = trim($_POST['default_unit'] ?? 'g');

        if ($name === '' || $default_unit === '') {
            $error = "Please enter both ingredient name and unit.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO ingredients (name, default_unit) VALUES (?, ?)");
                $stmt->execute([$name, $default_unit]);
                $msg = "Ingredient added to master directory!";
            } catch (PDOException $e) {
                $error = "This ingredient already exists.";
            }
        }
    }

    if ($action === 'delete_ingredient') {
        $iid = (int)($_POST['ingredient_id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM ingredients WHERE ingredient_id = ?")->execute([$iid]);
            $msg = "Ingredient deleted.";
        } catch (PDOException $e) {
            $error = "Cannot delete ingredient because it is mapped in recipes.";
        }
    }
}

$ingredients = $pdo->query("SELECT * FROM ingredients ORDER BY name ASC")->fetchAll();
?>

<style>
    .ing-adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .ing-adm-card {
        border: 1px solid var(--adm-border) !important;
        border-radius: 18px !important;
        box-shadow: var(--adm-shadow) !important;
        overflow: hidden;
    }
    .ing-adm-table,
    html[data-theme="light"] .ing-adm-table,
    html[data-theme="dark"] .ing-adm-table {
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
    .ing-adm-table thead th,
    html[data-theme="dark"] .ing-adm-table thead th {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .ing-adm-table tbody td,
    html[data-theme="dark"] .ing-adm-table tbody td {
        background-color: var(--adm-bg-surface) !important;
        color: var(--adm-text-primary) !important;
        border-bottom: 1px solid var(--adm-border) !important;
    }
    .ing-adm-table tbody tr:hover td,
    html[data-theme="dark"] .ing-adm-table tbody tr:hover td {
        background-color: var(--adm-accent-soft) !important;
        color: var(--adm-text-primary) !important;
    }
    .ing-unit-badge {
        background-color: var(--adm-bg-surface-alt) !important;
        color: var(--adm-text-primary) !important;
        border: 1px solid var(--adm-border) !important;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .ing-save-btn {
        background-color: var(--adm-accent) !important;
        border-color: var(--adm-accent) !important;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 12px;
        padding: 10px 16px;
    }
    html[data-theme="dark"] .ing-save-btn {
        color: #052e16 !important;
    }
    .ing-save-btn:hover {
        background-color: var(--adm-accent-hover) !important;
        border-color: var(--adm-accent-hover) !important;
    }
</style>

<div class="ing-adm-header">
    <div>
        <h2 class="fw-bold mb-1">Manage Master Ingredients</h2>
        <p class="text-muted small mb-0">Maintain standardized pantry ingredients and default measurement units for recipe matching.</p>
    </div>
    <span class="badge rounded-pill px-3 py-2" style="background-color: var(--adm-accent-soft); color: var(--adm-accent); border: 1px solid var(--adm-border);">
        <?= count($ingredients) ?> Ingredients
    </span>
</div>

<?php if ($msg !== ''): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card ing-adm-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Add Ingredient</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add_ingredient">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Ingredient Name</label>
                        <input type="text" name="name" class="form-control rounded-3" required placeholder="e.g., Green Chili, Turmeric">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Default Unit</label>
                        <input type="text" name="default_unit" class="form-control rounded-3" required value="g" placeholder="g, ml, tbsp, pcs">
                    </div>
                    <button type="submit" class="btn ing-save-btn w-100">Add Ingredient</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card ing-adm-card">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Master Ingredients (<?= count($ingredients) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle ing-adm-table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Ingredient</th>
                                <th>Default Unit</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ingredients as $i => $ing): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $i + 1 ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars((string)$ing['name']) ?></td>
                                    <td><span class="badge ing-unit-badge"><?= htmlspecialchars((string)$ing['default_unit']) ?></span></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Delete this ingredient?');">
                                            <input type="hidden" name="action" value="delete_ingredient">
                                            <input type="hidden" name="ingredient_id" value="<?= (int)$ing['ingredient_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Delete</button>
                                        </form>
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