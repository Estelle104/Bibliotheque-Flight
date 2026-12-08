<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var string $csrf_token */
/** @var string $active_section */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$title = 'Nouveau prêt — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .new-loan-page { max-width:900px; margin:auto; }
    .new-loan-header h1 { margin:.25rem 0; }
    .responsable-nav { display:flex; flex-wrap:wrap; gap:.5rem; margin:1rem 0 1.5rem; padding:.45rem; background:#e9eff8; border-radius:12px; }
    .responsable-nav a { padding:.55rem .85rem; border-radius:8px; color:var(--text); white-space:nowrap; }
    .responsable-nav a:hover,.responsable-nav a.current { background:var(--panel); text-decoration:none; color:var(--accent); box-shadow:0 2px 8px rgba(31,55,88,.08); }
    .new-loan-panel { background:var(--panel); border:1px solid var(--border); border-radius:16px; padding:1.5rem; box-shadow:0 8px 24px rgba(31,55,88,.06); }
    .lookups { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
    .lookup { padding:1rem; border:1px solid var(--border); border-radius:12px; }
    .lookup form { display:grid; grid-template-columns:minmax(0, 1fr) auto; gap:.5rem; }
    .lookup form label { grid-column:1 / -1; margin:0; }
    .lookup form input { min-width:0; }
    .lookup button { width:auto; margin:0; padding:.65rem .8rem; }
    .lookup select { margin-top:.8rem; }
    .lookup-summary { min-height:1.4rem; margin:.5rem 0 0; color:var(--muted); font-size:.88rem; }
    .lookup-pagination { display:flex; align-items:center; justify-content:center; gap:.6rem; margin-top:.6rem; }
    .lookup-pagination button { width:auto; margin:0; padding:.3rem .6rem; }
    .due-date { max-width:320px; }
    .form-actions { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; margin-top:1rem; }
    .form-actions button { width:auto; margin:0; padding:.8rem 1rem; }
    .form-notice { margin-top:1rem; padding:.75rem 1rem; border-radius:8px; }
    .form-notice.success { color:#166534; background:#dcfce7; }
    .form-notice.error { color:#991b1b; background:#fee2e2; }
    @media(max-width:700px) { .lookups { grid-template-columns:1fr; } .responsable-nav { gap:.25rem; } .responsable-nav a { padding:.5rem; font-size:.9rem; } }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="new-loan-page">
    <div class="new-loan-header">
        <p class="eyebrow">ESPACE RESPONSABLE · PRÊTS</p>
        <h1>Nouveau prêt</h1>
        <p class="muted">Recherchez le livre et le membre pour éviter de parcourir de longues listes.</p>
    </div>
    <?php include __DIR__ . '/_responsable-emprunts-nav.php'; ?>

    <section class="new-loan-panel">
        <div class="lookups">
            <div class="lookup">
                <form id="book-search">
                    <label for="book-query">Rechercher un livre</label>
                    <input id="book-query" name="q" placeholder="Titre, auteur ou type…" autocomplete="off">
                    <button type="submit">Rechercher</button>
                </form>
                <select id="book-select" name="id_livre" form="loan-form" required aria-label="Livre disponible">
                    <option value="">Chargement…</option>
                </select>
                <p id="book-summary" class="lookup-summary" aria-live="polite"></p>
                <div id="book-pagination" class="lookup-pagination"></div>
            </div>
            <div class="lookup">
                <form id="member-search">
                    <label for="member-query">Rechercher un membre</label>
                    <input id="member-query" name="q" placeholder="Nom, prénom ou courriel…" autocomplete="off">
                    <button type="submit">Rechercher</button>
                </form>
                <select id="member-select" name="id_membre" form="loan-form" required aria-label="Membre">
                    <option value="">Chargement…</option>
                </select>
                <p id="member-summary" class="lookup-summary" aria-live="polite"></p>
                <div id="member-pagination" class="lookup-pagination"></div>
            </div>
        </div>

        <form id="loan-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <label class="due-date" for="date_retour">Date de retour prévue</label>
            <input class="due-date" id="date_retour" name="date_retour" type="date" required>
            <div class="form-actions">
                <button type="submit">Créer le prêt</button>
                <a href="<?= $escape($base_url) ?>responsable/emprunts">Voir les prêts en cours</a>
            </div>
            <p id="loan-status" class="form-notice" role="status" hidden></p>
        </form>
    </section>
</div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const base = <?= $json($base_url) ?>;
const bookSelect = document.querySelector('#book-select');
const memberSelect = document.querySelector('#member-select');

async function request(path, options = {}) {
    const response = await fetch(base + path, {
        ...options,
        headers: {Accept: 'application/json', ...(options.headers || {})}
    });
    const result = await response.json();
    if (!response.ok) {
        throw new Error(result.erreur || 'Une erreur est survenue.');
    }
    return result;
}

function renderLookupPages(container, currentPage, pageCount, loadPage) {
    container.innerHTML = pageCount > 1
        ? `<button type="button" ${currentPage <= 1 ? 'disabled' : ''} data-page="${currentPage - 1}">Précédent</button><span>Page ${currentPage} / ${pageCount}</span><button type="button" ${currentPage >= pageCount ? 'disabled' : ''} data-page="${currentPage + 1}">Suivant</button>`
        : '';
    container.querySelectorAll('button:not([disabled])').forEach(button => {
        button.addEventListener('click', () => loadPage(Number(button.dataset.page)));
    });
}

async function loadBooks(page = 1) {
    const query = new URLSearchParams(new FormData(document.querySelector('#book-search')));
    query.set('page', String(page));
    const data = await request(`livres?${query}`);
    const availableBooks = (data.livres || []).filter(book => Number(book.est_disponible) === 1);
    bookSelect.replaceChildren(new Option(
        availableBooks.length ? 'Choisir un livre disponible' : 'Aucun livre disponible sur cette page',
        ''
    ));
    availableBooks.forEach(book => {
        bookSelect.add(new Option(`${book.nom} — ${book.auteur_prenom} ${book.auteur_nom}`, book.id));
    });
    document.querySelector('#book-summary').textContent =
        `${availableBooks.length} livre(s) disponible(s) affiché(s), ${data.total} résultat(s) au total.`;
    renderLookupPages(
        document.querySelector('#book-pagination'),
        page,
        Math.ceil((data.total || 0) / (data.parpage || 20)),
        loadBooks
    );
}

async function loadMembers(page = 1) {
    const query = new URLSearchParams(new FormData(document.querySelector('#member-search')));
    query.set('page', String(page));
    const data = await request(`membres?${query}`);
    const members = data.membres || [];
    memberSelect.replaceChildren(new Option(
        members.length ? 'Choisir un membre' : 'Aucun membre trouvé sur cette page',
        ''
    ));
    members.forEach(member => {
        const penalty = member.penalise_jusqua ? ` — pénalisé jusqu’au ${member.penalise_jusqua}` : '';
        memberSelect.add(new Option(`${member.prenom} ${member.nom}${penalty}`, member.id));
    });
    document.querySelector('#member-summary').textContent =
        `${members.length} membre(s) affiché(s) sur ${data.total} résultat(s). Affinez la recherche si nécessaire.`;
    renderLookupPages(
        document.querySelector('#member-pagination'),
        page,
        Math.ceil((data.total || 0) / (data.parpage || 20)),
        loadMembers
    );
}

function showStatus(message, isError = false) {
    const status = document.querySelector('#loan-status');
    status.className = `form-notice ${isError ? 'error' : 'success'}`;
    status.textContent = message;
    status.hidden = false;
}

document.querySelector('#book-search').addEventListener('submit', event => {
    event.preventDefault();
    loadBooks().catch(error => {
        document.querySelector('#book-summary').textContent = error.message;
    });
});
document.querySelector('#member-search').addEventListener('submit', event => {
    event.preventDefault();
    loadMembers().catch(error => {
        document.querySelector('#member-summary').textContent = error.message;
    });
});

document.querySelector('#loan-form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    if (!bookSelect.value || !memberSelect.value) {
        showStatus('Sélectionnez un livre disponible et un membre dans les résultats.', true);
        return;
    }
    try {
        const result = await request('emprunts', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(new FormData(form))
        });
        showStatus(result.message || 'Prêt enregistré.');
        form.reset();
        await loadBooks();
    } catch (error) {
        showStatus(error.message, true);
    }
});

const today = new Date();
today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
document.querySelector('#date_retour').min = today.toISOString().slice(0, 10);
Promise.all([loadBooks(), loadMembers()]).catch(error => showStatus(error.message, true));
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
