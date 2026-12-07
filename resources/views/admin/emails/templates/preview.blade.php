@extends('admin.layouts.app')

@section('title', 'Preview Email Template')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 mb-1">Preview: {{ $template->name }}</h1><p class="text-muted mb-0">Subject: {{ $rendered['subject'] }}</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.email-templates.edit', $template) }}">Edit template</a></div>
    <div class="card"><div class="card-body"><div style="max-width:640px;margin:auto;border:1px solid #e4e8ee;border-radius:12px;overflow:hidden"><div style="padding:24px;background:#14233b;color:#fff;font-size:22px;font-weight:bold">{{ $rendered['heading'] }}</div><div style="padding:28px;line-height:1.65">{!! $rendered['body_html'] !!}</div>@if ($rendered['footer_html'] !== '')<div class="border-top p-4 text-muted">{!! $rendered['footer_html'] !!}</div>@endif</div></div></div>
@endsection
