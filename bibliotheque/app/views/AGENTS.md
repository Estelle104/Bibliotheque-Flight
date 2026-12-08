# AGENTS — PHP views

Read the root [AGENTS.md](../../AGENTS.md) first. Security rules: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML templates and fragments live in `app/views/` as PHP files. Controllers use `$app->render('name', $data)` and Flight's built-in PHP view engine.

## Conventions

1. Full pages buffer `$page_head`, `$content`, and `$page_scripts`, then include `layout.php`. The layout is shared; do not duplicate its document structure.
2. Partials are included with a fixed relative path, for example `include __DIR__ . '/_partial.php';`. They share the current view variables.
3. Use `$escape($value)` for dynamic HTML text and attributes. Use `$json($value)` when embedding data in inline JavaScript.
4. Available shared values include `base_url`, `app_env`, `csp_nonce`, `csrf_token`, and `is_authenticated`; prefer them over hardcoded URLs or generating another nonce.
5. Add `nonce="<?= $escape($csp_nonce) ?>"` to inline `<script>` and `<style>` elements.
6. Keep database access and business logic in controllers/services. Do not read environment variables or request superglobals in views.
7. JSON APIs return from controllers and do not render templates.
