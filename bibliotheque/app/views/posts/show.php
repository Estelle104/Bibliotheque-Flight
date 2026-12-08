<?php
/** @var mixed $post */
/** @var string $base_url */
/** @var callable(mixed, string): mixed $value */
/** @var callable(mixed): string $escape */
$postTitle = $value($post, 'title');
$title = (string) $postTitle . ' — FlightPHP Skeleton';
$createdAt = $value($post, 'created_at');
$page_head = '';
$page_scripts = '';
ob_start();
?>
<div class="card">
    <p class="muted"><a href="<?= $escape($base_url) ?>posts">← All posts</a></p>
    <h1><?= $escape($postTitle) ?></h1>
    <p><?= $escape($value($post, 'content')) ?></p>
    <?php if ($createdAt): ?>
        <p class="muted">Created <?= $escape($createdAt) ?></p>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
