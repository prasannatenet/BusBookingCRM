<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'Driver Dashboard') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>body{background:#f4f6fa}.driver-nav{background:#102438}.driver-nav a{color:#d9e4ee;text-decoration:none}.driver-card{border:0;border-radius:16px;box-shadow:0 8px 25px #152d4210}.driver-action{min-height:48px}.driver-route{max-width:1100px}</style>
</head>
<body>
    <nav class="driver-nav py-3"><div class="container driver-route d-flex justify-content-between align-items-center"><a href="{{ route('driver.dashboard') }}" class="fw-bold"><i class="bi bi-bus-front me-2"></i>Driver Portal</a><div class="d-flex gap-3 align-items-center"><a href="{{ route('driver.tours.index') }}">My Tours</a><a href="{{ route('driver.profile') }}">Profile</a><form method="POST" action="{{ route('driver.logout') }}">@csrf<button class="btn btn-sm btn-outline-light">Logout</button></form></div></div></nav>
    <main class="container driver-route py-4">
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        @yield('content')
    </main>
</body>
</html>
