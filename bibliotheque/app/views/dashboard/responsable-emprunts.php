<?php
/** @var string $page_title */
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var string $csrf_token */
/** @var string $loan_state */
/** @var bool $can_return */
/** @var string $active_section */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$title = $page_title . ' — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .loans-page { max-width:1100px; margin:auto; }
    .loans-header { margin-bottom:1.2rem; }
    .loans-header h1 { margin:.25rem 0; }
    .responsable-nav { display:flex; flex-wrap:wrap; gap:.5rem; margin:1rem 0 1.5rem; padding:.45rem; background:#e9eff8; border-radius:12px; }
    .responsable-nav a { padding:.55rem .85rem; border-radius:8px; color:var(--text); white-space:nowrap; }
    .responsable-nav a:hover,.responsable-nav a.current { background:var(--panel); text-decoration:none; color:var(--accent); box-shadow:0 2px 8px rgba(31,55,88,.08); }
    .loan-panel { background:var(--panel); border:1px solid var(--border); border-radius:16px; padding:1.4rem; box-shadow:0 8px 24px rgba(31,55,88,.06); }
    .loan-toolbar { display:flex; gap:.7rem; align-items:center; flex-wrap:wrap; }
    .loan-toolbar input { flex:1; min-width:200px; }
    .loan-toolbar button,.primary-link,.loan-actions button { width:auto; margin:0; }
    .primary-link { display:inline-block; padding:.65rem .9rem; border-radius:8px; background:var(--accent); color:#fff; font-weight:700; }
    .primary-link:hover { text-decoration:none; }
    .loan-toolbar button { padding:.7rem 1rem; }
    .loan-table { overflow-x:auto; }
    .loan-table table { margin-top:.5rem; }
    .loan-table tbody tr:hover { background:#f5f8fd; }
    .loan-actions { white-space:nowrap; }
    .loan-actions button { padding:.45rem .7rem; }
    .state-badge { display:inline-block; padding:.2rem .55rem; border-radius:999px; background:#e2e8f0; font-size:.85rem; }
    .state-active { background:#dbeafe; color:#1d4ed8; }
    .pagination { display:flex; align-items:center; justify-content:center; gap:.7rem; margin-top:1rem; }
    .pagination button { width:auto; margin:0; padding:.4rem .7rem; }
    .loan-notice { padding:.75rem 1rem; border-radius:8px; }
    .loan-notice.success { color:#166534; background:#dcfce7; }
    .loan-notice.error { color:#991b1b; background:#fee2e2; }
    @media(max-width:700px) { .responsable-nav { gap:.25rem; } .responsable-nav a { padding:.5rem; font-size:.9rem; } }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="loans-page">
    <div class="loans-header">
        <p class="eyebrow">ESPACE RESPONSABLE · PRÊTS</p>
        <h1><?= $escape($page_title) ?></h1>
        <p class="muted"><?= $can_return ? 'Consultez les prêts en cours et enregistrez les retours.' : 'Consultez les emprunts clôturés.' ?></p>
    </div>
    <?php include __DIR__ . '/_responsable-emprunts-nav.php'; ?>
    <section class="loan-panel">
        <div class="loan-toolbar">
            <form id="loan-filters" class="loan-toolbar">
                <input name="q" placeholder="Rechercher un livre ou un membre…" aria-label="Rechercher un livre ou un membre">
                <button type="submit">Rechercher</button>
            </form>
            <?php if ($can_return): ?><a class="primary-link" href="<?= $escape($base_url) ?>responsable/emprunts/nouveau">+ Nouveau prêt</a><?php endif; ?>
        </div>
        <p id="loan-count" class="muted">Chargement des emprunts…</p>
        <div id="loan-list" class="loan-table" aria-live="polite"></div>
        <div id="loan-pagination" class="pagination"></div>
        <p id="loan-status" class="loan-notice" role="status" hidden></p>
    </section>
    <input id="csrf-token" type="hidden" value="<?= $escape($csrf_token) ?>">
</div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const base = <?= $json($base_url) ?>;
const loanState = <?= $json($loan_state) ?>;
const canReturn = <?= $can_return ? 'true' : 'false' ?>;
const csrfToken = document.querySelector('#csrf-token').value;
const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
}[character]));
let loanPage = 1;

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

async function loadLoans() {
    const query = new URLSearchParams(new FormData(document.querySelector('#loan-filters')));
    query.set('etat', loanState);
    query.set('page', String(loanPage));
    const data = await request(`emprunts?${query}`);
    const loans = data.emprunts || [];
    document.querySelector('#loan-count').textContent = `${data.total ?? loans.length} emprunt(s)`;
    document.querySelector('#loan-list').innerHTML = loans.length ? `<table>
        <thead><tr><th>Livre</th><th>Membre</th><th>Date du prêt</th><th>Retour prévu</th><th>État</th>${canReturn ? '<th>Action</th>' : ''}</tr></thead>
        <tbody>${loans.map(loan => `<tr>
            <td>${escapeHtml(loan.livre)}</td>
            <td>${escapeHtml(`${loan.membre_prenom} ${loan.membre_nom}`)}</td>
            <td>${escapeHtml(loan.date_emprunt)}</td>
            <td>${escapeHtml(loan.date_retour)}</td>
            <td><span class="state-badge ${loan.etat === 'en cours' ? 'state-active' : ''}">${escapeHtml(loan.etat)}</span></td>
            ${canReturn ? `<td class="loan-actions"><button type="button" class="return-loan" data-id="${Number(loan.id)}">Enregistrer le retour</button></td>` : ''}
        </tr>`).join('')}</tbody></table>` : '<p class="muted">Aucun emprunt trouvé.</p>';

    const pageCount = Math.ceil((data.total || 0) / (data.parpage || 20));
    document.querySelector('#loan-pagination').innerHTML = pageCount > 1
        ? `<button type="button" data-page="${loanPage - 1}" ${loanPage <= 1 ? 'disabled' : ''}>Précédent</button><span>Page ${loanPage} / ${pageCount}</span><button type="button" data-page="${loanPage + 1}" ${loanPage >= pageCount ? 'disabled' : ''}>Suivant</button>`
        : '';
    document.querySelectorAll('#loan-pagination button:not([disabled])').forEach(button => {
        button.addEventListener('click', () => {
            loanPage = Number(button.dataset.page);
            loadLoans().catch(showLoanError);
        });
    });
    document.querySelectorAll('.return-loan').forEach(button => {
        button.addEventListener('click', () => returnLoan(button.dataset.id));
    });
}

function showLoanError(error) {
    document.querySelector('#loan-count').textContent = error.message;
}

async function returnLoan(id) {
    if (!confirm('Confirmer le retour de ce livre ?')) {
        return;
    }
    try {
        const result = await request(`emprunts/${id}/retour`, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({csrf_token: csrfToken})
        });
        const status = document.querySelector('#loan-status');
        status.className = 'loan-notice success';
        status.textContent = result.penalite_appliquee
            ? `${result.message}. Une pénalité a été appliquée après ${result.retard_jours} jour(s) de retard.`
            : `${result.message}.`;
        status.hidden = false;
        await loadLoans();
    } catch (error) {
        const status = document.querySelector('#loan-status');
        status.className = 'loan-notice error';
        status.textContent = error.message;
        status.hidden = false;
    }
}

document.querySelector('#loan-filters').addEventListener('submit', event => {
    event.preventDefault();
    loanPage = 1;
    loadLoans().catch(showLoanError);
});

loadLoans().catch(showLoanError);
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
