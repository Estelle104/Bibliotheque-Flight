<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
$title = 'Espace responsable — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    main { max-width: 1200px; }
    .responsable-home { max-width: 1100px; margin: auto; }
    .responsable-hero { display: flex; justify-content: space-between; align-items: flex-start; gap: 1.5rem; }
    .responsable-hero .eyebrow { margin-top: 0; }
    .responsable-hero h1 { margin-bottom: .55rem; }
    .responsable-role { flex: 0 0 auto; padding: .55rem .85rem; border: 1px solid rgba(21, 92, 77, .16); border-radius: 999px; background: rgba(255,255,255,.72); color: #155c4d; font-size: .86rem; font-weight: 700; }
    .dashboard-section { margin-top: 1.75rem; }
    .dashboard-section-heading { display: flex; justify-content: space-between; align-items: end; gap: 1rem; margin-bottom: 1rem; }
    .dashboard-section-heading h2 { margin: 0; font-size: 1.25rem; }
    .dashboard-section-heading p { margin: .2rem 0 0; color: var(--muted); font-size: .92rem; }
    .loan-card { border-color: #b7e5d7; }
    .loan-card > span { background: #e4f7f0; color: #13805f; }
    .resource-card { display: flex; min-height: 0; flex-direction: row; align-items: center; gap: .9rem; max-width: 420px; padding: 1rem 1.2rem; }
    .resource-card > span { flex: 0 0 48px; margin: 0; }
    .resource-card h2 { margin: 0 0 .2rem; font-size: 1rem; }
    @media (max-width: 600px) { .responsable-hero { flex-direction: column; gap: .5rem; } .dashboard-section-heading { align-items: flex-start; flex-direction: column; } .resource-card { max-width: none; } }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="responsable-home">
    <section class="hero resp-hero responsable-hero">
        <div>
            <p class="eyebrow">ESPACE RESPONSABLE</p>
            <h1>Bonjour, responsable</h1>
            <p>Retrouvez en un coup d’œil les outils nécessaires à la gestion des prêts.</p>
        </div>
        <span class="responsable-role">✓ Gestion des prêts</span>
    </section>

    <section class="dashboard-section" aria-labelledby="loans-heading">
        <div class="dashboard-section-heading">
            <div>
                <h2 id="loans-heading">Gestion des prêts</h2>
                <p>Choisissez une action pour continuer.</p>
            </div>
        </div>
        <div class="dashboard-grid">
            <a class="dash-card loan-card" href="<?= $escape($base_url) ?>responsable/emprunts/nouveau"><span aria-hidden="true">＋</span><h2>Nouveau prêt</h2><p>Enregistrer un emprunt pour un membre</p></a>
            <a class="dash-card" href="<?= $escape($base_url) ?>responsable/emprunts"><span aria-hidden="true">↗</span><h2>Prêts en cours</h2><p>Rechercher un prêt et enregistrer un retour</p></a>
            <a class="dash-card" href="<?= $escape($base_url) ?>responsable/emprunts/retards"><span aria-hidden="true">⚠</span><h2>Retards</h2><p>Consulter les retours à traiter</p></a>
            <a class="dash-card" href="<?= $escape($base_url) ?>responsable/emprunts/historique"><span aria-hidden="true">◷</span><h2>Historique</h2><p>Retrouver les emprunts terminés</p></a>
        </div>
    </section>

    <section class="dashboard-section" aria-labelledby="resources-heading">
        <div class="dashboard-section-heading">
            <div>
                <h2 id="resources-heading">Ressources</h2>
                <p>Consultez les informations de la bibliothèque.</p>
            </div>
        </div>
        <a class="dash-card resource-card" href="<?= $escape($base_url) ?>bibliotheque"><span aria-hidden="true">▦</span><div><h2>Bibliothèque</h2><p>Livres, auteurs et membres</p></div></a>
    </section>
</div>
<?php
$content = ob_get_clean();
$page_scripts = '';
include __DIR__ . '/../layout.php';
