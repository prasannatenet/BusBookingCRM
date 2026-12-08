@extends('layouts.portal')
@section('portal-sidebar')
    @include('driver.layouts.sidebar')
@endsection
@section('portal-home', route('driver.dashboard'))
@section('portal-logout', route('driver.logout'))
@section('portal-label', 'Driver Portal')
@section('page-title', trim($__env->yieldContent('title', 'Dashboard')))
