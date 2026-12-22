@extends('layout')
@section('body')
@include('admin_nav')
<form method="post" action="{{ $g->exists ? '/admin/guests/'.$g->id : '/admin/guests' }}" class="card" style="max-width:560px;display:grid;gap:8px">
@csrf
<h3>{{ $g->exists ? 'Edit guest' : 'Add guest' }}</h3>
<label>Envelope no (must be unique)<input name="envelope_no" value="{{ old('envelope_no', $g->envelope_no) }}"></label>
<label>Name *<input name="name" value="{{ old('name', $g->name) }}" required></label>
<label>Category<input name="category" list="cats" value="{{ old('category', $g->category ?: 'Dealer') }}" required>
<datalist id="cats"><option>Dealer</option><option>VIP</option><option>VVIP</option><option>Employee</option><option>Guest</option><option>Other</option></datalist></label>
<label>Company<input name="company" value="{{ old('company', $g->company) }}"></label>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
<label>Zone<input name="zone" value="{{ old('zone', $g->zone) }}"></label>
<label>Area<input name="area" value="{{ old('area', $g->area) }}"></label></div>
<label>Phone (name + phone can't repeat)<input name="phone" value="{{ old('phone', $g->phone) }}"></label>
<label>Remarks<input name="note" value="{{ old('note', $g->note) }}"></label>
<div style="display:flex;gap:6px"><button class="red">Save</button><a href="/admin/guests"><button type="button" class="gry">Cancel</button></a></div>
</form>
<style>label{display:grid;gap:2px;font-size:12px;color:var(--mut)}label input{color:var(--ink)}</style>
@endsection
