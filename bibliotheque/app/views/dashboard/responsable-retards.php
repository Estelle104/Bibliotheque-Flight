<?php
/** @var string $csp_nonce */
/** @var string $active_section */
/** @var callable(mixed): string $escape */
$title = 'Retards — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    main { max-width: 1200px; }
    .responsable-page { max-width: 1100px; margin: auto; }
    .responsable-header { padding: clamp(1.4rem, 3vw, 2rem); margin-bottom: 1.25rem; border: 1px solid #cceadd; border-radius: 18px; background: linear-gradient(120deg, #e1f7ee, #f7fcf9); }
    .responsable-header .eyebrow { margin-top: 0; color: #167558; }
    .responsable-header h1 { margin: .2rem 0 .4rem; color: #155c4d; }
    .responsable-header p:last-child { margin-bottom: 0; }
    .responsable-nav { display: flex; flex-wrap: wrap; gap: .4rem; margin: 0 0 1.25rem; padding: .45rem; border: 1px solid var(--border); border-radius: 14px; background: #edf2f8; }
    .responsable-nav a { padding: .6rem .9rem; border-radius: 10px; color: var(--text); font-size: .92rem; font-weight: 600; white-space: nowrap; transition: background .16s ease, color .16s ease, box-shadow .16s ease; }
    .responsable-nav a:hover, .responsable-nav a.current { background: var(--panel); color: #155c4d; text-decoration: none; box-shadow: 0 2px 8px rgba(31,55,88,.08); }
    .responsable-nav a:focus-visible { outline: 3px solid rgba(21,92,77,.3); outline-offset: 2px; }
    .responsable-page .card { padding: clamp(1rem, 2.5vw, 1.5rem); border-radius: 16px; }
    @media(max-width: 700px) { .responsable-nav { gap: .25rem; } .responsable-nav a { padding: .5rem .65rem; font-size: .88rem; } }
    @media(prefers-reduced-motion: reduce) { .responsable-nav a { transition: none; } }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="responsable-page">
    <section class="responsable-header">
        <p class="eyebrow">ESPACE RESPONSABLE · PRÊTS</p>
        <h1>Retards à traiter</h1>
        <p class="muted">Consultez les emprunts en retard et suivez les retours à effectuer.</p>
    </section>
    <?php include __DIR__ . '/_responsable-emprunts-nav.php'; ?>
    <section class="card">
        <?php include __DIR__ . '/_retards-list.php'; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
$page_scripts = '';
include __DIR__ . '/../layout.php';
