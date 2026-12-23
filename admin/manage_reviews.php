<?php
require_once __DIR__ . '/admin_header.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_review') {
    $rev_id = (int)($_POST['review_id'] ?? 0);
    $pdo->prepare("DELETE FROM reviews WHERE review_id = ?")->execute([$rev_id]);
    $msg = "Review removed.";
}

$reviews = $pdo->query("
    SELECT rv.review_id, rv.rating, rv.comment, rv.created_at,
           r.title AS recipe_title, u.name AS user_name
    FROM reviews rv
    JOIN recipes r ON rv.recipe_id = r.recipe_id
    JOIN users u ON rv.user_id = u.user_id
    ORDER BY rv.created_at DESC
")->fetchAll();
?>

<h2 class="fw-bold mb-4">Moderate Recipe Reviews</h2>

<?php if ($msg !== ''): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <?php if (empty($reviews)): ?>
            <p class="text-muted mb-0">No reviews submitted yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Recipe</th>
                            <th>Customer</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $rv): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($rv['recipe_title']) ?></td>
                                <td><?= htmlspecialchars($rv['user_name']) ?></td>
                                <td class="text-warning text-nowrap"><?= str_repeat('★', (int)$rv['rating']) ?></td>
                                <td><?= htmlspecialchars($rv['comment']) ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($rv['created_at']) ?></small></td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Delete this review?');">
                                        <input type="hidden" name="action" value="delete_review">
                                        <input type="hidden" name="review_id" value="<?= (int)$rv['review_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>