<?php
/** @var string $base_url */
/** @var string $csrf_token */
/** @var callable(mixed): string $escape */
$title = 'Connexion — Bibliothèque';
$page_head = '';
$page_scripts = '';
ob_start();
?>
<div class="auth-card">
    <div class="brand-mark">B</div>
    <p class="eyebrow">ESPACE SÉCURISÉ</p>
    <h1>Bienvenue</h1>
    <p class="muted">Connectez-vous à votre espace bibliothèque.</p>
    <?php if (!empty($erreur)): ?><div class="alert"><?= $escape($erreur) ?></div><?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>login">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" required autocomplete="email">
        <label for="mdp">Mot de passe</label>
        <input id="mdp" name="mdp" type="password" required autocomplete="current-password">
        <button type="submit">Se connecter</button>
    </form>
</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
