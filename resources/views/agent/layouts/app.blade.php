@extends('layouts.portal')
@section('portal-sidebar')
    @include('agent.layouts.sidebar')
@endsection
@section('portal-home', route('agent.dashboard'))
@section('portal-logout', route('agent.logout'))
@section('portal-label', 'Agent Portal')
@section('page-title', trim($__env->yieldContent('title', 'Dashboard')))
