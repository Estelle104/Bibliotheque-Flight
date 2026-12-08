<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .retards-toolbar { display:flex; gap:.6rem; align-items:center; flex-wrap:wrap; margin-bottom:.8rem; }
    .retards-toolbar input { flex:1; min-width:200px; }
    .retards-toolbar button,.retards-pagination button { width:auto; margin:0; padding:.55rem .8rem; }
    .retards-table { overflow-x:auto; }
    .retards-table table { margin-top:.4rem; }
    .retards-days { color:#991b1b; font-weight:700; }
    .retards-pagination { display:flex; gap:.7rem; align-items:center; justify-content:center; margin-top:1rem; }
    .retards-error { color:#991b1b; }
</style>
<form id="retards-search" class="retards-toolbar">
    <input name="q" placeholder="Rechercher un livre ou un membre…" aria-label="Rechercher un livre ou un membre">
    <button type="submit">Rechercher</button>
</form>
<p id="retards-count" class="muted">Chargement des retards…</p>
<div id="retards-list" class="retards-table" aria-live="polite"></div>
<div id="retards-pagination" class="retards-pagination"></div>
<script nonce="<?= $escape($csp_nonce) ?>">
const base = <?= $json($base_url) ?>;
const escapeRetardHtml = value => String(value ?? '').replace(/[&<>'"]/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
}[character]));
let retardsPage = 1;

async function loadRetards() {
    const query = new URLSearchParams(new FormData(document.querySelector('#retards-search')));
    query.set('page', String(retardsPage));
    const response = await fetch(base + 'api/dashboard/retards?' + query, {
        headers: {Accept: 'application/json'}
    });
    const result = await response.json();
    if (!response.ok) {
        throw new Error(result.erreur || 'Impossible de charger les retards.');
    }

    const items = result.notifications || [];
    document.querySelector('#retards-count').textContent = `${result.total ?? items.length} emprunt(s) en retard`;
    document.querySelector('#retards-list').innerHTML = items.length ? `<table>
        <thead><tr><th>Livre</th><th>Membre</th><th>Date de retour prévue</th><th>Retard</th></tr></thead>
        <tbody>${items.map(item => `<tr>
            <td>${escapeRetardHtml(item.livre_nom)}</td>
            <td>${escapeRetardHtml(`${item.membre_prenom} ${item.membre_nom}`)}</td>
            <td>${escapeRetardHtml(item.date_retour)}</td>
            <td class="retards-days">${escapeRetardHtml(item.jours_retard)} jour(s)</td>
        </tr>`).join('')}</tbody></table>` : '<p class="muted">Aucun retard trouvé.</p>';

    const pages = Math.ceil((result.total || 0) / (result.parpage || 20));
    const pagination = document.querySelector('#retards-pagination');
    pagination.innerHTML = pages > 1
        ? `<button type="button" ${retardsPage <= 1 ? 'disabled' : ''} data-page="${retardsPage - 1}">Précédent</button><span>Page ${retardsPage} / ${pages}</span><button type="button" ${retardsPage >= pages ? 'disabled' : ''} data-page="${retardsPage + 1}">Suivant</button>`
        : '';
    pagination.querySelectorAll('button:not([disabled])').forEach(button => {
        button.addEventListener('click', () => {
            retardsPage = Number(button.dataset.page);
            loadRetards().catch(showRetardsError);
        });
    });
}

function showRetardsError(error) {
    document.querySelector('#retards-count').textContent = error.message;
    document.querySelector('#retards-list').innerHTML = '<p class="retards-error">Vérifiez votre connexion puis réessayez.</p>';
}

document.querySelector('#retards-search').addEventListener('submit', event => {
    event.preventDefault();
    retardsPage = 1;
    loadRetards().catch(showRetardsError);
});
loadRetards().catch(showRetardsError);
</script>
