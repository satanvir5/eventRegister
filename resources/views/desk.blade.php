@extends('layout')
@section('body')
<style>
.top{display:flex;gap:6px;position:sticky;top:0;padding:8px 0;z-index:5}
.top input[type=search]{flex:1;font-size:15px;padding:9px 12px}
#stat{color:#1f2328;font-size:12px;margin:0 0 4px;font-weight:500}
.row{box-shadow:0 1px 3px #0002;display:grid;grid-template-columns:64px 1fr auto;gap:12px;align-items:center;background:#fff;border:1px solid var(--line);border-left:4px solid #9ca3af;border-radius:8px;padding:8px 12px;margin:5px 0}
.row.VVIP{border-left-color:#b8860b}.row.VIP{border-left-color:#7b2cbf}.row.Employee{border-left-color:#2563eb}.row.Dealer{border-left-color:#15803d}.row.Guest{border-left-color:#0891b2}
.row.done{background:#fffafa}
.env{font-weight:700;font-size:15px;background:#1f2328;color:#fff;border-radius:6px;text-align:center;padding:5px 0}
.env.none{background:#fff;color:#b91c1c;border:1px dashed #b91c1c}
.nm{font-weight:600;font-size:14.5px;line-height:1.25}
.meta{font-size:12.5px;color:var(--mut);margin-top:1px}
.tag{display:inline-block;padding:0 7px;border-radius:99px;font-size:11px;font-weight:600;color:#fff;background:#6b7280;margin-right:5px;vertical-align:1px}
.tag.VVIP{background:#b8860b}.tag.VIP{background:#7b2cbf}.tag.Employee{background:#2563eb}.tag.Dealer{background:#15803d}.tag.Guest{background:#0891b2}
.chip{display:inline-block;font-size:11.5px;font-weight:600;padding:1px 8px;border-radius:99px;margin-top:3px}
.chip.reg{background:#fde8e8;color:#b91c1c}.chip.walk{background:#fff1d6;color:#92600a}.chip.ref{background:#e0f2fe;color:#075985}.chip.miss{background:#fff1d6;color:#92600a}
.acts{display:flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.acts button{font-size:12.5px;padding:6px 11px;border-radius:6px}
.acts input.ein{width:130px;font-size:13px;padding:6px 9px}
.ok{font-size:12px;font-weight:600;color:#15803d;background:#e8f6ee;border-radius:6px;padding:6px 10px;white-space:nowrap}
.ok a{font-weight:400;font-size:11px;margin-left:4px;color:#6b7280}
.empty{background:#fff;border:1px dashed #d1d5db;border-radius:8px;padding:16px;text-align:center;color:var(--mut)}
dialog{border:0;border-radius:10px;padding:14px 16px;width:460px;max-width:94%;box-shadow:0 10px 30px #0004}
dialog h3{margin:0 0 8px;font-size:15px}dialog input,dialog select{width:100%;margin:3px 0}
dialog::backdrop{background:#0005}
#w_info{font-size:12.5px;margin:6px 0;min-height:18px}
.wr{display:flex;gap:8px;align-items:center;border-bottom:1px solid #eee;padding:5px 2px;font-size:13px}.wr .e{background:#1f2328;color:#fff;border-radius:5px;padding:1px 7px;font-weight:700;min-width:44px;text-align:center}.wr .e.n{background:#fff;color:#b91c1c;border:1px dashed #b91c1c}.wr div.t{flex:1}.wr small{color:#6b7280}
#w_pick{background:#e0f2fe;border-radius:8px;padding:8px 10px;margin:6px 0;font-size:13px}
@media(max-width:640px){.row{grid-template-columns:54px 1fr}.acts{grid-column:1/-1;justify-content:flex-start}}
</style>
<div class="top"><input id="q" type="search" placeholder="Search envelope no / name / phone / zone / area…" autofocus>
<select id="f"><option value="">All</option><option value="pending">Pending</option><option value="registered">Registered</option></select>
@if($canWalkin)<button class="gry" onclick="openWalk()">+ Walk-in</button>@endif</div>
<div id="stat"></div><div id="res"></div>
@if($canWalkin)
<dialog id="wi"><h3>Walk-in guest</h3>
<input id="w_q" placeholder="Search reference guest: envelope / name / phone / zone / area" autocomplete="off" oninput="wTyping()" style="margin:0">
<div id="w_list"></div>
<div id="w_pick" style="display:none"></div>
<div id="w_info"></div>
<input id="w_name" placeholder="Guest name">
<input id="w_rem" placeholder="Remarks">
<div style="display:flex;gap:6px;margin-top:8px"><button class="red" onclick="saveWalk()">Save &amp; register</button><button class="gry" onclick="wi.close()">Cancel</button></div></dialog>
@endif
<script>
const ADMIN = {{ auth()->user()->role === 'admin' ? 'true' : 'false' }};
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const H = {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json'};
const $=s=>document.querySelector(s);
const esc=s=>(s==null?'':s).toString().replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const hm=s=>esc((s||'').slice(11,16));
let timer,seq=0;
function card(g){
 const reg=g.registered, noEnv=!g.envelope_no;
 const meta=[g.company, g.zone?'Zone: '+g.zone:'', g.area, g.phone].filter(Boolean).map(esc).join(' · ');
 let h=`<div class="row ${esc(g.category)} ${reg?'done':''}" id="g${g.id}">`;
 h+=`<div class="env ${noEnv?'none':''}">${noEnv?'—':esc(g.envelope_no)}</div>`;
 h+=`<div><div class="nm">${esc(g.name)} <span class="tag ${esc(g.category)}">${esc(g.category)}</span></div>`;
 h+=`<div class="meta">${meta||'&nbsp;'}${g.note?' · 📝 '+esc(g.note):''}</div>`;
 if(reg) h+=`<span class="chip reg">⚠ Already registered · ${hm(g.registered_at)} · ${esc(g.registered_by)}</span> `;
 if(g.walk_in) h+=`<span class="chip walk">Walk-in</span> `;
 if(g.ref_name) h+=`<span class="chip ref">Ref #${esc(g.ref_env)} · ${esc(g.ref_name)}</span>`;
 if(noEnv&&!g.walk_in&&!reg) h+=`<span class="chip miss">Envelope no missing (optional: enter it and press Update)</span>`;
 h+=`</div><div class="acts">`;
 if(!reg){
  if(noEnv&&!g.walk_in) h+=`<input class="ein" id="e${g.id}" placeholder="Envelope no" onkeydown="if(event.key==='Enter')setEnv(${g.id})"><button class="gry" onclick="setEnv(${g.id})">Update</button>`;
  h+=`<button class="red" onclick="act(${g.id},'register')">Register</button>`;
 } else {
  h+= g.gift_given?`<span class="ok">🎁 Gift ✓ ${hm(g.gift_at)}${ADMIN?`<a href="#" onclick="act(${g.id},'ungift');return false">undo</a>`:''}</span>`:`<button class="grn" onclick="act(${g.id},'gift')">🎁 Gift</button>`;
  h+= g.lunch_given?`<span class="ok">🍽 Lunch ✓ ${hm(g.lunch_at)}${ADMIN?`<a href="#" onclick="act(${g.id},'unlunch');return false">undo</a>`:''}</span>`:`<button class="grn" onclick="act(${g.id},'lunch')">🍽 Lunch</button>`;
  if(ADMIN) h+=`<button class="gry" onclick="if(confirm('Un-register this guest?'))act(${g.id},'unregister')">Undo reg.</button>`;
 }
 return h+'</div></div>';
}
function auth401(r){ if(r.status==401||r.status==419){location='/login';return true} return false }
async function search(){
 const my=++seq;const q=$('#q').value.trim();
 const r=await fetch('/api/search?q='+encodeURIComponent(q)+'&filter='+$('#f').value,{headers:{'Accept':'application/json'}});
 if(auth401(r))return;
 const rows=await r.json();if(my!==seq)return;
 $('#res').innerHTML=rows.map(card).join('')||'<div class="empty">No guest found.</div>';
 $('#stat').textContent=rows.length+' result(s)'+(rows.length==40?' — showing first 40, type more to narrow':'');
}
async function post(url,body){
 const r=await fetch(url,{method:'POST',headers:H,body:body?JSON.stringify(body):undefined});
 if(auth401(r))return null;
 return r.json();
}
async function act(id,a){
 const j=await post(`/api/guest/${id}/${a}`); if(!j)return;
 if(j.error||j.message){alert(j.error||j.message);return}
 if(!j.ok&&a==='register')alert('Already registered by '+j.guest.registered_by+' at '+j.guest.registered_at);
 document.getElementById('g'+id).outerHTML=card(j.guest);
}
async function setEnv(id){
 const v=document.getElementById('e'+id).value.trim(); if(!v){alert('Enter envelope no');return}
 const j=await post(`/api/guest/${id}/envelope`,{envelope_no:v}); if(!j)return;
 if(j.error||j.message){alert(j.error||j.message);return}
 document.getElementById('g'+id).outerHTML=card(j.guest);
}
/* ---------- walk-in (admin + booth7): pick the reference guest by search ---------- */
let refId=null,wTimer,wMap={};
const HINT='<span style="color:#6b7280">Search and select the main guest this walk-in came with. If there is none, type name + remarks (both required).</span>';
function resetWalk(){
 refId=null;wMap={};$('#w_q').value='';$('#w_list').innerHTML='';$('#w_pick').style.display='none';
 $('#w_name').disabled=false;$('#w_name').value='';$('#w_rem').value='';$('#w_rem').placeholder='Remarks * (required if no reference)';$('#w_info').innerHTML=HINT;
}
function openWalk(){resetWalk();wi.showModal();$('#w_q').focus()}
function wTyping(){clearTimeout(wTimer);wTimer=setTimeout(wSearch,200)}
async function wSearch(){
 const q=$('#w_q').value.trim(); if(!q){$('#w_list').innerHTML='';return}
 const r=await fetch('/api/search?q='+encodeURIComponent(q),{headers:{'Accept':'application/json'}});
 if(auth401(r))return;
 const rows=(await r.json()).filter(g=>!g.walk_in).slice(0,6); wMap={};
 $('#w_list').innerHTML=rows.map(g=>{wMap[g.id]=g;
  return `<div class="wr"><span class="e ${g.envelope_no?'':'n'}">${g.envelope_no?esc(g.envelope_no):'—'}</span><div class="t"><b>${esc(g.name)}</b><br><small>${esc([g.company,g.zone,g.area,g.phone].filter(Boolean).join(' · '))}</small></div><button class="gry" onclick="chooseRef(${g.id})">Select</button></div>`}).join('')||'<div class="wr"><small>No guest found</small></div>';
}
async function chooseRef(id){
 const g=wMap[id]; if(!g)return;
 const r=await fetch(`/api/guest/${id}/walkin-next`,{headers:{'Accept':'application/json'}});
 if(auth401(r))return; const j=await r.json();
 if(j.error||j.message){alert(j.error||j.message);return}
 refId=id;$('#w_list').innerHTML='';$('#w_q').value='';
 $('#w_pick').style.display='block';
 $('#w_pick').innerHTML=`<b>Reference:</b> ${g.envelope_no?'#'+esc(g.envelope_no)+' · ':''}${esc(g.name)} <small>${esc([g.company,g.zone,g.area].filter(Boolean).join(' · '))}</small> <a href="#" onclick="clearRef();return false">change</a>`;
 $('#w_name').value=j.next_name;$('#w_name').disabled=true;$('#w_rem').placeholder='Remarks (optional)';$('#w_info').innerHTML='';
}
function clearRef(){refId=null;$('#w_pick').style.display='none';$('#w_name').disabled=false;$('#w_name').value='';$('#w_rem').placeholder='Remarks * (required if no reference)';$('#w_info').innerHTML=HINT;$('#w_q').focus()}
async function saveWalk(){
 const j=await post('/api/walkin',{reference_id:refId,name:$('#w_name').value,remarks:$('#w_rem').value});
 if(!j)return; if(!j.ok){alert(j.message||j.error||'Error');return}
 wi.close();$('#q').value=j.guest.name;search();
}
$('#q').addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,200)});
$('#f').addEventListener('change',search);search();
</script>
@endsection
