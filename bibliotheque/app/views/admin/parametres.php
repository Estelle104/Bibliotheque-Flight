<?php
/** @var array{nb_jour_retard: int, penalisation: int} $configuration */
/** @var string $csrf_token */
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$title = 'Paramètres des pénalités — Bibliothèque';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .admin-settings { max-width: 760px; margin: auto; }
    .settings-form { max-width: 560px; }
    .settings-form button { width: auto; padding: .75rem 1rem; }
    .form-help { margin: .35rem 0 1rem; color: var(--muted); font-size: .9rem; }
    .notice { margin-top: 1rem; padding: .75rem 1rem; border-radius: 8px; }
    .notice.success { background: #dcfce7; color: #166534; }
    .notice.error { background: #fee2e2; color: #991b1b; }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="admin-settings">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Paramètres des pénalités</h1>
    <p class="muted">Ces règles s’appliquent lorsqu’un emprunt en retard est enregistré comme rendu.</p>
    <section class="card">
        <form id="penalty-settings" class="settings-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <label for="nb_jour_retard">Jours de retard avant pénalisation</label>
            <input id="nb_jour_retard" name="nb_jour_retard" type="number" min="0" step="1" required value="<?= $escape($configuration['nb_jour_retard']) ?>">
            <p class="form-help">0 signifie que la pénalité s’applique dès le premier jour de retard.</p>

            <label for="penalisation">Durée de la pénalité (jours)</label>
            <input id="penalisation" name="penalisation" type="number" min="1" step="1" required value="<?= $escape($configuration['penalisation']) ?>">
            <p class="form-help">Le membre ne pourra pas emprunter pendant cette durée.</p>

            <button type="submit">Enregistrer les paramètres</button>
            <p id="settings-status" class="notice" role="status" hidden></p>
        </form>
    </section>
    <p><a href="<?= $escape($base_url) ?>admin">← Retour au tableau de bord</a></p>
</div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const base = <?= $json($base_url) ?>;
const form = document.querySelector('#penalty-settings');
const status = document.querySelector('#settings-status');

form.addEventListener('submit', async event => {
    event.preventDefault();
    status.hidden = true;
    try {
        const response = await fetch(base + 'api/admin/config-retard', {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(new FormData(form))
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.erreur || 'Impossible d’enregistrer les paramètres.');
        }
        status.className = 'notice success';
        status.textContent = result.message;
    } catch (error) {
        status.className = 'notice error';
        status.textContent = error.message;
    }
    status.hidden = false;
});
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
