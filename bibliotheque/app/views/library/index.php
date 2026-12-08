<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$title = 'Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .library-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: .7rem; border-bottom: 1px solid var(--border); white-space: nowrap; }
    th { color: var(--muted); font-size: .85rem; }
    .badge { display: inline-block; padding: .2rem .5rem; border-radius: 999px; background: #24456d; font-size: .8rem; }
    .available { background: #dcfce7; color: #166534; }
    .unavailable { background: #fee2e2; color: #991b1b; }
    .error { color: #ff9b9b; }
    .library-grid { display: block; }
    .library-grid > .card { margin-bottom: 1rem; }
    .section-heading { display:flex; justify-content:space-between; align-items:center; }
    .section-heading h2 { margin: 0 0 .8rem; }
    .search-form { display:flex; gap:.5rem; margin-bottom:1rem; }
    .search-form input { flex:1; }
    .search-form button { width:auto; margin:0; padding:.65rem 1rem; }
    #livres tbody tr { cursor:pointer; transition:background .15s; }
    #livres tbody tr:hover { background:#f0f6ff; }
    .pagination { display:flex; gap:.4rem; justify-content:center; margin-top:1rem; }
    .pagination button { width:auto; margin:0; padding:.4rem .7rem; }
    .pagination button.active { background:#58a6ff; }
    .detail-panel { position:fixed; inset:0; display:none; place-items:center; background:rgba(30, 48, 75, .38); z-index:5; }
    .detail-panel.open { display:grid; }
    .detail-box { width:min(480px, calc(100% - 2rem)); padding:2rem; background:var(--panel); border:1px solid var(--border); border-radius:16px; }
    .detail-box header { padding:0 0 1rem; background:none; border:0; justify-content:space-between; }
    .detail-box header button { width:auto; margin:0; padding:.3rem .6rem; }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="card">
    <h1>Gestion de la bibliothèque</h1>
    <p class="muted">Consultation des données déjà enregistrées. Connectez-vous pour accéder aux listes protégées.</p>
    <p id="status" class="muted">Chargement…</p>
</div>

<div class="library-grid">
    <?php include __DIR__ . '/_livres.php'; ?>
    <?php include __DIR__ . '/_auteurs.php'; ?>
    <?php include __DIR__ . '/_membres.php'; ?>
    <?php include __DIR__ . '/_emprunts.php'; ?>
</div>
<div id="book-detail" class="detail-panel" role="dialog" aria-modal="true" aria-labelledby="detail-title"><div class="detail-box"><header><h2 id="detail-title">Détails du livre</h2><button id="close-detail" type="button">×</button></header><div id="detail-content"></div></div></div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const base = <?= $json($base_url) ?>;
const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c]));
async function load(url) {
    const response = await fetch(base + url, {headers: {Accept: 'application/json'}});
    if (!response.ok) throw new Error(response.status === 401 ? 'Connexion requise' : 'Erreur de chargement');
    return response.json();
}
function rows(items, columns, empty) {
    if (!items.length) return `<p class="muted">${empty}</p>`;
    return `<div class="table-wrap"><table><thead><tr>${columns.map(c => `<th>${c[0]}</th>`).join('')}</tr></thead><tbody>${items.map(item => `<tr>${columns.map(c => `<td>${c[1](item)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
}
let bookPage = 1, bookSearch = '';
function renderBooks(data) {
    const items = data.livres || [];
    document.querySelector('#books-total').textContent = `${data.total || 0} livre(s)`;
    document.querySelector('#livres').innerHTML = rows(items, [['Titre', x => escapeHtml(x.nom)], ['Auteur', x => escapeHtml(`${x.auteur_prenom} ${x.auteur_nom}`)], ['Type', x => escapeHtml(x.type_libelle)], ['État', x => `<span class="badge ${Number(x.est_disponible) ? 'available' : 'unavailable'}">${Number(x.est_disponible) ? 'Disponible' : 'Emprunté'}</span>`]], 'Aucun livre trouvé.');
    document.querySelectorAll('#livres tbody tr').forEach((row, i) => row.addEventListener('click', () => showBook(items[i].id)));
    const pages = Math.ceil((data.total || 0) / (data.parpage || 20));
    document.querySelector('#books-pagination').innerHTML = pages > 1 ? Array.from({length: pages}, (_, i) => `<button class="${i + 1 === bookPage ? 'active' : ''}" data-page="${i + 1}">${i + 1}</button>`).join('') : '';
    document.querySelectorAll('#books-pagination button').forEach(b => b.addEventListener('click', () => { bookPage = Number(b.dataset.page); loadBooks(); }));
}
async function loadBooks() { renderBooks(await load(`livres?page=${bookPage}&q=${encodeURIComponent(bookSearch)}`)); }
async function showBook(id) {
    const book = await load(`livres/${id}`);
    document.querySelector('#detail-content').innerHTML = `<p><strong>Auteur :</strong> ${escapeHtml(book.auteur_prenom)} ${escapeHtml(book.auteur_nom)}</p><p><strong>Type :</strong> ${escapeHtml(book.type_libelle)}</p><p><strong>Date de publication :</strong> ${escapeHtml(book.date_publication || 'Non renseignée')}</p><p><strong>Disponibilité :</strong> ${Number(book.est_disponible) ? 'Disponible' : 'Actuellement emprunté'}</p>`;
    document.querySelector('#book-detail').classList.add('open');
}
async function main() {
    try {
        const [livres, auteurs, membres, emprunts] = await Promise.all([load(`livres?page=${bookPage}`), load('auteurs'), load('membres'), load('emprunts')]);
        renderBooks(livres);
        document.querySelector('#auteurs').innerHTML = rows(auteurs.auteurs || [], [['Nom', x => escapeHtml(`${x.prenom} ${x.nom}`)]], 'Aucun auteur.');
        document.querySelector('#membres').innerHTML = rows(membres.membres || [], [['Nom', x => escapeHtml(`${x.prenom} ${x.nom}`)], ['Email', x => escapeHtml(x.email || '—')]], 'Aucun membre.');
        document.querySelector('#emprunts').innerHTML = rows(emprunts.emprunts || [], [['Livre', x => escapeHtml(x.livre_nom || x.nom_livre || `#${x.id_livre}`)], ['État', x => escapeHtml(x.etat_libelle || x.etat || '—')]], 'Aucun emprunt.');
        document.querySelector('#status').textContent = 'Données chargées depuis les routes existantes.';
    } catch (error) {
        document.querySelector('#status').innerHTML = `<span class="error">${escapeHtml(error.message)}. Utilisez POST /login puis rechargez cette page.</span>`;
    }
}
document.querySelector('#books-search').addEventListener('submit', e => { e.preventDefault(); bookSearch = new FormData(e.target).get('q'); bookPage = 1; loadBooks(); });
document.querySelector('#close-detail').addEventListener('click', () => document.querySelector('#book-detail').classList.remove('open'));
main();
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
