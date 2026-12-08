<?php
/** @var string $name */
/** @var callable(mixed): string $escape */
$title = 'Hello — Bibliothèque';
$page_head = '';
$page_scripts = '';
ob_start();
?>
<div class="card">
    <h1>Hello world</h1>
    <p><?= $escape($name ?? 'hello') ?></p>
</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
