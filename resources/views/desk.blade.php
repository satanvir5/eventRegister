@extends('layout')
@section('body')
<style>
.top{display:flex;flex-wrap:wrap;gap:6px;position:sticky;top:0;padding:8px 0;z-index:5}
.top input[type=search]{flex:1 1 280px;min-width:0;font-size:15px;padding:9px 12px}
#stat{color:#1f2328;font-size:12px;margin:0 0 4px;font-weight:500}
.row{box-shadow:0 1px 3px #0002;display:grid;grid-template-columns:70px 1fr auto;gap:12px;align-items:center;background:#fff;border:1px solid var(--line);border-left:4px solid #9ca3af;border-radius:8px;padding:8px 12px;margin:5px 0}
.row.VVIP{border-left-color:#b8860b}.row.VIP{border-left-color:#7b2cbf}.row.Employee{border-left-color:#2563eb}.row.Dealer{border-left-color:#15803d}.row.Guest{border-left-color:#0891b2}.row.Assigned{border-left-color:#0d9488}
.row.NotAssign{border-left-color:#9ca3af;background:#f3f4f6;border-style:dashed}
.row.done{background:#fffafa}
.env{font-weight:700;font-size:15px;background:#1f2328;color:#fff;border-radius:6px;text-align:center;padding:5px 0}
.env.none{background:#fff;color:#6b7280;border:1px dashed #9ca3af}
.env.tok{background:#0891b2}
.env.na{background:#6b7280}
.nm{font-weight:600;font-size:14.5px;line-height:1.25;word-break:break-word}
.meta{font-size:12.5px;color:var(--mut);margin-top:1px;word-break:break-word}
.tag{display:inline-block;padding:0 7px;border-radius:99px;font-size:11px;font-weight:600;color:#fff;background:#6b7280;margin-right:5px;vertical-align:1px}
.tag.VVIP{background:#b8860b}.tag.VIP{background:#7b2cbf}.tag.Employee{background:#2563eb}.tag.Dealer{background:#15803d}.tag.Guest{background:#0891b2}.tag.Assigned{background:#0d9488}.tag.NotAssign{background:#9ca3af}
.chip{display:inline-block;font-size:11.5px;font-weight:600;padding:1px 8px;border-radius:99px;margin-top:3px}
.chip.reg{background:#fde8e8;color:#b91c1c}.chip.walk{background:#fff1d6;color:#92600a}.chip.ref{background:#e0f2fe;color:#075985}.chip.miss{background:#fff1d6;color:#92600a}.chip.na{background:#e5e7eb;color:#4b5563}
.acts{display:flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.acts button{font-size:12.5px;padding:6px 11px;border-radius:6px}
.acts button.lnk{background:transparent;color:#4b5563;border:1px solid #d1d5db}
.ok{font-size:12px;font-weight:600;color:#15803d;background:#e8f6ee;border-radius:6px;padding:6px 10px;white-space:nowrap}
.ok a{font-weight:400;font-size:11px;margin-left:4px;color:#6b7280}
.empty{background:#fff;border:1px dashed #d1d5db;border-radius:8px;padding:16px;text-align:center;color:var(--mut)}
/* ---- popups: responsive + scrollable ---- */
dialog.dlg{border:0;border-radius:12px;padding:14px 16px;width:min(500px,94vw);max-height:90vh;max-height:90dvh;overflow-y:auto;overflow-x:hidden;box-shadow:0 10px 30px #0004;-webkit-overflow-scrolling:touch}
dialog.dlg::backdrop{background:#0006}
dialog.dlg h3{margin:0 0 4px;font-size:15px}
dialog.dlg input,dialog.dlg select{width:100%;margin:3px 0;font-size:16px}   /* 16px stops iOS zoom */
.dlg .sub{font-size:12.5px;color:var(--mut);margin-bottom:6px}
.dlg .btns{display:flex;gap:6px;margin-top:10px;position:sticky;bottom:-14px;background:#fff;padding:8px 0 4px}
.dlg .btns button{flex:1;padding:10px}
.lst{max-height:34vh;overflow-y:auto;-webkit-overflow-scrolling:touch;border:1px solid #eee;border-radius:8px;margin:6px 0}
.lst:empty{display:none}
.wr{display:flex;gap:8px;align-items:center;border-bottom:1px solid #eee;padding:6px 8px;font-size:13px}.wr:last-child{border-bottom:0}
.wr .e{background:#1f2328;color:#fff;border-radius:5px;padding:1px 7px;font-weight:700;min-width:44px;text-align:center}.wr .e.n{background:#fff;color:#b91c1c;border:1px dashed #b91c1c}
.wr div.t{flex:1;min-width:0;word-break:break-word}.wr small{color:#6b7280}.wr button{padding:6px 12px}
.pick{background:#e0f2fe;border-radius:8px;padding:8px 10px;margin:6px 0;font-size:13px;word-break:break-word}
.tabs{display:flex;gap:6px;margin:6px 0}.tabs button{flex:1;background:#e5e7eb;color:#1f2328;padding:8px}.tabs button.on{background:#1f2328;color:#fff}
#w_info{font-size:12.5px;margin:6px 0;min-height:18px}
@media(max-width:640px){
 .row{grid-template-columns:58px 1fr}.acts{grid-column:1/-1;justify-content:flex-start}
 .top select,.top button{flex:1 1 auto}
 dialog.dlg{width:96vw;padding:12px}
 .lst{max-height:38vh}
}
</style>
<div class="top"><input id="q" type="search" placeholder="Search envelope / token / name / phone / zone…" autofocus>
<select id="f"><option value="">All</option><option value="pending">Pending</option><option value="registered">Registered</option><option value="noenv">No envelope</option><option value="free">Not Assign envelopes</option></select>
@if($canWalkin)<button class="gry" onclick="openWalk()">+ Walk-in</button>@endif</div>
<div id="stat"></div><div id="res"></div>

@if($canWalkin)
<dialog id="wi" class="dlg"><h3>Walk-in guest</h3>
<input id="w_q" placeholder="Search reference guest: envelope / name / phone / zone" autocomplete="off" oninput="wTyping()" style="margin:0">
<div id="w_list" class="lst"></div>
<div id="w_pick" class="pick" style="display:none"></div>
<div id="w_info"></div>
<input id="w_name" placeholder="Guest name">
<input id="w_rem" placeholder="Remarks">
<div class="btns"><button class="red" onclick="saveWalk()">Save &amp; register</button><button class="gry" onclick="wi.close()">Cancel</button></div></dialog>
@endif

<dialog id="dgEnv" class="dlg"><h3>Select envelope</h3>
<div class="sub" id="env_for"></div>
<input id="env_q" placeholder="Type envelope no (free / not given in hand)" inputmode="numeric" autocomplete="off" oninput="envTyping()">
<div id="env_list" class="lst"></div>
<div class="btns"><button class="gry" onclick="dgEnv.close()">Close</button></div></dialog>

<dialog id="dgTarget" class="dlg"><h3 id="tg_title"></h3>
<div class="sub" id="tg_sub"></div>
<div class="tabs"><button id="tb_ex" class="on" onclick="tgTab('ex')">Existing guest</button><button id="tb_new" onclick="tgTab('new')">New name</button></div>
<div id="tg_ex">
 <input id="tg_q" placeholder="Search guest without envelope: name / phone / zone…" autocomplete="off" oninput="tgTyping()">
 <div id="tg_list" class="lst"></div>
 <div id="tg_pick" class="pick" style="display:none"></div>
</div>
<div id="tg_new" style="display:none">
 <input id="n_name" placeholder="Name *">
 <select id="n_cat"><option>Assigned</option><option>Dealer</option><option>VIP</option><option>VVIP</option><option>Employee</option><option>Guest</option><option>Other</option></select>
 <input id="n_phone" placeholder="Phone" inputmode="tel">
 <input id="n_company" placeholder="Company / shop">
 <input id="n_zone" placeholder="Zone"><input id="n_area" placeholder="Area"><input id="n_rem" placeholder="Remarks">
</div>
<div class="btns"><button class="red" onclick="tgSave()">Save</button><button class="gry" onclick="dgTarget.close()">Cancel</button></div></dialog>

<script>
const ADMIN = {{ auth()->user()->role === 'admin' ? 'true' : 'false' }};
const NA = 'not assign';
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const H = {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json'};
const $=s=>document.querySelector(s);
const esc=s=>(s==null?'':s).toString().replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const hm=s=>esc((s||'').slice(11,16));
const cls=s=>(s||'').replace(/[^A-Za-z0-9]/g,'');
let timer,seq=0,GM={};
function auth401(r){ if(r.status==401||r.status==419){location='/login';return true} return false }
async function post(url,body){
 const r=await fetch(url,{method:'POST',headers:H,body:body?JSON.stringify(body):undefined});
 if(auth401(r))return null;
 return r.json();
}
function fail(j){ if(!j)return true; if(j.error||j.message){alert(j.error||j.message);return true} return false }

function card(g){
 GM[g.id]=g;
 const reg=g.registered, noEnv=!g.envelope_no, isNA=(g.category||'').trim().toLowerCase()===NA, cc=cls(g.category);
 const meta=[g.company, g.zone?'Zone: '+g.zone:'', g.area, g.phone].filter(Boolean).map(esc).join(' · ');
 const idl=g.envelope_no||g.token_no||'—';
 let h=`<div class="row ${cc} ${reg?'done':''}" id="g${g.id}">`;
 h+=`<div class="env ${isNA?'na':(g.envelope_no?'':(g.token_no?'tok':'none'))}">${esc(idl)}</div>`;
 h+=`<div><div class="nm">${esc(g.name)} <span class="tag ${cc}">${esc(g.category)}</span></div>`;
 h+=`<div class="meta">${meta||'&nbsp;'}${g.note?' · 📝 '+esc(g.note):''}</div>`;
 if(reg) h+=`<span class="chip reg">⚠ Already registered · ${hm(g.registered_at)} · ${esc(g.registered_by)}</span> `;
 if(g.walk_in) h+=`<span class="chip walk">Walk-in${g.token_no?' · Token '+esc(g.token_no):''}</span> `;
 if(g.ref_name) h+=`<span class="chip ref">Ref #${esc(g.ref_env)} · ${esc(g.ref_name)}</span>`;
 if(isNA) h+=`<span class="chip na">Name not assigned (optional)</span>`;
 else if(noEnv&&!g.walk_in&&!reg) h+=`<span class="chip miss">No envelope — you can select one (optional)</span>`;
 h+=`</div><div class="acts">`;
 if(!reg){
  if(noEnv&&!g.walk_in&&!isNA) h+=`<button class="gry" onclick="openPickEnv(${g.id})">Select envelope</button>`;
  if(isNA) h+=`<button class="gry" onclick="openFill(${g.id})">🏷 User tag</button>`;
  h+=`<button class="red" onclick="act(${g.id},'register')">Register</button>`;
 } else {
  h+= g.gift_given?`<span class="ok">🎁 Gift ✓ ${hm(g.gift_at)}${ADMIN?`<a href="#" onclick="act(${g.id},'ungift');return false">undo</a>`:''}</span>`:`<button class="grn" onclick="act(${g.id},'gift')">🎁 Gift</button>`;
  h+= g.lunch_given?`<span class="ok">🍽 Lunch ✓ ${hm(g.lunch_at)}${ADMIN?`<a href="#" onclick="act(${g.id},'unlunch');return false">undo</a>`:''}</span>`:`<button class="grn" onclick="act(${g.id},'lunch')">🍽 Lunch</button>`;
  if(isNA) h+=`<button class="gry" onclick="openFill(${g.id})">🏷 User tag</button>`;
  if(ADMIN) h+=`<button class="gry" onclick="if(confirm('Un-register this guest?'))act(${g.id},'unregister')">Undo reg.</button>`;
 }
 if(!noEnv&&!isNA) h+=`<button class="lnk" onclick="openMove(${g.id})">⇄ Move envelope</button>`;
 return h+'</div></div>';
}
async function search(){
 const my=++seq;const q=$('#q').value.trim();
 const r=await fetch('/api/search?q='+encodeURIComponent(q)+'&filter='+$('#f').value,{headers:{'Accept':'application/json'}});
 if(auth401(r))return;
 const rows=await r.json();if(my!==seq)return;
 $('#res').innerHTML=rows.map(card).join('')||'<div class="empty">No guest found.</div>';
 $('#stat').textContent=rows.length+' result(s)'+(rows.length==40?' — showing first 40, type more to narrow':'');
}
async function act(id,a){
 const j=await post(`/api/guest/${id}/${a}`); if(fail(j))return;
 if(!j.ok&&a==='register')alert('Already registered by '+j.guest.registered_by+' at '+j.guest.registered_at);
 document.getElementById('g'+id).outerHTML=card(j.guest);
}
function afterEnv(no){ $('#q').value=no; $('#f').value=''; search(); }

/* ---------- guest without envelope: pick a FREE ("Not Assign") envelope ---------- */
let envFor=null,envTimer;
function openPickEnv(id){envFor=id;$('#env_for').textContent='For: '+GM[id].name;$('#env_q').value='';dgEnv.showModal();envSearch()}
function envTyping(){clearTimeout(envTimer);envTimer=setTimeout(envSearch,150)}
async function envSearch(){
 const q=$('#env_q').value.trim();
 const r=await fetch('/api/envelopes/free?q='+encodeURIComponent(q),{headers:{'Accept':'application/json'}});
 if(auth401(r))return; const j=await r.json();
 let h=j.items.map(e=>`<div class="wr"><span class="e">${esc(e.envelope_no)}</span><div class="t"><small>Not assigned · not given in hand</small></div><button class="red" onclick="pickEnv(${e.id},'${esc(e.envelope_no)}')">Select</button></div>`).join('');
 if(!j.items.length) h=`<div class="wr"><div class="t"><small>No free envelope found${q?' for “'+esc(q)+'”':''}.</small></div>${q?`<button class="gry" onclick="useNumber()">Use ${esc(q)}</button>`:''}</div>`;
 $('#env_list').innerHTML=h;
 $('#env_for').textContent='For: '+GM[envFor].name+' · '+j.total+' free envelopes';
}
async function pickEnv(eid,no){
 if(!confirm('Give envelope '+no+' to '+GM[envFor].name+'?'))return;
 const j=await post(`/api/guest/${envFor}/assign-envelope`,{envelope_id:eid}); if(fail(j))return;
 dgEnv.close(); afterEnv(no);
}
async function useNumber(){
 const no=$('#env_q').value.trim(); if(!no)return;
 if(!confirm('Envelope '+no+' is not in the free list. Use it for '+GM[envFor].name+'?'))return;
 const j=await post(`/api/guest/${envFor}/assign-envelope`,{envelope_no:no}); if(fail(j))return;
 dgEnv.close(); afterEnv(no);
}

/* ---------- Assign name to a "Not Assign" envelope  /  Move an envelope ---------- */
let tg={kind:'',id:0,env:'',tab:'ex',pick:null},tgMap={},tgTimer;
function tgOpen(kind,id,title,sub){
 tg={kind,id,env:GM[id].envelope_no,tab:'ex',pick:null};tgMap={};
 $('#tg_title').textContent=title;$('#tg_sub').textContent=sub;
 ['n_name','n_phone','n_company','n_zone','n_area','n_rem','tg_q'].forEach(x=>$('#'+x).value='');
 $('#n_cat').value='Assigned';$('#tg_list').innerHTML='';$('#tg_pick').style.display='none';
 tgTab('ex');dgTarget.showModal();$('#tg_q').focus();
}
function openFill(id){ tgOpen('fill',id,'User tag - envelope '+GM[id].envelope_no,'Optional: link this envelope to an existing guest (without envelope) or enter a new name.') }
function openMove(id){ const g=GM[id]; tgOpen('move',id,'Move envelope '+g.envelope_no,'From: '+g.name+' → to an existing guest (without envelope) or a new name.') }
function tgTab(t){
 tg.tab=t;$('#tg_ex').style.display=t==='ex'?'block':'none';$('#tg_new').style.display=t==='new'?'block':'none';
 $('#tb_ex').className=t==='ex'?'on':'';$('#tb_new').className=t==='new'?'on':'';
 if(t==='new')$('#n_name').focus();
}
function tgTyping(){clearTimeout(tgTimer);tgTimer=setTimeout(tgSearch,200)}
async function tgSearch(){
 const q=$('#tg_q').value.trim(); if(!q){$('#tg_list').innerHTML='';return}
 const r=await fetch('/api/search?q='+encodeURIComponent(q)+'&filter=noenv',{headers:{'Accept':'application/json'}});
 if(auth401(r))return;
 const rows=(await r.json()).filter(g=>g.id!==tg.id).slice(0,8); tgMap={};
 $('#tg_list').innerHTML=rows.map(g=>{tgMap[g.id]=g;
  return `<div class="wr"><div class="t"><b>${esc(g.name)}</b> <span class="tag ${cls(g.category)}">${esc(g.category)}</span><br><small>${esc([g.company,g.zone,g.area,g.phone].filter(Boolean).join(' · '))}</small></div><button class="gry" onclick="tgChoose(${g.id})">Select</button></div>`}).join('')||'<div class="wr"><small>No guest without envelope found. Use “New name”.</small></div>';
}
function tgChoose(id){
 tg.pick=id;const g=tgMap[id];$('#tg_list').innerHTML='';$('#tg_q').value='';
 $('#tg_pick').style.display='block';
 $('#tg_pick').innerHTML=`<b>Selected:</b> ${esc(g.name)} <small>${esc([g.company,g.zone,g.area].filter(Boolean).join(' · '))}</small> <a href="#" onclick="tg.pick=null;$('#tg_pick').style.display='none';return false">change</a>`;
}
async function tgSave(){
 let body;
 if(tg.tab==='ex'){ if(!tg.pick){alert('Search and select a guest, or use “New name”.');return} body={mode:'existing',guest_id:tg.pick}; }
 else { if(!$('#n_name').value.trim()){alert('Enter the name');return}
  body={mode:'new',name:$('#n_name').value,category:$('#n_cat').value,phone:$('#n_phone').value,company:$('#n_company').value,zone:$('#n_zone').value,area:$('#n_area').value,remarks:$('#n_rem').value}; }
 const url=tg.kind==='fill'?`/api/envelope/${tg.id}/fill`:`/api/guest/${tg.id}/move-envelope`;
 const j=await post(url,body); if(fail(j))return;
 dgTarget.close(); afterEnv(j.envelope_no||tg.env);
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
 const rows=(await r.json()).filter(g=>!g.walk_in&&(g.category||'').trim().toLowerCase()!==NA).slice(0,8); wMap={};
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
 wi.close();$('#q').value=j.guest.name;$('#f').value='';search();
 alert('Walk-in registered.\nToken no: '+j.guest.token_no+'\nName: '+j.guest.name);
}
$('#q').addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,200)});
$('#f').addEventListener('change',search);search();
</script>
@endsection
