@extends('layout')
@section('body')
@include('admin_nav')
<form method="get" class="card" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:4px">
<input name="q" value="{{ $q }}" placeholder="Search name / envelope / phone / zone…" style="flex:1;min-width:200px">
<label style="font-size:13px"><input type="checkbox" name="noenv" value="1" {{ $noenv ? 'checked' : '' }}> No envelope</label>
<label style="font-size:13px"><input type="checkbox" name="unassigned" value="1" {{ $unassigned ? 'checked' : '' }}> Not Assign envelopes</label>
<button class="red">Search</button></form>
<div class="card scroll"><table>
<tr><th>Envelope</th><th>Token</th><th>Name</th><th>Category</th><th>Company</th><th>Zone</th><th>Area</th><th>Phone</th><th>Remarks</th><th>Status</th><th></th></tr>
@forelse($guests as $g)
<tr><td><b>{{ $g->envelope_no ?: '—' }}</b></td><td>{{ $g->token_no }}</td><td>{{ $g->name }}</td><td>{{ $g->category }}</td><td>{{ $g->company }}</td><td>{{ $g->zone }}</td><td>{{ $g->area }}</td><td>{{ $g->phone }}</td><td>{{ $g->note }}</td>
<td>{{ $g->registered ? '✔ '.substr($g->registered_at,11,5).' '.$g->registered_by : '' }}{{ $g->walk_in ? ' (walk-in)' : '' }}</td>
<td><a href="/admin/guests/{{ $g->id }}/edit">Edit</a></td></tr>
@empty
<tr><td colspan="11" style="color:var(--mut)">No guests found.</td></tr>
@endforelse
</table>
<div style="display:flex;gap:10px;margin-top:8px;font-size:13px">
@if($guests->previousPageUrl())<a href="{{ $guests->previousPageUrl() }}">← Previous</a>@endif
@if($guests->nextPageUrl())<a href="{{ $guests->nextPageUrl() }}">Next →</a>@endif</div></div>
@endsection
