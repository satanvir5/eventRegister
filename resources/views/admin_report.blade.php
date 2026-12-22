@extends('layout')
@section('body')
@include('admin_nav')
<div class="grid" style="margin:6px 0">
<div class="stat"><b>{{ (int)$t->total }}</b><span>Total guests</span></div>
<div class="stat"><b>{{ (int)$t->reg }}</b><span>Registered</span></div>
<div class="stat"><b>{{ (int)$t->total - (int)$t->reg }}</b><span>Not yet registered</span></div>
<div class="stat"><b>{{ (int)$t->gift }}</b><span>Gifts given</span></div>
<div class="stat"><b>{{ (int)$t->lunch }}</b><span>Lunches given</span></div>
<div class="stat"><b>{{ (int)$t->walk }}</b><span>Walk-in guests</span></div>
<div class="stat"><b>{{ (int)$t->noenv }}</b><span>Guests without envelope</span></div>
<div class="stat"><b>{{ (int)$free }}</b><span>Not Assign envelopes (free)</span></div>
<div class="stat"><b>{{ (int)$unnamed }}</b><span>Registered, name not tagged</span></div></div>

{{-- <div class="grid">
<div class="card scroll"><h3>By category</h3><table><tr><th>Category</th><th>Total</th><th>Reg.</th><th>Pending</th><th>Gift</th><th>Lunch</th></tr>
@foreach($byCat as $c)<tr><td>{{ $c->k }}</td><td>{{ $c->total }}</td><td>{{ (int)$c->reg }}</td><td>{{ $c->total - (int)$c->reg }}</td><td>{{ (int)$c->gift }}</td><td>{{ (int)$c->lunch }}</td></tr>@endforeach</table></div>
<div class="card scroll"><h3>By zone</h3><table><tr><th>Zone</th><th>Total</th><th>Reg.</th><th>Pending</th><th>Gift</th><th>Lunch</th></tr>
@foreach($byZone as $c)<tr><td>{{ $c->k }}</td><td>{{ $c->total }}</td><td>{{ (int)$c->reg }}</td><td>{{ $c->total - (int)$c->reg }}</td><td>{{ (int)$c->gift }}</td><td>{{ (int)$c->lunch }}</td></tr>@endforeach</table></div>
<div class="card scroll"><h3>By booth (work done)</h3><table><tr><th>Booth</th><th>Registered</th><th>Gifts</th><th>Lunches</th></tr>
@forelse($booths as $b)<tr><td>{{ $b }}</td><td>{{ $regBy[$b] ?? 0 }}</td><td>{{ $giftBy[$b] ?? 0 }}</td><td>{{ $lunchBy[$b] ?? 0 }}</td></tr>@empty<tr><td colspan="4" style="color:var(--mut)">Nothing yet</td></tr>@endforelse</table></div>
<div class="card scroll"><h3>Registrations by hour</h3><table><tr><th>Hour</th><th>Registered</th></tr>
@forelse($byHour as $h)<tr><td>{{ $h->hr }}:00</td><td>{{ $h->n }}</td></tr>@empty<tr><td colspan="2" style="color:var(--mut)">Nothing yet</td></tr>@endforelse</table></div>
</div> --}}

<div class="grid">
<div class="card scroll"><h3>By category</h3><table><tr><th>Category</th><th>Total</th><th>Reg.</th><th>Pending</th><th>Gift</th><th>Lunch</th></tr>
@foreach($byCat as $c)<tr><td>{{ $c->k }}</td><td>{{ $c->total }}</td><td>{{ (int)$c->reg }}</td><td>{{ $c->total - (int)$c->reg }}</td><td>{{ (int)$c->gift }}</td><td>{{ (int)$c->lunch }}</td></tr>@endforeach</table></div>
<div class="card scroll"><h3>By booth (work done)</h3><table><tr><th>Booth</th><th>Registered</th><th>Gifts</th><th>Lunches</th></tr>
@forelse($booths as $b)<tr><td>{{ $b }}</td><td>{{ $regBy[$b] ?? 0 }}</td><td>{{ $giftBy[$b] ?? 0 }}</td><td>{{ $lunchBy[$b] ?? 0 }}</td></tr>@empty<tr><td colspan="4" style="color:var(--mut)">Nothing yet</td></tr>@endforelse</table></div>
<div class="card scroll"><h3>Registrations by hour</h3><table><tr><th>Hour</th><th>Registered</th></tr>
@forelse($byHour as $h)<tr><td>{{ $h->hr }}:00</td><td>{{ $h->n }}</td></tr>@empty<tr><td colspan="2" style="color:var(--mut)">Nothing yet</td></tr>@endforelse</table></div>
</div>

<form method="get" class="card" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
<input name="q" value="{{ request('q') }}" placeholder="Search…" style="width:170px">
<select name="category"><option value="">All categories</option>@foreach($cats as $c)<option {{ request('category')===$c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select>
<select name="zone"><option value="">All zones</option>@foreach($zones as $z)<option {{ request('zone')===$z ? 'selected' : '' }}>{{ $z }}</option>@endforeach</select>
<select name="status">
@foreach(['' => 'Any status','registered' => 'Registered','pending' => 'Not registered','walkin' => 'Walk-in','noenv' => 'Envelope missing','unassigned' => 'Not Assign envelopes','nogift' => 'Registered, gift not given','nolunch' => 'Registered, lunch not given'] as $k => $v)
<option value="{{ $k }}" {{ (string)request('status')===(string)$k ? 'selected' : '' }}>{{ $v }}</option>@endforeach</select>
<button class="red">Filter</button>
<a href="/admin/export.csv?{{ http_build_query(request()->except('page')) }}"><button type="button">Download this list (CSV)</button></a></form>

<div class="card scroll"><table>
<tr><th>Envelope</th><th>Token</th><th>Name</th><th>Category</th><th>Company</th><th>Zone</th><th>Area</th><th>Phone</th><th>Registered</th><th>Gift</th><th>Lunch</th><th>Remarks</th></tr>
@forelse($list as $g)
<tr><td><b>{{ $g->envelope_no ?: '—' }}</b></td><td>{{ $g->token_no }}</td><td>{{ $g->name }}</td><td>{{ $g->category }}</td><td>{{ $g->company }}</td><td>{{ $g->zone }}</td><td>{{ $g->area }}</td><td>{{ $g->phone }}</td>
<td>{{ $g->registered ? substr($g->registered_at,11,5).' · '.$g->registered_by : '' }}</td>
<td>{{ $g->gift_given ? '✓ '.substr($g->gift_at,11,5) : '' }}</td><td>{{ $g->lunch_given ? '✓ '.substr($g->lunch_at,11,5) : '' }}</td>
<td>{{ $g->note }}{{ $g->ref_env ? ' (Ref #'.$g->ref_env.')' : '' }}</td></tr>
@empty<tr><td colspan="12" style="color:var(--mut)">No rows.</td></tr>@endforelse
</table>
<div style="display:flex;gap:10px;margin-top:8px;font-size:13px">
@if($list->previousPageUrl())<a href="{{ $list->previousPageUrl() }}">← Previous</a>@endif
@if($list->nextPageUrl())<a href="{{ $list->nextPageUrl() }}">Next →</a>@endif</div></div>
@endsection
