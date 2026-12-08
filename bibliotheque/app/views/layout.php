<?php
/** @var string $title */
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var string $csrf_token */
/** @var string $content */
/** @var bool $is_authenticated */
/** @var callable(mixed): string $escape */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($title ?? 'FlightPHP Skeleton') ?></title>
    <style nonce="<?= $escape($csp_nonce) ?>">
        :root {
            --bg: #f4f7fb;
            --panel: #ffffff;
            --text: #172033;
            --muted: #667085;
            --accent: #2563eb;
            --border: #dbe3ef;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: linear-gradient(135deg, #f8fbff 0%, #eef4fb 100%);
            color: var(--text);
            line-height: 1.5;
            min-height: 100vh;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        header {
            border-bottom: 1px solid var(--border);
            padding: 1rem 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
            background: rgba(255, 255, 255, .92);
            box-shadow: 0 2px 14px rgba(31, 55, 88, .06);
        }
        header .brand { font-weight: 700; letter-spacing: 0.02em; }
        header nav { display: flex; gap: 1rem; font-size: 0.95rem; }
        .logout-form { margin-left: auto; }
        .logout-form button { width: auto; margin: 0; padding: .6rem .9rem; }
        @media(max-width:700px) { header { flex-wrap:wrap; } .logout-form { margin-left:0; } }
        main { max-width: 720px; margin: 2rem auto; padding: 0 1.5rem; }
        .card {
            background: var(--panel);
            box-shadow: 0 8px 24px rgba(31, 55, 88, .07);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        h1 { margin-top: 0; font-size: 1.75rem; }
        .muted { color: var(--muted); font-size: 0.9rem; }
        ul.posts { list-style: none; padding: 0; margin: 0; }
        ul.posts li { padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
        ul.posts li:last-child { border-bottom: none; }
        code {
            background: #eef3f9;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-size: 0.9em;
        }
        .auth-card { max-width: 430px; margin: 5rem auto; background: var(--panel); padding: 2.5rem; border: 1px solid var(--border); border-radius: 18px; box-shadow: 0 20px 60px #0005; }
        .brand-mark { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 12px; background: var(--accent); font-size: 1.4rem; font-weight: 800; }
        .eyebrow { color: var(--accent); font-size: .75rem; font-weight: 700; letter-spacing: .12em; }
        label { display: block; margin: 1.1rem 0 .35rem; font-size: .9rem; }
        input { width: 100%; padding: .8rem; border-radius: 8px; border: 1px solid var(--border); background: #fbfdff; color: var(--text); }
        button { width: 100%; margin-top: 1.5rem; padding: .85rem; border: 0; border-radius: 8px; background: var(--accent); color: white; font-weight: 700; cursor: pointer; }
        .alert { padding: .75rem; margin-top: 1rem; color: #991b1b; background: #fee2e2; border-radius: 8px; }
        .hero { position: relative; overflow: hidden; padding: clamp(1.6rem, 4vw, 3rem); border: 1px solid var(--border); border-radius: 22px; margin-bottom: 1.5rem; box-shadow: 0 16px 40px rgba(31, 55, 88, .08); }
        .hero h1 { margin: .2rem 0 .55rem; font-size: clamp(2rem, 4vw, 2.65rem); letter-spacing: -.04em; }
        .hero p:last-child { max-width: 58ch; margin-bottom: 0; }
        .admin-hero { background: radial-gradient(ellipse at 92% 10%, rgba(255,255,255,.9), transparent 40%), linear-gradient(120deg, #dceaff, #f4f8ff); color: #173b72; }
        .resp-hero { background: radial-gradient(ellipse at 92% 10%, rgba(255,255,255,.9), transparent 40%), linear-gradient(120deg, #dff7ef, #f3fbf8); color: #155c4d; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr)); gap: 1rem; }
        .dash-card { position: relative; display: flex; min-height: 205px; flex-direction: column; align-items: flex-start; padding: 1.35rem; border-radius: 18px; background: var(--panel); border: 1px solid var(--border); color: var(--text); box-shadow: 0 8px 24px rgba(31, 55, 88, .06); transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
        .dash-card:hover { border-color: #9dbcf4; text-decoration: none; transform: translateY(-3px); box-shadow: 0 16px 32px rgba(31, 55, 88, .12); }
        .dash-card:focus-visible { outline: 3px solid rgba(37, 99, 235, .35); outline-offset: 3px; }
        .dash-card span { display: grid; width: 48px; height: 48px; place-items: center; border-radius: 14px; margin-bottom: 1rem; background: #edf4ff; color: var(--accent); font-size: 1.5rem; }
        .dash-card h2 { margin: 0 0 .4rem; font-size: 1.1rem; }
        .dash-card p { margin: 0; color: var(--muted); font-size: .92rem; }
        @media (prefers-reduced-motion: reduce) { .dash-card { transition: none; } .dash-card:hover { transform: none; } }
        .search-form { display:flex; gap:.6rem; margin:1.2rem 0; }
        .search-form button { width:auto; margin:0; padding:.7rem 1rem; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:.75rem; text-align:left; border-bottom:1px solid var(--border); }
        th { color:var(--muted); font-size:.85rem; }
        .small-btn { width:auto; margin:0; padding:.4rem .7rem; background:#eef3f9; color:var(--text); border:1px solid var(--border); }
    </style>
    <?= $page_head ?? '' ?>
</head>
<body>
    <header>
        <div class="brand">Bibliothèque</div>
        <nav>
            <a href="<?= $escape($base_url) ?>">Accueil</a>
            <a href="<?= $escape($base_url) ?>bibliotheque">Bibliothèque</a>
            <a href="<?= $escape($base_url) ?>posts">Posts</a>
        </nav>
        <?php if ($is_authenticated): ?>
        <form class="logout-form" method="post" action="<?= $escape($base_url) ?>logout">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <button type="submit">Déconnexion</button>
        </form>
        <?php endif; ?>
    </header>
    <main>
        <?= $content ?>
    </main>
    <?= $page_scripts ?? '' ?>
</body>
</html>
