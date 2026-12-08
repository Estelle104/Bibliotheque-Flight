<?php
/** @var string $base_url */
/** @var string $active_section */
/** @var callable(mixed): string $escape */
?>
<nav class="responsable-nav" aria-label="Navigation des emprunts">
    <a href="<?= $escape($base_url) ?>responsable">Accueil responsable</a>
    <a href="<?= $escape($base_url) ?>responsable/emprunts" class="<?= $active_section === 'active' ? 'current' : '' ?>" <?= $active_section === 'active' ? 'aria-current="page"' : '' ?>>En cours</a>
    <a href="<?= $escape($base_url) ?>responsable/emprunts/nouveau" class="<?= $active_section === 'new' ? 'current' : '' ?>" <?= $active_section === 'new' ? 'aria-current="page"' : '' ?>>Nouveau prêt</a>
    <a href="<?= $escape($base_url) ?>responsable/emprunts/retards" class="<?= $active_section === 'late' ? 'current' : '' ?>" <?= $active_section === 'late' ? 'aria-current="page"' : '' ?>>Retards</a>
    <a href="<?= $escape($base_url) ?>responsable/emprunts/historique" class="<?= $active_section === 'history' ? 'current' : '' ?>" <?= $active_section === 'history' ? 'aria-current="page"' : '' ?>>Historique</a>
</nav>
