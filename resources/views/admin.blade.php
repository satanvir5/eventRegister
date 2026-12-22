@extends('layout')
@section('body')
@include('admin_nav')
<div class="card"><h3>Live stats</h3><div id="stats">loading…</div></div>
<div class="card"><h3>Upload guest list (Excel .xlsx / .csv)</h3>
<p style="color:var(--mut);font-size:12.5px;margin:0 0 8px">First row = headers. Recognised: <b>Envelope No, Name, Category</b> (Employee / VIP / VVIP / Dealer / Other)<b>, Company, Zone, Area, Phone, Remarks</b>. Only <b>Name</b> is mandatory; envelope no can be blank (booth fills it at registration). Duplicate envelope no, or same name + mobile, is skipped and reported. <a href="/sample_guests.xlsx">Download sample</a></p>
<form method="post" action="/admin/upload" enctype="multipart/form-data" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
@csrf
<input type="file" name="file" accept=".xlsx,.xls,.csv" required>
<select name="mode"><option value="add">Add to existing (skip duplicates)</option><option value="replace">REPLACE all guests (deletes everything)</option></select>
<button class="red">Upload</button></form></div>
<div class="card"><h3>Export / backup</h3>
<a href="/admin/export.csv"><button>Download all guests CSV (with status)</button></a>
<a href="/admin/backup"><button class="gry">Download database backup (.sql)</button></a></div>
<div class="card"><h3>Users</h3>
<p style="color:var(--mut);font-size:12.5px;margin:0 0 6px">Change username and/or password (leave password empty to keep it). <b>admin</b> and <b>booth7</b> (walk-in access) can't be renamed.</p>
<div class="scroll"><table>
@foreach($users as $u)
<tr><td colspan="4"><form method="post" action="/admin/user" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">@csrf<input type="hidden" name="uid" value="{{ $u->id }}">
<span style="width:80px;color:var(--mut)">{{ $u->role }}</span><span style="width:70px">{{ $u->booth }}</span>
<input name="username" value="{{ $u->username }}" style="padding:4px 8px;width:140px">
<input name="password" placeholder="new password" style="padding:4px 8px;width:150px"><button style="padding:4px 12px">Save</button></form></td></tr>
@endforeach</table></div></div>
<script>
async function st(){const r=await fetch('/api/stats',{headers:{'Accept':'application/json'}});if(!r.ok)return;const j=await r.json();
let h=`<div style="font-size:16px;margin-bottom:6px"><b>${j.registered}</b> / ${j.total} registered &nbsp;·&nbsp; 🎁 ${j.gift} gifts &nbsp;·&nbsp; 🍽 ${j.lunch} lunches</div><div style="margin-bottom:6px;font-size:13px">✉ Envelopes given: <b>${j.with_env}</b> &nbsp;·&nbsp; Not Assign (free): <b>${j.free_env}</b></div><table><tr><th>Category</th><th>Total</th><th>Registered</th></tr>`;
j.categories.forEach(c=>h+=`<tr><td>${c.category}</td><td>${c.n}</td><td>${c.r||0}</td></tr>`);
h+='</table><p style="margin:8px 0 0;font-size:12.5px"><b>By booth:</b> '+(j.booths.map(b=>`${b.b}: ${b.n}`).join(' · ')||'—')+'</p>';
document.getElementById('stats').innerHTML=h}
st();setInterval(st,10000);
</script>
@endsection
