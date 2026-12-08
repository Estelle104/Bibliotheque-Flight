<?php
/** @var string $csp_nonce */
/** @var string $base_url */
/** @var callable(mixed): string $escape */
/** @var callable(mixed): string $json */
$title = 'Gestion des membres';
ob_start();
?>
<style nonce="<?= $escape($csp_nonce) ?>">
    .members-page { max-width: 1120px; margin: 0 auto; }
    .members-header { display:flex; justify-content:space-between; align-items:end; margin-bottom:1.5rem; gap:1rem; }
    .members-header h1 { margin:.25rem 0; }
    .members-header p { margin:0; }
    .member-panel { background:var(--panel); border:1px solid var(--border); border-radius:18px; padding:1.5rem; box-shadow:0 10px 30px rgba(31,55,88,.07); }
    .member-toolbar { display:flex; justify-content:space-between; align-items:center; gap:1rem; padding-bottom:1.2rem; border-bottom:1px solid var(--border); }
    .member-search { display:flex; gap:.6rem; flex:1; max-width:620px; }
    .member-search input { margin:0; }
    .member-search button, #new-member { width:auto; margin:0; white-space:nowrap; }
    .member-count { color:var(--muted); font-size:.9rem; }
    .member-table { overflow-x:auto; }
    .member-table table { margin-top:0; }
    .member-table tbody tr:hover { background:#f5f8fd; }
    .member-name { display:flex; align-items:center; gap:.7rem; }
    .member-avatar { width:34px; height:34px; border-radius:50%; display:grid; place-items:center; background:#dbeafe; color:#1d4ed8; font-weight:700; }
    .member-actions { white-space:nowrap; }
    .member-actions .small-btn { display:inline-block; width:auto; margin:0 .2rem 0 0; }
    .member-actions .remove { color:#b42318; }
    @media(max-width:700px) { .members-header,.member-toolbar { display:block; } .member-search { margin:1rem 0; max-width:none; } #new-member { width:100%; } }
</style>
<?php
$page_head = ob_get_clean();
ob_start();
?>
<div class="members-page">
    <div class="members-header"><div><p class="eyebrow">ADMINISTRATION · ADHÉRENTS</p><h1>Gestion des membres</h1><p class="muted">Gérez facilement les personnes inscrites à la bibliothèque.</p></div><a class="muted" href="<?= $escape($base_url) ?>admin">← Retour au tableau de bord</a></div>
    <section class="member-panel">
        <div class="member-toolbar"><form id="member-search" class="member-search"><input name="q" placeholder="Rechercher par nom, prénom ou email…" aria-label="Rechercher un membre"><button type="submit">Rechercher</button></form><button id="new-member" type="button">+ Nouveau membre</button></div>
        <p id="member-count" class="member-count">Chargement des membres…</p>
        <div id="member-list" class="member-table"><p class="muted">Chargement…</p></div>
    </section>
</div>
<div id="member-modal" class="detail-panel"><div class="detail-box"><header><h2 id="modal-title">Nouveau membre</h2><button id="close-modal" type="button">×</button></header><form id="member-form"><label>Nom<input name="nom" required></label><label>Prénom<input name="prenom" required></label><label>Téléphone<input name="telephone"></label><label>Email<input name="email" type="email"></label><label>Date de naissance<input name="date_naissance" type="date"></label><p id="form-error" class="error"></p><button type="submit">Enregistrer</button></form></div></div>
<?php
$content = ob_get_clean();
ob_start();
?>
<script nonce="<?= $escape($csp_nonce) ?>">
const base=<?= $json($base_url) ?>, modal=document.querySelector('#member-modal'), form=document.querySelector('#member-form'); let editing=null;
const esc=v=>String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c]));
async function req(path,opt={}){const r=await fetch(base+path,{...opt,headers:{Accept:'application/json','Content-Type':'application/x-www-form-urlencoded'}});const d=await r.json();if(!r.ok)throw Error(d.erreur||'Erreur');return d}
async function loadMembers(){const q=new URLSearchParams(new FormData(document.querySelector('#member-search')));const d=await req('membres?'+q);const ms=d.membres||[];document.querySelector('#member-count').textContent=`${d.total??ms.length} membre(s)`;document.querySelector('#member-list').innerHTML=ms.length?`<table><thead><tr><th>Membre</th><th>Email</th><th>Téléphone</th><th>Date de naissance</th><th>Actions</th></tr></thead><tbody>${ms.map(m=>`<tr><td><div class="member-name"><span class="member-avatar">${esc((m.prenom||'?')[0])}</span><strong>${esc(m.prenom)} ${esc(m.nom)}</strong></div></td><td>${esc(m.email||'—')}</td><td>${esc(m.telephone||'—')}</td><td>${esc(m.date_naissance||'—')}</td><td class="member-actions"><button class="edit small-btn" data-member='${JSON.stringify(m)}'>Modifier</button><button class="remove small-btn" data-id="${m.id}">Supprimer</button></td></tr>`).join('')}</tbody></table>`:'<p class="muted">Aucun membre trouvé.</p>';document.querySelectorAll('.edit').forEach(b=>b.onclick=()=>openForm(JSON.parse(b.dataset.member)));document.querySelectorAll('.remove').forEach(b=>b.onclick=()=>removeMember(b.dataset.id));}
function openForm(m){editing=m?.id||null;form.reset();document.querySelector('#modal-title').textContent=editing?'Modifier le membre':'Nouveau membre';if(m)Object.keys(m).forEach(k=>{if(form.elements[k])form.elements[k].value=m[k]||''});modal.classList.add('open')}
async function removeMember(id){if(confirm('Supprimer ce membre ?')){await req('membres/'+id,{method:'DELETE'});loadMembers()}}
form.onsubmit=async e=>{e.preventDefault();try{await req('membres'+(editing?'/'+editing:''),{method:editing?'PUT':'POST',body:new URLSearchParams(new FormData(form))});modal.classList.remove('open');loadMembers()}catch(x){document.querySelector('#form-error').textContent=x.message}};
document.querySelector('#new-member').onclick=()=>openForm(null);document.querySelector('#close-modal').onclick=()=>modal.classList.remove('open');document.querySelector('#member-search').onsubmit=e=>{e.preventDefault();loadMembers()};loadMembers();
</script>
<?php
$page_scripts = ob_get_clean();
include __DIR__ . '/../layout.php';
