@extends('agent.layouts.app')
@section('title', 'Assigned Cities')
@section('content')<h1 class="h3 mb-3">My Assigned Cities</h1><div class="row g-3">@forelse($cities as $city)<div class="col-md-4"><div class="card agent-card"><div class="card-body"><h2 class="h5 mb-1">{{ $city->name }}</h2><div class="text-muted">{{ $city->state }}</div></div></div></div>@empty<div class="col-12"><p class="text-muted">No cities are assigned yet. Contact an administrator.</p></div>@endforelse</div>@endsection
