@extends('layout')
@section('body')
<div class="card"><h3>Live stats</h3><div id="stats">loading…</div></div>
<div class="card"><h3>Upload guest list (Excel .xlsx / .csv)</h3>
<p style="color:var(--mut);font-size:12.5px;margin:0 0 8px">First row = headers. Recognised: <b>Envelope No, Name, Category</b> (Employee / VIP / VVIP / Dealer / Other)<b>, Company, Zone, Area, Phone, Note</b>. Only <b>Name</b> is mandatory. <a href="/sample_guests.xlsx">Download sample</a></p>
<form method="post" action="/admin/upload" enctype="multipart/form-data" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
@csrf
<input type="file" name="file" accept=".xlsx,.xls,.csv" required>
<select name="mode"><option value="add">Add to existing (skip same envelope no)</option><option value="replace">REPLACE all guests (deletes everything)</option></select>
<button class="red">Upload</button></form></div>
<div class="card"><h3>Export / backup</h3>
<a href="/admin/export.csv"><button>Download guests CSV (with status)</button></a>
<a href="/admin/backup"><button class="gry">Download DB backup</button></a></div>
<div class="card"><h3>Users</h3><table>
@foreach($users as $u)
<tr><td>{{ $u->username }}</td><td>{{ $u->role }}</td><td>{{ $u->booth }}</td>
<td><form method="post" action="/admin/password" style="display:flex;gap:6px;justify-content:flex-end">@csrf<input type="hidden" name="uid" value="{{ $u->id }}">
<input name="password" placeholder="new password" style="padding:4px 8px;width:150px"><button style="padding:4px 10px">Set</button></form></td></tr>
@endforeach</table></div>
<script>
async function st(){const r=await fetch('/api/stats',{headers:{'Accept':'application/json'}});if(!r.ok)return;const j=await r.json();
let h=`<div style="font-size:16px;margin-bottom:6px"><b>${j.registered}</b> / ${j.total} registered &nbsp;·&nbsp; 🎁 ${j.gift} gifts &nbsp;·&nbsp; 🍽 ${j.lunch} lunches</div><table><tr><th>Category</th><th>Total</th><th>Registered</th></tr>`;
j.categories.forEach(c=>h+=`<tr><td>${c.category}</td><td>${c.n}</td><td>${c.r||0}</td></tr>`);
h+='</table><p style="margin:8px 0 0;font-size:12.5px"><b>By booth:</b> '+(j.booths.map(b=>`${b.b}: ${b.n}`).join(' · ')||'—')+'</p>';
document.getElementById('stats').innerHTML=h}
st();setInterval(st,10000);
</script>
@endsection
