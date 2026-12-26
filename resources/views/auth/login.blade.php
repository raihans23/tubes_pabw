<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · TransiStock</title><link rel="icon" href="{{ asset('images/logo-transistock.webp') }}"><link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="login-page">
    <div class="login-decoration decoration-one"></div><div class="login-decoration decoration-two"></div>
    <main class="login-card">
        <div class="login-brand"><img src="{{ asset('images/logo-transistock.webp') }}" alt="TransiStock"><div><strong>TransiStock</strong><small>Inventory Management System</small></div></div>
        <div class="login-intro"><span class="eyebrow">SELAMAT DATANG KEMBALI</span><h1>Kelola stok lebih mudah.</h1><p>Masuk untuk mengakses dashboard persediaan dan transaksi Anda.</p></div>
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.submit') }}" class="form-stack">@csrf
            <label>Email</label><input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
            <label>Password</label><input type="password" name="password" placeholder="Masukkan password" required>
            <button class="button button-primary button-block" type="submit">Masuk ke Dashboard <span>→</span></button>
        </form>
        <div class="login-foot">Akses sesuai akun Admin, Manager, atau Kasir.</div>
    </main>
</body>
</html>
