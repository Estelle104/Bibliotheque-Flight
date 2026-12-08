<?php
/** @var iterable<mixed> $posts */
/** @var string $base_url */
/** @var callable(mixed, string): mixed $value */
/** @var callable(mixed): string $escape */
$title = 'Posts — FlightPHP Skeleton';
$page_head = '';
$page_scripts = '';
ob_start();
?>
<div class="card">
    <h1>Posts</h1>
    <p class="muted">Loaded via ActiveRecord from SimplePdo (run <code>php runway migrate</code> if empty).</p>
    <?php if (empty($posts)): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($posts as $post): ?>
                <?php $postId = $value($post, 'id'); ?>
                <li>
                    <a href="<?= $escape($base_url) ?>posts/<?= $escape($postId) ?>"><strong><?= $escape($value($post, 'title')) ?></strong></a>
                    <div class="muted">#<?= $escape($postId) ?><?php if ($value($post, 'created_at')): ?> · <?= $escape($value($post, 'created_at')) ?><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
