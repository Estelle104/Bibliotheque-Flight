<?php
/** @var array{title: string, endpoint: string, fields: list<string>} $resource */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$fields = $resource['fields'];
$title = $resource['title'];
$page_head = '';
ob_start();
?>
<div class="card">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1><?= $escape($resource['title']) ?></h1>
    <p class="muted">Ajoutez, modifiez ou supprimez les éléments existants.</p>
    <button id="new" type="button">+ Ajouter</button>
    <div id="list"><p class="muted">Chargement…</p></div>
</div>
<div id="modal" class="detail-panel">
    <div class="detail-box">
        <header><h2 id="form-title">Ajouter</h2><button id="close" type="button">×</button></header>
        <form id="form">
            <?php foreach ($fields as $field): ?>
                <label><?= $escape(ucfirst(str_replace('_', ' ', $field))) ?>
                    <input name="<?= $escape($field) ?>" <?= in_array($field, ['nom', 'prenom', 'email'], true) ? 'required' : '' ?>
                        <?php if ($field === 'email'): ?>type="email"<?php elseif ($field === 'mdp'): ?>type="password"<?php elseif ($field === 'date_publication'): ?>type="date"<?php endif; ?>>
                </label>
            <?php endforeach; ?>
            <p id="error" class="error"></p>
            <button type="submit">Enregistrer</button>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const endpoint = <?= $json($resource['endpoint']) ?>;
const base = <?= $json($base_url) ?>;
const fields = <?= $json($fields) ?>;
const modal = document.querySelector('#modal'), form = document.querySelector('#form');
let editing = null;
const esc = v => String(v ?? '').replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c]));
async function req(path,opt={}){const r=await fetch(base+path,{...opt,headers:{Accept:'application/json','Content-Type':'application/x-www-form-urlencoded'}});const d=await r.json();if(!r.ok)throw Error(d.erreur||'Erreur');return d}
async function load(){const d=await req(endpoint), key=endpoint.includes('responsables')?'responsables':endpoint;const rows=d[key]||[];document.querySelector('#list').innerHTML=rows.length?`<table><thead><tr>${fields.map(f=>`<th>${esc(f)}</th>`).join('')}<th>Actions</th></tr></thead><tbody>${rows.map(x=>`<tr>${fields.map(f=>`<td>${esc(f==='mdp'?'••••••':x[f])}</td>`).join('')}<td><button class="edit small-btn" data-row="${esc(JSON.stringify(x))}">Modifier</button> <button class="del small-btn" data-id="${Number(x.id)}">Supprimer</button></td></tr>`).join('')}</tbody></table>`:'<p class="muted">Aucun élément trouvé.</p>';document.querySelectorAll('.edit').forEach(b=>b.onclick=()=>open(JSON.parse(b.dataset.row)));document.querySelectorAll('.del').forEach(b=>b.onclick=()=>remove(b.dataset.id));}
function open(row=null){editing=row?.id||null;form.reset();document.querySelector('#form-title').textContent=editing?'Modifier':'Ajouter';if(row)fields.forEach(f=>{if(form.elements[f])form.elements[f].value=row[f]||''});modal.classList.add('open')}
async function remove(id){if(confirm('Supprimer cet élément ?')){await req(endpoint+'/'+id,{method:'DELETE'});load()}}
form.onsubmit=async e=>{e.preventDefault();try{await req(endpoint+(editing?'/'+editing:''),{method:editing?'PUT':'POST',body:new URLSearchParams(new FormData(form))});modal.classList.remove('open');load()}catch(x){document.querySelector('#error').textContent=x.message}};document.querySelector('#new').onclick=()=>open();document.querySelector('#close').onclick=()=>modal.classList.remove('open');load();
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
