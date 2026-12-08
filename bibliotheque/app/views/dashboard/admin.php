<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$title = 'Administration — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    main { max-width: 1200px; }
    .admin-layout { max-width: 1100px; margin: auto; }
    .admin-top { display: flex; justify-content: space-between; align-items: flex-end; gap: 1.5rem; }
    .admin-top .eyebrow { margin-top: 0; }
    .admin-top h1 { margin: .2rem 0 .55rem; }
    .admin-intro { color: #355278; }
    .admin-role { flex: 0 0 auto; padding: .55rem .85rem; border: 1px solid rgba(37, 99, 235, .15); border-radius: 999px; background: rgba(255,255,255,.72); color: #245397; font-size: .86rem; font-weight: 700; }
    .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
    .stat { display: flex; min-height: 120px; align-items: center; gap: 1rem; padding: 1.15rem; border: 1px solid var(--border); border-radius: 16px; background: var(--panel); box-shadow: 0 8px 24px rgba(31,55,88,.06); }
    .stat-icon { display: grid; width: 48px; height: 48px; flex: 0 0 48px; place-items: center; border-radius: 14px; background: #edf4ff; font-size: 1.35rem; }
    .stat-label { display: block; color: var(--muted); font-size: .82rem; font-weight: 600; }
    .stat-value { display: block; margin-top: .15rem; color: #173b72; font-size: 1.9rem; font-weight: 800; line-height: 1.15; }
    .admin-columns { display: grid; grid-template-columns: 1.4fr 1fr; gap: 1rem; }
    .admin-section { padding: 1.35rem; border: 1px solid var(--border); border-radius: 18px; background: var(--panel); box-shadow: 0 8px 24px rgba(31,55,88,.06); }
    .section-heading { margin-bottom: 1rem; }
    .section-heading h2 { margin: 0; font-size: 1.12rem; }
    .section-heading p { margin: .25rem 0 0; color: var(--muted); font-size: .9rem; }
    .action-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
    .action { display: flex; min-height: 88px; align-items: flex-start; gap: .8rem; padding: .9rem; border: 1px solid var(--border); border-radius: 13px; color: var(--text); background: #fbfdff; transition: border-color .18s ease, background .18s ease, transform .18s ease; }
    .action:hover { border-color: #9dbcf4; background: #f0f6ff; text-decoration: none; transform: translateY(-2px); }
    .action:focus-visible { outline: 3px solid rgba(37, 99, 235, .35); outline-offset: 2px; }
    .action-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 11px; background: #edf4ff; font-size: 1.1rem; }
    .action strong, .action small { display: block; }
    .action strong { margin-top: .1rem; }
    .action small { margin-top: .25rem; color: var(--muted); line-height: 1.4; }
    .admin-note { margin-top: 1rem; padding: .9rem 1rem; border: 1px solid #fed7aa; border-radius: 12px; background: #fff7ed; color: #9a3412; font-size: .9rem; }
    @media (max-width: 860px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .admin-columns { grid-template-columns: 1fr; } }
    @media (max-width: 560px) { .admin-top { align-items: flex-start; flex-direction: column; gap: .75rem; } .action-list { grid-template-columns: 1fr; } .stats-grid { gap: .65rem; } .stat { min-height: 100px; gap: .65rem; padding: .8rem; } .stat-icon { width: 40px; height: 40px; flex-basis: 40px; } .stat-value { font-size: 1.6rem; } }
    @media (prefers-reduced-motion: reduce) { .action { transition: none; } .action:hover { transform: none; } }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="admin-layout">
    <section class="hero admin-hero admin-top">
        <div>
            <p class="eyebrow">ADMINISTRATION DE LA BIBLIOTHÈQUE</p>
            <h1>Tableau de bord</h1>
            <p class="admin-intro">Une vue d’ensemble pour piloter le catalogue, les prêts et les utilisateurs.</p>
        </div>
        <span class="admin-role">♙ Administrateur</span>
    </section>

    <section class="stats-grid" aria-label="Indicateurs de la bibliothèque">
        <article class="stat">
            <span class="stat-icon" aria-hidden="true">📚</span>
            <div><span class="stat-label">Livres au catalogue</span><strong id="stat-livres" class="stat-value">—</strong></div>
        </article>
        <article class="stat">
            <span class="stat-icon" aria-hidden="true">👥</span>
            <div><span class="stat-label">Membres</span><strong id="stat-membres" class="stat-value">—</strong></div>
        </article>
        <article class="stat">
            <span class="stat-icon" aria-hidden="true">↗</span>
            <div><span class="stat-label">Emprunts</span><strong id="stat-emprunts" class="stat-value">—</strong></div>
        </article>
        <article class="stat">
            <span class="stat-icon" aria-hidden="true">♙</span>
            <div><span class="stat-label">Responsables</span><strong id="stat-responsables" class="stat-value">—</strong></div>
        </article>
    </section>

    <div class="admin-columns">
        <section class="admin-section">
            <div class="section-heading">
                <h2>Gestion de la bibliothèque</h2>
                <p>Accédez rapidement aux opérations courantes.</p>
            </div>
            <div class="action-list">
                <a class="action" href="<?= $escape($base_url) ?>admin/livres"><span class="action-icon" aria-hidden="true">📚</span><span><strong>Livres</strong><small>Ajouter, modifier ou supprimer</small></span></a>
                <a class="action" href="<?= $escape($base_url) ?>admin/auteurs"><span class="action-icon" aria-hidden="true">✍</span><span><strong>Auteurs</strong><small>Ajouter, modifier ou supprimer</small></span></a>
                <a class="action" href="<?= $escape($base_url) ?>admin/membres"><span class="action-icon" aria-hidden="true">👥</span><span><strong>Membres</strong><small>Ajouter et gérer les adhérents</small></span></a>
                <a class="action" href="<?= $escape($base_url) ?>emprunts"><span class="action-icon" aria-hidden="true">↗</span><span><strong>Emprunts</strong><small>Suivre les prêts et les retours</small></span></a>
                <a class="action" href="<?= $escape($base_url) ?>admin/retards"><span class="action-icon" aria-hidden="true">⚠</span><span><strong>Retards</strong><small>Consulter les emprunts en retard</small></span></a>
                <a class="action" href="<?= $escape($base_url) ?>admin/parametres"><span class="action-icon" aria-hidden="true">⚙</span><span><strong>Pénalités</strong><small>Configurer les règles de pénalité</small></span></a>
            </div>
        </section>

        <section class="admin-section">
            <div class="section-heading">
                <h2>Administration des utilisateurs</h2>
                <p>Gérez les comptes ayant accès à l’application.</p>
            </div>
            <a class="action" href="<?= $escape($base_url) ?>admin/responsables">
                <span class="action-icon" aria-hidden="true">♙</span>
                <span><strong>Comptes utilisateurs</strong><small>Créer, modifier ou supprimer les comptes</small></span>
            </a>
            <div class="admin-note">Les seuls rôles disponibles sont <strong>admin</strong> et <strong>responsable</strong>.</div>
        </section>
    </div>
</div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const adminBase = <?= $json($base_url) ?>;
async function adminLoad(path) { const r = await fetch(adminBase + path, {headers:{Accept:'application/json'}}); if (!r.ok) throw new Error('Erreur'); return r.json(); }
Promise.all([adminLoad('livres'), adminLoad('membres'), adminLoad('emprunts'), adminLoad('api/admin/responsables')]).then(([l,m,e,u]) => { document.querySelector('#stat-livres').textContent=l.total ?? l.livres?.length ?? 0; document.querySelector('#stat-membres').textContent=m.total ?? m.membres?.length ?? 0; document.querySelector('#stat-emprunts').textContent=e.total ?? e.emprunts?.length ?? 0; document.querySelector('#stat-responsables').textContent=u.responsables?.length ?? 0; }).catch(() => {});
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
