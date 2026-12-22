@extends('layout')
@section('body')
<style>
.top{display:flex;gap:6px;position:sticky;top:0;padding:8px 0;z-index:5}
.top input[type=search]{flex:1;font-size:15px;padding:9px 12px}
#stat{color:#1f2328;font-size:12px;margin:0 0 4px;font-weight:500}
.row{box-shadow:0 1px 3px #0002;display:grid;grid-template-columns:64px 1fr auto;gap:12px;align-items:center;background:#fff;border:1px solid var(--line);border-left:4px solid #9ca3af;border-radius:8px;padding:8px 12px;margin:5px 0}
.row.VVIP{border-left-color:#b8860b}.row.VIP{border-left-color:#7b2cbf}.row.Employee{border-left-color:#2563eb}.row.Dealer{border-left-color:#15803d}
.row.done{background:#fffafa}
.env{font-weight:700;font-size:15px;background:#1f2328;color:#fff;border-radius:6px;text-align:center;padding:5px 0}
.nm{font-weight:600;font-size:14.5px;line-height:1.25}
.meta{font-size:12.5px;color:var(--mut);margin-top:1px}
.tag{display:inline-block;padding:0 7px;border-radius:99px;font-size:11px;font-weight:600;color:#fff;background:#6b7280;margin-right:5px;vertical-align:1px}
.tag.VVIP{background:#b8860b}.tag.VIP{background:#7b2cbf}.tag.Employee{background:#2563eb}.tag.Dealer{background:#15803d}
.chip{display:inline-block;font-size:11.5px;font-weight:600;padding:1px 8px;border-radius:99px;margin-top:3px}
.chip.reg{background:#fde8e8;color:#b91c1c}
.chip.walk{background:#fff1d6;color:#92600a}
.acts{display:flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.acts button{font-size:12.5px;padding:6px 11px;border-radius:6px}
.ok{font-size:12px;font-weight:600;color:#15803d;background:#e8f6ee;border-radius:6px;padding:6px 10px;white-space:nowrap}
.ok a{font-weight:400;font-size:11px;margin-left:4px;color:#6b7280}
.empty{background:#fff;border:1px dashed #d1d5db;border-radius:8px;padding:16px;text-align:center;color:var(--mut)}
dialog{border:0;border-radius:10px;padding:14px 16px;width:340px;max-width:94%;box-shadow:0 10px 30px #0004}
dialog h3{margin:0 0 8px;font-size:15px}dialog input,dialog select{width:100%;margin:3px 0}
dialog::backdrop{background:#0005}
@media(max-width:640px){.row{grid-template-columns:54px 1fr}.acts{grid-column:1/-1;justify-content:flex-start}}
</style>
<div class="top"><input id="q" type="search" placeholder="Search envelope no / name / phone / zone / area…" autofocus>
<select id="f"><option value="">All</option><option value="pending">Pending</option><option value="registered">Registered</option></select>
<button class="gry" onclick="wi.showModal()">+ Walk-in</button></div>
<div id="stat"></div><div id="res"></div>
<dialog id="wi"><h3>Add walk-in guest</h3>
<input id="w_name" placeholder="Name *"><input id="w_env" placeholder="Envelope no">
<select id="w_cat"><option>Dealer</option><option>VIP</option><option>VVIP</option><option>Employee</option><option>Other</option></select>
<input id="w_co" placeholder="Company"><input id="w_zone" placeholder="Zone"><input id="w_area" placeholder="Area"><input id="w_ph" placeholder="Phone">
<div style="display:flex;gap:6px;margin-top:8px"><button class="red" onclick="addWalk()">Save &amp; register</button><button class="gry" onclick="wi.close()">Cancel</button></div></dialog>
<script>
const ADMIN = {{ auth()->user()->role === 'admin' ? 'true' : 'false' }};
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const H = {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json'};
const $=s=>document.querySelector(s);
const esc=s=>(s==null?'':s).toString().replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const hm=s=>esc((s||'').slice(11,16));
let timer,seq=0;
function card(g){
 const reg=g.registered;
 const meta=[g.company, g.zone?'Zone: '+g.zone:'', g.area, g.phone].filter(Boolean).map(esc).join(' · ');
 let h=`<div class="row ${esc(g.category)} ${reg?'done':''}" id="g${g.id}">`;
 h+=`<div class="env">${esc(g.envelope_no)||'—'}</div>`;
 h+=`<div><div class="nm">${esc(g.name)} <span class="tag ${esc(g.category)}">${esc(g.category)}</span></div>`;
 h+=`<div class="meta">${meta||'&nbsp;'}${g.note?' · 📝 '+esc(g.note):''}</div>`;
 if(reg) h+=`<span class="chip reg">⚠ Already registered · ${hm(g.registered_at)} · ${esc(g.registered_by)}</span>`;
 if(g.walk_in) h+=` <span class="chip walk">Walk-in</span>`;
 h+=`</div><div class="acts">`;
 if(!reg) h+=`<button class="red" onclick="act(${g.id},'register')">Register</button>`;
 else{
  h+= g.gift_given?`<span class="ok">🎁 Gift ✓ ${hm(g.gift_at)}${ADMIN?`<a href="#" onclick="act(${g.id},'ungift');return false">undo</a>`:''}</span>`:`<button class="grn" onclick="act(${g.id},'gift')">🎁 Gift</button>`;
  h+= g.lunch_given?`<span class="ok">🍽 Lunch ✓ ${hm(g.lunch_at)}${ADMIN?`<a href="#" onclick="act(${g.id},'unlunch');return false">undo</a>`:''}</span>`:`<button class="grn" onclick="act(${g.id},'lunch')">🍽 Lunch</button>`;
  if(ADMIN) h+=`<button class="gry" onclick="if(confirm('Un-register this guest?'))act(${g.id},'unregister')">Undo reg.</button>`;
 }
 return h+'</div></div>';
}
async function search(){
 const my=++seq;const q=$('#q').value.trim();
 const r=await fetch('/api/search?q='+encodeURIComponent(q)+'&filter='+$('#f').value,{headers:{'Accept':'application/json'}});
 if(r.status==401||r.status==419){location='/login';return}
 const rows=await r.json();if(my!==seq)return;
 $('#res').innerHTML=rows.map(card).join('')||'<div class="empty">No guest found. Use “+ Walk-in” to add.</div>';
 $('#stat').textContent=rows.length+' result(s)'+(rows.length==40?' — showing first 40, type more to narrow':'');
}
async function act(id,a){
 const r=await fetch(`/api/guest/${id}/${a}`,{method:'POST',headers:H});
 if(r.status==401||r.status==419){location='/login';return}
 const j=await r.json();
 if(j.error||j.message){alert(j.error||j.message);return}
 if(!j.ok&&a==='register')alert('Already registered by '+j.guest.registered_by+' at '+j.guest.registered_at);
 document.getElementById('g'+id).outerHTML=card(j.guest);
}
async function addWalk(){
 const b={name:$('#w_name').value,envelope_no:$('#w_env').value,category:$('#w_cat').value,company:$('#w_co').value,zone:$('#w_zone').value,area:$('#w_area').value,phone:$('#w_ph').value};
 const r=await fetch('/api/guest',{method:'POST',headers:H,body:JSON.stringify(b)});
 const j=await r.json();if(!j.ok){alert(j.message||'Error');return}
 wi.close();$('#q').value=b.name;search();
}
$('#q').addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,200)});
$('#f').addEventListener('change',search);search();
</script>
@endsection
