<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
$title = 'Emprunts en retard — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .overdue-page { max-width:1100px; margin:auto; }
    .overdue-page h1 { margin:.25rem 0; }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="overdue-page">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Emprunts en retard</h1>
    <p class="muted">Recherchez et parcourez les retards sans charger toute la liste.</p>
    <section class="card">
        <?php include __DIR__ . '/../dashboard/_retards-list.php'; ?>
    </section>
    <p><a href="<?= $escape($base_url) ?>admin">← Retour au tableau de bord</a></p>
</div>
<?php
$content = ob_get_clean();
$page_scripts = '';
include __DIR__ . '/../layout.php';
